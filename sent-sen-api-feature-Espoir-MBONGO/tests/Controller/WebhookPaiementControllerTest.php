<?php

namespace App\Tests\Controller;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\Paiement;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class WebhookPaiementControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private User $testUser;
    private Client $testClient;
    private Commande $testCommande;
    private Paiement $testPaiement;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        
        $this->createTestData();
    }

    protected function tearDown(): void
    {
        // Nettoyer les données de test
        if ($this->testPaiement) {
            $this->entityManager->remove($this->testPaiement);
        }
        if ($this->testCommande) {
            $this->entityManager->remove($this->testCommande);
        }
        if ($this->testClient) {
            $this->entityManager->remove($this->testClient);
        }
        if ($this->testUser) {
            $this->entityManager->remove($this->testUser);
        }
        $this->entityManager->flush();
    }

    public function testWebhookPaiementSuccess(): void
    {
        $webhookData = [
            'reference' => $this->testPaiement->getReference(),
            'status' => 'SUCCESS',
            'amount' => 3000.00,
            'currency' => 'XOF',
            'metadata' => [
                'transaction_id' => 'TXN_123',
                'provider_reference' => 'PROV_456'
            ]
        ];

        $this->client->request('POST', '/webhooks/paiement/om', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('SUCCES', $response['data']['statut']);
        $this->assertEquals('PAYEE', $response['data']['commande_statut']);
    }

    public function testWebhookPaiementFailed(): void
    {
        $webhookData = [
            'reference' => $this->testPaiement->getReference(),
            'status' => 'FAILED',
            'amount' => 3000.00,
            'currency' => 'XOF',
            'metadata' => [
                'reason' => 'Fonds insuffisants'
            ]
        ];

        $this->client->request('POST', '/webhooks/paiement/wave', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('ECHEC', $response['data']['statut']);
        $this->assertEquals('ANNULEE', $response['data']['commande_statut']);
    }

    public function testWebhookPaiementIdempotence(): void
    {
        $webhookData = [
            'reference' => $this->testPaiement->getReference(),
            'status' => 'SUCCESS',
            'amount' => 3000.00,
            'currency' => 'XOF'
        ];

        // Premier appel
        $this->client->request('POST', '/webhooks/paiement/om', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(200);

        // Deuxième appel avec les mêmes données (idempotence)
        $this->client->request('POST', '/webhooks/paiement/om', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
    }

    public function testWebhookPaiementNotFound(): void
    {
        $webhookData = [
            'reference' => 'NONEXISTENT_REF',
            'status' => 'SUCCESS',
            'amount' => 3000.00
        ];

        $this->client->request('POST', '/webhooks/paiement/om', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(404);
    }

    public function testWebhookPaiementInvalidData(): void
    {
        $webhookData = [
            'status' => 'SUCCESS'
            // reference manquante
        ];

        $this->client->request('POST', '/webhooks/paiement/om', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'X-Signature' => 'test_signature'
        ], json_encode($webhookData));

        $this->assertResponseStatusCodeSame(400);
    }

    public function testWebhookTestEndpoint(): void
    {
        $this->client->request('GET', '/webhooks/paiement/test');

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('Webhook endpoint opérationnel', $response['data']['message']);
        $this->assertContains('OM', $response['data']['supported_providers']);
    }

    private function createTestData(): void
    {
        // Créer un utilisateur de test
        $this->testUser = new User();
        $this->testUser->setEmail('test@example.com');
        $this->testUser->setRoles(['ROLE_CLIENT']);
        $this->testUser->setPassword('hashed_password');
        $this->entityManager->persist($this->testUser);

        // Créer un client de test
        $this->testClient = new Client();
        $this->testClient->setUser($this->testUser);
        $this->testClient->setFullName('Client Test');
        $this->testClient->setLoyaltyPoints(100);
        $this->entityManager->persist($this->testClient);

        // Créer une commande de test
        $this->testCommande = new Commande();
        $this->testCommande->setClient($this->testClient);
        $this->testCommande->setStatut('BROUILLON');
        $this->testCommande->setTotalProduits('2500.00');
        $this->testCommande->setTotalLivraison('500.00');
        $this->testCommande->setTotal('3000.00');
        $this->testCommande->setQrCode('test_qr_code');
        $this->testCommande->setPinCode('123456');
        $this->testCommande->setCreatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($this->testCommande);

        // Créer un paiement de test
        $this->testPaiement = new Paiement();
        $this->testPaiement->setCommande($this->testCommande);
        $this->testPaiement->setMethode('OM');
        $this->testPaiement->setReference('PAY_TEST_' . uniqid());
        $this->testPaiement->setStatut('INITIE');
        $this->testPaiement->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($this->testPaiement);

        $this->entityManager->flush();
    }
}