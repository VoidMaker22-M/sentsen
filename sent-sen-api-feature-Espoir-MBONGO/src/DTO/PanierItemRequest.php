<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour la validation des données d'ajout d'article au panier
 * Utilise les contraintes de validation Symfony pour s'assurer que les données sont correctes
 */
class PanierItemRequest
{
    #[Assert\NotBlank(message: 'L\'ID du produit est requis')]
    #[Assert\Type(type: 'integer', message: 'L\'ID du produit doit être un nombre entier')]
    #[Assert\Positive(message: 'L\'ID du produit doit être positif')]
    public int $produitId = 0;

    #[Assert\NotBlank(message: 'La quantité est requise')]
    #[Assert\Type(type: 'integer', message: 'La quantité doit être un nombre entier')]
    #[Assert\Positive(message: 'La quantité doit être positive')]
    #[Assert\LessThanOrEqual(value: 100, message: 'La quantité ne peut pas dépasser {{ compared_value }}')]
    public int $qty = 1;
}
