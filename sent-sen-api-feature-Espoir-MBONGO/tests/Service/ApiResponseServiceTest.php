<?php

namespace App\Tests\Service;

use App\Service\ApiResponseService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Tests unitaires pour le service de réponse API
 * Vérifie que les réponses JSON sont correctement formatées
 */
class ApiResponseServiceTest extends KernelTestCase
{
    private ApiResponseService $apiResponseService;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->apiResponseService = new ApiResponseService();
    }

    /**
     * Test de création d'une réponse de succès
     */
    public function testSuccessResponse(): void
    {
        $data = ['id' => 1, 'name' => 'Test'];
        $response = $this->apiResponseService->success($data, 200, 'Succès');

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(200, $content['status']);
        $this->assertEquals('Succès', $content['message']);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * Test de création d'une réponse de succès sans message
     */
    public function testSuccessResponseWithoutMessage(): void
    {
        $data = ['id' => 1, 'name' => 'Test'];
        $response = $this->apiResponseService->success($data);

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(200, $content['status']);
        $this->assertArrayNotHasKey('message', $content);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * Test de création d'une réponse d'erreur
     */
    public function testErrorResponse(): void
    {
        $response = $this->apiResponseService->error('Erreur test', 400, ['field' => 'value']);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(400, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Erreur test', $content['error']);
        $this->assertEquals(400, $content['status']);
        $this->assertEquals(['field' => 'value'], $content['details']);
    }

    /**
     * Test de création d'une réponse d'erreur de validation
     */
    public function testValidationErrorResponse(): void
    {
        $errors = ['email' => ['Email invalide'], 'password' => ['Mot de passe trop court']];
        $response = $this->apiResponseService->validationError($errors);

        $this->assertEquals(422, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Données invalides', $content['error']);
        $this->assertEquals(422, $content['status']);
        $this->assertEquals($errors, $content['details']);
    }

    /**
     * Test de création d'une réponse "non trouvé"
     */
    public function testNotFoundResponse(): void
    {
        $response = $this->apiResponseService->notFound('Utilisateur');

        $this->assertEquals(404, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Utilisateur introuvable', $content['error']);
        $this->assertEquals(404, $content['status']);
    }

    /**
     * Test de création d'une réponse "accès refusé"
     */
    public function testForbiddenResponse(): void
    {
        $response = $this->apiResponseService->forbidden('Accès refusé');

        $this->assertEquals(403, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Accès refusé', $content['error']);
        $this->assertEquals(403, $content['status']);
    }

    /**
     * Test de création d'une réponse "non autorisé"
     */
    public function testUnauthorizedResponse(): void
    {
        $response = $this->apiResponseService->unauthorized();

        $this->assertEquals(401, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Authentification requise', $content['error']);
        $this->assertEquals(401, $content['status']);
    }

    /**
     * Test de création d'une réponse de conflit
     */
    public function testConflictResponse(): void
    {
        $response = $this->apiResponseService->conflict('Email déjà utilisé');

        $this->assertEquals(409, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertEquals('Email déjà utilisé', $content['error']);
        $this->assertEquals(409, $content['status']);
    }

    /**
     * Test de création d'une réponse de création
     */
    public function testCreatedResponse(): void
    {
        $data = ['id' => 1, 'name' => 'Nouveau produit'];
        $response = $this->apiResponseService->created($data, 'Produit créé');

        $this->assertEquals(201, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(201, $content['status']);
        $this->assertEquals('Produit créé', $content['message']);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * Test de création d'une réponse de mise à jour
     */
    public function testUpdatedResponse(): void
    {
        $data = ['id' => 1, 'name' => 'Produit modifié'];
        $response = $this->apiResponseService->updated($data, 'Produit mis à jour');

        $this->assertEquals(200, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(200, $content['status']);
        $this->assertEquals('Produit mis à jour', $content['message']);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * Test de création d'une réponse de suppression
     */
    public function testDeletedResponse(): void
    {
        $response = $this->apiResponseService->deleted('Produit supprimé');

        $this->assertEquals(200, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(200, $content['status']);
        $this->assertEquals('Produit supprimé', $content['message']);
        $this->assertArrayNotHasKey('data', $content);
    }

    /**
     * Test de création d'une réponse paginée
     */
    public function testPaginatedResponse(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Item 1'],
            ['id' => 2, 'name' => 'Item 2']
        ];
        $response = $this->apiResponseService->paginated($items, 1, 10, 25);

        $this->assertEquals(200, $response->getStatusCode());

        $content = json_decode($response->getContent(), true);
        $this->assertTrue($content['success']);
        $this->assertEquals(200, $content['status']);
        $this->assertEquals($items, $content['data']['items']);
        
        $pagination = $content['data']['pagination'];
        $this->assertEquals(1, $pagination['page']);
        $this->assertEquals(10, $pagination['limit']);
        $this->assertEquals(25, $pagination['total']);
        $this->assertEquals(3, $pagination['totalPages']);
        $this->assertTrue($pagination['hasNext']);
        $this->assertFalse($pagination['hasPrevious']);
    }
}
