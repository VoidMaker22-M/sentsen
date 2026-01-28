<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Service pour standardiser les réponses API
 * Fournit des méthodes utilitaires pour créer des réponses JSON cohérentes
 */
class ApiResponseService
{
    /**
     * Crée une réponse de succès avec des données
     * 
     * @param mixed $data Les données à retourner
     * @param int $statusCode Le code de statut HTTP (défaut: 200)
     * @param string|null $message Un message optionnel
     * @return JsonResponse La réponse JSON
     */
    public function success(mixed $data = null, int $statusCode = 200, ?string $message = null): JsonResponse
    {
        $response = [
            'success' => true,
            'status' => $statusCode
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        return new JsonResponse($response, $statusCode);
    }

    /**
     * Crée une réponse d'erreur
     * 
     * @param string $error Le message d'erreur
     * @param int $statusCode Le code de statut HTTP (défaut: 400)
     * @param mixed $details Des détails supplémentaires sur l'erreur
     * @return JsonResponse La réponse JSON
     */
    public function error(string $error, int $statusCode = 400, mixed $details = null): JsonResponse
    {
        $response = [
            'success' => false,
            'error' => $error,
            'status' => $statusCode
        ];

        if ($details !== null) {
            $response['details'] = $details;
        }

        return new JsonResponse($response, $statusCode);
    }

    /**
     * Crée une réponse de validation échouée
     * 
     * @param array $errors Les erreurs de validation
     * @return JsonResponse La réponse JSON
     */
    public function validationError(array $errors): JsonResponse
    {
        return $this->error(
            'Données invalides',
            422,
            $errors
        );
    }

    /**
     * Crée une réponse de ressource non trouvée
     * 
     * @param string $resource Le nom de la ressource
     * @return JsonResponse La réponse JSON
     */
    public function notFound(string $resource = 'Ressource'): JsonResponse
    {
        return $this->error(
            "$resource introuvable",
            404
        );
    }

    /**
     * Crée une réponse d'accès refusé
     * 
     * @param string $message Le message d'erreur
     * @return JsonResponse La réponse JSON
     */
    public function forbidden(string $message = 'Accès refusé'): JsonResponse
    {
        return $this->error($message, 403);
    }

    /**
     * Crée une réponse d'authentification requise
     * 
     * @return JsonResponse La réponse JSON
     */
    public function unauthorized(): JsonResponse
    {
        return $this->error('Authentification requise', 401);
    }

    /**
     * Crée une réponse de conflit
     * 
     * @param string $message Le message d'erreur
     * @return JsonResponse La réponse JSON
     */
    public function conflict(string $message = 'Conflit de données'): JsonResponse
    {
        return $this->error($message, 409);
    }

    /**
     * Crée une réponse de création réussie
     * 
     * @param mixed $data Les données créées
     * @param string $message Le message de succès
     * @return JsonResponse La réponse JSON
     */
    public function created(mixed $data, string $message = 'Ressource créée avec succès'): JsonResponse
    {
        return $this->success($data, 201, $message);
    }

    /**
     * Crée une réponse de mise à jour réussie
     * 
     * @param mixed $data Les données mises à jour
     * @param string $message Le message de succès
     * @return JsonResponse La réponse JSON
     */
    public function updated(mixed $data, string $message = 'Ressource mise à jour avec succès'): JsonResponse
    {
        return $this->success($data, 200, $message);
    }

    /**
     * Crée une réponse de suppression réussie
     * 
     * @param string $message Le message de succès
     * @return JsonResponse La réponse JSON
     */
    public function deleted(string $message = 'Ressource supprimée avec succès'): JsonResponse
    {
        return $this->success(null, 200, $message);
    }

    /**
     * Crée une réponse paginée
     * 
     * @param array $items Les éléments de la page
     * @param int $page Le numéro de page
     * @param int $limit La limite d'éléments par page
     * @param int $total Le nombre total d'éléments
     * @return JsonResponse La réponse JSON
     */
    public function paginated(array $items, int $page, int $limit, int $total): JsonResponse
    {
        $totalPages = ceil($total / $limit);
        
        $data = [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
                'hasNext' => $page < $totalPages,
                'hasPrevious' => $page > 1
            ]
        ];

        return $this->success($data);
    }
}
