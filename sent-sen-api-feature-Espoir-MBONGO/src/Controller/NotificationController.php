<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Service\ApiResponseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class NotificationController extends AbstractController
{
    public function __construct(
        private NotificationRepository $notificationRepository,
        private ApiResponseService $apiResponse
    ) {}

    // GET /api/notifications
    #[Route('/notifications', name: 'api_notifications', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $user = $this->requireUser();
        
        // Récupérer les 100 dernières notifications
        $notifications = $this->notificationRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC'],
            100
        );

        $items = array_map(function (Notification $notification) {
            return [
                'id' => $notification->getId(),
                'userId' => $notification->getUser()->getId(),
                'type' => $notification->getType(),
                'title' => $notification->getTitle(),
                'message' => $notification->getMessage(),
                'data' => $notification->getPayload(), // Données additionnelles
                'isRead' => $notification->isRead(),
                'createdAt' => $notification->getCreatedAt()->format(DATE_ATOM),
            ];
        }, $notifications);

        return $this->apiResponse->success(['items' => $items]);
    }

    // GET /api/notifications/unread-count
    #[Route('/notifications/unread-count', name: 'api_notifications_unread_count', methods: ['GET'])]
    public function unreadCount(): JsonResponse
    {
        $user = $this->requireUser();
        
        $count = $this->notificationRepository->count([
            'user' => $user,
            'isRead' => false
        ]);

        return $this->apiResponse->success(['count' => $count]);
    }

    // POST /api/notifications/{id}/read
    #[Route('/notifications/{id<\d+>}/read', name: 'api_notifications_read', methods: ['POST'])]
    public function markAsRead(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireUser();
        $notification = $this->notificationRepository->find($id);

        if (!$notification) {
            return $this->apiResponse->notFound('Notification');
        }

        // Vérifier que la notification appartient à l'utilisateur
        if ($notification->getUser()->getId() !== $user->getId()) {
            return $this->apiResponse->error('Accès refusé', 403);
        }

        $notification->setIsRead(true);
        $em->flush();

        return $this->apiResponse->success(['ok' => true]);
    }

    // POST /api/notifications/mark-all-read
    #[Route('/notifications/mark-all-read', name: 'api_notifications_mark_all_read', methods: ['POST'])]
    public function markAllAsRead(EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireUser();
        
        $notifications = $this->notificationRepository->findBy([
            'user' => $user,
            'isRead' => false
        ]);

        foreach ($notifications as $notification) {
            $notification->setIsRead(true);
        }

        $em->flush();

        return $this->apiResponse->success([
            'ok' => true,
            'count' => count($notifications)
        ]);
    }

    // DELETE /api/notifications/{id}
    #[Route('/notifications/{id<\d+>}', name: 'api_notifications_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->requireUser();
        $notification = $this->notificationRepository->find($id);

        if (!$notification) {
            return $this->apiResponse->notFound('Notification');
        }

        // Vérifier que la notification appartient à l'utilisateur
        if ($notification->getUser()->getId() !== $user->getId()) {
            return $this->apiResponse->error('Accès refusé', 403);
        }

        $em->remove($notification);
        $em->flush();

        return $this->apiResponse->success(['ok' => true]);
    }

    private function requireUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentification requise');
        }
        return $user;
    }
}