<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour activer/désactiver une ressource
 */
class AdminToggleActiveRequest
{
    #[Assert\NotNull(message: "Le champ isActive est requis")]
    #[Assert\Type(type: "bool", message: "Le champ isActive doit être un booléen")]
    public bool $isActive;

    #[Assert\NotBlank(message: "Le motif est requis")]
    #[Assert\Length(min: 3, max: 500)]
    public string $motif = '';
}
