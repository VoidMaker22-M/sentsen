<?php

namespace App\Controller;

use App\DTO\PanierItemRequest;
use App\Entity\Client;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\Produit;
use App\Entity\User;
use App\Repository\PanierItemRepository;
use App\Repository\ProduitRepository;
use App\Service\ValidationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Route('/api')]
class PanierController extends AbstractController
{
    public function __construct(
        private PanierItemRepository $panierItemRepo
    ) {}

    // GET /api/panier 
    #[Route('/panier', name: 'api_panier_get', methods: ['GET'])]
    public function getPanier(EntityManagerInterface $em): JsonResponse
    {
        $client = $this->getAuthenticatedClient();
        $panier = $this->ensurePanier($em, $client);

        return $this->json($this->mapPanier($panier));
    }

    // POST /api/panier/items  
    #[Route('/panier/items', name: 'api_panier_add_item', methods: ['POST'])]
    public function addItem(
        Request $req,
        EntityManagerInterface $em,
        ProduitRepository $produits,
        PanierItemRepository $itemsRepo,
        ValidationService $validationService
    ): JsonResponse {
        $client = $this->getAuthenticatedClient();
        $panier = $this->ensurePanier($em, $client);

        // Récupération et validation des données d'entrée
        try {
            $payload = $req->toArray();
        } catch (\Throwable) {
            return $this->json(['error' => 'JSON invalide'], 400);
        }

        // Création du DTO de validation
        $panierItemRequest = new PanierItemRequest();
        $panierItemRequest->produitId = (int)($payload['produitId'] ?? 0);
        $panierItemRequest->qty = (int)($payload['qty'] ?? 0);

        // Validation des données
        if (!$validationService->isValid($panierItemRequest)) {
            return $this->json([
                'error' => 'Données invalides',
                'details' => $validationService->getErrorsAsArray($panierItemRequest)
            ], 422);
        }

        // Vérification de l'existence et disponibilité du produit
        /** @var Produit|null $produit */
        $produit = $produits->find($panierItemRequest->produitId);
        if (!$produit) {
            return $this->json(['error' => 'Produit introuvable'], 404);
        }

        if (!$produit->isAvailable()) {
            return $this->json(['error' => 'Produit indisponible'], 400);
        }

        // Vérification du stock disponible
        if ($produit->getStock() < $panierItemRequest->qty) {
            return $this->json([
                'error' => 'Stock insuffisant',
                'stockDisponible' => $produit->getStock()
            ], 400);
        }

        // Recherche d'un article existant dans le panier
        $item = $itemsRepo->findOneBy(['panier' => $panier, 'produit' => $produit]);
        if ($item) {
            // Vérification que la nouvelle quantité totale ne dépasse pas le stock
            $nouvelleQuantite = $item->getQuantity() + $panierItemRequest->qty;
            if ($produit->getStock() < $nouvelleQuantite) {
                return $this->json([
                    'error' => 'Stock insuffisant pour cette quantité',
                    'stockDisponible' => $produit->getStock(),
                    'quantiteActuelle' => $item->getQuantity()
                ], 400);
            }
            
            $item->setQuantity($nouvelleQuantite);
        } else {
            // Création d'un nouvel article dans le panier
            $item = (new PanierItem())
                ->setPanier($panier)
                ->setProduit($produit)
                ->setQuantity($panierItemRequest->qty)
                ->setUnitPrice($produit->getPrice()); // Snapshot du prix au moment de l'ajout
            $em->persist($item);
        }

        // Mise à jour de la date de modification du panier
        $panier->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json($this->mapPanier($panier), 201);
    }

    // PATCH /api/panier/items/{id} 
    #[Route('/panier/items/{id<\d+>}', name: 'api_panier_update_item', methods: ['PATCH'])]
    public function updateItem(
        int $id,
        Request $req,
        EntityManagerInterface $em,
        PanierItemRepository $itemsRepo
    ): JsonResponse {
        $client = $this->getAuthenticatedClient();
        $panier = $this->ensurePanier($em, $client);

        /** @var PanierItem|null $item */
        $item = $itemsRepo->find($id);
        if (!$item || $item->getPanier()->getId() !== $panier->getId()) {
            return $this->json(['error' => 'Item introuvable'], 404);
        }

        try {
            $payload = $req->toArray();
        } catch (\Throwable) {
            return $this->json(['error' => 'JSON invalide'], 400);
        }

        $qty = (int)($payload['qty'] ?? -1);
        if ($qty < 0) {
            return $this->json(['error' => 'qty est requis (>=0)'], 422);
        }

        if ($qty === 0) {
            $em->remove($item);
        } else {
            $item->setQuantity($qty);
        }

        $panier->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json($this->mapPanier($panier));
    }

    // DELETE /api/panier/items/{id} 
    #[Route('/panier/items/{id<\d+>}', name: 'api_panier_delete_item', methods: ['DELETE'])]
    public function deleteItem(
        int $id,
        EntityManagerInterface $em,
        PanierItemRepository $itemsRepo
    ): JsonResponse {
        $client = $this->getAuthenticatedClient();
        $panier = $this->ensurePanier($em, $client);

        /** @var PanierItem|null $item */
        $item = $itemsRepo->find($id);
        if (!$item || $item->getPanier()->getId() !== $panier->getId()) {
            return $this->json(['error' => 'Item introuvable'], 404);
        }

        $em->remove($item);
        $panier->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json($this->mapPanier($panier));
    }

    // ----------------- Helpers -----------------

    // 401 si pas connecté, 403 si pas de profil client 
    private function getAuthenticatedClient(): Client
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new HttpException(401, 'Authentification requise (Bearer token).');
        }
        $client = $user->getClient();
        if (!$client) {
            throw new HttpException(403, 'Profil client requis.');
        }
        return $client;
    }

    // Crée un panier si le client n'en a pas encore 
    private function ensurePanier(EntityManagerInterface $em, Client $client): Panier
    {
        $panier = $client->getPanier();
        if (!$panier) {
            $panier = (new Panier())
                ->setClient($client)
                ->setUpdatedAt(new \DateTimeImmutable());
            $em->persist($panier);
            $em->flush();
        }
        return $panier;
    }

    // Transforme un Panier en JSON sans boucles 
    private function mapPanier(Panier $panier): array
    {
        $items = $this->panierItemRepo->findBy(['panier' => $panier]);

        $rows  = [];
        $total = 0.0;

        /** @var PanierItem $it */
        foreach ($items as $it) {
            $rowTotal = (float)$it->getUnitPrice() * $it->getQuantity();
            $total += $rowTotal;

            $p = $it->getProduit();
            $cat = $p->getCategory();
            $ens = $p->getEnseigne();

            // Retour du produit complet avec category et enseigne
            $rows[] = [
                'id'        => $it->getId(),
                'produit'   => [
                    'id'          => $p->getId(),
                    'name'        => $p->getName(),
                    'description' => $p->getDescription(),
                    'price'       => $p->getPrice(),
                    'imageUrl'    => $p->getImageUrl(),
                    'stock'       => $p->getStock(),
                    'isAvailable' => $p->isAvailable(),
                    'createdAt'   => $p->getCreatedAt()->format(DATE_ATOM),
                    'category'    => $cat ? [
                        'id'          => $cat->getId(),
                        'name'        => $cat->getName(),
                        'slug'        => $cat->getSlug(),
                        'description' => $cat->getDescription(),
                        'position'    => $cat->getPosition(),
                        'isActive'    => $cat->isActive(),
                    ] : null,
                    'categoryId'  => $cat ? $cat->getId() : null,
                    'enseigne'    => $ens ? [
                        'id'                     => $ens->getId(),
                        'tradeName'              => $ens->getTradeName(),
                        'address'                => $ens->getAddress(),
                        'isOpen'                 => $ens->isOpen(),
                        'avgPreparationsMinutes' => $ens->getAvgPreparationsMinutes(),
                    ] : null,
                    'enseigneId'  => $ens ? $ens->getId() : null,
                ],
                'quantity'  => $it->getQuantity(),
                'unitPrice' => $it->getUnitPrice(),
                'total'     => number_format($rowTotal, 2, '.', ''),
            ];
        }

        return [
            'id'        => $panier->getId(),
            'updatedAt' => $panier->getUpdatedAt()->format(DATE_ATOM),
            'items'     => $rows,
            'total'     => number_format($total, 2, '.', ''),
        ];
    }
}