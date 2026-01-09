<?php

namespace App\EventSubscriber;

use App\Service\CspNonceGenerator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Subscriber pour ajouter les en-têtes Content Security Policy (CSP)
 * 
 * Cette politique de sécurité permet de :
 * - Charger toutes les ressources (images, polices, styles) uniquement depuis la même origine
 * - Autoriser les scripts JavaScript depuis la même origine ou depuis https://trusted.cdn.com
 */
class ContentSecurityPolicySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private CspNonceGenerator $nonceGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        // Ne traiter que les requêtes principales
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();

        // Récupérer le nonce partagé (même instance que celle utilisée par Twig)
        $nonce = $this->nonceGenerator->getNonce();

        // Définir la politique CSP avec nonce (plus sécurisé que unsafe-inline)
        $cspDirectives = [
            "default-src 'self'",                           // Par défaut, seulement la même origine
            "script-src 'self' https://trusted.cdn.com https://cdn.jsdelivr.net 'nonce-{$nonce}'",  // Scripts avec nonce
            "style-src 'self' https://cdn.jsdelivr.net 'nonce-{$nonce}'",   // Styles avec nonce
            "img-src 'self' data:",                         // Images depuis même origine et data URIs
            "font-src 'self' https://cdn.jsdelivr.net",     // Polices depuis même origine et Bootstrap CDN
            "connect-src 'self' https://cdn.jsdelivr.net",  // Connexions AJAX + source maps Bootstrap
            "frame-ancestors 'self'",                       // Empêcher l'inclusion dans des iframes externes
            "form-action 'self'",                           // Les formulaires ne peuvent soumettre qu'à la même origine
            "base-uri 'self'",                              // Restreindre les URLs de base
        ];

        $cspHeader = implode('; ', $cspDirectives);

        // Ajouter l'en-tête CSP
        $response->headers->set('Content-Security-Policy', $cspHeader);
        
        // Ajouter d'autres en-têtes de sécurité recommandés
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
