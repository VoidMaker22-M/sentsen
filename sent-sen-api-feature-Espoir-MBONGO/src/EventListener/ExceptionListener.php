<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Psr\Log\LoggerInterface;

/**
 * Gestionnaire centralisé des exceptions
 * Intercepte toutes les exceptions et les transforme en réponses JSON appropriées
 */
class ExceptionListener
{
    public function __construct(
        private LoggerInterface $logger
    ) {}

    /**
     * Gère les exceptions et les transforme en réponses JSON
     * 
     * @param ExceptionEvent $event L'événement d'exception
     */
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $request = $event->getRequest();

        // Ne traiter que les requêtes API
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $response = $this->createJsonResponse($exception);
        $event->setResponse($response);
    }

    /**
     * Crée une réponse JSON basée sur le type d'exception
     * 
     * @param \Throwable $exception L'exception à traiter
     * @return JsonResponse La réponse JSON appropriée
     */
    private function createJsonResponse(\Throwable $exception): JsonResponse
    {
        // Log de l'exception pour le debugging
        $this->logger->error('Exception API: ' . $exception->getMessage(), [
            'exception' => $exception,
            'trace' => $exception->getTraceAsString()
        ]);

        // Gestion des exceptions HTTP (erreurs 4xx, 5xx)
        if ($exception instanceof HttpExceptionInterface) {
            return new JsonResponse([
                'error' => $this->getErrorMessage($exception->getStatusCode()),
                'message' => $exception->getMessage(),
                'code' => $exception->getStatusCode()
            ], $exception->getStatusCode());
        }

        // Gestion des erreurs de validation
        if ($exception instanceof ValidationFailedException) {
            $violations = $exception->getViolations();
            $errors = [];
            
            foreach ($violations as $violation) {
                $field = $violation->getPropertyPath();
                $message = $violation->getMessage();
                
                if (!isset($errors[$field])) {
                    $errors[$field] = [];
                }
                
                $errors[$field][] = $message;
            }

            return new JsonResponse([
                'error' => 'Données invalides',
                'message' => 'Les données fournies ne respectent pas les contraintes de validation',
                'details' => $errors
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Gestion des erreurs de base de données
        if ($exception instanceof \Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            return new JsonResponse([
                'error' => 'Conflit de données',
                'message' => 'Cette ressource existe déjà',
                'code' => Response::HTTP_CONFLICT
            ], Response::HTTP_CONFLICT);
        }

        // Gestion des erreurs d'accès refusé
        if ($exception instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException) {
            return new JsonResponse([
                'error' => 'Accès refusé',
                'message' => 'Vous n\'avez pas les permissions nécessaires',
                'code' => Response::HTTP_FORBIDDEN
            ], Response::HTTP_FORBIDDEN);
        }

        // Gestion des erreurs d'authentification
        if ($exception instanceof \Symfony\Component\Security\Core\Exception\AuthenticationException) {
            return new JsonResponse([
                'error' => 'Authentification requise',
                'message' => 'Vous devez être connecté pour accéder à cette ressource',
                'code' => Response::HTTP_UNAUTHORIZED
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Gestion des erreurs génériques
        return new JsonResponse([
            'error' => 'Erreur interne du serveur',
            'message' => 'Une erreur inattendue s\'est produite',
            'code' => Response::HTTP_INTERNAL_SERVER_ERROR
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * Retourne un message d'erreur approprié selon le code de statut HTTP
     * 
     * @param int $statusCode Le code de statut HTTP
     * @return string Le message d'erreur
     */
    private function getErrorMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Requête invalide',
            401 => 'Authentification requise',
            403 => 'Accès refusé',
            404 => 'Ressource introuvable',
            405 => 'Méthode non autorisée',
            409 => 'Conflit de données',
            422 => 'Données invalides',
            429 => 'Trop de requêtes',
            500 => 'Erreur interne du serveur',
            502 => 'Bad Gateway',
            503 => 'Service indisponible',
            default => 'Erreur inconnue'
        };
    }
}
