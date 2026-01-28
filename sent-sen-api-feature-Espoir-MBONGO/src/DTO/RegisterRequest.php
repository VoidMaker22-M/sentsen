<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO pour la validation des données d'inscription
 * Utilise les contraintes de validation Symfony pour s'assurer que les données sont correctes
 */
class RegisterRequest
{
    #[Assert\NotBlank(message: 'L\'email est requis')]
    #[Assert\Email(message: 'L\'email doit être valide')]
    #[Assert\Length(max: 180, maxMessage: 'L\'email ne peut pas dépasser {{ limit }} caractères')]
    public string $email = '';

    #[Assert\NotBlank(message: 'Le mot de passe est requis')]
    #[Assert\Length(min: 8, max: 255, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères')]
    #[Assert\Regex(
        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/',
        message: 'Le mot de passe doit contenir au moins une minuscule, une majuscule et un chiffre'
    )]
    public string $password = '';

    #[Assert\NotBlank(message: 'Le nom complet est requis')]
    #[Assert\Length(min: 2, max: 120, minMessage: 'Le nom doit contenir au moins {{ limit }} caractères')]
    #[Assert\Regex(
        pattern: '/^[a-zA-ZÀ-ÿ\s\-\']+$/',
        message: 'Le nom ne peut contenir que des lettres, espaces, tirets et apostrophes'
    )]
    public string $fullName = '';

    #[Assert\NotBlank(message: 'Le numéro de téléphone est requis')]
    #[Assert\Regex(
        pattern: '/^(\+221|0)[0-9]{9}$/',
        message: 'Le numéro de téléphone doit être au format sénégalais (+221 ou 0 suivi de 9 chiffres)'
    )]
    public string $telephone = '';
}
