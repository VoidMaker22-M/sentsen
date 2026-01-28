<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour les actions admin nécessitant un motif
 */
class AdminActionRequest
{
    #[Assert\NotBlank(message: "Le motif est requis")]
    #[Assert\Length(min: 3, max: 500, minMessage: "Le motif doit contenir au moins {{ limit }} caractères", maxMessage: "Le motif ne peut pas dépasser {{ limit }} caractères")]
    public string $motif = '';

    public ?bool $force = null;
}
