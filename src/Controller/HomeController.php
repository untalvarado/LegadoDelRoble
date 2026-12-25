<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/general-robleton', name: 'app_general_robleton')]
    public function generalRobleton(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'El General Robleton',
            'pagina' => 'general_robleton',
        ]);
    }

    #[Route('/tienda', name: 'app_tienda')]
    public function tienda(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'Adopta un Roble y Talleres',
            'pagina' => 'tienda',
        ]);
    }

    #[Route('/comunidad', name: 'app_comunidad')]
    public function comunidad(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'Guardianes del Bosque',
            'pagina' => 'comunidad',
        ]);
    }

    #[Route('/empresas', name: 'app_empresas')]
    public function empresas(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'Empresas y Alianzas B2B',
            'pagina' => 'empresas',
        ]);
    }
}
