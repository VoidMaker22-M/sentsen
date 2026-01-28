<?php

namespace App\Service;

/**
 * Service pour générer les codes de sécurité des commandes
 * - QR Code : hash unique pour identifier la commande
 * - PIN Code : code à 4 ou 6 chiffres pour la validation par le livreur
 */
class SecurityCodeGenerator
{
    /**
     * Génère un code QR unique pour une commande
     * Format: Base64 encodé du hash SHA256 de l'ID + timestamp + random
     * 
     * @param int $commandeId L'ID de la commande
     * @return string Le code QR (64 caractères)
     */
    public function generateQrCode(int $commandeId): string
    {
        $data = sprintf(
            'CMD-%d-%d-%s',
            $commandeId,
            time(),
            bin2hex(random_bytes(8))
        );
        
        // Hash SHA256 puis encode en base64 URL-safe
        $hash = hash('sha256', $data);
        return substr(base64_encode($hash), 0, 64);
    }

    /**
     * Génère un code PIN unique à 6 chiffres
     * Évite les codes comme 000000, 111111, etc.
     * 
     * @param int $commandeId L'ID de la commande (pour le seed)
     * @return string Le code PIN à 6 chiffres
     */
    public function generatePinCode(int $commandeId): string
    {
        $attempts = 0;
        $maxAttempts = 10;
        
        do {
            // Génère un nombre aléatoire entre 100000 et 999999
            $pin = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $attempts++;
            
            // Vérifie que ce n'est pas un code trop simple
        } while ($this->isWeakPin($pin) && $attempts < $maxAttempts);
        
        return $pin;
    }

    /**
     * Vérifie si un PIN est trop faible (tous les chiffres identiques, séquence, etc.)
     * 
     * @param string $pin Le PIN à vérifier
     * @return bool True si le PIN est faible
     */
    private function isWeakPin(string $pin): bool
    {
        // Tous les chiffres identiques (000000, 111111, etc.)
        if (preg_match('/^(\d)\1{5}$/', $pin)) {
            return true;
        }
        
        // Séquences simples (123456, 654321)
        $sequences = ['123456', '234567', '345678', '456789', '654321', '543210'];
        if (in_array($pin, $sequences, true)) {
            return true;
        }
        
        return false;
    }

    /**
     * Valide un code PIN fourni par le client
     * 
     * @param string $providedPin Le PIN fourni
     * @param string $storedPin Le PIN stocké en base
     * @return bool True si le PIN est valide
     */
    public function validatePin(string $providedPin, string $storedPin): bool
    {
        // Comparaison sécurisée pour éviter les timing attacks
        return hash_equals($storedPin, $providedPin);
    }

    /**
     * Valide un code QR fourni par le livreur
     * 
     * @param string $providedQr Le QR code fourni
     * @param string $storedQr Le QR code stocké en base
     * @return bool True si le QR code est valide
     */
    public function validateQrCode(string $providedQr, string $storedQr): bool
    {
        // Comparaison sécurisée
        return hash_equals($storedQr, $providedQr);
    }
}