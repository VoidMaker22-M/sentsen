<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use App\Repository\PanierRepository;
use App\Repository\PaiementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin')]
class AdminController extends AbstractController
{
    /** GET /api/admin/metrics */
    #[Route('/metrics', name: 'api_admin_metrics', methods: ['GET'])]
    public function metrics(
        CommandeRepository $commandeRepo,
        PaiementRepository $paiementRepo,
        PanierRepository $panierRepo
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Calcul des métriques pour aujourd'hui
        $today = new \DateTimeImmutable('today');
        $tomorrow = $today->modify('+1 day');
        
        // Nombre de commandes du jour
        $commandesJour = $commandeRepo->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.createdAt >= :today AND c.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
        
        // Taux de succès des paiements
        $totalPaiements = $paiementRepo->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
            
        $paiementsReussis = $paiementRepo->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.statut = :statut')
            ->setParameter('statut', 'SUCCES')
            ->getQuery()
            ->getSingleScalarResult();
            
        $tauxSuccesPaiement = $totalPaiements > 0 ? ($paiementsReussis / $totalPaiements) * 100 : 0;
        
        // Paniers abandonnés (paniers non vides créés il y a plus de 24h)
        $hier = $today->modify('-1 day');
        $paniersAbandonnes = $panierRepo->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->leftJoin('p.items', 'pi')
            ->where('p.updatedAt < :hier')
            ->andWhere('pi.id IS NOT NULL')
            ->setParameter('hier', $hier)
            ->getQuery()
            ->getSingleScalarResult();
        
        return $this->json([
            'commandesJour' => (int) $commandesJour,
            'tauxSuccesPaiement' => round($tauxSuccesPaiement, 2),
            'paniersAbandonnes' => (int) $paniersAbandonnes,
            'totalPaiements' => (int) $totalPaiements,
            'paiementsReussis' => (int) $paiementsReussis,
        ]);
    }

    /** GET /api/admin/logs */
    #[Route('/logs', name: 'api_admin_logs', methods: ['GET'])]
    public function logs(EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Récupération des logs d'événements récents
        $eventLogRepo = $em->getRepository(\App\Entity\EventLog::class);
        $logs = $eventLogRepo->createQueryBuilder('e')
            ->leftJoin('e.actor', 'a')
            ->addSelect('a')
            ->orderBy('e.createdAt', 'DESC')
            ->setMaxResults(100)
            ->getQuery()
            ->getResult();
        
        $items = array_map(function ($log) {
            return [
                'id' => $log->getId(),
                'action' => $log->getAction(),
                'entityType' => $log->getEntityType(),
                'entityId' => $log->getEntityId(),
                'actor' => $log->getActor() ? [
                    'id' => $log->getActor()->getId(),
                    'email' => $log->getActor()->getEmail()
                ] : null,
                'metadata' => $log->getMetadata(),
                'ip' => $log->getIp(),
                'createdAt' => $log->getCreatedAt()->format(DATE_ATOM)
            ];
        }, $logs);
        
        return $this->json(['items' => $items]);
    }
}
