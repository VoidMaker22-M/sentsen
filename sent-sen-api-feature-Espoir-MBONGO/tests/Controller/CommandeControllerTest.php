<?php

namespace App\Tests\Controller;

use App\Entity\Client;
use App\Entity\User;
use App\Repository\CommandeRepository;
use App\Service\CheckoutService;
use App\Service\ApiResponseService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class CommandeControllerTest extends WebTestCase
{
    public function testCreateCommandeSuccess(): void
    {
        $client = static::createClient();

        // Mock des services
        $checkoutService = $this->createMock(CheckoutService::class);
        $apiResponse = $this->createMock(ApiResponseService::class);

        $checkoutService
            ->expects($this->once())
            ->method('processCheckout')
            ->willReturn([
                'id' => 1,
                'statut' => 'BROUILLON',
                'qrCode' => 'test_qr_code',
                'pinCode' => '123456',
                'totaux' => [
                    'produits' => '2500.00',
                    'livraison' => '500.00',
                    'total' => '3000.00'
                ],
                'sousCommandes' => []
            ]);

        $apiResponse
            ->expects($this->once())
            ->method('created')
            ->willReturn(new Response('{"success": true}', 201));

        // TODO: Injecter les mocks dans le container
        // Pour l'instant, on teste la structure de base

        $client->request('POST', '/api/commandes');

        // Vérifier que la route existe et retourne une réponse
        $this->assertResponseStatusCodeSame(401); // Non authentifié
    }

    public function testListCommandes(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/commandes');

        // Vérifier que la route existe
        $this->assertResponseStatusCodeSame(401); // Non authentifié
    }

    public function testShowCommande(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/commandes/1');

        // Vérifier que la route existe
        $this->assertResponseStatusCodeSame(401); // Non authentifié
    }

    public function testCancelCommande(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/commandes/1/annuler');

        // Vérifier que la route existe
        $this->assertResponseStatusCodeSame(401); // Non authentifié
    }
}
