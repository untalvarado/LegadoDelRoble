<?php

namespace App\Service;

use App\Entity\Pedido;
use App\Entity\Siembra;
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

    public function notificarSiembraComunitaria(Siembra $siembra): void
    {
        $config = $this->configRepository->obtenerActual();
        $destino = $config->getCorreoNotificaciones();
        $remitente = $config->getCorreoRemitente() ?: $destino;

        if (!$destino || !$remitente) {
            return;
        }

        // 1. Aviso interno al equipo para moderación
        $cuerpoEquipo = implode("\n", [
            'Nueva siembra comunitaria enviada desde el formulario público (PENDIENTE DE APROBACIÓN):',
            '',
            'Lugar: ' . $siembra->getNombreLugar(),
            'Municipio / Zona: ' . ($siembra->getMunicipio() ?: 'No especificado'),
            'Fecha de siembra: ' . $siembra->getFechaSiembra()->format('d/m/Y'),
            'Plantas sembradas: ' . $siembra->getNumeroPlantas(),
            'Especie principal: ' . $siembra->getEspeciePrincipal(),
            'Coordenadas GPS: ' . $siembra->getLatitud() . ', ' . $siembra->getLongitud(),
            'Google Maps: ' . ($siembra->getUrlGoogleMapsOriginal() ?: $siembra->getGoogleMapsNavUrl()),
            '',
            'Reportado por: ' . ($siembra->getReportadoPorNombre() ?: 'No indicado'),
            'Correo del participante: ' . ($siembra->getReportadoPorEmail() ?: 'No indicado'),
            'Código 10% asignado: ' . ($siembra->getCodigoDescuentoEnviado() ?: 'N/A'),
            'Notas: ' . ($siembra->getDescripcion() ?: 'Sin notas'),
            '',
            'Para aprobarla y mostrarla en El Mapa del Legado:',
            'Ingresa al Panel Admin → Siembras (Mapa) y activa "Visible en el mapa".',
        ]);

        try {
            $mailEquipo = (new Email())
                ->from($remitente)
                ->to($destino)
                ->subject(sprintf('[Nueva Siembra por Aprobar] %s (%d plantas)', $siembra->getNombreLugar(), $siembra->getNumeroPlantas()))
                ->text($cuerpoEquipo);

            if ($siembra->getReportadoPorEmail()) {
                $mailEquipo->replyTo($siembra->getReportadoPorEmail());
            }

            $this->mailer->send($mailEquipo);
        } catch (\Throwable) {
            // No bloquear el registro si SMTP aún no está activo
        }

        // 2. Correo de agradecimiento + código de 10% de descuento al participante
        if ($siembra->getReportadoPorEmail()) {
            $nombre = $siembra->getReportadoPorNombre() ?: 'Guardián del Roble';
            $codigo = $siembra->getCodigoDescuentoEnviado() ?: 'ROBLE10';

            $cuerpoParticipante = implode("\n", [
                sprintf('¡Hola %s!', $nombre),
                '',
                '¡Gracias por registrar tus árboles en El Mapa del Legado de ' . $config->getNombreSitio() . '!',
                '',
                'Hemos recibido los datos de tu siembra:',
                '- Lugar: ' . $siembra->getNombreLugar(),
                '- Plantas registradas: ' . $siembra->getNumeroPlantas() . ' (' . $siembra->getEspeciePrincipal() . ')',
                '- Fecha: ' . $siembra->getFechaSiembra()->format('d/m/Y'),
                '',
                'Nuestro equipo revisará la ubicación y muy pronto tu nombre aparecerá junto a tu árbol en nuestro mapa oficial.',
                '',
                'Como agradecimiento, aquí tienes tu código del 10% de descuento para tu próxima compra o adopción:',
                'Código: ' . $codigo,
                '(Indícalo en las notas de tu próximo pedido o al escribirnos por WhatsApp).',
                '',
                '¡Gracias por ayudarnos a construir este bosque juntos!',
                $config->getNombreSitio(),
            ]);

            try {
                $mailParticipante = (new Email())
                    ->from($remitente)
                    ->to($siembra->getReportadoPorEmail())
                    ->replyTo($destino)
                    ->subject('¡Gracias por poner tus robles en El Mapa del Legado! (Tu código 10%)')
                    ->text($cuerpoParticipante);

                $this->mailer->send($mailParticipante);
            } catch (\Throwable) {
                // No interrumpir si SMTP no está configurado
            }
        }
    }
}
