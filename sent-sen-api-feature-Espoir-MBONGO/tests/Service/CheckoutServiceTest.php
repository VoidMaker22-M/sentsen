<?php

namespace App\Tests\Service;

use App\Entity\Client;
use App\Entity\Enseigne;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\Produit;
use App\Entity\User;
use App\Service\CheckoutService;
use App\Service\NotificationService;
use App\Service\AuditService;
use App\Repository\PanierItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CheckoutServiceTest extends TestCase
{
    private CheckoutService $checkoutService;
    private EntityManagerInterface $entityManager;
    private PanierItemRepository $panierItemRepository;
    private NotificationService $notificationService;
    private AuditService $auditService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->panierItemRepository = $this->createMock(PanierItemRepository::class);
        $this->notificationService = $this->createMock(NotificationService::class);
        $this->auditService = $this->createMock(AuditService::class);

        $this->checkoutService = new CheckoutService(
            $this->entityManager,
            $this->panierItemRepository,
            $this->notificationService,
            $this->auditService
        );
    }

    public function testProcessCheckoutSuccess(): void
    {
        // Arrange
        $client = $this->createClient();
        $panier = $this->createPanier($client);
        $panierItems = $this->createPanierItems($panier);

        $this->panierItemRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['panier' => $panier])
            ->willReturn($panierItems);

        $this->entityManager
            ->expects($this->once())
            ->method('wrapInTransaction')
            ->willReturnCallback(function ($callback) {
                return $callback();
            });

        $this->entityManager
            ->expects($this->exactly(4)) // commande + 2 lignes + 1 sous-commande
            ->method('persist');

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->notificationService
            ->expects($this->exactly(2)) // client + enseigne
            ->method('notifyCommandeCreated');

        $this->auditService
            ->expects($this->once())
            ->method('logCommandeCreated');

        // Act
        $result = $this->checkoutService->processCheckout($client);

        // Assert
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
        $this->assertCount(1, $result['sousCommandes']);
    }

    public function testProcessCheckoutWithInsufficientStock(): void
    {
        // Arrange
        $client = $this->createClient();
        $panier = $this->createPanier($client);
        $panierItems = $this->createPanierItemsWithInsufficientStock($panier);

        $this->panierItemRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['panier' => $panier])
            ->willReturn($panierItems);

        $this->entityManager
            ->expects($this->once())
            ->method('wrapInTransaction')
            ->willReturnCallback(function ($callback) {
                return $callback();
            });

        // Act & Assert
        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage('Stock insuffisant');

        $this->checkoutService->processCheckout($client);
    }

    public function testProcessCheckoutWithEmptyPanier(): void
    {
        // Arrange
        $client = $this->createClient();
        $panier = $this->createPanier($client);

        $this->panierItemRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['panier' => $panier])
            ->willReturn([]);

        $this->entityManager
            ->expects($this->once())
            ->method('wrapInTransaction')
            ->willReturnCallback(function ($callback) {
                return $callback();
            });

        // Act & Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le panier est vide');

        $this->checkoutService->processCheckout($client);
    }

    private function createClient(): Client
    {
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setRoles(['ROLE_CLIENT']);

        $client = new Client();
        $client->setUser($user);
        $client->setFullName('Client Test');
        $client->setLoyaltyPoints(100);

        return $client;
    }

    private function createPanier(Client $client): Panier
    {
        $panier = new Panier();
        $panier->setClient($client);
        return $panier;
    }

    private function createPanierItems(Panier $panier): array
    {
        $enseigne = new Enseigne();
        $enseigne->setTradeName('Test Store');
        $enseigne->setAddress('Test Address');
        $enseigne->setIsOpen(true);
        $enseigne->setAvgPreparationsMinutes(30);

        $produit1 = new Produit();
        $produit1->setName('Produit Test 1');
        $produit1->setPrice('1000.00');
        $produit1->setStock(10);
        $produit1->setIsAvailable(true);
        $produit1->setEnseigne($enseigne);

        $produit2 = new Produit();
        $produit2->setName('Produit Test 2');
        $produit2->setPrice('1500.00');
        $produit2->setStock(5);
        $produit2->setIsAvailable(true);
        $produit2->setEnseigne($enseigne);

        $item1 = new PanierItem();
        $item1->setPanier($panier);
        $item1->setProduit($produit1);
        $item1->setQuantity(2);
        $item1->setUnitPrice('1000.00');

        $item2 = new PanierItem();
        $item2->setPanier($panier);
        $item2->setProduit($produit2);
        $item2->setQuantity(1);
        $item2->setUnitPrice('1500.00');

        return [$item1, $item2];
    }

    private function createPanierItemsWithInsufficientStock(Panier $panier): array
    {
        $enseigne = new Enseigne();
        $enseigne->setTradeName('Test Store');
        $enseigne->setAddress('Test Address');
        $enseigne->setIsOpen(true);
        $enseigne->setAvgPreparationsMinutes(30);

        $produit = new Produit();
        $produit->setName('Produit Test');
        $produit->setPrice('1000.00');
        $produit->setStock(1); // Stock insuffisant
        $produit->setIsAvailable(true);
        $produit->setEnseigne($enseigne);

        $item = new PanierItem();
        $item->setPanier($panier);
        $item->setProduit($produit);
        $item->setQuantity(5); // Demande plus que le stock disponible
        $item->setUnitPrice('1000.00');

        return [$item];
    }
}
