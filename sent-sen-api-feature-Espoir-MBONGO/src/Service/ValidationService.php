<?php

namespace App\Service;

use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Service centralisé pour la validation des données
 * Encapsule la logique de validation Symfony et fournit des méthodes utilitaires
 */
class ValidationService
{
    public function __construct(
        private ValidatorInterface $validator
    ) {}

    /**
     * Valide un objet DTO et retourne les erreurs de validation
     * 
     * @param object $dto L'objet à valider
     * @return ConstraintViolationListInterface Liste des violations de contraintes
     */
    public function validate(object $dto): ConstraintViolationListInterface
    {
        return $this->validator->validate($dto);
    }

    /**
     * Vérifie si un objet DTO est valide
     * 
     * @param object $dto L'objet à valider
     * @return bool True si valide, false sinon
     */
    public function isValid(object $dto): bool
    {
        return $this->validate($dto)->count() === 0;
    }

    /**
     * Retourne les erreurs de validation sous forme de tableau associatif
     * Format: ['champ' => ['message1', 'message2']]
     * 
     * @param object $dto L'objet à valider
     * @return array Tableau des erreurs par champ
     */
    public function getErrorsAsArray(object $dto): array
    {
        $violations = $this->validate($dto);
        $errors = [];

        foreach ($violations as $violation) {
            $field = $violation->getPropertyPath();
            $message = $violation->getMessage();
            
            if (!isset($errors[$field])) {
                $errors[$field] = [];
            }
            
            $errors[$field][] = $message;
        }

        return $errors;
    }

    /**
     * Retourne les erreurs de validation sous forme de message simple
     * Utile pour les réponses API simples
     * 
     * @param object $dto L'objet à valider
     * @return string|null Message d'erreur ou null si valide
     */
    public function getFirstError(object $dto): ?string
    {
        $violations = $this->validate($dto);
        
        if ($violations->count() > 0) {
            return $violations->get(0)->getMessage();
        }
        
        return null;
    }

    /**
     * Valide un objet et lance une exception si invalide
     * 
     * @param object $dto L'objet à valider
     * @throws \InvalidArgumentException Si l'objet n'est pas valide
     */
    public function validateOrThrow(object $dto): void
    {
        $violations = $this->validate($dto);
        
        if ($violations->count() > 0) {
            $errors = $this->getErrorsAsArray($dto);
            throw new \InvalidArgumentException('Données invalides: ' . json_encode($errors));
        }
    }
}
