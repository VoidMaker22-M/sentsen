<?php

namespace App\Controller;

use App\Entity\Adresse;
use App\Entity\Client;
use App\Entity\User;
use App\Repository\AdresseRepository;
use App\Service\ApiResponseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/addresses')]
#[IsGranted('ROLE_CLIENT')]
class AdresseController extends AbstractController
{
    public function __construct(
        private AdresseRepository $addressRepository,
        private EntityManagerInterface $em,
        private ApiResponseService $apiResponse
    ) {}

    // GET /api/addresses
    #[Route('', name: 'api_addresses_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $client = $this->requireClient();
        
        $addresses = $this->addressRepository->findBy(
            ['client' => $client],
            ['isDefault' => 'DESC', 'createdAt' => 'DESC']
        );

        $data = array_map(fn(Adresse $a) => $this->formatAddress($a), $addresses);

        return $this->apiResponse->success(['items' => $data]);
    }

    // GET /api/addresses/{id}
    #[Route('/{id<\d+>}', name: 'api_addresses_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $client = $this->requireClient();
        $address = $this->addressRepository->find($id);

        if (!$address || $address->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Adresse');
        }

        return $this->apiResponse->success($this->formatAddress($address));
    }

    // POST /api/addresses
    #[Route('', name: 'api_addresses_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $client = $this->requireClient();
        $data = $request->toArray();

        // Validation
        $errors = $this->validateAddressData($data);
        if (!empty($errors)) {
            return $this->apiResponse->error(implode(', ', $errors), 422);
        }

        $address = new Adresse();
        $address->setClient($client);
        $address->setLabel($data['label']);
        $address->setFullAddress($data['fullAddress']);
        $address->setLatitude((float)$data['latitude']);
        $address->setLongitude((float)$data['longitude']);
        
        // Si c'est la première adresse, la mettre par défaut
        $existingAddresses = $this->addressRepository->findBy(['client' => $client]);
        $isFirstAddress = empty($existingAddresses);
        
        $isDefault = ($data['isDefault'] ?? $isFirstAddress) === true;
        
        if ($isDefault) {
            // Retirer le flag par défaut des autres adresses
            foreach ($existingAddresses as $existing) {
                $existing->setIsDefault(false);
            }
        }
        
        $address->setIsDefault($isDefault);

        $this->em->persist($address);
        $this->em->flush();

        return $this->apiResponse->created(
            $this->formatAddress($address),
            'Adresse créée avec succès'
        );
    }

    // PATCH /api/addresses/{id}
    #[Route('/{id<\d+>}', name: 'api_addresses_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $client = $this->requireClient();
        $address = $this->addressRepository->find($id);

        if (!$address || $address->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Adresse');
        }

        $data = $request->toArray();

        // Validation
        $errors = $this->validateAddressData($data);
        if (!empty($errors)) {
            return $this->apiResponse->error(implode(', ', $errors), 422);
        }

        $address->setLabel($data['label']);
        $address->setFullAddress($data['fullAddress']);
        $address->setLatitude((float)$data['latitude']);
        $address->setLongitude((float)$data['longitude']);

        if (isset($data['isDefault']) && $data['isDefault'] === true) {
            $this->addressRepository->setAsDefault($address);
        }

        $this->em->flush();

        return $this->apiResponse->success(
            $this->formatAddress($address),
            'Adresse mise à jour'
        );
    }

    // POST /api/addresses/{id}/set-default
    #[Route('/{id<\d+>}/set-default', name: 'api_addresses_set_default', methods: ['POST'])]
    public function setDefault(int $id): JsonResponse
    {
        $client = $this->requireClient();
        $address = $this->addressRepository->find($id);

        if (!$address || $address->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Adresse');
        }

        $this->addressRepository->setAsDefault($address);

        return $this->apiResponse->success(
            $this->formatAddress($address),
            'Adresse définie par défaut'
        );
    }

    // DELETE /api/addresses/{id}
    #[Route('/{id<\d+>}', name: 'api_addresses_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $client = $this->requireClient();
        $address = $this->addressRepository->find($id);

        if (!$address || $address->getClient()->getId() !== $client->getId()) {
            return $this->apiResponse->notFound('Adresse');
        }

        // Si c'est l'adresse par défaut, définir une autre comme par défaut
        if ($address->isDefault()) {
            $otherAddresses = $this->addressRepository->findBy(
                ['client' => $client],
                ['createdAt' => 'DESC']
            );
            
            foreach ($otherAddresses as $other) {
                if ($other->getId() !== $address->getId()) {
                    $other->setIsDefault(true);
                    break;
                }
            }
        }

        $this->em->remove($address);
        $this->em->flush();

        return $this->apiResponse->success(null, 'Adresse supprimée');
    }

    // =============== HELPERS ===============

    private function requireClient(): Client
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Auth requise');
        }
        $client = $user->getClient();
        if (!$client) {
            throw $this->createAccessDeniedException('Profil client requis');
        }
        return $client;
    }

    private function formatAddress(Adresse $address): array
    {
        return [
            'id' => $address->getId(),
            'label' => $address->getLabel(),
            'fullAddress' => $address->getFullAddress(),
            'latitude' => $address->getLatitude(),
            'longitude' => $address->getLongitude(),
            'isDefault' => $address->isDefault(),
            'createdAt' => $address->getCreatedAt()->format(DATE_ATOM),
        ];
    }

    private function validateAddressData(array $data): array
    {
        $errors = [];

        if (empty($data['label']) || strlen(trim($data['label'])) === 0) {
            $errors[] = 'Le libellé est requis';
        }

        if (empty($data['fullAddress']) || strlen(trim($data['fullAddress'])) === 0) {
            $errors[] = 'L\'adresse complète est requise';
        }

        if (!isset($data['latitude']) || !is_numeric($data['latitude'])) {
            $errors[] = 'La latitude est requise';
        }

        if (!isset($data['longitude']) || !is_numeric($data['longitude'])) {
            $errors[] = 'La longitude est requise';
        }

        return $errors;
    }
}