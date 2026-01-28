<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour la validation des données de paiement
 * Utilise les contraintes de validation Symfony pour s'assurer que les données sont correctes
 */
class PaiementRequest
{
    #[Assert\NotBlank(message: 'La méthode de paiement est requise')]
    #[Assert\Choice(
        choices: ['OM', 'WAVE', 'FREE', 'CASH'],
        message: 'La méthode de paiement doit être l\'une des suivantes : {{ choices }}'
    )]
    public string $methode = 'CASH';
}
