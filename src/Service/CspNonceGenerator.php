<?php

namespace App\Service;

/**
 * Service pour générer et stocker un nonce CSP unique par requête
 * 
 * Ce service garantit qu'un seul nonce est utilisé pour toute la requête,
 * partagé entre le ContentSecurityPolicySubscriber et les templates Twig.
 */
class CspNonceGenerator
{
    private ?string $nonce = null;

    /**
     * Génère ou retourne le nonce existant pour cette requête
     */
    public function getNonce(): string
    {
        if ($this->nonce === null) {
            $this->nonce = base64_encode(random_bytes(16));
        }
        
        return $this->nonce;
    }
}
