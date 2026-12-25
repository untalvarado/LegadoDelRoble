<?php

namespace App\Controller;

use App\Entity\Pedido;
use App\Entity\Producto;
use App\Repository\ConfiguracionSitioRepository;
use App\Repository\PedidoRepository;
use App\Repository\ProductoRepository;
use App\Service\ImageOptimizer;
use App\Service\NotificacionMailer;
use App\Service\Payment\ManualLocalPaymentProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TiendaController extends AbstractController
{
    #[Route('/tienda', name: 'app_tienda', methods: ['GET'])]
    public function index(ProductoRepository $productoRepository): Response
    {
        return $this->render('tienda/index.html.twig', [
            'plantulas' => $productoRepository->findActivosPorTipo(Producto::TIPO_PLANTULA),
            'talleres' => $productoRepository->findActivosPorTipo(Producto::TIPO_TALLER),
            'merch' => $productoRepository->findActivosPorTipo(Producto::TIPO_MERCH),
        ]);
    }

    #[Route('/tienda/pedir/{slug}', name: 'app_tienda_pedir', methods: ['GET', 'POST'])]
    public function pedir(
        string $slug,
        Request $request,
        ProductoRepository $productoRepository,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        NotificacionMailer $notificacionMailer,
    ): Response {
        $producto = $productoRepository->findOneBy(['slug' => $slug, 'activo' => true]);
        if ($producto === null) {
            throw $this->createNotFoundException('Producto o taller no encontrado.');
        }

        if ($producto->esExterno() && $producto->getUrlExterna()) {
            return $this->redirect($producto->getUrlExterna());
        }

        $errores = [];
        $valores = [
            'cantidad' => 1,
            'nombre' => '',
            'email' => '',
            'whatsapp' => '',
            'ciudad' => '',
            'notas' => '',
            'metodo_pago' => Pedido::METODO_NEQUI,
        ];

        if ($request->isMethod('POST')) {
            $valores = [
                'cantidad' => max(1, min(200, (int) $request->request->get('cantidad', 1))),
                'nombre' => trim((string) $request->request->get('nombre', '')),
                'email' => trim((string) $request->request->get('email', '')),
                'whatsapp' => trim((string) $request->request->get('whatsapp', '')),
                'ciudad' => trim((string) $request->request->get('ciudad', '')),
                'notas' => trim((string) $request->request->get('notas', '')),
                'metodo_pago' => (string) $request->request->get('metodo_pago', Pedido::METODO_NEQUI),
            ];

            if (!$this->isCsrfTokenValid('crear_pedido_' . $producto->getId(), (string) $request->request->get('_token'))) {
                $errores[] = 'La sesión del formulario expiró. Por favor intenta de nuevo.';
            } else {
                $metodoValido = in_array($valores['metodo_pago'], [Pedido::METODO_NEQUI, Pedido::METODO_BRE_B, Pedido::METODO_DAVIPLATA], true)
                    ? $valores['metodo_pago']
                    : Pedido::METODO_NEQUI;

                $precioUnit = (int) ($producto->getPrecioCop() ?? 0);
                $pedido = (new Pedido())
                    ->setProducto($producto)
                    ->setCantidad($valores['cantidad'])
                    ->setPrecioUnitarioCop($precioUnit)
                    ->setTotalCop($precioUnit * $valores['cantidad'])
                    ->setClienteNombre($valores['nombre'])
                    ->setClienteEmail($valores['email'])
                    ->setClienteWhatsapp($valores['whatsapp'])
                    ->setCiudadEntrega($valores['ciudad'])
                    ->setNotasCliente($valores['notas'])
                    ->setMetodoPago($metodoValido)
                    ->setEstado(Pedido::ESTADO_PENDIENTE);

                $violations = $validator->validate($pedido);
                if (count($violations) > 0) {
                    foreach ($violations as $v) {
                        $errores[] = $v->getMessage();
                    }
                } else {
                    $entityManager->persist($pedido);
                    $entityManager->flush();
                    $notificacionMailer->notificarPedido($pedido, false);

                    return $this->redirectToRoute('app_tienda_pedido', [
                        'codigo' => $pedido->getCodigoReferencia(),
                    ]);
                }
            }
        }

        return $this->render('tienda/pedir.html.twig', [
            'producto' => $producto,
            'valores' => $valores,
            'errores' => $errores,
        ]);
    }

    #[Route('/tienda/pedido/{codigo}', name: 'app_tienda_pedido', methods: ['GET', 'POST'])]
    public function pedido(
        string $codigo,
        Request $request,
        PedidoRepository $pedidoRepository,
        ConfiguracionSitioRepository $configRepository,
        ManualLocalPaymentProvider $paymentProvider,
        ImageOptimizer $imageOptimizer,
        NotificacionMailer $notificacionMailer,
        EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
    ): Response {
        $pedido = $pedidoRepository->findOneBy(['codigoReferencia' => $codigo]);
        if ($pedido === null) {
            throw $this->createNotFoundException('Pedido no encontrado.');
        }

        $mensajeExito = null;
        $mensajeError = null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('subir_comprobante_' . $pedido->getId(), (string) $request->request->get('_token'))) {
                $mensajeError = 'Token de seguridad inválido. Intenta nuevamente.';
            } else {
                /** @var UploadedFile|null $archivo */
                $archivo = $request->files->get('comprobante');
                if (!$archivo instanceof UploadedFile || !$archivo->isValid()) {
                    $mensajeError = 'Selecciona una imagen válida del comprobante (JPG, PNG o WebP).';
                } elseif ($archivo->getSize() > 6 * 1024 * 1024) {
                    $mensajeError = 'La imagen supera el tamaño máximo permitido (6 MB).';
                } else {
                    $mime = $archivo->getMimeType() ?? '';
                    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        $mensajeError = 'Formato no soportado. Sube una imagen JPG, PNG o WebP.';
                    } else {
                        $destDir = $projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'comprobantes';
                        $baseName = strtolower($pedido->getCodigoReferencia()) . '-' . time();
                        $webpFilename = $imageOptimizer->convertToWebp($archivo->getPathname(), $destDir, $baseName, 1400, 82);

                        $pedido
                            ->setComprobanteImagen($webpFilename)
                            ->setEstado(Pedido::ESTADO_COMPROBANTE)
                            ->setActualizadoEn(new \DateTimeImmutable());
                        $entityManager->flush();
                        $notificacionMailer->notificarPedido($pedido, true);

                        $mensajeExito = '¡Comprobante recibido! Nuestro equipo verificará tu pago y te contactará por WhatsApp o correo.';
                    }
                }
            }
        }

        $config = $configRepository->obtenerActual();
        $instrucciones = $paymentProvider->buildInstructions($pedido, $config);

        return $this->render('tienda/pedido.html.twig', [
            'pedido' => $pedido,
            'instrucciones' => $instrucciones,
            'mensaje_exito' => $mensajeExito,
            'mensaje_error' => $mensajeError,
        ]);
    }
}
