<?php

namespace App\Controller;

use App\Repository\PaiementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/api/paiement')]
class PaiementCallbackController extends AbstractController
{
    public function __construct(
        private readonly PaiementRepository $paiementRepository,
        private readonly LoggerInterface $logger
    ) {}

    // GET /api/paiement/success
    #[Route('/success', name: 'paiement_success', methods: ['GET'])]
    public function success(Request $request): Response
    {
        // Récupérer les paramètres de PayTech
        $token = $request->query->get('token');
        $refCommand = $request->query->get('ref_command');
        
        $this->logger->info('✅ Callback success reçu', [
            'token' => $token,
            'ref_command' => $refCommand,
            'all_params' => $request->query->all(),
        ]);

        // Trouver le paiement
        $paiement = null;
        if ($refCommand) {
            $paiement = $this->paiementRepository->findOneBy([
                'reference' => $refCommand
            ]);
        }

        // Renvoyer une page HTML simple
        return $this->render('paiement/success.html.twig', [
            'token' => $token,
            'ref_command' => $refCommand,
            'paiement' => $paiement,
        ]);
    }

    // GET /api/paiement/cancel
    #[Route('/cancel', name: 'paiement_cancel', methods: ['GET'])]
    public function cancel(Request $request): Response
    {
        $token = $request->query->get('token');
        $refCommand = $request->query->get('ref_command');
        
        $this->logger->warning('⚠️ Callback cancel reçu', [
            'token' => $token,
            'ref_command' => $refCommand,
            'all_params' => $request->query->all(),
        ]);

        return $this->render('paiement/cancel.html.twig', [
            'token' => $token,
            'ref_command' => $refCommand,
        ]);
    }
}