<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour demander un remboursement
 */
class AdminRefundRequest
{
    #[Assert\NotBlank(message: "Le motif est requis")]
    #[Assert\Length(min: 3, max: 500)]
    public string $motif = '';

    #[Assert\Type(type: "numeric", message: "Le montant doit être un nombre")]
    #[Assert\PositiveOrZero(message: "Le montant doit être positif ou zéro")]
    public ?float $amount = null;
}
