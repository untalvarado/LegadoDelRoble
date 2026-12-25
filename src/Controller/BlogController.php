<?php

namespace App\Controller;

use App\Entity\ArticuloBlog;
use App\Repository\ArticuloBlogRepository;
use App\Repository\CategoriaBlogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BlogController extends AbstractController
{
    #[Route('/blog', name: 'app_blog')]
    public function index(
        Request $request,
        ArticuloBlogRepository $articuloRepository,
        CategoriaBlogRepository $categoriaRepository,
    ): Response {
        $categoriaSlug = trim((string) $request->query->get('categoria', ''));
        $busqueda = trim((string) $request->query->get('q', ''));

        $categorias = $categoriaRepository->findActivas();
        $categoriaActiva = $categoriaSlug !== ''
            ? $categoriaRepository->findOneBy(['slug' => $categoriaSlug, 'activa' => true])
            : null;

        $articulos = $articuloRepository->findPublicados($categoriaActiva, $busqueda !== '' ? $busqueda : null);

        return $this->render('blog/index.html.twig', [
            'articulos' => $articulos,
            'categorias' => $categorias,
            'categoria_activa' => $categoriaActiva,
            'busqueda' => $busqueda,
        ]);
    }

    #[Route('/blog/{slug}', name: 'app_blog_detalle')]
    public function detalle(
        string $slug,
        ArticuloBlogRepository $articuloRepository,
    ): Response {
        $articulo = $articuloRepository->findOneBy(['slug' => $slug]);

        if ($articulo === null || (!$articulo->isPublicado() && !$this->isGranted('ROLE_EDITOR'))) {
            throw $this->createNotFoundException('Artículo no encontrado.');
        }

        $recientes = $articuloRepository->findRecientesExcluyendo((int) $articulo->getId(), 3);

        return $this->render('blog/detalle.html.twig', [
            'articulo' => $articulo,
            'recientes' => $recientes,
        ]);
    }
}
