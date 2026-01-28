<?php

namespace App\Controller\Admin;

use App\DTO\AdminActionRequest;
use App\DTO\AdminReassignRequest;
use App\DTO\AdminRefundRequest;
use App\DTO\AdminToggleActiveRequest;
use App\Entity\User;
use App\Service\AdminActionService;
use App\Service\ValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminActionController extends AbstractController
{
    public function __construct(
        private AdminActionService $actionService,
        private ValidationService $validationService
    ) {}

    // ============ UTILISATEURS ============

    #[Route('/users/{id<\d+>}/suspend', name: 'api_admin_users_suspend', methods: ['PATCH'])]
    public function suspendUser(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');
        $dto->force = $data['force'] ?? null;

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $user = $this->actionService->suspendUser($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Utilisateur suspendu avec succès',
                'user' => ['id' => $user->getId(), 'isActive' => $user->isActive()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/users/{id<\d+>}/restore', name: 'api_admin_users_restore', methods: ['PATCH'])]
    public function restoreUser(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $user = $this->actionService->restoreUser($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Utilisateur restauré avec succès',
                'user' => ['id' => $user->getId(), 'isActive' => $user->isActive()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    // ============ ENSEIGNES ============

    #[Route('/enseignes/{id<\d+>}/toggle-active', name: 'api_admin_enseignes_toggle_active', methods: ['PATCH'])]
    public function toggleEnseigneActive(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminToggleActiveRequest();
        $dto->isActive = (bool)($data['isActive'] ?? false);
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $enseigne = $this->actionService->toggleEnseigneActive($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Enseigne mise à jour avec succès',
                'enseigne' => ['id' => $enseigne->getId(), 'isOpen' => $enseigne->isOpen()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    // ============ PRODUITS ============

    #[Route('/produits/{id<\d+>}/toggle-active', name: 'api_admin_produits_toggle_active', methods: ['PATCH'])]
    public function toggleProduitActive(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminToggleActiveRequest();
        $dto->isActive = (bool)($data['isActive'] ?? false);
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $produit = $this->actionService->toggleProduitActive($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Produit mis à jour avec succès',
                'produit' => ['id' => $produit->getId(), 'isAvailable' => $produit->isAvailable()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    // ============ COMMANDES ============

    #[Route('/commandes/{id<\d+>}/cancel', name: 'api_admin_commandes_cancel', methods: ['PATCH'])]
    public function cancelCommande(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');
        $dto->force = $data['force'] ?? false;

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $commande = $this->actionService->cancelCommande($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Commande annulée avec succès',
                'commande' => ['id' => $commande->getId(), 'statut' => $commande->getStatut()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    // ============ LIVRAISONS ============

    #[Route('/livraisons/{id<\d+>}/reassign', name: 'api_admin_livraisons_reassign', methods: ['PATCH'])]
    public function reassignLivraison(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminReassignRequest();
        $dto->livreurId = (int)($data['livreurId'] ?? 0);
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $livraison = $this->actionService->reassignLivraison($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Livraison réassignée avec succès',
                'livraison' => [
                    'id' => $livraison->getId(),
                    'livreurId' => $livraison->getLivreur()?->getId(),
                    'statut' => $livraison->getStatut(),
                ],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/livraisons/{id<\d+>}/mark-failed', name: 'api_admin_livraisons_mark_failed', methods: ['PATCH'])]
    public function markLivraisonFailed(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $livraison = $this->actionService->markLivraisonFailed($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Livraison marquée comme échouée',
                'livraison' => ['id' => $livraison->getId(), 'statut' => $livraison->getStatut()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/livraisons/{id<\d+>}/manual-validate', name: 'api_admin_livraisons_manual_validate', methods: ['PATCH'])]
    public function manualValidateLivraison(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $livraison = $this->actionService->manualValidateLivraison($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Livraison validée manuellement avec succès',
                'livraison' => ['id' => $livraison->getId(), 'statut' => $livraison->getStatut()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    // ============ PAIEMENTS ============

    #[Route('/paiements/{id<\d+>}/mark-disputed', name: 'api_admin_paiements_mark_disputed', methods: ['PATCH'])]
    public function markPaiementDisputed(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminActionRequest();
        $dto->motif = (string)($data['motif'] ?? '');

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $paiement = $this->actionService->markPaiementDisputed($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Paiement marqué comme disputé',
                'paiement' => ['id' => $paiement->getId(), 'payload' => $paiement->getPayload()],
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/paiements/{id<\d+>}/refund-request', name: 'api_admin_paiements_refund_request', methods: ['POST'])]
    public function requestRefund(int $id, Request $request): JsonResponse
    {
        $admin = $this->getUser();
        if (!$admin instanceof User) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $data = $request->toArray();
        $dto = new AdminRefundRequest();
        $dto->motif = (string)($data['motif'] ?? '');
        $dto->amount = isset($data['amount']) ? (float)$data['amount'] : null;

        if (!$this->validationService->isValid($dto)) {
            return $this->json([
                'error' => 'Validation échouée',
                'details' => $this->validationService->getErrorsAsArray($dto)
            ], 422);
        }

        try {
            $paiement = $this->actionService->requestRefund($admin, $id, $dto);
            return $this->json([
                'success' => true,
                'message' => 'Demande de remboursement enregistrée',
                'paiement' => ['id' => $paiement->getId(), 'payload' => $paiement->getPayload()],
                'note' => 'Le remboursement doit être traité manuellement via PayTech/API externe',
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }
}
