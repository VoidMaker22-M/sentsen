<?php

namespace App\Tests\Service;

use App\DTO\RegisterRequest;
use App\DTO\ProduitRequest;
use App\Service\ValidationService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Tests unitaires pour le service de validation
 * Vérifie que la validation des DTOs fonctionne correctement
 */
class ValidationServiceTest extends KernelTestCase
{
    private ValidationService $validationService;
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->validator = self::getContainer()->get(ValidatorInterface::class);
        $this->validationService = new ValidationService($this->validator);
    }

    /**
     * Test de validation d'un RegisterRequest valide
     */
    public function testValidRegisterRequest(): void
    {
        $registerRequest = new RegisterRequest();
        $registerRequest->email = 'test@example.com';
        $registerRequest->password = 'Password123';
        $registerRequest->fullName = 'John Doe';
        $registerRequest->telephone = '+221701234567';

        $this->assertTrue($this->validationService->isValid($registerRequest));
        $this->assertEmpty($this->validationService->getErrorsAsArray($registerRequest));
        $this->assertNull($this->validationService->getFirstError($registerRequest));
    }

    /**
     * Test de validation d'un RegisterRequest invalide
     */
    public function testInvalidRegisterRequest(): void
    {
        $registerRequest = new RegisterRequest();
        $registerRequest->email = 'invalid-email';
        $registerRequest->password = '123'; // Trop court
        $registerRequest->fullName = ''; // Vide
        $registerRequest->telephone = 'invalid-phone';

        $this->assertFalse($this->validationService->isValid($registerRequest));
        
        $errors = $this->validationService->getErrorsAsArray($registerRequest);
        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
        $this->assertArrayHasKey('fullName', $errors);
        $this->assertArrayHasKey('telephone', $errors);
        
        $this->assertNotNull($this->validationService->getFirstError($registerRequest));
    }

    /**
     * Test de validation d'un ProduitRequest valide
     */
    public function testValidProduitRequest(): void
    {
        $produitRequest = new ProduitRequest();
        $produitRequest->name = 'Produit Test';
        $produitRequest->description = 'Description du produit';
        $produitRequest->price = '1500.00';
        $produitRequest->imageUrl = 'https://example.com/image.jpg';
        $produitRequest->stock = 50;
        $produitRequest->isAvailable = true;

        $this->assertTrue($this->validationService->isValid($produitRequest));
    }

    /**
     * Test de validation d'un ProduitRequest invalide
     */
    public function testInvalidProduitRequest(): void
    {
        $produitRequest = new ProduitRequest();
        $produitRequest->name = ''; // Vide
        $produitRequest->price = '-100'; // Négatif
        $produitRequest->stock = -5; // Négatif
        $produitRequest->imageUrl = 'invalid-url'; // URL invalide

        $this->assertFalse($this->validationService->isValid($produitRequest));
        
        $errors = $this->validationService->getErrorsAsArray($produitRequest);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('price', $errors);
        $this->assertArrayHasKey('stock', $errors);
        $this->assertArrayHasKey('imageUrl', $errors);
    }

    /**
     * Test de la méthode validateOrThrow avec des données valides
     */
    public function testValidateOrThrowWithValidData(): void
    {
        $registerRequest = new RegisterRequest();
        $registerRequest->email = 'test@example.com';
        $registerRequest->password = 'Password123';
        $registerRequest->fullName = 'John Doe';
        $registerRequest->telephone = '+221701234567';

        // Ne doit pas lever d'exception
        $this->validationService->validateOrThrow($registerRequest);
        $this->assertTrue(true); // Si on arrive ici, pas d'exception levée
    }

    /**
     * Test de la méthode validateOrThrow avec des données invalides
     */
    public function testValidateOrThrowWithInvalidData(): void
    {
        $registerRequest = new RegisterRequest();
        $registerRequest->email = 'invalid-email';
        $registerRequest->password = '123';
        $registerRequest->fullName = '';
        $registerRequest->telephone = 'invalid-phone';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Données invalides:');
        
        $this->validationService->validateOrThrow($registerRequest);
    }
}
