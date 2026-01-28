<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeocodingService
{
    private const NOMINATIM_URL = 'https://nominatim.openstreetmap.org';

    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    /**
     * Géocoder une adresse (adresse → coordonnées)
     */
    public function geocode(string $address): ?array
    {
        if (empty($address)) {
            return null;
        }

        try {
            $response = $this->httpClient->request('GET', self::NOMINATIM_URL . '/search', [
                'query' => [
                    'q' => $address,
                    'format' => 'json',
                    'limit' => 1,
                    'countrycodes' => 'sn', // Limiter au Sénégal
                    'addressdetails' => 1,
                ],
                'headers' => [
                    'User-Agent' => 'SENT-App/1.0',
                ],
            ]);

            $data = $response->toArray();
            
            if (empty($data)) {
                return null;
            }

            return [
                'latitude' => (float) $data[0]['lat'],
                'longitude' => (float) $data[0]['lon'],
                'display_name' => $data[0]['display_name'],
            ];
        } catch (\Exception $e) {
            // Log l'erreur si nécessaire
            return null;
        }
    }

    /**
     * Reverse geocoding (coordonnées → adresse)
     */
    public function reverseGeocode(float $lat, float $lng): ?string
    {
        try {
            $response = $this->httpClient->request('GET', self::NOMINATIM_URL . '/reverse', [
                'query' => [
                    'lat' => $lat,
                    'lon' => $lng,
                    'format' => 'json',
                    'addressdetails' => 1,
                ],
                'headers' => [
                    'User-Agent' => 'SENT-App/1.0',
                ],
            ]);

            $data = $response->toArray();
            
            return $data['display_name'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Rechercher des lieux
     */
    public function searchPlaces(string $query, int $limit = 5): array
    {
        if (strlen($query) < 3) {
            return [];
        }

        try {
            $response = $this->httpClient->request('GET', self::NOMINATIM_URL . '/search', [
                'query' => [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => $limit,
                    'countrycodes' => 'sn',
                    'addressdetails' => 1,
                ],
                'headers' => [
                    'User-Agent' => 'SENT-App/1.0',
                ],
            ]);

            $data = $response->toArray();
            
            return array_map(fn($item) => [
                'display_name' => $item['display_name'],
                'latitude' => (float) $item['lat'],
                'longitude' => (float) $item['lon'],
            ], $data);
        } catch (\Exception $e) {
            return [];
        }
    }
}