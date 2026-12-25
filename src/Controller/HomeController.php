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

    #[Route('/nosotros', name: 'app_nosotros')]
    public function nosotros(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'Nosotros',
            'pagina' => 'nosotros',
        ]);
    }

    #[Route('/contacto', name: 'app_contacto')]
    public function contacto(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'Contacto',
            'pagina' => 'contacto',
        ]);
    }
}
