<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour réassigner une livraison
 */
class AdminReassignRequest
{
    #[Assert\NotNull(message: "Le livreurId est requis")]
    #[Assert\Type(type: "int", message: "Le livreurId doit être un entier")]
    #[Assert\Positive(message: "Le livreurId doit être positif")]
    public int $livreurId;

    #[Assert\NotBlank(message: "Le motif est requis")]
    #[Assert\Length(min: 3, max: 500)]
    public string $motif = '';
}
