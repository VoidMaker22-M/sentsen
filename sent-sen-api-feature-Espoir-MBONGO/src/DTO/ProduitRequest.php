<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour la validation des données de produit
 * Utilise les contraintes de validation Symfony pour s'assurer que les données sont correctes
 */
class ProduitRequest
{
    #[Assert\NotBlank(message: 'Le nom du produit est requis')]
    #[Assert\Length(min: 2, max: 150, minMessage: 'Le nom doit contenir au moins {{ limit }} caractères')]
    public string $name = '';

    #[Assert\Length(max: 500, maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères')]
    public ?string $description = null;

    #[Assert\NotBlank(message: 'Le prix est requis')]
    #[Assert\Type(type: 'numeric', message: 'Le prix doit être un nombre')]
    #[Assert\Positive(message: 'Le prix doit être positif')]
    #[Assert\LessThanOrEqual(value: 1000000, message: 'Le prix ne peut pas dépasser {{ compared_value }} FCFA')]
    public string $price = '0.00';

    #[Assert\Url(message: 'L\'URL de l\'image doit être valide')]
    public ?string $imageUrl = null;

    #[Assert\Type(type: 'integer', message: 'Le stock doit être un nombre entier')]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Le stock ne peut pas être négatif')]
    public int $stock = 0;

    #[Assert\Type(type: 'boolean', message: 'La disponibilité doit être un booléen')]
    public bool $isAvailable = true;
}
