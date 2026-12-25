<?php

namespace App\Service\Payment;

use App\Entity\ConfiguracionSitio;
use App\Entity\Pedido;

/**
 * Contrato desacoplado de pagos.
 * Hoy opera con ManualLocalPaymentProvider (Nequi / Bre-B / Daviplata).
 * A futuro permite conectar Wompi, Bold o PayU sin reescribir catálogo ni pedidos.
 */
interface PaymentProviderInterface
{
    public function supports(string $metodoPago): bool;

    /**
     * @return array{
     *   titulo: string,
     *   datoPrincipal: ?string,
     *   etiquetaDato: string,
     *   titular: ?string,
     *   qrImagen: ?string,
     *   instrucciones: list<string>,
     *   whatsappUrl: ?string,
     *   requiereComprobanteManual: bool
     * }
     */
    public function buildInstructions(Pedido $pedido, ConfiguracionSitio $config): array;
}
