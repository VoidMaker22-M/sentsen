<?php

namespace App\Tests\Integration;

use App\Entity\Client;
use App\Entity\Enseigne;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\Produit;
use App\Entity\User;
use App\Service\CheckoutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CheckoutIntegrationTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private CheckoutService $checkoutService;
    private User $testUser;
    private Client $testClient;
    private Enseigne $testEnseigne;
    private Produit $testProduit1;
    private Produit $testProduit2;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()->get(EntityManagerInterface::class);
        $this->checkoutService = $kernel->getContainer()->get(CheckoutService::class);
        
        $this->createTestData();
    }

    protected function tearDown(): void
    {
        // Nettoyer les données de test
        $this->entityManager->createQuery('DELETE FROM App\Entity\LigneCommande lc WHERE lc.commande IN (SELECT c FROM App\Entity\Commande c WHERE c.client = :client)')
            ->setParameter('client', $this->testClient)
            ->execute();
        
        $this->entityManager->createQuery('DELETE FROM App\Entity\SousCommande sc WHERE sc.commande IN (SELECT c FROM App\Entity\Commande c WHERE c.client = :client)')
            ->setParameter('client', $this->testClient)
            ->execute();
        
        $this->entityManager->createQuery('DELETE FROM App\Entity\Commande c WHERE c.client = :client')
            ->setParameter('client', $this->testClient)
            ->execute();
        
        $this->entityManager->createQuery('DELETE FROM App\Entity\PanierItem pi WHERE pi.panier IN (SELECT p FROM App\Entity\Panier p WHERE p.client = :client)')
            ->setParameter('client', $this->testClient)
            ->execute();
        
        $this->entityManager->createQuery('DELETE FROM App\Entity\Panier p WHERE p.client = :client')
            ->setParameter('client', $this->testClient)
            ->execute();
        
        $this->entityManager->remove($this->testClient);
        $this->entityManager->remove($this->testUser);
        $this->entityManager->remove($this->testProduit1);
        $this->entityManager->remove($this->testProduit2);
        $this->entityManager->remove($this->testEnseigne);
        $this->entityManager->flush();
    }

    public function testCompleteCheckoutProcess(): void
    {
        // Vérifier l'état initial
        $this->assertEquals(10, $this->testProduit1->getStock());
        $this->assertEquals(5, $this->testProduit2->getStock());
        
        $panier = $this->testClient->getPanier();
        $this->assertNotNull($panier);
        
        $panierItems = $this->entityManager->getRepository(\App\Entity\PanierItem::class)
            ->findBy(['panier' => $panier]);
        $this->assertCount(2, $panierItems);

        // Exécuter le checkout
        $result = $this->checkoutService->processCheckout($this->testClient);

        // Vérifier la structure de la réponse
        $this->assertIsArray($result);
        $this->assertArrayHasKey('id', $result);
        $this->assertArrayHasKey('statut', $result);
        $this->assertArrayHasKey('qrCode', $result);
        $this->assertArrayHasKey('pinCode', $result);
        $this->assertArrayHasKey('totaux', $result);
        $this->assertArrayHasKey('sousCommandes', $result);
        
        $this->assertEquals('BROUILLON', $result['statut']);
        $this->assertNotEmpty($result['qrCode']);
        $this->assertNotEmpty($result['pinCode']);
        $this->assertCount(1, $result['sousCommandes']); // Une sous-commande par enseigne

        // Vérifier les totaux
        $this->assertEquals('3500.00', $result['totaux']['produits']); // (2 * 1000) + (1 * 1500)
        $this->assertEquals('0.00', $result['totaux']['livraison']);
        $this->assertEquals('3500.00', $result['totaux']['total']);

        // Vérifier que le stock a été décrémenté
        $this->entityManager->refresh($this->testProduit1);
        $this->entityManager->refresh($this->testProduit2);
        $this->assertEquals(8, $this->testProduit1->getStock()); // 10 - 2
        $this->assertEquals(4, $this->testProduit2->getStock()); // 5 - 1

        // Vérifier que la commande a été créée
        $commande = $this->entityManager->getRepository(\App\Entity\Commande::class)
            ->find($result['id']);
        $this->assertNotNull($commande);
        $this->assertEquals($this->testClient->getId(), $commande->getClient()->getId());
        $this->assertEquals('BROUILLON', $commande->getStatut());

        // Vérifier que les lignes de commande ont été créées
        $lignesCommande = $this->entityManager->getRepository(\App\Entity\LigneCommande::class)
            ->findBy(['commande' => $commande]);
        $this->assertCount(2, $lignesCommande);

        // Vérifier que les sous-commandes ont été créées
        $sousCommandes = $this->entityManager->getRepository(\App\Entity\SousCommande::class)
            ->findBy(['commande' => $commande]);
        $this->assertCount(1, $sousCommandes);
        $this->assertEquals('A_VALIDER', $sousCommandes[0]->getStatut());
        $this->assertEquals($this->testEnseigne->getId(), $sousCommandes[0]->getEnseigne()->getId());

        // Vérifier que le panier a été vidé
        $panierItemsAfter = $this->entityManager->getRepository(\App\Entity\PanierItem::class)
            ->findBy(['panier' => $panier]);
        $this->assertCount(0, $panierItemsAfter);
    }

    public function testCheckoutWithInsufficientStock(): void
    {
        // Modifier le stock pour créer une rupture
        $this->testProduit1->setStock(1); // Stock insuffisant pour la quantité demandée (2)
        $this->entityManager->flush();

        // Le checkout doit échouer avec une exception
        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage('Stock insuffisant');

        $this->checkoutService->processCheckout($this->testClient);
    }

    public function testCheckoutWithUnavailableProduct(): void
    {
        // Marquer un produit comme indisponible
        $this->testProduit1->setIsAvailable(false);
        $this->entityManager->flush();

        // Le checkout doit échouer avec une exception
        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage('n\'est plus disponible');

        $this->checkoutService->processCheckout($this->testClient);
    }

    public function testCheckoutWithEmptyPanier(): void
    {
        // Vider le panier
        $panier = $this->testClient->getPanier();
        $panierItems = $this->entityManager->getRepository(\App\Entity\PanierItem::class)
            ->findBy(['panier' => $panier]);
        
        foreach ($panierItems as $item) {
            $this->entityManager->remove($item);
        }
        $this->entityManager->flush();

        // Le checkout doit échouer avec une exception
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le panier est vide');

        $this->checkoutService->processCheckout($this->testClient);
    }

    public function testCheckoutWithMultipleEnseignes(): void
    {
        // Créer une deuxième enseigne avec un produit
        $enseigne2 = new Enseigne();
        $enseigne2->setTradeName('Deuxième Enseigne');
        $enseigne2->setAddress('Adresse 2');
        $enseigne2->setIsOpen(true);
        $enseigne2->setAvgPreparationsMinutes(25);
        $this->entityManager->persist($enseigne2);

        $produit3 = new Produit();
        $produit3->setName('Produit Enseigne 2');
        $produit3->setPrice('2000.00');
        $produit3->setStock(3);
        $produit3->setIsAvailable(true);
        $produit3->setEnseigne($enseigne2);
        $this->entityManager->persist($produit3);

        // Ajouter le produit à la deuxième enseigne au panier
        $panier = $this->testClient->getPanier();
        $item3 = new PanierItem();
        $item3->setPanier($panier);
        $item3->setProduit($produit3);
        $item3->setQuantity(1);
        $item3->setUnitPrice($produit3->getPrice());
        $this->entityManager->persist($item3);
        $this->entityManager->flush();

        // Exécuter le checkout
        $result = $this->checkoutService->processCheckout($this->testClient);

        // Vérifier qu'il y a maintenant 2 sous-commandes (une par enseigne)
        $this->assertCount(2, $result['sousCommandes']);

        // Vérifier les totaux
        $this->assertEquals('5500.00', $result['totaux']['produits']); // 3500 + 2000
        $this->assertEquals('5500.00', $result['totaux']['total']);

        // Nettoyer
        $this->entityManager->remove($item3);
        $this->entityManager->remove($produit3);
        $this->entityManager->remove($enseigne2);
        $this->entityManager->flush();
    }

    private function createTestData(): void
    {
        // Créer un utilisateur client
        $this->testUser = new User();
        $this->testUser->setEmail('testclient@example.com');
        $this->testUser->setRoles(['ROLE_CLIENT']);
        $this->testUser->setPassword('hashed_password');
        $this->entityManager->persist($this->testUser);

        // Créer un client
        $this->testClient = new Client();
        $this->testClient->setUser($this->testUser);
        $this->testClient->setFullName('Client Test');
        $this->testClient->setLoyaltyPoints(100);
        $this->entityManager->persist($this->testClient);

        // Créer une enseigne
        $this->testEnseigne = new Enseigne();
        $this->testEnseigne->setTradeName('Test Store');
        $this->testEnseigne->setAddress('Test Address');
        $this->testEnseigne->setIsOpen(true);
        $this->testEnseigne->setAvgPreparationsMinutes(30);
        $this->entityManager->persist($this->testEnseigne);

        // Créer des produits
        $this->testProduit1 = new Produit();
        $this->testProduit1->setName('Produit Test 1');
        $this->testProduit1->setPrice('1000.00');
        $this->testProduit1->setStock(10);
        $this->testProduit1->setIsAvailable(true);
        $this->testProduit1->setEnseigne($this->testEnseigne);
        $this->entityManager->persist($this->testProduit1);

        $this->testProduit2 = new Produit();
        $this->testProduit2->setName('Produit Test 2');
        $this->testProduit2->setPrice('1500.00');
        $this->testProduit2->setStock(5);
        $this->testProduit2->setIsAvailable(true);
        $this->testProduit2->setEnseigne($this->testEnseigne);
        $this->entityManager->persist($this->testProduit2);

        // Créer un panier avec des items
        $panier = new Panier();
        $panier->setClient($this->testClient);
        $panier->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($panier);

        $item1 = new PanierItem();
        $item1->setPanier($panier);
        $item1->setProduit($this->testProduit1);
        $item1->setQuantity(2);
        $item1->setUnitPrice($this->testProduit1->getPrice());
        $this->entityManager->persist($item1);

        $item2 = new PanierItem();
        $item2->setPanier($panier);
        $item2->setProduit($this->testProduit2);
        $item2->setQuantity(1);
        $item2->setUnitPrice($this->testProduit2->getPrice());
        $this->entityManager->persist($item2);

        $this->entityManager->flush();
    }
}
