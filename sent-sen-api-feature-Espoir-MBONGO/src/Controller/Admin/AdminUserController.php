<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/users')]
#[IsGranted('ROLE_ADMIN')]
class AdminUserController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * GET /api/admin/users
     * Liste tous les utilisateurs avec pagination et filtres
     * Filtres: q, type (CLIENT|ENSEIGNE|LIVREUR|ADMIN), isActive, role
     */
    #[Route('', name: 'api_admin_users_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, (int)$request->query->get('limit', self::DEFAULT_LIMIT)));
        $offset = ($page - 1) * $limit;

        $qb = $this->userRepository->createQueryBuilder('u')
            ->leftJoin('u.client', 'c')
            ->leftJoin('u.enseigne', 'e')
            ->leftJoin('u.livreur', 'l')
            ->leftJoin('u.administrateur', 'a')
            ->addSelect('c', 'e', 'l', 'a');

        // Filtre par type (CLIENT|ENSEIGNE|LIVREUR|ADMIN)
        $type = $request->query->get('type');
        if ($type) {
            $typeUpper = strtoupper(trim($type));
            switch ($typeUpper) {
                case 'CLIENT':
                    $qb->andWhere('c.id IS NOT NULL');
                    break;
                case 'ENSEIGNE':
                    $qb->andWhere('e.id IS NOT NULL');
                    break;
                case 'LIVREUR':
                    $qb->andWhere('l.id IS NOT NULL');
                    break;
                case 'ADMIN':
                    $qb->andWhere('a.id IS NOT NULL');
                    break;
            }
        }

        // Filtre par rôle Symfony
        $role = $request->query->get('role');
        if ($role) {
            $qb->andWhere('u.roles LIKE :role')
                ->setParameter('role', '%' . $role . '%');
        }

        // Filtre par statut actif
        $isActive = $request->query->get('isActive');
        if ($isActive !== null) {
            $qb->andWhere('u.isActive = :isActive')
                ->setParameter('isActive', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
        }

        // Recherche libre (email, téléphone, fullName dans profils)
        $q = $request->query->get('q');
        if ($q) {
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('u.email', ':q'),
                    $qb->expr()->like('u.telephone', ':q'),
                    $qb->expr()->like('c.fullName', ':q'),
                    $qb->expr()->like('e.tradeName', ':q'),
                    $qb->expr()->like('l.fullName', ':q'),
                    $qb->expr()->like('a.fullName', ':q')
                )
            )->setParameter('q', '%' . $q . '%');
        }

        // Comptage total
        $total = (clone $qb)->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();

        // Tri et pagination
        $users = $qb->orderBy('u.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        $items = array_map(fn(User $user) => $this->formatUserForList($user), $users);

        return $this->json([
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'total' => (int)$total,
            'totalPages' => (int)ceil($total / $limit),
        ]);
    }

    /**
     * GET /api/admin/users/{id}
     * Détail d'un utilisateur
     */
    #[Route('/{id<\d+>}', name: 'api_admin_users_detail', methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $user = $this->userRepository->createQueryBuilder('u')
            ->leftJoin('u.client', 'c')
            ->leftJoin('u.enseigne', 'e')
            ->leftJoin('u.livreur', 'l')
            ->leftJoin('u.administrateur', 'a')
            ->addSelect('c', 'e', 'l', 'a')
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$user) {
            throw new NotFoundHttpException('Utilisateur introuvable');
        }

        return $this->json($this->formatUser($user, true));
    }

    /**
     * Détermine le type d'utilisateur en fonction des profils présents
     */
    private function getUserType(User $user): string
    {
        if ($user->getClient()) return 'CLIENT';
        if ($user->getEnseigne()) return 'ENSEIGNE';
        if ($user->getLivreur()) return 'LIVREUR';
        if ($user->getAdministrateur()) return 'ADMIN';
        return 'CLIENT'; // Fallback par défaut
    }

    /**
     * Récupère le fullName depuis le profil actif
     */
    private function getUserFullName(User $user): ?string
    {
        if ($user->getClient()) return $user->getClient()->getFullName();
        if ($user->getEnseigne()) return $user->getEnseigne()->getTradeName();
        if ($user->getLivreur()) return $user->getLivreur()->getFullName();
        if ($user->getAdministrateur()) return $user->getAdministrateur()->getFullName();
        return null;
    }

    /**
     * Formatte un utilisateur pour la liste (format standard demandé)
     */
    private function formatUserForList(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'fullName' => $this->getUserFullName($user),
            'phone' => $user->getTelephone(),
            'type' => $this->getUserType($user),
            'isActive' => $user->isActive(),
            'createdAt' => $user->getCreatedAt()->format(DATE_ATOM),
            'lastLoginAt' => null, // TODO: récupérer depuis EventLog si nécessaire
            'flags' => [
                'isSuspended' => !$user->isActive(),
            ],
        ];
    }

    /**
     * Formatte un utilisateur pour le détail (avec profils complets)
     */
    private function formatUser(User $user, bool $detailed = false): array
    {
        $data = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'fullName' => $this->getUserFullName($user),
            'phone' => $user->getTelephone(),
            'type' => $this->getUserType($user),
            'roles' => $user->getRoles(),
            'isActive' => $user->isActive(),
            'createdAt' => $user->getCreatedAt()->format(DATE_ATOM),
            'lastLoginAt' => null, // TODO: récupérer depuis EventLog si nécessaire
            'flags' => [
                'isSuspended' => !$user->isActive(),
            ],
        ];

        if ($detailed) {
            $client = $user->getClient();
            $enseigne = $user->getEnseigne();
            $livreur = $user->getLivreur();
            $admin = $user->getAdministrateur();

            if ($client) {
                $data['client'] = [
                    'id' => $client->getId(),
                    'fullName' => $client->getFullName(),
                    'loyaltyPoints' => $client->getLoyaltyPoints(),
                    'avatarUrl' => $client->getAvatarUrl(),
                ];
            }

            if ($enseigne) {
                $data['enseigne'] = [
                    'id' => $enseigne->getId(),
                    'tradeName' => $enseigne->getTradeName(),
                    'isOpen' => $enseigne->isOpen(),
                    'address' => $enseigne->getAddress(),
                    'latitude' => $enseigne->getLatitude(),
                    'longitude' => $enseigne->getLongitude(),
                    'logoUrl' => $enseigne->getLogoUrl(),
                    'coverImageUrl' => $enseigne->getCoverImageUrl(),
                ];
            }

            if ($livreur) {
                $data['livreur'] = [
                    'id' => $livreur->getId(),
                    'fullName' => $livreur->getFullName(),
                    'vehiculeType' => $livreur->getVehiculeType(),
                    'isAvailable' => $livreur->isAvailable(),
                    'licenseId' => $livreur->getLicenseId(),
                    'avatarUrl' => $livreur->getAvatarUrl(),
                ];
            }

            if ($admin) {
                $data['administrateur'] = [
                    'id' => $admin->getId(),
                    'fullName' => $admin->getFullName(),
                    'level' => $admin->getLevel(),
                ];
            }

            // Masquer fcmToken (sécurité)
            $data['fcmToken'] = $user->getFcmToken() ? '***' : null;
        }

        return $data;
    }
}
