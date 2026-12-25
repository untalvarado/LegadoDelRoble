<?php

namespace App\Controller;

use App\Repository\ArticuloBlogRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\SiembraRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class McpController extends AbstractController
{
    #[Route('/.well-known/mcp/server-card.json', name: 'app_mcp_server_card', methods: ['GET'])]
    public function serverCard(ConfiguracionSitioRepository $configRepository): JsonResponse
    {
        $sitio = $configRepository->obtenerActual();
        $endpoint = $this->generateUrl('app_mcp_endpoint', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $homeUrl = $this->generateUrl('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL);
        $llmsUrl = $this->generateUrl('app_llms_txt', [], UrlGeneratorInterface::ABSOLUTE_URL);

        $card = [
            'name' => 'el-legado-del-roble',
            'version' => '1.0.0',
            'serverInfo' => [
                'name' => 'el-legado-del-roble',
                'title' => $sitio->getNombreSitio(),
                'version' => '1.0.0',
                'description' => $sitio->getDescripcionSeo(),
                'websiteUrl' => $homeUrl,
            ],
            'protocolVersion' => '2025-03-26',
            'endpoint' => $endpoint,
            'transport' => [
                'type' => 'streamable-http',
                'endpoint' => $endpoint,
            ],
            'authentication' => [
                'required' => false,
            ],
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
            ],
            'tools' => [
                [
                    'name' => 'resumen_impacto',
                    'description' => 'Devuelve el número verificado de robles andinos sembrados y jornadas georreferenciadas en Boyacá, Colombia.',
                    'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                ],
                [
                    'name' => 'listar_siembras',
                    'description' => 'Lista las jornadas de siembra publicadas en El Mapa del Legado con fecha, municipio, especie, cantidad y coordenadas GPS.',
                    'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                ],
                [
                    'name' => 'listar_articulos_blog',
                    'description' => 'Lista los artículos publicados en El Diario de Robleton con título, fecha, extracto y URL.',
                    'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                ],
            ],
            'resources' => [
                [
                    'uri' => $llmsUrl,
                    'name' => 'llms.txt',
                    'description' => 'Resumen estructurado en Markdown de El Legado del Roble.',
                    'mimeType' => 'text/markdown',
                ],
            ],
        ];

        $response = new JsonResponse($card, 200);
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Cache-Control', 'public, max-age=3600');

        return $response;
    }

    #[Route('/mcp', name: 'app_mcp_endpoint', methods: ['GET', 'POST', 'OPTIONS'])]
    public function endpoint(
        Request $request,
        ConfiguracionSitioRepository $configRepository,
        SiembraRepository $siembraRepository,
        ArticuloBlogRepository $articuloRepository,
    ): JsonResponse {
        $corsHeaders = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Accept, Mcp-Session-Id',
        ];

        if ($request->isMethod('OPTIONS') || $request->isMethod('GET')) {
            return new JsonResponse([
                'name' => 'el-legado-del-roble',
                'version' => '1.0.0',
                'serverCard' => $this->generateUrl('app_mcp_server_card', [], UrlGeneratorInterface::ABSOLUTE_URL),
                'transport' => 'streamable-http',
            ], 200, $corsHeaders);
        }

        $body = json_decode((string) $request->getContent(), true);
        if (!is_array($body) || !isset($body['method'])) {
            return new JsonResponse([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32600, 'message' => 'Invalid JSON-RPC request'],
            ], 400, $corsHeaders);
        }

        $id = $body['id'] ?? null;
        $method = (string) $body['method'];
        $sitio = $configRepository->obtenerActual();

        if ($method === 'initialize') {
            return new JsonResponse([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'protocolVersion' => '2025-03-26',
                    'capabilities' => [
                        'tools' => ['listChanged' => false],
                        'resources' => ['subscribe' => false, 'listChanged' => false],
                    ],
                    'serverInfo' => [
                        'name' => 'el-legado-del-roble',
                        'version' => '1.0.0',
                    ],
                ],
            ], 200, $corsHeaders);
        }

        if ($method === 'notifications/initialized') {
            return new JsonResponse(null, 204, $corsHeaders);
        }

        if ($method === 'tools/list') {
            return new JsonResponse([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'tools' => [
                        [
                            'name' => 'resumen_impacto',
                            'description' => 'Devuelve el total de robles andinos sembrados y jornadas georreferenciadas.',
                            'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                        ],
                        [
                            'name' => 'listar_siembras',
                            'description' => 'Lista todas las jornadas de siembra publicadas con sus coordenadas GPS.',
                            'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                        ],
                        [
                            'name' => 'listar_articulos_blog',
                            'description' => 'Lista los artículos publicados en El Diario de Robleton.',
                            'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
                        ],
                    ],
                ],
            ], 200, $corsHeaders);
        }

        if ($method === 'tools/call') {
            $toolName = (string) ($body['params']['name'] ?? '');
            $payload = match ($toolName) {
                'resumen_impacto' => [
                    'organizacion' => $sitio->getNombreSitio(),
                    'resumen' => $siembraRepository->obtenerResumenImpacto(),
                    'region' => 'Boyacá, Colombia',
                    'especiePrincipal' => 'Roble andino (Quercus humboldtii)',
                ],
                'listar_siembras' => array_map(fn ($s) => [
                    'id' => $s->getId(),
                    'lugar' => $s->getNombreLugar(),
                    'municipio' => $s->getMunicipio(),
                    'fecha' => $s->getFechaSiembra()->format('Y-m-d'),
                    'plantas' => $s->getNumeroPlantas(),
                    'especie' => $s->getEspeciePrincipal(),
                    'latitud' => $s->getLatitudFloat(),
                    'longitud' => $s->getLongitudFloat(),
                    'url' => $this->generateUrl('app_mapa_detalle', ['id' => $s->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                ], $siembraRepository->findPublicadas()),
                'listar_articulos_blog' => array_map(fn ($a) => [
                    'titulo' => $a->getTitulo(),
                    'fecha' => $a->getPublicadoEn()->format('Y-m-d'),
                    'autor' => $a->getAutorNombre(),
                    'extracto' => $a->getExtracto(),
                    'url' => $this->generateUrl('app_blog_detalle', ['slug' => $a->getSlug()], UrlGeneratorInterface::ABSOLUTE_URL),
                ], $articuloRepository->findPublicados()),
                default => null,
            };

            if ($payload === null) {
                return new JsonResponse([
                    'jsonrpc' => '2.0',
                    'id' => $id,
                    'error' => ['code' => -32602, 'message' => 'Unknown tool: ' . $toolName],
                ], 200, $corsHeaders);
            }

            return new JsonResponse([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]],
                ],
            ], 200, $corsHeaders);
        }

        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => -32601, 'message' => 'Method not found: ' . $method],
        ], 200, $corsHeaders);
    }
}
