<?php

namespace App\Controller;

use App\Repository\BloqueContenidoRepository;
use App\Repository\PaginaRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PaginaController extends AbstractController
{
    #[Route('/{slug}', name: 'app_pagina_dinamica', requirements: ['slug' => '[a-z0-9-]+'], priority: -50)]
    public function ver(
        string $slug,
        PaginaRepository $paginaRepository,
        BloqueContenidoRepository $bloqueRepository,
    ): Response {
        $pagina = $paginaRepository->findOneBy(['slug' => $slug]);

        if ($pagina === null || (!$pagina->isPublicada() && !$this->isGranted('ROLE_EDITOR'))) {
            throw $this->createNotFoundException('Página no encontrada.');
        }

        $bloques = $bloqueRepository->findActivosPorPaginaPersonalizada($pagina);

        return $this->render('pages/pagina_dinamica.html.twig', [
            'pagina_entidad' => $pagina,
            'bloques_personalizados' => $bloques,
        ]);
    }
}
