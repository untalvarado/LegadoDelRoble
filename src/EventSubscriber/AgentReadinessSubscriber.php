<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Mejora la compatibilidad con agentes de IA (GEO / Agent Readiness):
 * 1. Emite cabeceras HTTP Link (RFC 8288) apuntando a /llms.txt, /sitemap.xml y /.well-known/mcp/server-card.json.
 * 2. Sirve una representación limpia en Markdown cuando un agente envía "Accept: text/markdown".
 */
class AgentReadinessSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -10],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();
        $path = $request->getPathInfo();

        // Excluir panel admin, autenticación, profiler y APIs
        if (
            str_starts_with($path, '/admin')
            || str_starts_with($path, '/ingresar')
            || str_starts_with($path, '/_')
            || str_starts_with($path, '/api')
            || str_starts_with($path, '/mcp')
            || str_starts_with($path, '/.well-known')
        ) {
            return;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($response->getStatusCode() !== 200 || !str_contains($contentType, 'text/html')) {
            return;
        }

        // 1. Cabecera RFC 8288 Link con recursos estructurados para agentes
        $llmsUrl = $this->urlGenerator->generate('app_llms_txt');
        $sitemapUrl = $this->urlGenerator->generate('app_sitemap');
        $mcpCardUrl = $this->urlGenerator->generate('app_mcp_server_card');

        $response->headers->set('Link', implode(', ', [
            sprintf('<%s>; rel="alternate"; type="text/markdown"; title="LLMs summary"', $llmsUrl),
            sprintf('<%s>; rel="sitemap"; type="application/xml"', $sitemapUrl),
            sprintf('<%s>; rel="describedby"; type="application/json"; title="MCP Server Card"', $mcpCardUrl),
        ]), false);
        $response->headers->set('Vary', 'Accept', false);

        // 2. Negociación de contenido: si el cliente pide explícitamente text/markdown (y no prefiere text/html)
        $accept = strtolower((string) $request->headers->get('Accept', ''));
        if ($request->isMethod('GET') && $this->prefersMarkdown($accept)) {
            $markdown = $this->htmlToCleanMarkdown((string) $response->getContent(), $request->getUri());
            $mdResponse = new Response($markdown, 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Vary' => 'Accept',
                'Link' => $response->headers->get('Link'),
            ]);
            $event->setResponse($mdResponse);
        }
    }

    private function prefersMarkdown(string $accept): bool
    {
        if (!str_contains($accept, 'text/markdown')) {
            return false;
        }

        if (!str_contains($accept, 'text/html')) {
            return true;
        }

        // Si ambos están presentes, verificar si text/markdown aparece antes que text/html
        return strpos($accept, 'text/markdown') < strpos($accept, 'text/html');
    }

    private function htmlToCleanMarkdown(string $html, string $url): string
    {
        $title = 'El Legado del Roble';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        // Extraer contenido principal dentro de <main>...</main>
        $main = $html;
        if (preg_match('/<main[^>]*>(.*?)<\/main>/is', $html, $m)) {
            $main = $m[1];
        }

        // Quitar scripts, estilos y SVGs
        $main = preg_replace('/<(script|style|svg|noscript)[^>]*>.*?<\/\1>/is', '', $main) ?? $main;

        // Convertir encabezados, enlaces y listas básicos a Markdown legible
        $main = preg_replace('/<h1[^>]*>(.*?)<\/h1>/is', "\n# $1\n\n", $main) ?? $main;
        $main = preg_replace('/<h2[^>]*>(.*?)<\/h2>/is', "\n## $1\n\n", $main) ?? $main;
        $main = preg_replace('/<h3[^>]*>(.*?)<\/h3>/is', "\n### $1\n\n", $main) ?? $main;
        $main = preg_replace('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '[$2]($1)', $main) ?? $main;
        $main = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $main) ?? $main;
        $main = preg_replace('/<(?:p|div|section|article|br|dt|dd|tr)[^>]*>/i', "\n", $main) ?? $main;

        $text = strip_tags($main);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n[ \t]+/', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return sprintf(
            "---\ntitle: \"%s\"\nsource: %s\nformat: text/markdown\n---\n\n%s\n",
            str_replace('"', '\"', $title),
            $url,
            trim($text)
        );
    }
}
