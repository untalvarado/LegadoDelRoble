<?php

namespace App\Controller;

use App\Entity\SolicitudEmpresa;
use App\Repository\SiembraRepository;
use App\Service\NotificacionMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ComunidadEmpresasController extends AbstractController
{
    #[Route('/comunidad', name: 'app_comunidad', methods: ['GET'])]
    public function comunidad(SiembraRepository $siembraRepository): Response
    {
        return $this->render('comunidad/index.html.twig', [
            'impacto' => $siembraRepository->obtenerResumenImpacto(),
        ]);
    }

    #[Route('/empresas', name: 'app_empresas', methods: ['GET', 'POST'])]
    public function empresas(
        Request $request,
        SiembraRepository $siembraRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        NotificacionMailer $notificacionMailer,
    ): Response {
        $errores = [];
        $enviado = false;
        $valores = [
            'empresa' => '',
            'contacto' => '',
            'email' => '',
            'telefono' => '',
            'tipo_interes' => 'compensacion_ecologica',
            'cantidad_arboles' => '',
            'mensaje' => '',
        ];

        if ($request->isMethod('POST')) {
            $valores = [
                'empresa' => trim((string) $request->request->get('empresa', '')),
                'contacto' => trim((string) $request->request->get('contacto', '')),
                'email' => trim((string) $request->request->get('email', '')),
                'telefono' => trim((string) $request->request->get('telefono', '')),
                'tipo_interes' => (string) $request->request->get('tipo_interes', 'compensacion_ecologica'),
                'cantidad_arboles' => trim((string) $request->request->get('cantidad_arboles', '')),
                'mensaje' => trim((string) $request->request->get('mensaje', '')),
            ];

            if (!$this->isCsrfTokenValid('solicitud_b2b', (string) $request->request->get('_token'))) {
                $errores[] = 'Token de seguridad expirado. Por favor envía el formulario nuevamente.';
            } else {
                $solicitud = (new SolicitudEmpresa())
                    ->setEmpresaNombre($valores['empresa'])
                    ->setContactoNombre($valores['contacto'])
                    ->setContactoEmail($valores['email'])
                    ->setContactoTelefono($valores['telefono'])
                    ->setTipoInteres($valores['tipo_interes'])
                    ->setCantidadEstimadaArboles($valores['cantidad_arboles'] !== '' ? (int) $valores['cantidad_arboles'] : null)
                    ->setMensaje($valores['mensaje']);

                $violations = $validator->validate($solicitud);
                if (count($violations) > 0) {
                    foreach ($violations as $v) {
                        $errores[] = $v->getMessage();
                    }
                } else {
                    $entityManager->persist($solicitud);
                    $entityManager->flush();
                    $notificacionMailer->notificarSolicitudEmpresa($solicitud);
                    $enviado = true;
                    $valores = [
                        'empresa' => '',
                        'contacto' => '',
                        'email' => '',
                        'telefono' => '',
                        'tipo_interes' => 'compensacion_ecologica',
                        'cantidad_arboles' => '',
                        'mensaje' => '',
                    ];
                }
            }
        }

        return $this->render('empresas/index.html.twig', [
            'impacto' => $siembraRepository->obtenerResumenImpacto(),
            'tipos_interes' => SolicitudEmpresa::TIPOS_INTERES,
            'valores' => $valores,
            'errores' => $errores,
            'enviado' => $enviado,
        ]);
    }
}
