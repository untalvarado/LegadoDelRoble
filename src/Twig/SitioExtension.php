<?php

namespace App\Twig;

use App\Entity\BloqueContenido;
use App\Entity\ConfiguracionSitio;
use App\Entity\ElementoMenu;
use App\Repository\ArticuloBlogRepository;
use App\Repository\BloqueContenidoRepository;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\ElementoMenuRepository;
use App\Repository\FotoGaleriaRepository;
use App\Repository\SiembraRepository;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class SitioExtension extends AbstractExtension
{
    private ?ConfiguracionSitio $configCache = null;

    /** @var array<string, list<ElementoMenu>> */
    private array $menuCache = [];

    /** @var array{robles: int, jornadas: int, municipios: int, articulos: int, fotos: int}|null */
    private ?array $metricasCache = null;

    public function __construct(
        private readonly ConfiguracionSitioRepository $configRepository,
        private readonly ElementoMenuRepository $menuRepository,
        private readonly BloqueContenidoRepository $bloqueRepository,
        private readonly SiembraRepository $siembraRepository,
        private readonly ArticuloBlogRepository $articuloRepository,
        private readonly FotoGaleriaRepository $fotoRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sitio_config', $this->getConfig(...)),
            new TwigFunction('sitio_menu', $this->getMenu(...)),
            new TwigFunction('sitio_menu_url', $this->resolveMenuUrl(...)),
            new TwigFunction('sitio_bloques', $this->getBloques(...)),
            new TwigFunction('sitio_metricas', $this->getMetricas(...)),
            new TwigFunction('sitio_valor_indicador', $this->resolverValorIndicador(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('sitio_metricas', $this->resolverMetricasTexto(...)),
        ];
    }

    public function getConfig(): ConfiguracionSitio
    {
        return $this->configCache ??= $this->configRepository->obtenerActual();
    }

    /**
     * @return list<ElementoMenu>
     */
    public function getMenu(string $ubicacion): array
    {
        return $this->menuCache[$ubicacion] ??= $this->menuRepository->findActivosPorUbicacion($ubicacion);
    }

    public function resolveMenuUrl(ElementoMenu $elemento): string
    {
        if ($elemento->getUrlExterna() !== null && $elemento->getUrlExterna() !== '') {
            return $elemento->getUrlExterna();
        }

        if ($elemento->getPaginaPersonalizada() !== null) {
            return $this->urlGenerator->generate('app_pagina_dinamica', [
                'slug' => $elemento->getPaginaPersonalizada()->getSlug(),
            ]);
        }

        if ($elemento->getRutaInterna() !== null && $elemento->getRutaInterna() !== '') {
            try {
                return $this->urlGenerator->generate($elemento->getRutaInterna());
            } catch (\Throwable) {
                return '#';
            }
        }

        return '#';
    }

    /**
     * @return list<BloqueContenido>
     */
    public function getBloques(string $pagina): array
    {
        return $this->bloqueRepository->findActivosPorPagina($pagina);
    }

    /**
     * @return array{robles: int, jornadas: int, municipios: int, articulos: int, fotos: int}
     */
    public function getMetricas(): array
    {
        if ($this->metricasCache !== null) {
            return $this->metricasCache;
        }

        $impacto = $this->siembraRepository->obtenerResumenImpacto();

        return $this->metricasCache = [
            'robles' => $impacto['totalRobles'],
            'jornadas' => $impacto['totalJornadas'],
            'municipios' => $impacto['totalMunicipios'],
            'articulos' => $this->articuloRepository->count(['publicado' => true]),
            'fotos' => $this->fotoRepository->count(['publicado' => true]),
        ];
    }

    public function resolverMetricasTexto(?string $texto): string
    {
        if ($texto === null || $texto === '' || !str_contains($texto, '{')) {
            return (string) $texto;
        }

        $m = $this->getMetricas();

        return strtr($texto, [
            '{robles}' => number_format($m['robles'], 0, ',', '.'),
            '{robles+}' => number_format($m['robles'], 0, ',', '.') . '+',
            '{jornadas}' => (string) $m['jornadas'],
            '{municipios}' => (string) $m['municipios'],
            '{articulos}' => (string) $m['articulos'],
            '{fotos}' => (string) $m['fotos'],
        ]);
    }

    public function resolverValorIndicador(string $etiqueta, string $valor): string
    {
        $resuelto = $this->resolverMetricasTexto($valor);
        if ($resuelto !== $valor) {
            return $resuelto;
        }

        // Compatibilidad automática con el texto inicial antiguo ("219+" / "9") si aún está guardado en BD
        $etiquetaNorm = mb_strtolower(trim($etiqueta));
        $valorNorm = trim($valor);
        $m = $this->getMetricas();

        if (
            in_array($valorNorm, ['219', '219+'], true)
            && (str_contains($etiquetaNorm, 'roble') || str_contains($etiquetaNorm, 'árbol') || str_contains($etiquetaNorm, 'planta'))
        ) {
            return number_format($m['robles'], 0, ',', '.') . (str_ends_with($valorNorm, '+') ? '+' : '');
        }

        if ($valorNorm === '9' && str_contains($etiquetaNorm, 'jornada')) {
            return (string) $m['jornadas'];
        }

        return $resuelto;
    }
}
