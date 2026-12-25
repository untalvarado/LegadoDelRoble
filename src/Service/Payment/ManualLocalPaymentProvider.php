<?php

namespace App\Service\Payment;

use App\Entity\ConfiguracionSitio;
use App\Entity\Pedido;

class ManualLocalPaymentProvider implements PaymentProviderInterface
{
    public function supports(string $metodoPago): bool
    {
        return in_array($metodoPago, [
            Pedido::METODO_NEQUI,
            Pedido::METODO_BRE_B,
            Pedido::METODO_DAVIPLATA,
        ], true);
    }

    public function buildInstructions(Pedido $pedido, ConfiguracionSitio $config): array
    {
        $productoNombre = $pedido->getProducto()?->getNombre() ?? 'Producto';
        $mensajeWa = sprintf(
            "Hola El Legado del Roble! Acabo de realizar el pago de mi pedido %s (%dx %s) por %s vía %s. Adjunto mi comprobante. Nombre: %s.",
            $pedido->getCodigoReferencia(),
            $pedido->getCantidad(),
            $productoNombre,
            $pedido->getTotalFormateado(),
            $pedido->getMetodoPagoEtiqueta(),
            $pedido->getClienteNombre(),
        );

        $waNumero = $config->getWhatsappPedidosLimpio();
        $whatsappUrl = $waNumero
            ? sprintf('https://wa.me/%s?text=%s', $waNumero, rawurlencode($mensajeWa))
            : null;

        return match ($pedido->getMetodoPago()) {
            Pedido::METODO_BRE_B => [
                'titulo' => 'Pago inmediato con Llave Bre-B',
                'datoPrincipal' => $config->getBrebLlave() ?: 'Configura tu llave Bre-B en /admin',
                'etiquetaDato' => 'Llave Bre-B',
                'titular' => $config->getNequiTitular(),
                'qrImagen' => null,
                'instrucciones' => [
                    'Abre la app de tu banco o billetera compatible con Bre-B.',
                    sprintf('Transfiere %s a la llave Bre-B indicada abajo.', $pedido->getTotalFormateado()),
                    sprintf('En la descripción o referencia escribe: %s.', $pedido->getCodigoReferencia()),
                    'Sube la captura del comprobante aquí abajo o envíala por WhatsApp.',
                ],
                'whatsappUrl' => $whatsappUrl,
                'requiereComprobanteManual' => true,
            ],
            Pedido::METODO_DAVIPLATA => [
                'titulo' => 'Pago sencillo por Daviplata',
                'datoPrincipal' => $config->getDaviplataNumero() ?: 'Configura tu número Daviplata en /admin',
                'etiquetaDato' => 'Número Daviplata',
                'titular' => $config->getNequiTitular(),
                'qrImagen' => null,
                'instrucciones' => [
                    'Abre tu app Daviplata y elige "Pasar plata".',
                    sprintf('Envía %s al número Daviplata mostrado abajo.', $pedido->getTotalFormateado()),
                    sprintf('Guarda la captura con tu referencia %s y súbela aquí o envíala por WhatsApp.', $pedido->getCodigoReferencia()),
                ],
                'whatsappUrl' => $whatsappUrl,
                'requiereComprobanteManual' => true,
            ],
            default => [
                'titulo' => 'Pago sencillo por Nequi',
                'datoPrincipal' => $config->getNequiNumero() ?: 'Configura tu número Nequi en /admin',
                'etiquetaDato' => 'Número Nequi',
                'titular' => $config->getNequiTitular(),
                'qrImagen' => $config->getNequiQrPublicPath(),
                'instrucciones' => [
                    'Abre tu app Nequi y escanea el código QR (o envía al número Nequi).',
                    sprintf('Valor exacto a transferir: %s.', $pedido->getTotalFormateado()),
                    sprintf('En el mensaje del envío escribe: %s.', $pedido->getCodigoReferencia()),
                    'Sube la captura del comprobante aquí abajo o envíala por WhatsApp para confirmar.',
                ],
                'whatsappUrl' => $whatsappUrl,
                'requiereComprobanteManual' => true,
            ],
        };
    }
}
