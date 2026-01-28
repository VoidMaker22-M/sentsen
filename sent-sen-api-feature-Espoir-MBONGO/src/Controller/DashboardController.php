<?php

namespace App\Controller;

use App\Entity\Enseigne;
use App\Entity\User;
use App\Repository\SousCommandeRepository;
use App\Repository\ProduitRepository;
use App\Service\ApiResponseService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api')]
#[IsGranted('ROLE_ENSEIGNE')]
class DashboardController extends AbstractController
{
    public function __construct(
        private SousCommandeRepository $sousCommandeRepository,
        private ProduitRepository $produitRepository,
        private ApiResponseService $apiResponse
    ) {}

    // GET /api/dashboard/stats
    #[Route('/dashboard/stats', name: 'api_dashboard_stats', methods: ['GET'])]
    public function getStats(): JsonResponse
    {
        $enseigne = $this->requireEnseigne();

        // Calculer le CA du jour
        $todayStart = (new \DateTimeImmutable())->setTime(0, 0, 0);
        $todayEnd = (new \DateTimeImmutable())->setTime(23, 59, 59);

        $todaySousCommandes = $this->sousCommandeRepository->createQueryBuilder('sc')
            ->leftJoin('sc.lignes', 'l')
            ->where('sc.enseigne = :enseigne')
            ->andWhere('sc.updatedAt BETWEEN :start AND :end')
            ->setParameter('enseigne', $enseigne)
            ->setParameter('start', $todayStart)
            ->setParameter('end', $todayEnd)
            ->getQuery()
            ->getResult();

        $todaySales = 0.0;
        $todayOrders = count($todaySousCommandes);

        foreach ($todaySousCommandes as $sc) {
            foreach ($sc->getLignes() as $ligne) {
                $todaySales += (float)$ligne->getTotalLigne();
            }
        }

        // Compter les produits en stock faible (stock < 10)
        $lowStockProducts = $this->produitRepository->createQueryBuilder('p')
            ->where('p.enseigne = :enseigne')
            ->andWhere('p.stock < 10')
            ->andWhere('p.isAvailable = true')
            ->setParameter('enseigne', $enseigne)
            ->getQuery()
            ->getResult();

        $lowStock = count($lowStockProducts);

        // Calculer les ventes de la semaine (7 derniers jours)
        $weekSales = [];
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = (new \DateTimeImmutable())->modify("-$i days")->setTime(0, 0, 0);
            $dayEnd = (new \DateTimeImmutable())->modify("-$i days")->setTime(23, 59, 59);

            $daySousCommandes = $this->sousCommandeRepository->createQueryBuilder('sc')
                ->leftJoin('sc.lignes', 'l')
                ->where('sc.enseigne = :enseigne')
                ->andWhere('sc.updatedAt BETWEEN :start AND :end')
                ->setParameter('enseigne', $enseigne)
                ->setParameter('start', $dayStart)
                ->setParameter('end', $dayEnd)
                ->getQuery()
                ->getResult();

            $daySales = 0.0;
            foreach ($daySousCommandes as $sc) {
                foreach ($sc->getLignes() as $ligne) {
                    $daySales += (float)$ligne->getTotalLigne();
                }
            }

            $weekSales[] = $daySales;
        }

        return $this->apiResponse->success([
            'todaySales' => $todaySales,
            'todayOrders' => $todayOrders,
            'lowStock' => $lowStock,
            'weekSales' => $weekSales,
        ]);
    }

    // Récupère l'enseigne de l'utilisateur connecté
    private function requireEnseigne(): Enseigne
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Authentification requise');
        }

        $enseigne = $user->getEnseigne();
        if (!$enseigne) {
            throw $this->createAccessDeniedException('Profil enseigne requis');
        }

        return $enseigne;
    }
}