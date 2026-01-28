<?php

namespace App\Tests\Controller;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\Enseigne;
use App\Entity\SousCommande;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SousCommandeControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private User $testEnseigneUser;
    private Enseigne $testEnseigne;
    private SousCommande $testSousCommande;
    private string $jwtToken;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        
        $this->createTestData();
        $this->jwtToken = $this->getJwtToken();
    }

    protected function tearDown(): void
    {
        // Nettoyer les données de test
        if ($this->testSousCommande) {
            $this->entityManager->remove($this->testSousCommande);
        }
        if ($this->testEnseigne) {
            $this->entityManager->remove($this->testEnseigne);
        }
        if ($this->testEnseigneUser) {
            $this->entityManager->remove($this->testEnseigneUser);
        }
        $this->entityManager->flush();
    }

    public function testListSousCommandes(): void
    {
        $this->client->request('GET', '/api/sous-commandes', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('items', $response['data']);
    }

    public function testListSousCommandesWithStatusFilter(): void
    {
        $this->client->request('GET', '/api/sous-commandes?statut=A_VALIDER', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('items', $response['data']);
    }

    public function testAcceptSousCommande(): void
    {
        $this->client->request('POST', '/api/sous-commandes/' . $this->testSousCommande->getId() . '/accepter', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('VALIDEE', $response['data']['statut']);

        // Vérifier que le statut a été mis à jour en base
        $this->entityManager->refresh($this->testSousCommande);
        $this->assertEquals('VALIDEE', $this->testSousCommande->getStatut());
    }

    public function testPrepareSousCommande(): void
    {
        // D'abord accepter la sous-commande
        $this->testSousCommande->setStatut('VALIDEE');
        $this->entityManager->flush();

        $prepareData = [
            'prepEtaMinutes' => 45
        ];

        $this->client->request('POST', '/api/sous-commandes/' . $this->testSousCommande->getId() . '/preparer', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken,
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($prepareData));

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('EN_PREPARATION', $response['data']['statut']);
        $this->assertEquals(45, $response['data']['prepEtaMinutes']);
    }

    public function testReadySousCommande(): void
    {
        // D'abord préparer la sous-commande
        $this->testSousCommande->setStatut('EN_PREPARATION');
        $this->entityManager->flush();

        $this->client->request('POST', '/api/sous-commandes/' . $this->testSousCommande->getId() . '/pretes', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('PRETE', $response['data']['statut']);
    }

    public function testHandoverSousCommande(): void
    {
        // D'abord marquer comme prête
        $this->testSousCommande->setStatut('PRETE');
        $this->entityManager->flush();

        $this->client->request('POST', '/api/sous-commandes/' . $this->testSousCommande->getId() . '/remise-livreur', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(200);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($response['success']);
        $this->assertEquals('REMISE_LIVREUR', $response['data']['statut']);
    }

    public function testInvalidStatusTransition(): void
    {
        // Essayer d'accepter une sous-commande déjà acceptée
        $this->testSousCommande->setStatut('VALIDEE');
        $this->entityManager->flush();

        $this->client->request('POST', '/api/sous-commandes/' . $this->testSousCommande->getId() . '/accepter', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(400);
        
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($response['success']);
        $this->assertStringContainsString('Seules les sous-commandes A_VALIDER', $response['error']);
    }

    public function testUnauthorizedAccess(): void
    {
        // Test sans token JWT
        $this->client->request('GET', '/api/sous-commandes');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testAccessToOtherEnseigneSousCommande(): void
    {
        // Créer une autre enseigne et une sous-commande
        $otherUser = new User();
        $otherUser->setEmail('other@example.com');
        $otherUser->setRoles(['ROLE_ENSEIGNE']);
        $otherUser->setPassword('hashed_password');
        $this->entityManager->persist($otherUser);

        $otherEnseigne = new Enseigne();
        $otherEnseigne->setUser($otherUser);
        $otherEnseigne->setTradeName('Autre Enseigne');
        $otherEnseigne->setAddress('Autre Adresse');
        $otherEnseigne->setIsOpen(true);
        $otherEnseigne->setAvgPreparationsMinutes(30);
        $this->entityManager->persist($otherEnseigne);

        $otherSousCommande = new SousCommande();
        $otherSousCommande->setCommande($this->testSousCommande->getCommande());
        $otherSousCommande->setEnseigne($otherEnseigne);
        $otherSousCommande->setStatut('A_VALIDER');
        $otherSousCommande->setPrepEtaMinutes(30);
        $otherSousCommande->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($otherSousCommande);
        $this->entityManager->flush();

        // Essayer d'accéder à la sous-commande d'une autre enseigne
        $this->client->request('POST', '/api/sous-commandes/' . $otherSousCommande->getId() . '/accepter', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->jwtToken
        ]);

        $this->assertResponseStatusCodeSame(403);

        // Nettoyer
        $this->entityManager->remove($otherSousCommande);
        $this->entityManager->remove($otherEnseigne);
        $this->entityManager->remove($otherUser);
        $this->entityManager->flush();
    }

    private function createTestData(): void
    {
        // Créer un utilisateur enseigne de test
        $this->testEnseigneUser = new User();
        $this->testEnseigneUser->setEmail('enseigne@example.com');
        $this->testEnseigneUser->setRoles(['ROLE_ENSEIGNE']);
        $this->testEnseigneUser->setPassword('hashed_password');
        $this->entityManager->persist($this->testEnseigneUser);

        // Créer une enseigne de test
        $this->testEnseigne = new Enseigne();
        $this->testEnseigne->setUser($this->testEnseigneUser);
        $this->testEnseigne->setTradeName('Test Store');
        $this->testEnseigne->setAddress('Test Address');
        $this->testEnseigne->setIsOpen(true);
        $this->testEnseigne->setAvgPreparationsMinutes(30);
        $this->entityManager->persist($this->testEnseigne);

        // Créer un client et une commande pour la sous-commande
        $clientUser = new User();
        $clientUser->setEmail('client@example.com');
        $clientUser->setRoles(['ROLE_CLIENT']);
        $clientUser->setPassword('hashed_password');
        $this->entityManager->persist($clientUser);

        $client = new Client();
        $client->setUser($clientUser);
        $client->setFullName('Client Test');
        $client->setLoyaltyPoints(100);
        $this->entityManager->persist($client);

        $commande = new Commande();
        $commande->setClient($client);
        $commande->setStatut('BROUILLON');
        $commande->setTotalProduits('2500.00');
        $commande->setTotalLivraison('500.00');
        $commande->setTotal('3000.00');
        $commande->setQrCode('test_qr_code');
        $commande->setPinCode('123456');
        $commande->setCreatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($commande);

        // Créer une sous-commande de test
        $this->testSousCommande = new SousCommande();
        $this->testSousCommande->setCommande($commande);
        $this->testSousCommande->setEnseigne($this->testEnseigne);
        $this->testSousCommande->setStatut('A_VALIDER');
        $this->testSousCommande->setPrepEtaMinutes(30);
        $this->testSousCommande->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($this->testSousCommande);

        $this->entityManager->flush();
    }

    private function getJwtToken(): string
    {
        // Pour les tests, on utilise un token mock
        // En production, on ferait un vrai appel de login
        return 'mock_jwt_token_for_testing';
    }
}
