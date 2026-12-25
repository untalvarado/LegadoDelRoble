<?php

namespace App\Controller;

use App\Entity\Siembra;
use App\Repository\FotoGaleriaRepository;
use App\Repository\SiembraRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MapaController extends AbstractController
{
    #[Route('/mapa', name: 'app_mapa')]
    public function index(SiembraRepository $siembraRepository): Response
    {
        $resumen = $siembraRepository->obtenerResumenImpacto();

        return $this->render('mapa/index.html.twig', [
            'resumen' => $resumen,
        ]);
    }

    #[Route('/mapa/siembra/{id}', name: 'app_mapa_detalle', requirements: ['id' => '\d+'])]
    public function detalle(Siembra $siembra, FotoGaleriaRepository $fotoRepository): Response
    {
        if (!$siembra->isPublicado() && !$this->isGranted('ROLE_GESTOR_CAMPO')) {
            throw $this->createNotFoundException('Esta jornada de siembra no está disponible.');
        }

        return $this->render('mapa/detalle.html.twig', [
            'siembra' => $siembra,
            'fotos_galeria' => $fotoRepository->findPublicadasPorSiembra($siembra),
        ]);
    }

    #[Route('/api/siembras', name: 'api_siembras', methods: ['GET'])]
    public function apiSiembras(SiembraRepository $siembraRepository): JsonResponse
    {
        $siembras = $siembraRepository->findPublicadas();
        $data = [];

        foreach ($siembras as $siembra) {
            $data[] = [
                'id' => $siembra->getId(),
                'nombreLugar' => $siembra->getNombreLugar(),
                'municipio' => $siembra->getMunicipio() ?: 'Boyacá',
                'fechaSiembra' => $siembra->getFechaSiembra()->format('Y-m-d'),
                'fechaLegible' => $siembra->getFechaSiembra()->format('d/m/Y'),
                'anio' => (int) $siembra->getFechaSiembra()->format('Y'),
                'numeroPlantas' => $siembra->getNumeroPlantas(),
                'especiePrincipal' => $siembra->getEspeciePrincipal(),
                'lat' => $siembra->getLatitudFloat(),
                'lng' => $siembra->getLongitudFloat(),
                'imagen' => $siembra->getImagenPublicPath() ? '/' . ltrim($siembra->getImagenPublicPath(), '/') : null,
                'tieneVideos' => count($siembra->getVideosYoutubeLista()) > 0,
                'detalleUrl' => $this->generateUrl('app_mapa_detalle', ['id' => $siembra->getId()]),
                'googleMapsUrl' => $siembra->getGoogleMapsNavUrl(),
            ];
        }

        return $this->json([
            'totalJornadas' => count($data),
            'siembras' => $data,
        ]);
    }
}
