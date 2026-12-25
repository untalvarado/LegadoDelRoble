<?php

namespace App\Controller;

use App\Repository\SiembraRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(SiembraRepository $siembraRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'impacto' => $siembraRepository->obtenerResumenImpacto(),
        ]);
    }

    #[Route('/general-robleton', name: 'app_general_robleton')]
    #[Route('/nosotros', name: 'app_nosotros')]
    public function generalRobleton(): Response
    {
        return $this->render('pages/pagina_bloques.html.twig', [
            'titulo' => 'El General Robleton — Sobre Nosotros',
            'pagina' => 'general_robleton',
        ]);
    }

    #[Route('/contacto', name: 'app_contacto')]
    public function contacto(): Response
    {
        return $this->render('pages/contacto.html.twig');
    }

    #[Route('/terminos', name: 'app_terminos')]
    public function terminos(): Response
    {
        return $this->render('pages/terminos.html.twig');
    }
}
