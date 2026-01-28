<?php

namespace App\Service;

use App\DTO\AdminActionRequest;
use App\DTO\AdminReassignRequest;
use App\DTO\AdminToggleActiveRequest;
use App\DTO\AdminRefundRequest;
use App\Entity\Commande;
use App\Entity\Livraison;
use App\Entity\Paiement;
use App\Entity\Produit;
use App\Entity\Enseigne;
use App\Entity\User;
use App\Repository\CommandeRepository;
use App\Repository\LivraisonRepository;
use App\Repository\PaiementRepository;
use App\Repository\ProduitRepository;
use App\Repository\EnseigneRepository;
use App\Repository\UserRepository;
use App\Repository\LivreurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Service pour les actions admin critiques avec transactions
 */
class AdminActionService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AuditService $auditService,
        private CommandeRepository $commandeRepository,
        private LivraisonRepository $livraisonRepository,
        private PaiementRepository $paiementRepository,
        private ProduitRepository $produitRepository,
        private EnseigneRepository $enseigneRepository,
        private UserRepository $userRepository,
        private LivreurRepository $livreurRepository
    ) {}

    /**
     * Suspendre un utilisateur
     */
    public function suspendUser(User $admin, int $userId, AdminActionRequest $request): User
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $userId, $request) {
            $user = $this->userRepository->find($userId);
            if (!$user) {
                throw new NotFoundHttpException('Utilisateur introuvable');
            }

            $before = ['isActive' => $user->isActive()];
            $user->setIsActive(false);
            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_user_suspended', 'User', $userId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => ['isActive' => false],
                'target_email' => $user->getEmail(),
            ]);

            return $user;
        });
    }

    /**
     * Restaurer un utilisateur
     */
    public function restoreUser(User $admin, int $userId, AdminActionRequest $request): User
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $userId, $request) {
            $user = $this->userRepository->find($userId);
            if (!$user) {
                throw new NotFoundHttpException('Utilisateur introuvable');
            }

            $before = ['isActive' => $user->isActive()];
            $user->setIsActive(true);
            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_user_restored', 'User', $userId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => ['isActive' => true],
                'target_email' => $user->getEmail(),
            ]);

            return $user;
        });
    }

    /**
     * Activer/désactiver une enseigne
     */
    public function toggleEnseigneActive(User $admin, int $enseigneId, AdminToggleActiveRequest $request): Enseigne
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $enseigneId, $request) {
            $enseigne = $this->enseigneRepository->find($enseigneId);
            if (!$enseigne) {
                throw new NotFoundHttpException('Enseigne introuvable');
            }

            $before = ['isOpen' => $enseigne->isOpen()];
            $enseigne->setIsOpen($request->isActive);
            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_enseigne_toggle_active', 'Enseigne', $enseigneId, [
                'motif' => $request->motif,
                'isActive' => $request->isActive,
                'before' => $before,
                'after' => ['isOpen' => $request->isActive],
                'trade_name' => $enseigne->getTradeName(),
            ]);

            return $enseigne;
        });
    }

    /**
     * Activer/désactiver un produit
     */
    public function toggleProduitActive(User $admin, int $produitId, AdminToggleActiveRequest $request): Produit
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $produitId, $request) {
            $produit = $this->produitRepository->find($produitId);
            if (!$produit) {
                throw new NotFoundHttpException('Produit introuvable');
            }

            $before = ['isAvailable' => $produit->isAvailable()];
            $produit->setIsAvailable($request->isActive);
            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_produit_toggle_active', 'Produit', $produitId, [
                'motif' => $request->motif,
                'isActive' => $request->isActive,
                'before' => $before,
                'after' => ['isAvailable' => $request->isActive],
                'produit_name' => $produit->getName(),
                'enseigne_id' => $produit->getEnseigne()->getId(),
            ]);

            return $produit;
        });
    }

    /**
     * Annuler une commande (admin)
     */
    public function cancelCommande(User $admin, int $commandeId, AdminActionRequest $request): Commande
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $commandeId, $request) {
            $commande = $this->commandeRepository->find($commandeId);
            if (!$commande) {
                throw new NotFoundHttpException('Commande introuvable');
            }

            // Vérifier si l'annulation est possible
            if ($commande->getStatut() === 'LIVREE') {
                if (!$request->force) {
                    throw new BadRequestHttpException('Impossible d\'annuler une commande déjà livrée sans force=true');
                }
            }

            if ($commande->getStatut() === 'ANNULEE') {
                throw new BadRequestHttpException('Cette commande est déjà annulée');
            }

            $before = ['statut' => $commande->getStatut()];
            $commande->setStatut('ANNULEE');
            $commande->setCanceledAt(new \DateTimeImmutable());
            
            // Annuler les sous-commandes
            foreach ($commande->getSousCommandes() as $sc) {
                if (!in_array($sc->getStatut(), ['LIVREE', 'ANNULEE'])) {
                    $sc->setStatut('ANNULEE');
                }
            }

            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_commande_cancelled', 'Commande', $commandeId, [
                'motif' => $request->motif,
                'force' => $request->force ?? false,
                'before' => $before,
                'after' => ['statut' => 'ANNULEE'],
                'client_id' => $commande->getClient()->getId(),
                'total' => $commande->getTotal(),
            ]);

            return $commande;
        });
    }

    /**
     * Réassigner une livraison
     */
    public function reassignLivraison(User $admin, int $livraisonId, AdminReassignRequest $request): Livraison
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $livraisonId, $request) {
            $livraison = $this->livraisonRepository->find($livraisonId);
            if (!$livraison) {
                throw new NotFoundHttpException('Livraison introuvable');
            }

            $livreur = $this->livreurRepository->find($request->livreurId);
            if (!$livreur) {
                throw new NotFoundHttpException('Livreur introuvable');
            }

            // Vérifier que le livreur est disponible
            if (!$livreur->isAvailable()) {
                throw new BadRequestHttpException('Le livreur sélectionné n\'est pas disponible');
            }

            // Vérifier le véhicule si nécessaire
            if ($livraison->getVehiculeRequis()) {
                // TODO: Vérifier la compatibilité du véhicule
            }

            $before = [
                'livreur_id' => $livraison->getLivreur()?->getId(),
                'statut' => $livraison->getStatut(),
            ];

            $oldLivreur = $livraison->getLivreur();
            $livraison->setLivreur($livreur);
            
            // Si la livraison était déjà assignée, la remettre à A_AFFECTER
            if ($livraison->getStatut() === 'ASSIGNEE') {
                $livraison->setStatut('A_AFFECTER');
            }

            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_livraison_reassigned', 'Livraison', $livraisonId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => [
                    'livreur_id' => $livreur->getId(),
                    'livreur_email' => $livreur->getUser()->getEmail(),
                    'statut' => $livraison->getStatut(),
                ],
                'old_livreur_id' => $oldLivreur?->getId(),
                'commande_id' => $livraison->getCommande()->getId(),
            ]);

            return $livraison;
        });
    }

    /**
     * Marquer une livraison comme échouée
     */
    public function markLivraisonFailed(User $admin, int $livraisonId, AdminActionRequest $request): Livraison
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $livraisonId, $request) {
            $livraison = $this->livraisonRepository->find($livraisonId);
            if (!$livraison) {
                throw new NotFoundHttpException('Livraison introuvable');
            }

            $before = ['statut' => $livraison->getStatut()];
            $livraison->setStatut('ECHEC');
            $livraison->setUpdatedAt(new \DateTimeImmutable());
            
            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_livraison_marked_failed', 'Livraison', $livraisonId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => ['statut' => 'ECHEC'],
                'commande_id' => $livraison->getCommande()->getId(),
                'livreur_id' => $livraison->getLivreur()?->getId(),
            ]);

            return $livraison;
        });
    }

    /**
     * Validation manuelle d'une livraison (très encadré)
     */
    public function manualValidateLivraison(User $admin, int $livraisonId, AdminActionRequest $request): Livraison
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $livraisonId, $request) {
            $livraison = $this->livraisonRepository->find($livraisonId);
            if (!$livraison) {
                throw new NotFoundHttpException('Livraison introuvable');
            }

            // Validation très encadrée : seulement si la livraison est en EN_ATTENTE_CLIENT ou EN_ROUTE_CLIENT
            if (!in_array($livraison->getStatut(), ['EN_ATTENTE_CLIENT', 'EN_ROUTE_CLIENT', 'ECHEC'])) {
                throw new BadRequestHttpException('Cette livraison ne peut pas être validée manuellement dans son état actuel');
            }

            $commande = $livraison->getCommande();

            $before = [
                'livraison_statut' => $livraison->getStatut(),
                'commande_statut' => $commande->getStatut(),
            ];

            $livraison->setStatut('LIVREE');
            $livraison->setDeliveredAt(new \DateTimeImmutable());
            $commande->setStatut('LIVREE');

            // Marquer toutes les sous-commandes comme livrées
            foreach ($commande->getSousCommandes() as $sc) {
                if (!in_array($sc->getStatut(), ['LIVREE', 'ANNULEE'])) {
                    $sc->setStatut('LIVREE');
                }
            }

            // Si paiement CASH non confirmé, le confirmer
            $paiement = $commande->getPaiement();
            if ($paiement && $paiement->getMethode() === 'CASH' && $paiement->getStatut() !== 'SUCCES') {
                $paiement->setStatut('SUCCES');
                $paiement->setUpdatedAt(new \DateTimeImmutable());
            }

            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_livraison_manual_validated', 'Livraison', $livraisonId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => [
                    'livraison_statut' => 'LIVREE',
                    'commande_statut' => 'LIVREE',
                ],
                'commande_id' => $commande->getId(),
                'livreur_id' => $livraison->getLivreur()?->getId(),
                'warning' => 'Validation manuelle par admin - action critique',
            ]);

            return $livraison;
        });
    }

    /**
     * Marquer un paiement comme disputé
     */
    public function markPaiementDisputed(User $admin, int $paiementId, AdminActionRequest $request): Paiement
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $paiementId, $request) {
            $paiement = $this->paiementRepository->find($paiementId);
            if (!$paiement) {
                throw new NotFoundHttpException('Paiement introuvable');
            }

            // Stocker dans metadata car pas de champ "disputed" dans l'entité
            $metadata = $paiement->getPayload() ?? [];
            $before = [
                'statut' => $paiement->getStatut(),
                'disputed' => $metadata['disputed'] ?? false,
            ];

            $metadata['disputed'] = true;
            $metadata['disputed_at'] = (new \DateTimeImmutable())->format(DATE_ATOM);
            $metadata['disputed_by_admin'] = $admin->getId();
            $metadata['disputed_motif'] = $request->motif;

            $paiement->setPayload($metadata);
            $paiement->setUpdatedAt(new \DateTimeImmutable());

            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_paiement_marked_disputed', 'Paiement', $paiementId, [
                'motif' => $request->motif,
                'before' => $before,
                'after' => ['disputed' => true],
                'commande_id' => $paiement->getCommande()->getId(),
                'methode' => $paiement->getMethode(),
                'reference' => $paiement->getReference(),
            ]);

            return $paiement;
        });
    }

    /**
     * Demander un remboursement (enregistre la demande dans metadata)
     * Note: Le remboursement réel dépend de PayTech/API externe
     */
    public function requestRefund(User $admin, int $paiementId, AdminRefundRequest $request): Paiement
    {
        return $this->entityManager->getConnection()->transactional(function () use ($admin, $paiementId, $request) {
            $paiement = $this->paiementRepository->find($paiementId);
            if (!$paiement) {
                throw new NotFoundHttpException('Paiement introuvable');
            }

            // Stocker la demande dans metadata car pas de support natif
            $metadata = $paiement->getPayload() ?? [];
            $before = ['refund_requested' => $metadata['refund_requested'] ?? false];

            $metadata['refund_requested'] = true;
            $metadata['refund_requested_at'] = (new \DateTimeImmutable())->format(DATE_ATOM);
            $metadata['refund_requested_by_admin'] = $admin->getId();
            $metadata['refund_motif'] = $request->motif;
            if ($request->amount !== null) {
                $metadata['refund_amount'] = $request->amount;
            } else {
                $metadata['refund_amount'] = (float)$paiement->getCommande()->getTotal();
            }

            $paiement->setPayload($metadata);
            $paiement->setUpdatedAt(new \DateTimeImmutable());

            $this->entityManager->flush();

            $this->auditService->log($admin, 'admin_paiement_refund_requested', 'Paiement', $paiementId, [
                'motif' => $request->motif,
                'amount' => $metadata['refund_amount'],
                'before' => $before,
                'after' => ['refund_requested' => true],
                'commande_id' => $paiement->getCommande()->getId(),
                'methode' => $paiement->getMethode(),
                'note' => 'Le remboursement doit être traité manuellement via PayTech/API externe',
            ]);

            return $paiement;
        });
    }
}
