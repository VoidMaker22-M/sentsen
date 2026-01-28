<?php

namespace App\Security\Voter;

use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter pour contrôler l'accès aux commandes
 * Un client ne peut accéder qu'à ses propres commandes
 */
class CommandeVoter extends Voter
{
    public const VIEW = 'COMMANDE_VIEW';
    public const EDIT = 'COMMANDE_EDIT';
    public const CANCEL = 'COMMANDE_CANCEL';

    public function __construct(
        private Security $security
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::CANCEL])
            && $subject instanceof Commande;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // Si l'utilisateur n'est pas connecté, refuser l'accès
        if (!$user instanceof User) {
            return false;
        }

        /** @var Commande $commande */
        $commande = $subject;

        // Les administrateurs ont accès à tout
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        // Vérifier que l'utilisateur est un client
        $client = $user->getClient();
        if (!$client) {
            return false;
        }

        // Vérifier que la commande appartient au client
        if ($commande->getClient()->getId() !== $client->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true, // Un client peut toujours voir ses commandes
            self::EDIT => $this->canEdit($commande),
            self::CANCEL => $this->canCancel($commande),
            default => false,
        };
    }

    /**
     * Détermine si une commande peut être modifiée
     */
    private function canEdit(Commande $commande): bool
    {
        // Seules les commandes en brouillon peuvent être modifiées
        return $commande->getStatut() === 'BROUILLON';
    }

    /**
     * Détermine si une commande peut être annulée
     */
    private function canCancel(Commande $commande): bool
    {
        // Seules les commandes en brouillon peuvent être annulées
        return $commande->getStatut() === 'BROUILLON';
    }
}
