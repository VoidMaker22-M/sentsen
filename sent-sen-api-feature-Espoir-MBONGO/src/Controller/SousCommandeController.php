<?php

namespace App\Controller;

use App\Entity\Enseigne;
use App\Entity\SousCommande;
use App\Entity\User;
use App\Repository\SousCommandeRepository;
use App\Service\ApiResponseService;
use App\Service\DriverVerificationService;
use App\Service\NotificationService;
use App\Service\SousCommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[Route('/api')]
#[IsGranted('ROLE_ENSEIGNE')]
class SousCommandeController extends AbstractController
{
    public function __construct(
        private SousCommandeRepository $sousCommandeRepository,
        private ApiResponseService $apiResponse,
        private SousCommandeService $sousCommandeService,
        private DriverVerificationService $driverVerificationService,
        private NotificationService $notificationService,
        private LoggerInterface $logger
    ) {}

    // GET /api/sous-commandes
    #[Route('/sous-commandes', name: 'api_sous_commandes_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $statut = $request->query->get('statut');

        $qb = $this->sousCommandeRepository->createQueryBuilder('sc')
            ->leftJoin('sc.commande', 'c')
            ->leftJoin('c.client', 'cl')
            ->leftJoin('cl.user', 'u')
            ->leftJoin('sc.enseigne', 'e')
            ->leftJoin('sc.lignes', 'l')
            ->leftJoin('l.produit', 'p')
            ->where('sc.enseigne = :enseigne')
            ->setParameter('enseigne', $enseigne)
            ->orderBy('sc.updatedAt', 'DESC');

        if ($statut) {
            $qb->andWhere('sc.statut = :statut')
               ->setParameter('statut', $statut);
        }

        $sousCommandes = $qb->getQuery()->getResult();

        $items = array_map(function (SousCommande $sc) {
            $commande = $sc->getCommande();
            $client = $commande->getClient();

            $subtotal = 0.0;
            $lignesData = [];
            foreach ($sc->getLignes() as $ligne) {
                $subtotal += (float)$ligne->getTotalLigne();
                $lignesData[] = [
                    'id' => $ligne->getId(),
                    'quantity' => $ligne->getQuantity(),
                    'unitPrice' => (float)$ligne->getUnitPrice(),
                    'subtotal' => (float)$ligne->getTotalLigne(),
                    'produit' => [
                        'id' => $ligne->getProduit()->getId(),
                        'name' => $ligne->getProduit()->getName(),
                        'imageUrl' => $ligne->getProduit()->getImageUrl(),
                    ],
                ];
            }
            
            return [
                'id' => $sc->getId(),
                'statut' => $sc->getStatut(),
                'prepEtaMinutes' => $sc->getPrepEtaMinutes(),
                'updatedAt' => $sc->getUpdatedAt()->format(DATE_ATOM),
                'subtotal' => $subtotal, 
                'commande' => [
                    'id' => $commande->getId(),
                    'statut' => $commande->getStatut(),
                    'total' => (float)$commande->getTotal(),
                    'createdAt' => $commande->getCreatedAt()->format(DATE_ATOM),
                ],
                'client' => [
                    'id' => $client->getId(),
                    'fullName' => $client->getFullName(),
                    'email' => $client->getUser()->getEmail(),
                ],
                'enseigne' => [ 
                    'id' => $sc->getEnseigne()->getId(),
                    'tradeName' => $sc->getEnseigne()->getTradeName(),
                    'address' => $sc->getEnseigne()->getAddress(),
                    'isOpen' => $sc->getEnseigne()->isOpen(),
                ],
                'lignes' => $lignesData, 
            ];
        }, $sousCommandes);

        return $this->apiResponse->success(['items' => $items]);
    }

    // POST /api/sous-commandes/{id}/accepter
    #[Route('/sous-commandes/{id<\d+>}/accepter', name: 'api_sous_commandes_accept', methods: ['POST'])]
    public function accept(int $id): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $enseigneUser = $enseigne->getUser();
        $sousCommande = $this->getSousCommandeOrFail($id, $enseigne);

        try {
            $sousCommande = $this->sousCommandeService->accepter($sousCommande, $enseigneUser);
            return $this->apiResponse->success($this->formatSousCommande($sousCommande));
        } catch (\InvalidArgumentException $e) {
            return $this->apiResponse->error($e->getMessage(), 400);
        }
    }

    // POST /api/sous-commandes/{id}/preparer    
    #[Route('/sous-commandes/{id<\d+>}/preparer', name: 'api_sous_commandes_prepare', methods: ['POST'])]
    public function prepare(int $id, Request $request): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $enseigneUser = $enseigne->getUser();
        $sousCommande = $this->getSousCommandeOrFail($id, $enseigne);

        $data = $request->toArray();
        $prepEtaMinutes = (int)($data['prepEtaMinutes'] ?? 0);

        try {
            $sousCommande = $this->sousCommandeService->preparer($sousCommande, $prepEtaMinutes, $enseigneUser);
            return $this->apiResponse->success($this->formatSousCommande($sousCommande));
        } catch (\InvalidArgumentException $e) {
            return $this->apiResponse->error($e->getMessage(), 422);
        }
    }

    // POST /api/sous-commandes/{id}/verify-driver
    #[Route('/sous-commandes/{id<\d+>}/pretes', name: 'api_sous_commandes_ready', methods: ['POST'])]
    public function ready(int $id): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $enseigneUser = $enseigne->getUser();
        $sousCommande = $this->getSousCommandeOrFail($id, $enseigne);

        try {
            $sousCommande = $this->sousCommandeService->marquerPrete($sousCommande, $enseigneUser);
            return $this->apiResponse->success($this->formatSousCommande($sousCommande));
        } catch (\InvalidArgumentException $e) {
            return $this->apiResponse->error($e->getMessage(), 400);
        }
    }

    // POST /api/sous-commandes/{id}/verify-driver
    #[Route('/sous-commandes/{id<\d+>}/verify-driver', name: 'api_sous_commandes_verify_driver', methods: ['POST'])]
    public function verifyDriver(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $enseigne = $this->requireEnseigne();
        $merchantUser = $enseigne->getUser();
        
        // Vider TOUT le cache Doctrine
        $em->clear();
        
        // Recharger ET merger les entités
        $enseigne = $this->requireEnseigne();
        $merchantUser = $enseigne->getUser();
        $merchantUser = $em->find(User::class, $merchantUser->getId());
        
        // Recharger la sous-commande avec les données fraîches
        $sousCommande = $this->getSousCommandeOrFail($id, $enseigne);

        $this->logger->info('[CONTROLLER] Verify driver request', [
            'sous_commande_id' => $sousCommande->getId(),
            'current_statut' => $sousCommande->getStatut(),
            'is_recuperee' => $sousCommande->isRecuperee(),
            'enseigne_id' => $enseigne->getId(),
            'merchant_user_id' => $merchantUser->getId(),
        ]);

        // Vérifier si déjà récupérée AVANT d'appeler le service
        
        if ($sousCommande->isRecuperee()) {
            $this->logger->warning('[CONTROLLER] Sous-commande already recovered', [
                'sous_commande_id' => $sousCommande->getId(),
                'recuperee_at' => $sousCommande->getRecupereeAt()?->format('Y-m-d H:i:s'),
            ]);

            return $this->apiResponse->error(
                'Cette commande a déjà été récupérée par le livreur.',
                409
            );
        }

        // Vérifier que le marchand peut effectuer cette remise
        if (!$this->driverVerificationService->canMerchantHandover($sousCommande, $merchantUser)) {
            $this->logger->warning('[CONTROLLER] Merchant not authorized', [
                'sous_commande_id' => $sousCommande->getId(),
                'merchant_enseigne_id' => $enseigne->getId(),
                'sous_commande_enseigne_id' => $sousCommande->getEnseigne()->getId(),
            ]);

            return $this->apiResponse->error('Vous n\'êtes pas autorisé à remettre cette commande', 403);
        }

        // Récupérer les codes depuis le body
        $data = $request->toArray();
        $qrCode = $data['qrCode'] ?? null;
        $pinCode = $data['pinCode'] ?? null;

        $this->logger->info('[CONTROLLER] Verification codes received', [
            'has_qr_code' => !empty($qrCode),
            'has_pin_code' => !empty($pinCode),
            'qr_code_length' => $qrCode ? strlen($qrCode) : 0,
        ]);

        // Appeler le service de vérification
        $result = $this->driverVerificationService->verifyAndHandover(
            $sousCommande,
            $qrCode,
            $pinCode,
            $merchantUser
        );

        // Retourner le résultat
        if ($result['success']) {
            $this->logger->info('[CONTROLLER] ✅ Verification successful', [
                'sous_commande_id' => $sousCommande->getId(),
                'method' => $result['method'] ?? 'unknown',
            ]);

            return $this->apiResponse->success($result);
        }

        // En cas d'erreur, logger et retourner
        $this->logger->warning('[CONTROLLER] ❌ Verification failed', [
            'sous_commande_id' => $sousCommande->getId(),
            'error_code' => $result['error_code'] ?? 'unknown',
            'error_message' => $result['message'] ?? 'unknown',
            'current_status' => $result['current_status'] ?? $sousCommande->getStatut(),
        ]);

        // En cas d'erreur, retourner le code approprié
        $statusCode = match($result['error_code'] ?? '') {
            'NO_CODE_PROVIDED', 'INVALID_CODE' => 400,
            'INVALID_STATUS', 'NO_DELIVERY', 'NO_DRIVER', 'NO_CODES_GENERATED' => 422,
            'CODES_EXPIRED', 'TOO_MANY_ATTEMPTS', 'ALREADY_VERIFIED' => 409,
            default => 500,
        };

        return $this->apiResponse->error($result['message'], $statusCode);
    }


    // ⚠️ DÉPRÉCIÉ : Ancien endpoint sans vérification
    #[Route('/sous-commandes/{id<\d+>}/remise-livreur', name: 'api_sous_commandes_handover', methods: ['POST'])]
    public function handover(int $id, EntityManagerInterface $em): JsonResponse
    {
        return $this->apiResponse->error(
            'Endpoint déprécié. Utilisez POST /api/sous-commandes/{id}/verify-driver avec QR code ou PIN.',
            410
        );
    }

    // ------------- helpers -------------

    private function requireEnseigne(): Enseigne
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentification requise');
        }

        $enseigne = $user->getEnseigne();
        if (!$enseigne) {
            throw $this->createAccessDeniedException('Profil enseigne requis');
        }

        return $enseigne;
    }

    private function getSousCommandeOrFail(int $id, Enseigne $enseigne): SousCommande
    {
        $sousCommande = $this->sousCommandeRepository->find($id);
        
        if (!$sousCommande) {
            throw $this->createNotFoundException('Sous-commande introuvable');
        }

        if ($sousCommande->getEnseigne()->getId() !== $enseigne->getId()) {
            throw $this->createAccessDeniedException('Accès refusé à cette sous-commande');
        }

        return $sousCommande;
    }

    private function formatSousCommande(SousCommande $sc): array
    {
        $subtotal = 0.0;
        $lignesData = [];
        foreach ($sc->getLignes() as $ligne) {
            $subtotal += (float)$ligne->getTotalLigne();
            $lignesData[] = [
                'id' => $ligne->getId(),
                'quantity' => $ligne->getQuantity(),
                'unitPrice' => (float)$ligne->getUnitPrice(),
                'subtotal' => (float)$ligne->getTotalLigne(),
                'produit' => [
                    'id' => $ligne->getProduit()->getId(),
                    'name' => $ligne->getProduit()->getName(),
                    'imageUrl' => $ligne->getProduit()->getImageUrl(),
                ],
            ];
        }
        
        return [
            'id' => $sc->getId(),
            'statut' => $sc->getStatut(),
            'prepEtaMinutes' => $sc->getPrepEtaMinutes(),
            'updatedAt' => $sc->getUpdatedAt()->format(DATE_ATOM),
            'subtotal' => $subtotal,
            'enseigne' => [
                'id' => $sc->getEnseigne()->getId(),
                'tradeName' => $sc->getEnseigne()->getTradeName(),
                'address' => $sc->getEnseigne()->getAddress(),
                'isOpen' => $sc->getEnseigne()->isOpen(),
                'latitude' => $sc->getEnseigne()->getLatitude(),  
                'longitude' => $sc->getEnseigne()->getLongitude(),
            ],
            'lignes' => $lignesData,
        ];
    }
}