<?php

namespace App\Controller;

use App\Entity\Livraison;
use App\Entity\User;
use App\Repository\LivraisonRepository;
use App\Service\ApiResponseService;
use App\Service\NotificationService;
use App\Service\DriverVerificationService;
use App\Service\DistanceCalculatorService;
use App\Service\VehiculeCalculatorService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api')]
class LivraisonController extends AbstractController
{
    public function __construct(
        private ApiResponseService $apiResponse,
        private LivraisonRepository $livraisonRepository,
        private DriverVerificationService $driverVerificationService,
        private NotificationService $notificationService,
        private DistanceCalculatorService $distanceCalculator,
        private VehiculeCalculatorService $vehiculeCalculator,
        private LoggerInterface $logger
    ) {}

    private function requireLivreur(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Auth requise');
        }
        if (!$user->getLivreur()) {
            throw $this->createAccessDeniedException('Profil livreur requis');
        }
        return $user;
    }

    /************************************************************************************/
    // ====================     MISSIONS DISPONIBLES     ================================
    /***********************************************************************************/ 

    // GET /api/livraisons/available
    #[Route('/livraisons/available', name: 'api_livraisons_available', methods: ['GET'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function getAvailableDeliveries(Request $request): JsonResponse
    {
        $user = $this->requireLivreur();
        $livreur = $user->getLivreur();
        
        $lat = (float) $request->query->get('lat', 0);
        $lng = (float) $request->query->get('lng', 0);
        $radius = (int) $request->query->get('radius', 10000);

        if ($lat === 0.0 || $lng === 0.0) {
            return $this->apiResponse->error('Position requise', 422);
        }

        //Jointure sur Commande
        $qb = $this->livraisonRepository->createQueryBuilder('l')
            ->leftJoin('l.commande', 'c')
            ->where('l.statut = :status')
            ->andWhere('l.livreur IS NULL')
            ->andWhere('c.deliveryLat IS NOT NULL')
            ->andWhere('c.deliveryLng IS NOT NULL')
            ->setParameter('status', 'A_AFFECTER')
            ->setMaxResults(50);

        $livraisons = $qb->getQuery()->getResult();

        $nearbyDeliveries = [];
        foreach ($livraisons as $livraison) {
            // Vérification si le livreur peut prendre cette mission (véhicule)
            $canTake = $this->vehiculeCalculator->canDriverTakeMissionByHierarchy(
                $livreur->getVehiculeType(),
                $livraison->getVehiculeRequis()
            );

            if (!$canTake) {
                continue; // Passer cette mission si véhicule incompatible
            }

            // Calculer distance depuis position livreur vers premier point
            $distance = $this->distanceCalculator->calculateDistanceToFirstPickup(
                $lat,
                $lng,
                $livraison->getCommande()
            );

            if ($distance <= $radius / 1000) { // Convertir radius en km
                $data = $this->formatLivraison($livraison);
                $data['distance_to_first_pickup'] = round($distance, 2);
                $nearbyDeliveries[] = $data;
            }
        }

        usort($nearbyDeliveries, fn($a, $b) => 
            $a['distance_to_first_pickup'] <=> $b['distance_to_first_pickup']
        );

        return $this->apiResponse->success([
            'items' => $nearbyDeliveries,
            'count' => count($nearbyDeliveries),
        ]);
    }

    /**************************************************************************************/
    // ====================     ASSIGNATIONS DU LIVREUR    ================================
    /***********************************************************************************/ 
    
    // GET /api/livreur/all-missions
    #[Route('/livreur/all-missions', name: 'api_livreur_all_missions', methods: ['GET'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function getAllMissions(Request $request): JsonResponse
    {
        $user = $this->requireLivreur();
        $livreur = $user->getLivreur();
        
        $lat = (float) $request->query->get('lat', 0);
        $lng = (float) $request->query->get('lng', 0);
        $radius = (int) $request->query->get('radius', 10000);

        // 1. Missions assignées
        $assignedMissions = $this->livraisonRepository->findBy(
            ['livreur' => $livreur],
            ['createdAt' => 'DESC'],
            50
        );

        // 2. Missions disponibles (si position fournie)
        $availableMissions = [];
        if ($lat !== 0.0 && $lng !== 0.0) {
            $qb = $this->livraisonRepository->createQueryBuilder('l')
                ->leftJoin('l.commande', 'c')
                ->where('l.statut = :status')
                ->andWhere('l.livreur IS NULL')
                ->andWhere('c.deliveryLat IS NOT NULL')
                ->andWhere('c.deliveryLng IS NOT NULL')
                ->setParameter('status', 'A_AFFECTER')
                ->setMaxResults(50);

            $tempAvailable = $qb->getQuery()->getResult();

            foreach ($tempAvailable as $livraison) {
                // Vérifier véhicule
                $canTake = $this->vehiculeCalculator->canDriverTakeMissionByHierarchy(
                    $livreur->getVehiculeType(),
                    $livraison->getVehiculeRequis()
                );

                if (!$canTake) {
                    continue;
                }

                $distance = $this->distanceCalculator->calculateDistanceToFirstPickup(
                    $lat,
                    $lng,
                    $livraison->getCommande()
                );

                if ($distance <= $radius / 1000) {
                    $availableMissions[] = $livraison;
                }
            }
        }

        // 3. Combiner et formatter
        $allMissions = array_merge($availableMissions, $assignedMissions);
        $items = array_map(fn(Livraison $l) => $this->formatLivraison($l), $allMissions);

        return $this->apiResponse->success([
            'items' => $items,
            'count' => count($items),
            'available_count' => count($availableMissions),
            'assigned_count' => count($assignedMissions),
        ]);
    }

    // GET /api/livreur/assignations
    #[Route('/livreur/assignations', name: 'api_livreur_assignations', methods: ['GET'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function getAssignations(Request $request): JsonResponse
    {
        return $this->getAllMissions($request);
    }

    // GET /api/livraisons/{id}
    #[Route('/livraisons/{id<\d+>}', name: 'api_livraisons_show', methods: ['GET'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function show(int $id): JsonResponse
    {
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        $user = $this->requireLivreur();
        if ($livraison->getLivreur() && $livraison->getLivreur()->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        return $this->apiResponse->success($this->formatLivraison($livraison));
    }

    
    // POST /api/livraisons/{id}/accepter
    #[Route('/livraisons/{id<\d+>}/accepter', name: 'api_livraisons_accepter', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function accepter(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livreur = $user->getLivreur();
        
        $activeMission = $this->livraisonRepository->findOneBy([
            'livreur' => $livreur,
            'statut' => ['ASSIGNEE', 'RECUPEREE', 'EN_ROUTE_CLIENT', 'EN_ATTENTE_CLIENT']
        ]);
    
        if ($activeMission) {
            return $this->apiResponse->error(
                'Vous avez déjà une mission en cours (#' . $activeMission->getId() . ')',
                422
            );
        }

        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getStatut() !== 'A_AFFECTER') {
            return $this->apiResponse->error('Cette mission n\'est plus disponible', 422);
        }

        if ($livraison->getLivreur() !== null) {
            return $this->apiResponse->error('Mission déjà assignée', 422);
        }

        // Vérifier du type de véhicule du livreur
        $canTake = $this->vehiculeCalculator->canDriverTakeMissionByHierarchy(
            $livreur->getVehiculeType(),
            $livraison->getVehiculeRequis()
        );

        if (!$canTake) {
            return $this->apiResponse->error(
                'Cette mission nécessite un véhicule différent',
                422
            );
        }

        $livraison->setLivreur($livreur);
        $livraison->setStatut('ASSIGNEE');
        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        // Notifications basées sur commande
        $commande = $livraison->getCommande();
        $clientUser = $commande->getClient()->getUser();

        $this->notificationService->notifyDriverMissionAssigned($livreur, $livraison->getId());
        $this->notificationService->notifyClientDriverAssigned($clientUser, $commande->getId());

        // Notification à tous les marchands
        foreach ($commande->getSousCommandes() as $sc) {
            $enseigneUser = $sc->getEnseigne()->getUser();
            $this->notificationService->notifyMerchantDriverEnRoute($enseigneUser, $sc, $livreur);
        }

        return $this->apiResponse->success($this->formatLivraison($livraison));
    }
    
    // POST /api/livraisons/{id}/generate-pickup-codes
    #[Route('/livraisons/{id<\d+>}/generate-pickup-codes', name: 'api_livraisons_generate_codes', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function generatePickupCodes(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        // Autorisation de génération en statut ASSIGNEE, RECUPEREE ou EN_ROUTE_CLIENT
        if (!in_array($livraison->getStatut(), ['ASSIGNEE', 'RECUPEREE', 'EN_ROUTE_CLIENT'])) {
            return $this->apiResponse->error(
                'Impossible de générer les codes dans cet état',
                422
            );
        }

        // Compte les points RESTANTS (non récupérés)
        $commande = $livraison->getCommande();
        $remainingPoints = 0;
        $readyPoints = 0;
        
        foreach ($commande->getSousCommandes() as $sc) {
            // Compte tOUTES les sous-commandes 
            if (!$sc->isRecuperee()) {
                $remainingPoints++;
                if ($sc->getStatut() === 'PRETE') {
                    $readyPoints++;
                }
            }
        }

        // Vérifier qu'il reste au moins un point à récupérer
        if ($remainingPoints === 0) {
            return $this->apiResponse->error(
                'Toutes les sous-commandes ont déjà été récupérées',
                422
            );
        }

        $isRegeneration = ($livraison->getPickupQrCode() !== null);
        if ($isRegeneration) {
            $this->logger->info('[LIVRAISON] Régénération des codes de récupération', [
                'livraison_id' => $livraison->getId(),
                'remaining_points' => $remainingPoints,
                'ready_points' => $readyPoints,
                'old_codes_expired' => $livraison->arePickupCodesExpired(),
            ]);
        }

        // Génération/régénération des codes (écrase les anciens)
        $livraison->generatePickupCodes();
        $em->flush();

        $this->logger->info('[LIVRAISON] Codes générés avec succès', [
            'livraison_id' => $livraison->getId(),
            'qr_code' => $livraison->getPickupQrCode(),
            'pin_code' => $livraison->getPickupPinCode(),
            'expires_at' => $livraison->getPickupCodeExpiresAt()->format('Y-m-d H:i:s'),
            'is_regeneration' => $isRegeneration,
        ]);

        // Notifier tous les marchands concernés (seulement ceux qui sont PRÊTS et PAS ENCORE récupérés)
        foreach ($commande->getSousCommandes() as $sc) {
            if ($sc->getStatut() === 'PRETE' && !$sc->isRecuperee()) {
                $enseigneUser = $sc->getEnseigne()->getUser();
                $this->notificationService->notifyMerchantDriverArrivedForPickup($enseigneUser, $sc);
            }
        }

        return $this->apiResponse->success([
            'livraison_id' => $livraison->getId(),
            'qr_code' => $livraison->getPickupQrCode(),
            'pin_code' => $livraison->getPickupPinCode(),
            'expires_at' => $livraison->getPickupCodeExpiresAt()->format(DATE_ATOM),
            'message' => $isRegeneration 
                ? 'Nouveaux codes générés avec succès. Présentez-les aux marchands.' 
                : 'Codes générés avec succès. Présentez-les aux marchands.',
            'pickup_points' => $this->getPickupPoints($commande, $livraison),
            'remaining_points' => $remainingPoints,
            'ready_points' => $readyPoints,
        ]);
    }

    // POST /api/commandes/{id}/check-all-recovered
    #[Route('/commandes/{commandeId<\d+>}/check-all-recovered', name: 'api_check_all_recovered', methods: ['GET'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function checkAllRecovered(int $commandeId): JsonResponse
    {
        $result = $this->driverVerificationService->checkAllSubOrdersRecovered($commandeId);
        return $this->apiResponse->success($result);
    }

    // POST /api/commandes/{id}/start-delivery
    #[Route('/commandes/{commandeId<\d+>}/start-delivery', name: 'api_start_delivery', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function startDelivery(int $commandeId): JsonResponse
    {
        $user = $this->requireLivreur();
        $livreurId = $user->getLivreur()->getId();

        $check = $this->driverVerificationService->checkAllSubOrdersRecovered($commandeId);
        
        if (!$check['all_recovered']) {
            return $this->apiResponse->error(
                sprintf(
                    'Toutes les sous-commandes doivent être récupérées avant de démarrer (%d/%d)',
                    $check['recovered_count'],
                    $check['total_count']
                ),
                422
            );
        }

        $result = $this->driverVerificationService->startDeliveryToClient($commandeId, $livreurId);

        if ($result['success']) {
            return $this->apiResponse->success($result);
        }

        return $this->apiResponse->error($result['message'], 500);
    }

    // POST /api/livraisons/{id}/verify-client-code
    #[Route('/livraisons/{id<\d+>}/verify-client-code', name: 'api_verify_client_code', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function verifyClientCode(int $id, Request $request): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        if ($livraison->getStatut() !== 'EN_ATTENTE_CLIENT') {
            return $this->apiResponse->error(
                'La livraison doit être au statut EN_ATTENTE_CLIENT',
                422
            );
        }

        $data = $request->toArray();
        $qrCode = $data['qr_code'] ?? null;
        $pinCode = $data['pin_code'] ?? null;

        if (empty($qrCode) && empty($pinCode)) {
            return $this->apiResponse->error('Code QR ou PIN requis', 422);
        }

        $commande = $livraison->getCommande();

        $isValid = false;
        $method = '';

        if (!empty($qrCode) && hash_equals($commande->getQrCode(), $qrCode)) {
            $isValid = true;
            $method = 'qr_code';
        } elseif (!empty($pinCode) && hash_equals($commande->getPinCode(), $pinCode)) {
            $isValid = true;
            $method = 'pin_code';
        }

        if (!$isValid) {
            return $this->apiResponse->error('Code invalide', 422);
        }

        $paiement = $commande->getPaiement();
        $requiresPayment = false;
        $paymentMethod = 'UNKNOWN';

        if ($paiement) {
            $paymentMethod = $paiement->getMethode();
            $requiresPayment = ($paymentMethod === 'CASH' && $paiement->getStatut() !== 'SUCCES');
        }

        return $this->apiResponse->success([
            'verification_successful' => true,
            'method' => $method,
            'requires_payment' => $requiresPayment,
            'amount_to_collect' => $requiresPayment ? $commande->getTotal() : 0,
            'payment_method' => $paymentMethod,
            'commande' => [
                'id' => $commande->getId(),
                'total' => $commande->getTotal(),
                'paiement' => $this->formatPaiement($paiement),
            ],
            'livraison_id' => $livraison->getId(),
        ]);
    }

    // POST /api/livraisons/{id}/complete-with-payment
    #[Route('/livraisons/{id<\d+>}/complete-with-payment', name: 'api_complete_with_payment', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function completeWithPayment(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        if ($livraison->getStatut() !== 'EN_ATTENTE_CLIENT') {
            return $this->apiResponse->error(
                'La livraison doit être au statut EN_ATTENTE_CLIENT',
                422
            );
        }

        $data = $request->toArray();
        $paymentConfirmed = $data['payment_confirmed'] ?? false;
        $amountReceived = $data['amount_received'] ?? null;

        $commande = $livraison->getCommande();
        $paiement = $commande->getPaiement();

        if ($paiement && $paiement->getMethode() === 'CASH' && $paiement->getStatut() !== 'SUCCES') {
            if (!$paymentConfirmed) {
                return $this->apiResponse->error('Confirmation de paiement requise', 422);
            }

            if ($amountReceived !== null && $amountReceived < $commande->getTotal()) {
                return $this->apiResponse->error('Le montant reçu est inférieur au total', 422);
            }

            $paiement->setStatut('SUCCES');
            $paiement->setUpdatedAt(new \DateTimeImmutable());
        }

        $livraison->setStatut('LIVREE');
        $livraison->setDeliveredAt(new \DateTimeImmutable());
        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $commande->setStatut('LIVREE');
        
        // Marquer toutes les sous-commandes comme livrées
        foreach ($commande->getSousCommandes() as $sc) {
            $sc->setStatut('LIVREE');
        }

        $em->flush();

        // Notifications
        $clientUser = $commande->getClient()->getUser();
        $this->notificationService->notifyClientOrderDelivered($clientUser, $commande->getId());

        if ($paiement && $paiement->getMethode() === 'CASH' && $paymentConfirmed) {
            $this->notificationService->notifyClientPaymentReceived(
                $clientUser, 
                $commande->getId(), 
                $commande->getTotal()
            );
    
            $livreur = $livraison->getLivreur();
            $accountNumber = '77 123 45 67';
            $this->notificationService->notifyDriverCashPaymentToDeposit(
                $livreur,
                $commande->getId(),
                $commande->getTotal(),
                $accountNumber
            );
        }

        $this->notificationService->notifyDriverDeliveryConfirmed(
            $livraison->getLivreur(),
            $commande->getId()
        );

        foreach ($commande->getSousCommandes() as $sc) {
            $enseigneUser = $sc->getEnseigne()->getUser();
            $this->notificationService->notifyMerchantDeliveryCompleted(
                $enseigneUser,
                $sc,
                $commande->getTotal()
            );
        }

        return $this->apiResponse->success([
            'delivery_completed' => true,
            'payment_received' => $paymentConfirmed,
            'commande' => [
                'id' => $commande->getId(),
                'statut' => 'LIVREE',
                'paiement' => $this->formatPaiement($paiement),
            ],
            'livraison' => $this->formatLivraison($livraison),
        ]);
    }

    // POST /api/livraisons/{id}/position
    #[Route('/livraisons/{id<\d+>}/position', name: 'api_livraisons_position', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function updatePosition(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        $data = $request->toArray();
        $lat = (float)($data['latitude'] ?? 0);
        $lng = (float)($data['longitude'] ?? 0);

        if ($lat === 0.0 || $lng === 0.0) {
            return $this->apiResponse->error('Coordonnées invalides', 422);
        }

        $livraison->setLastLat($lat);
        $livraison->setLastLng($lng);
        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        return $this->apiResponse->success([
            'lastLat' => $livraison->getLastLat(),
            'lastLng' => $livraison->getLastLng(),
        ]);
    }

    // POST /api/livraisons/{id}/prelivraison
    #[Route('/livraisons/{id<\d+>}/prelivraison', name: 'api_livraisons_prelivraison', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function prelivraison(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        $livraison->setStatut('EN_ATTENTE_CLIENT');
        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $commande = $livraison->getCommande();
        $clientUser = $commande->getClient()->getUser();
        $this->notificationService->notifyClientDriverWaiting($clientUser, $commande->getId());

        return $this->apiResponse->success($this->formatLivraison($livraison));
    }

    // POST /api/livraisons/{id}/echec
    #[Route('/livraisons/{id<\d+>}/echec', name: 'api_livraisons_echec', methods: ['POST'])]
    #[IsGranted('ROLE_LIVREUR')]
    public function echec(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireLivreur();
        $livraison = $this->livraisonRepository->find($id);

        if (!$livraison) {
            return $this->apiResponse->notFound('Livraison');
        }

        if ($livraison->getLivreur()?->getId() !== $user->getLivreur()->getId()) {
            return $this->apiResponse->error('Accès non autorisé', 403);
        }

        $data = $request->toArray();
        $reason = $data['reason'] ?? 'Non spécifié';

        $livraison->setStatut('ECHEC');
        $livraison->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        return $this->apiResponse->success($this->formatLivraison($livraison));
    }

    /************************************************************************************/
    // ==============================     HELPERS     ==================================
    /***********************************************************************************/ 
    
    private function formatPaiement($paiement): ?array
    {
        if (!$paiement) {
            return null;
        }

        return [
            'commandeId' => $paiement->getCommande()->getId(),
            'methode' => $paiement->getMethode(),
            'statut' => $paiement->getStatut(),
            'reference' => $paiement->getReference(),
        ];
    }

    // Affichage de TOUTES les sous-commandes de la commande
    
    private function formatLivraison(Livraison $livraison): array
    {
        $commande = $livraison->getCommande();
        $client = $commande->getClient();

        $pickupPoints = [];
        foreach ($commande->getSousCommandes() as $sc) {
            $enseigne = $sc->getEnseigne();
            $pickupPoints[] = [
                'id' => $sc->getId(),
                'statut' => $sc->getStatut(),
                'ordre_collecte' => $sc->getOrdreCollecte(),
                'is_recuperee' => $sc->isRecuperee(),
                'recuperee_at' => $sc->getRecupereeAt()?->format(DATE_ATOM),
                'enseigne' => [
                    'id' => $enseigne->getId(),
                    'tradeName' => $enseigne->getTradeName(),
                    'address' => $enseigne->getAddress(),
                    'latitude' => $enseigne->getLatitude() !== null ? (float)$enseigne->getLatitude() : null,
                    'longitude' => $enseigne->getLongitude() !== null ? (float)$enseigne->getLongitude() : null,
                ],
            ];
        }

        // Trier par ordre_collecte
        usort($pickupPoints, fn($a, $b) => 
            ($a['ordre_collecte'] ?? PHP_INT_MAX) <=> ($b['ordre_collecte'] ?? PHP_INT_MAX)
        );

        // Calcul des compteurs sur TOUTES les sous-commandes
        $pickupPointsCount = count($pickupPoints);
        $readyPointsCount = count(array_filter($pickupPoints, fn($p) => 
            $p['statut'] === 'PRETE' && !$p['is_recuperee']
        ));
        $recoveredPointsCount = count(array_filter($pickupPoints, fn($p) => 
            $p['is_recuperee']
        ));

        return [
            'id' => $livraison->getId(),
            'statut' => $livraison->getStatut(),
            'livreurId' => $livraison->getLivreur()?->getId(),
            'vehicule_requis' => $livraison->getVehiculeRequis(),
            'distance_totale_km' => $livraison->getDistanceTotaleKm() !== null 
                ? (float)round($livraison->getDistanceTotaleKm(), 2) 
                : null,
            'pickupAt' => $livraison->getPickupAt()?->format(DATE_ATOM),
            'deliveredAt' => $livraison->getDeliveredAt()?->format(DATE_ATOM),
            'lastLat' => $livraison->getLastLat() !== null ? (float)$livraison->getLastLat() : null,
            'lastLng' => $livraison->getLastLng() !== null ? (float)$livraison->getLastLng() : null,
            'pickupQrCode' => $livraison->getPickupQrCode(),
            'pickupPinCode' => $livraison->getPickupPinCode(),
            'pickupCodeExpiresAt' => $livraison->getPickupCodeExpiresAt()?->format(DATE_ATOM),
            'pickup_points' => $pickupPoints,
            'pickup_points_count' => $pickupPointsCount,
            'ready_points_count' => $readyPointsCount,
            'recovered_points_count' => $recoveredPointsCount,
            
            'commande' => [
                'id' => $commande->getId(),
                'statut' => $commande->getStatut(),
                'total' => (float)$commande->getTotal(),
                'frais_livraison' => (float)$commande->getTotalLivraison(), // Gain du livreur
                'qrCode' => $commande->getQrCode(),
                'pinCode' => $commande->getPinCode(),
                'deliveryAddress' => $commande->getDeliveryAddress(),
                'deliveryLat' => $commande->getDeliveryLat() !== null ? (float)$commande->getDeliveryLat() : null,
                'deliveryLng' => $commande->getDeliveryLng() !== null ? (float)$commande->getDeliveryLng() : null,
                'paiement' => $this->formatPaiement($commande->getPaiement()),
            ],
            'client' => [
                'id' => $client->getId(),
                'fullName' => $client->getFullName(),
                'telephone' => $client->getUser()->getTelephone(),
            ]
        ];
    }

    // Points de collecte pour génération codes
    
    private function getPickupPoints($commande, $livraison): array
    {
        $points = [];
        foreach ($commande->getSousCommandes() as $sc) {
            $enseigne = $sc->getEnseigne();
            $points[] = [
                'sous_commande_id' => $sc->getId(),
                'statut' => $sc->getStatut(),
                'ordre_collecte' => $sc->getOrdreCollecte(),
                'is_recuperee' => $sc->isRecuperee(),
                'enseigne' => [
                    'id' => $enseigne->getId(),
                    'tradeName' => $enseigne->getTradeName(),
                    'address' => $enseigne->getAddress(),
                ],
            ];
        }

        usort($points, fn($a, $b) => 
            ($a['ordre_collecte'] ?? PHP_INT_MAX) <=> ($b['ordre_collecte'] ?? PHP_INT_MAX)
        );

        return $points;
    }
}