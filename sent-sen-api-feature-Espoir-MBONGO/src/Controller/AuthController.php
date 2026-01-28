<?php

namespace App\Controller;

use App\DTO\RegisterRequest;
use App\Entity\Category;
use App\Entity\Client;
use App\Entity\Enseigne;
use App\Entity\User;
use App\Service\ValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Generator\RefreshTokenGeneratorInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class AuthController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private ValidationService $validationService,
        private JWTTokenManagerInterface $jwtManager,
        private RefreshTokenManagerInterface $refreshTokenManager,
        private RefreshTokenGeneratorInterface $refreshTokenGenerator,
    ) {}

    // Génère un access token + refresh token pour un utilisateur
    private function generateTokens(User $user): array
    {
        // Générer le JWT access token
        $accessToken = $this->jwtManager->create($user);

        // Générer le refresh token (30 jours = 2592000 secondes)
        $refreshToken = $this->refreshTokenGenerator->createForUserWithTtl(
            $user,
            2592000
        );
        
        $this->refreshTokenManager->save($refreshToken);

        return [
            'token' => $accessToken,
            'refresh_token' => $refreshToken->getRefreshToken(),
        ];
    }

    // POST /api/auth/register 
    #[OA\Post(
        path: '/api/auth/register',
        summary: 'Inscription d\'un nouvel utilisateur client',
        description: 'Crée un nouveau compte utilisateur avec un profil client',
        tags: ['Authentification']
    )]
    #[Route('/auth/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(Request $req): JsonResponse
    {
        // Récupération et validation des données d'entrée
        $data = $req->toArray();
        
        // Création du DTO de validation
        $registerRequest = new RegisterRequest();
        $registerRequest->email = (string)($data['email'] ?? '');
        $registerRequest->password = (string)($data['password'] ?? '');
        $registerRequest->fullName = (string)($data['fullName'] ?? '');
        $registerRequest->telephone = (string)($data['telephone'] ?? '');

        // Validation des données
        if (!$this->validationService->isValid($registerRequest)) {
            return $this->json([
                'error' => 'Données invalides',
                'details' => $this->validationService->getErrorsAsArray($registerRequest)
            ], 422);
        }

        // Vérification que l'email n'existe pas déjà
        $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $registerRequest->email]);
        if ($existingUser) {
            return $this->json(['error' => 'Cet email est déjà utilisé'], 409);
        }

        // Création de l'utilisateur
        $user = new User();
        $user->setEmail($registerRequest->email);
        $user->setTelephone($registerRequest->telephone);
        $user->setRoles(['ROLE_CLIENT']);
        $user->setPassword($this->hasher->hashPassword($user, $registerRequest->password));
        $user->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($user);

        // Création du profil client
        $client = new Client();
        $client->setUser($user);
        $client->setFullName($registerRequest->fullName);
        $client->setLoyaltyPoints(0);
        $this->em->persist($client);

        $this->em->flush();

        // Génération des tokens
        $tokens = $this->generateTokens($user);

        return $this->json([
            'token' => $tokens['token'],
            'refresh_token' => $tokens['refresh_token'],
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'fullName' => $client->getFullName(),
            'telephone' => $user->getTelephone()
        ], 201);
    }

    // POST /api/auth/register/merchant
    #[OA\Post(
        path: '/api/auth/register/merchant',
        summary: 'Inscription d\'un nouveau marchand',
        description: 'Crée un compte marchand avec une enseigne. La catégorie est obligatoire.',
        tags: ['Authentification']
    )]
    #[Route('/auth/register/merchant', name: 'api_auth_register_merchant', methods: ['POST'])]
    public function registerMerchant(Request $req): JsonResponse
    {
        $data = $req->toArray();
    
        // Validation des données de base
        $registerRequest = new RegisterRequest();
        $registerRequest->email = (string)($data['email'] ?? '');
        $registerRequest->password = (string)($data['password'] ?? '');
        $registerRequest->fullName = (string)($data['fullName'] ?? '');
        $registerRequest->telephone = (string)($data['telephone'] ?? '');

        if (!$this->validationService->isValid($registerRequest)) {
            return $this->json([
                'error' => 'Données invalides',
                'details' => $this->validationService->getErrorsAsArray($registerRequest)
            ], 422);
        }

        // Validation des champs enseigne
        $tradeName = (string)($data['tradeName'] ?? '');
        $address = (string)($data['address'] ?? '');
        $categoryId = $data['categoryId'] ?? null;

        if (empty($tradeName)) {
            return $this->json(['error' => 'Le nom de l\'enseigne est requis'], 422);
        }

        if (empty($address)) {
            return $this->json(['error' => 'L\'adresse est requise'], 422);
        }

        // La catégorie est OBLIGATOIRE
        if (!$categoryId) {
            return $this->json(['error' => 'La catégorie est obligatoire'], 422);
        }

        // Vérifier que la catégorie existe et est de type 'primary'
        $category = $this->em->getRepository(Category::class)->find((int)$categoryId);
        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        if (!$category->isPrimary()) {
            return $this->json([
                'error' => 'Vous devez choisir une catégorie principale (Fast-food, Restaurant, Supermarché, etc.)'
            ], 422);
        }

        if (!$category->isGlobal()) {
            return $this->json([
                'error' => 'Vous ne pouvez pas choisir une catégorie personnalisée'
            ], 422);
        }

        // Vérifier que l'email n'existe pas déjà
        $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $registerRequest->email]);
        if ($existingUser) {
            return $this->json(['error' => 'Cet email est déjà utilisé'], 409);
        }

        // Créer l'utilisateur
        $user = new User();
        $user->setEmail($registerRequest->email);
        $user->setTelephone($registerRequest->telephone);
        $user->setRoles(['ROLE_ENSEIGNE']);
        $user->setPassword($this->hasher->hashPassword($user, $registerRequest->password));
        $user->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($user);

        // Créer l'enseigne avec catégorie OBLIGATOIRE
        $enseigne = new Enseigne();
        $enseigne->setUser($user);
        $enseigne->setTradeName($tradeName);
        $enseigne->setAddress($address);
        $enseigne->setCategory($category);
        $enseigne->setIsOpen(true);
        $enseigne->setAvgPreparationsMinutes($data['avgPreparationsMinutes'] ?? 30);
        
        // Coordonnées GPS optionnelles
        if (isset($data['latitude'])) {
            $enseigne->setLatitude((float)$data['latitude']);
        }
        if (isset($data['longitude'])) {
            $enseigne->setLongitude((float)$data['longitude']);
        }

        $this->em->persist($enseigne);
        $this->em->flush();

        // Génération des tokens
        $tokens = $this->generateTokens($user);

        return $this->json([
            'token' => $tokens['token'],
            'refresh_token' => $tokens['refresh_token'],
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'telephone' => $user->getTelephone(),
            'enseigne' => [
                'id' => $enseigne->getId(),
                'tradeName' => $enseigne->getTradeName(),
                'address' => $enseigne->getAddress(),
                'isOpen' => $enseigne->isOpen(),
                'category' => [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'type' => $category->getType(),
                ],
            ],
        ], 201);
    }
    
    //POST /api/auth/register/driver
    #[Route('/auth/register/driver', name: 'api_auth_register_driver', methods: ['POST'])]
    public function registerDriver(Request $req): JsonResponse
    {
        $data = $req->toArray();
    
        // Validation des données de base
        $registerRequest = new RegisterRequest();
        $registerRequest->email = (string)($data['email'] ?? '');
        $registerRequest->password = (string)($data['password'] ?? '');
        $registerRequest->fullName = (string)($data['fullName'] ?? '');
        $registerRequest->telephone = (string)($data['telephone'] ?? '');

        if (!$this->validationService->isValid($registerRequest)) {
            return $this->json([
                'error' => 'Données invalides',
                'details' => $this->validationService->getErrorsAsArray($registerRequest)
            ], 422);
        }

        // Validation des champs livreur
        $vehiculeType = (string)($data['vehiculeType'] ?? '');
        $licenseId = (string)($data['licenseId'] ?? null);

        if (empty($vehiculeType)) {
            return $this->json([
                'error' => 'Le type de véhicule est requis'
            ], 422);
        }

        // Vérifier que l'email n'existe pas déjà
        $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $registerRequest->email]);
        if ($existingUser) {
            return $this->json(['error' => 'Cet email est déjà utilisé'], 409);
        }

        // Créer l'utilisateur
        $user = new User();
        $user->setEmail($registerRequest->email);
        $user->setTelephone($registerRequest->telephone);
        $user->setRoles(['ROLE_LIVREUR']);
        $user->setPassword($this->hasher->hashPassword($user, $registerRequest->password));
        $user->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($user);

        // Créer le profil livreur
        $livreur = new \App\Entity\Livreur();
        $livreur->setUser($user);
        $livreur->setVehiculeType($vehiculeType);
        $livreur->setLicenseId($licenseId);
        $livreur->setIsAvailable(true);
        $this->em->persist($livreur);

        $this->em->flush();

        // Génération des tokens
        $tokens = $this->generateTokens($user);

        return $this->json([
            'token' => $tokens['token'],
            'refresh_token' => $tokens['refresh_token'],
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'fullName' => $registerRequest->fullName,
            'telephone' => $user->getTelephone(),
            'vehiculeType' => $livreur->getVehiculeType(),
            'licenseId' => $livreur->getLicenseId(),
        ], 201);
    }

    // GET /api/user/me
    #[OA\Get(
        path: '/api/users/me',
        summary: 'Profil utilisateur courant',
        description: 'Retourne les informations complètes de l\'utilisateur connecté',
        tags: ['Authentification'],
        security: [['bearerAuth' => []]]
    )]
    #[Route('/users/me', name: 'api_users_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        
        if (!$user instanceof User) {
            return $this->json(['error' => 'Auth requise'], 401);
        }

        // Charger le profil client/enseigne/livreur
        $clientRepo = $this->em->getRepository(Client::class);
        $enseigneRepo = $this->em->getRepository(Enseigne::class);
        $livreurRepo = $this->em->getRepository(\App\Entity\Livreur::class);

        $client = $clientRepo->findOneBy(['user' => $user]);
        $enseigne = $enseigneRepo->findOneBy(['user' => $user]);
        $livreur = $livreurRepo->findOneBy(['user' => $user]);

        // Construire la réponse complète
        $response = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'telephone' => $user->getTelephone(),
            'roles' => $user->getRoles(),
            'isActive' => true,
            'createdAt' => $user->getCreatedAt()?->format('c') ?? (new \DateTime())->format('c'),
            'fcmToken' => $user->getFcmToken(),
        ];

        // Ajouter le profil client si existe
        if ($client) {
            $response['client'] = [
                'id' => $client->getId(),
                'fullName' => $client->getFullName(),
                'loyaltyPoints' => $client->getLoyaltyPoints(),
                'email' => $user->getEmail(),
                'phone' => $user->getTelephone(),
            ];
        }

        // Ajouter le profil enseigne avec sa catégorie si existe
        if ($enseigne) {
            $category = $enseigne->getCategory();
            $response['enseigne'] = [
                'id' => $enseigne->getId(),
                'tradeName' => $enseigne->getTradeName(),
                'isOpen' => $enseigne->isOpen(),
                'avgPreparationsMinutes' => $enseigne->getAvgPreparationsMinutes(),
                'address' => $enseigne->getAddress(),
                'latitude' => $enseigne->getLatitude(),
                'longitude' => $enseigne->getLongitude(),
                'logoUrl' => $enseigne->getLogoUrl(),
                'coverImageUrl' => $enseigne->getCoverImageUrl(),
                'category' => $category ? [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'type' => $category->getType(),
                    'iconUrl' => $category->getIconUrl(),
                ] : null,
            ];
        }

        // Ajouter le profil livreur si existe
        if ($livreur) {
            $response['livreur'] = [
                'id' => $livreur->getId(),
                'vehiculeType' => $livreur->getVehiculeType(),
                'licenseId' => $livreur->getLicenseId(),
                'isAvailable' => $livreur->isAvailable(),
            ];
        }

        return $this->json($response);
    }
}