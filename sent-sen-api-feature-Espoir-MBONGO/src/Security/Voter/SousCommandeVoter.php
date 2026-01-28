<?php

namespace App\Security\Voter;

use App\Entity\Enseigne;
use App\Entity\SousCommande;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter pour contrôler l'accès aux sous-commandes
 * Une enseigne ne peut accéder qu'à ses propres sous-commandes
 */
class SousCommandeVoter extends Voter
{
    public const VIEW = 'SOUS_COMMANDE_VIEW';
    public const EDIT = 'SOUS_COMMANDE_EDIT';
    public const ACCEPT = 'SOUS_COMMANDE_ACCEPT';
    public const PREPARE = 'SOUS_COMMANDE_PREPARE';
    public const READY = 'SOUS_COMMANDE_READY';
    public const HANDOVER = 'SOUS_COMMANDE_HANDOVER';

    public function __construct(
        private Security $security
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::VIEW, self::EDIT, self::ACCEPT, 
            self::PREPARE, self::READY, self::HANDOVER
        ]) && $subject instanceof SousCommande;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // Si l'utilisateur n'est pas connecté, refuser l'accès
        if (!$user instanceof User) {
            return false;
        }

        /** @var SousCommande $sousCommande */
        $sousCommande = $subject;

        // Les administrateurs ont accès à tout
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        // Vérifier que l'utilisateur est une enseigne
        $enseigne = $user->getEnseigne();
        if (!$enseigne) {
            return false;
        }

        // Vérifier que la sous-commande appartient à l'enseigne
        if ($sousCommande->getEnseigne()->getId() !== $enseigne->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true, // Une enseigne peut toujours voir ses sous-commandes
            self::EDIT => $this->canEdit($sousCommande),
            self::ACCEPT => $this->canAccept($sousCommande),
            self::PREPARE => $this->canPrepare($sousCommande),
            self::READY => $this->canReady($sousCommande),
            self::HANDOVER => $this->canHandover($sousCommande),
            default => false,
        };
    }

    /**
     * Détermine si une sous-commande peut être modifiée
     */
    private function canEdit(SousCommande $sousCommande): bool
    {
        // Seules les sous-commandes en attente de validation peuvent être modifiées
        return $sousCommande->getStatut() === 'A_VALIDER';
    }

    /**
     * Détermine si une sous-commande peut être acceptée
     */
    private function canAccept(SousCommande $sousCommande): bool
    {
        return $sousCommande->getStatut() === 'A_VALIDER';
    }

    /**
     * Détermine si une sous-commande peut être préparée
     */
    private function canPrepare(SousCommande $sousCommande): bool
    {
        return $sousCommande->getStatut() === 'VALIDEE';
    }

    /**
     * Détermine si une sous-commande peut être marquée comme prête
     */
    private function canReady(SousCommande $sousCommande): bool
    {
        return $sousCommande->getStatut() === 'EN_PREPARATION';
    }

    /**
     * Détermine si une sous-commande peut être remise au livreur
     */
    private function canHandover(SousCommande $sousCommande): bool
    {
        return $sousCommande->getStatut() === 'PRETE';
    }
}
