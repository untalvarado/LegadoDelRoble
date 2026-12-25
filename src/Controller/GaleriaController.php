<?php

namespace App\Controller;

use App\Repository\AlbumGaleriaRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GaleriaController extends AbstractController
{
    #[Route('/galeria', name: 'app_galeria')]
    public function index(AlbumGaleriaRepository $albumRepository): Response
    {
        $albumes = $albumRepository->findPublicadosConFotos();

        return $this->render('galeria/index.html.twig', [
            'albumes' => $albumes,
        ]);
    }

    #[Route('/galeria/{slug}', name: 'app_galeria_album')]
    public function album(string $slug, AlbumGaleriaRepository $albumRepository): Response
    {
        $album = $albumRepository->findOneBy(['slug' => $slug]);

        if ($album === null || (!$album->isPublicado() && !$this->isGranted('ROLE_GESTOR_CAMPO'))) {
            throw $this->createNotFoundException('Álbum no encontrado.');
        }

        $fotos = [];
        foreach ($album->getFotos() as $foto) {
            if ($foto->isPublicado() && $foto->getArchivoPublicPath()) {
                $fotos[] = $foto;
            }
        }

        return $this->render('galeria/album.html.twig', [
            'album' => $album,
            'fotos' => $fotos,
        ]);
    }
}
