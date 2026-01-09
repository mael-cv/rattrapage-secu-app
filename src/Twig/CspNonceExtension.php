<?php

namespace App\Twig;

use App\Service\CspNonceGenerator;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Extension Twig pour fournir le nonce CSP dans les templates
 * 
 * Cette extension permet d'utiliser {{ csp_nonce() }} dans les templates
 * pour obtenir le nonce partagé avec le ContentSecurityPolicySubscriber
 */
class CspNonceExtension extends AbstractExtension
{
    public function __construct(
        private CspNonceGenerator $nonceGenerator
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('csp_nonce', [$this, 'getCspNonce']),
        ];
    }

    public function getCspNonce(): string
    {
        return $this->nonceGenerator->getNonce();
    }
}
