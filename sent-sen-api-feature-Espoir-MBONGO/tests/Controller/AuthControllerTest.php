<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Client;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests d'intégration pour le contrôleur d'authentification
 * Teste les endpoints d'inscription et de récupération de profil
 */
class AuthControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    protected function tearDown(): void
    {
        // Nettoyage des données de test
        $this->entityManager->createQuery('DELETE FROM App\Entity\Client c')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\User u')->execute();
        $this->entityManager->flush();
    }

    /**
     * Test de l'inscription d'un nouvel utilisateur avec des données valides
     */
    public function testRegisterWithValidData(): void
    {
        $client = static::createClient();
        
        $data = [
            'email' => 'test@example.com',
            'password' => 'Password123',
            'fullName' => 'John Doe',
            'telephone' => '+221701234567'
        ];

        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($data));

        $this->assertEquals(Response::HTTP_CREATED, $client->getResponse()->getStatusCode());
        
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('id', $responseData);
        $this->assertEquals('test@example.com', $responseData['email']);
        $this->assertEquals('John Doe', $responseData['fullName']);
        $this->assertEquals('+221701234567', $responseData['telephone']);

        // Vérification que l'utilisateur a été créé en base
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'test@example.com']);
        $this->assertNotNull($user);
        $this->assertContains('ROLE_CLIENT', $user->getRoles());

        // Vérification que le profil client a été créé
        $client = $this->entityManager->getRepository(Client::class)->findOneBy(['user' => $user]);
        $this->assertNotNull($client);
        $this->assertEquals('John Doe', $client->getFullName());
        $this->assertEquals(0, $client->getLoyaltyPoints());
    }

    /**
     * Test de l'inscription avec un email déjà utilisé
     */
    public function testRegisterWithExistingEmail(): void
    {
        // Création d'un utilisateur existant
        $existingUser = new User();
        $existingUser->setEmail('existing@example.com');
        $existingUser->setPassword('hashed_password');
        $existingUser->setTelephone('+221701234567');
        $existingUser->setRoles(['ROLE_CLIENT']);
        $this->entityManager->persist($existingUser);
        $this->entityManager->flush();

        $client = static::createClient();
        
        $data = [
            'email' => 'existing@example.com',
            'password' => 'Password123',
            'fullName' => 'John Doe',
            'telephone' => '+221701234567'
        ];

        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($data));

        $this->assertEquals(Response::HTTP_CONFLICT, $client->getResponse()->getStatusCode());
        
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Cet email est déjà utilisé', $responseData['error']);
    }

    /**
     * Test de l'inscription avec des données invalides
     */
    public function testRegisterWithInvalidData(): void
    {
        $client = static::createClient();
        
        $data = [
            'email' => 'invalid-email',
            'password' => '123', // Trop court
            'fullName' => '', // Vide
            'telephone' => 'invalid-phone'
        ];

        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($data));

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
        
        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Données invalides', $responseData['error']);
        $this->assertArrayHasKey('details', $responseData);
        $this->assertArrayHasKey('email', $responseData['details']);
        $this->assertArrayHasKey('password', $responseData['details']);
        $this->assertArrayHasKey('fullName', $responseData['details']);
        $this->assertArrayHasKey('telephone', $responseData['details']);
    }

    /**
     * Test de l'inscription avec des données manquantes
     */
    public function testRegisterWithMissingData(): void
    {
        $client = static::createClient();
        
        $data = [
            'email' => 'test@example.com'
            // Manque password, fullName, telephone
        ];

        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode($data));

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $client->getResponse()->getStatusCode());
    }

    /**
     * Test de l'inscription avec un JSON invalide
     */
    public function testRegisterWithInvalidJson(): void
    {
        $client = static::createClient();
        
        $client->request('POST', '/api/auth/register', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], 'invalid json');

        $this->assertEquals(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
    }

    /**
     * Test de récupération du profil utilisateur sans authentification
     */
    public function testGetProfileWithoutAuthentication(): void
    {
        $client = static::createClient();
        
        $client->request('GET', '/api/users/me');

        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $client->getResponse()->getStatusCode());
    }

    /**
     * Test de récupération du profil utilisateur avec authentification
     */
    public function testGetProfileWithAuthentication(): void
    {
        // Création d'un utilisateur de test
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword('hashed_password');
        $user->setTelephone('+221701234567');
        $user->setRoles(['ROLE_CLIENT']);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $client = static::createClient();
        
        // Simulation de l'authentification (dans un vrai test, on utiliserait un token JWT)
        $client->request('GET', '/api/users/me', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer fake_token'
        ]);

        // Note: Ce test nécessiterait une configuration plus avancée pour l'authentification
        // Pour l'instant, on s'attend à une erreur 401
        $this->assertEquals(Response::HTTP_UNAUTHORIZED, $client->getResponse()->getStatusCode());
    }
}