<?php

namespace App\Security\Voter;

use App\Entity\Livraison;
use App\Entity\Livreur;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter pour contrôler l'accès aux livraisons
 * Un livreur ne peut accéder qu'à ses propres livraisons
 */
class LivraisonVoter extends Voter
{
    public const VIEW = 'LIVRAISON_VIEW';
    public const EDIT = 'LIVRAISON_EDIT';
    public const PICKUP = 'LIVRAISON_PICKUP';
    public const POSITION = 'LIVRAISON_POSITION';
    public const PRE_DELIVERY = 'LIVRAISON_PRE_DELIVERY';
    public const CLOSE = 'LIVRAISON_CLOSE';
    public const FAIL = 'LIVRAISON_FAIL';

    public function __construct(
        private Security $security
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::VIEW, self::EDIT, self::PICKUP, 
            self::POSITION, self::PRE_DELIVERY, self::CLOSE, self::FAIL
        ]) && $subject instanceof Livraison;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // Si l'utilisateur n'est pas connecté, refuser l'accès
        if (!$user instanceof User) {
            return false;
        }

        /** @var Livraison $livraison */
        $livraison = $subject;

        // Les administrateurs ont accès à tout
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        // Vérifier que l'utilisateur est un livreur
        $livreur = $user->getLivreur();
        if (!$livreur) {
            return false;
        }

        // Vérifier que la livraison appartient au livreur
        if ($livraison->getLivreur()->getId() !== $livreur->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true, // Un livreur peut toujours voir ses livraisons
            self::EDIT => $this->canEdit($livraison),
            self::PICKUP => $this->canPickup($livraison),
            self::POSITION => $this->canUpdatePosition($livraison),
            self::PRE_DELIVERY => $this->canPreDelivery($livraison),
            self::CLOSE => $this->canClose($livraison),
            self::FAIL => $this->canFail($livraison),
            default => false,
        };
    }

    /**
     * Détermine si une livraison peut être modifiée
     */
    private function canEdit(Livraison $livraison): bool
    {
        // Seules les livraisons assignées peuvent être modifiées
        return $livraison->getStatut() === 'ASSIGNEE';
    }

    /**
     * Détermine si une livraison peut être récupérée (pickup)
     */
    private function canPickup(Livraison $livraison): bool
    {
        return $livraison->getStatut() === 'ASSIGNEE';
    }

    /**
     * Détermine si la position d'une livraison peut être mise à jour
     */
    private function canUpdatePosition(Livraison $livraison): bool
    {
        // Position peut être mise à jour pendant toute la livraison
        return in_array($livraison->getStatut(), ['ASSIGNEE', 'EN_COURS', 'EN_ATTENTE_CLIENT']);
    }

    /**
     * Détermine si une livraison peut être en pré-livraison
     */
    private function canPreDelivery(Livraison $livraison): bool
    {
        return $livraison->getStatut() === 'EN_COURS';
    }

    /**
     * Détermine si une livraison peut être clôturée
     */
    private function canClose(Livraison $livraison): bool
    {
        return $livraison->getStatut() === 'EN_ATTENTE_CLIENT';
    }

    /**
     * Détermine si une livraison peut être marquée comme échec
     */
    private function canFail(Livraison $livraison): bool
    {
        // Une livraison peut échouer à n'importe quel moment sauf si déjà livrée ou échouée
        return !in_array($livraison->getStatut(), ['LIVREE', 'ECHEC']);
    }
}
