<?php

namespace App\Service;

use App\Entity\Pedido;
use App\Entity\SolicitudEmpresa;
use App\Repository\ConfiguracionSitioRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class NotificacionMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ConfiguracionSitioRepository $configRepository,
    ) {
    }

    public function notificarSolicitudEmpresa(SolicitudEmpresa $solicitud): void
    {
        $config = $this->configRepository->obtenerActual();
        $destino = $config->getCorreoNotificaciones();
        $remitente = $config->getCorreoRemitente() ?: $destino;

        if (!$destino || !$remitente) {
            return;
        }

        $cuerpo = implode("\n", [
            'Nueva solicitud de Alianza Empresarial (B2B) recibida desde el sitio web:',
            '',
            'Empresa / Organización: ' . $solicitud->getEmpresaNombre(),
            'Contacto: ' . $solicitud->getContactoNombre(),
            'Correo: ' . $solicitud->getContactoEmail(),
            'Teléfono / WhatsApp: ' . $solicitud->getContactoTelefono(),
            'Tipo de interés: ' . $solicitud->getTipoInteres(),
            'Árboles estimados: ' . ($solicitud->getCantidadEstimadaArboles() !== null ? (string) $solicitud->getCantidadEstimadaArboles() : 'No especificado'),
            '',
            'Mensaje:',
            $solicitud->getMensaje(),
            '',
            'Puedes gestionar esta solicitud en el Panel Admin → Solicitudes Empresas B2B.',
        ]);

        try {
            $email = (new Email())
                ->from($remitente)
                ->to($destino)
                ->replyTo($solicitud->getContactoEmail())
                ->subject(sprintf('[Alianza B2B] %s — %s', $solicitud->getEmpresaNombre(), $solicitud->getContactoNombre()))
                ->text($cuerpo);

            $this->mailer->send($email);
        } catch (\Throwable) {
            // No bloquear el guardado en BD si el servidor SMTP aún no está configurado
        }
    }

    public function notificarPedido(Pedido $pedido, bool $comprobanteSubido = false): void
    {
        $config = $this->configRepository->obtenerActual();
        $destino = $config->getCorreoNotificaciones();
        $remitente = $config->getCorreoRemitente() ?: $destino;

        if (!$destino || !$remitente) {
            return;
        }

        $asunto = $comprobanteSubido
            ? sprintf('[Comprobante Recibido] Pedido %s — %s', $pedido->getCodigoReferencia(), $pedido->getClienteNombre())
            : sprintf('[Nuevo Pedido] %s — %s (%s)', $pedido->getCodigoReferencia(), $pedido->getClienteNombre(), $pedido->getTotalFormateado());

        $cuerpo = implode("\n", [
            $comprobanteSubido ? 'El cliente ha adjuntado un comprobante de pago:' : 'Se ha registrado un nuevo pedido / reserva:',
            '',
            'Referencia: ' . $pedido->getCodigoReferencia(),
            'Producto / Taller: ' . ($pedido->getProducto()?->getNombre() ?? 'N/A'),
            'Cantidad: ' . $pedido->getCantidad(),
            'Total: ' . $pedido->getTotalFormateado(),
            'Método de pago: ' . $pedido->getMetodoPagoEtiqueta(),
            'Estado actual: ' . $pedido->getEstado(),
            '',
            'Cliente: ' . $pedido->getClienteNombre(),
            'Correo: ' . $pedido->getClienteEmail(),
            'WhatsApp: ' . $pedido->getClienteWhatsapp(),
            'Ciudad / Entrega: ' . ($pedido->getCiudadEntrega() ?: 'No especificada'),
            'Notas: ' . ($pedido->getNotasCliente() ?: 'Sin notas'),
            '',
            'Revísalo en el Panel Admin → Pedidos y Pagos.',
        ]);

        try {
            $email = (new Email())
                ->from($remitente)
                ->to($destino)
                ->replyTo($pedido->getClienteEmail())
                ->subject($asunto)
                ->text($cuerpo);

            $this->mailer->send($email);
        } catch (\Throwable) {
            // No interrumpir la experiencia del cliente si SMTP falla
        }
    }
}
