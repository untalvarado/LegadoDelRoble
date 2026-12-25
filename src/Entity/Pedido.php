<?php

namespace App\Entity;

use App\Repository\PedidoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PedidoRepository::class)]
#[ORM\Table(name: 'pedidos')]
class Pedido
{
    public const METODO_NEQUI = 'nequi';
    public const METODO_BRE_B = 'bre_b';
    public const METODO_DAVIPLATA = 'daviplata';

    public const METODOS_PAGO = [
        'Nequi (QR o número)' => self::METODO_NEQUI,
        'Bre-B (Llave transferencia inmediata)' => self::METODO_BRE_B,
        'Daviplata' => self::METODO_DAVIPLATA,
    ];

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_COMPROBANTE = 'comprobante_enviado';
    public const ESTADO_VERIFICADO = 'verificado';
    public const ESTADO_COMPLETADO = 'completado';
    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADOS = [
        'Pendiente de pago' => self::ESTADO_PENDIENTE,
        'Comprobante enviado' => self::ESTADO_COMPROBANTE,
        'Pago verificado' => self::ESTADO_VERIFICADO,
        'Entregado / Completado' => self::ESTADO_COMPLETADO,
        'Cancelado' => self::ESTADO_CANCELADO,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $codigoReferencia = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Producto $producto = null;

    #[ORM\Column]
    #[Assert\Positive]
    private int $cantidad = 1;

    #[ORM\Column]
    private int $precioUnitarioCop = 0;

    #[ORM\Column]
    private int $totalCop = 0;

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank(message: 'Tu nombre completo es obligatorio.')]
    private string $clienteNombre = '';

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'Tu correo electrónico es obligatorio.')]
    #[Assert\Email(message: 'Ingresa un correo electrónico válido.')]
    private string $clienteEmail = '';

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: 'Tu número de WhatsApp / celular es obligatorio.')]
    private string $clienteWhatsapp = '';

    #[ORM\Column(length: 140, nullable: true)]
    private ?string $ciudadEntrega = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notasCliente = null;

    #[ORM\Column(length: 30)]
    private string $metodoPago = self::METODO_NEQUI;

    #[ORM\Column(length: 30)]
    private string $estado = self::ESTADO_PENDIENTE;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $comprobanteImagen = null;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->creadoEn = $now;
        $this->actualizadoEn = $now;
        $this->codigoReferencia = sprintf('LDR-%s-%s', $now->format('Ymd'), strtoupper(bin2hex(random_bytes(2))));
    }

    public function getId(): ?int { return $this->id; }
    public function getCodigoReferencia(): string { return $this->codigoReferencia; }
    public function setCodigoReferencia(string $v): static { $this->codigoReferencia = $v; return $this; }
    public function getProducto(): ?Producto { return $this->producto; }
    public function setProducto(?Producto $v): static { $this->producto = $v; return $this; }
    public function getCantidad(): int { return $this->cantidad; }
    public function setCantidad(int $v): static { $this->cantidad = max(1, $v); return $this; }
    public function getPrecioUnitarioCop(): int { return $this->precioUnitarioCop; }
    public function setPrecioUnitarioCop(int $v): static { $this->precioUnitarioCop = max(0, $v); return $this; }
    public function getTotalCop(): int { return $this->totalCop; }
    public function setTotalCop(int $v): static { $this->totalCop = max(0, $v); return $this; }
    public function getClienteNombre(): string { return $this->clienteNombre; }
    public function setClienteNombre(string $v): static { $this->clienteNombre = trim($v); return $this; }
    public function getClienteEmail(): string { return $this->clienteEmail; }
    public function setClienteEmail(string $v): static { $this->clienteEmail = mb_strtolower(trim($v)); return $this; }
    public function getClienteWhatsapp(): string { return $this->clienteWhatsapp; }
    public function setClienteWhatsapp(string $v): static { $this->clienteWhatsapp = trim($v); return $this; }
    public function getCiudadEntrega(): ?string { return $this->ciudadEntrega; }
    public function setCiudadEntrega(?string $v): static { $this->ciudadEntrega = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getNotasCliente(): ?string { return $this->notasCliente; }
    public function setNotasCliente(?string $v): static { $this->notasCliente = $v; return $this; }
    public function getMetodoPago(): string { return $this->metodoPago; }
    public function setMetodoPago(string $v): static { $this->metodoPago = $v; return $this; }
    public function getEstado(): string { return $this->estado; }
    public function setEstado(string $v): static { $this->estado = $v; return $this; }
    public function getComprobanteImagen(): ?string { return $this->comprobanteImagen; }
    public function setComprobanteImagen(?string $v): static { $this->comprobanteImagen = $v; return $this; }
    public function getComprobantePublicPath(): ?string { return $this->comprobanteImagen ? 'uploads/comprobantes/' . ltrim($this->comprobanteImagen, '/') : null; }
    public function getCreadoEn(): \DateTimeImmutable { return $this->creadoEn; }
    public function getActualizadoEn(): \DateTimeImmutable { return $this->actualizadoEn; }
    public function setActualizadoEn(\DateTimeImmutable $v): static { $this->actualizadoEn = $v; return $this; }

    public function getTotalFormateado(): string
    {
        return '$' . number_format($this->totalCop, 0, ',', '.') . ' COP';
    }

    public function getMetodoPagoEtiqueta(): string
    {
        return match ($this->metodoPago) {
            self::METODO_NEQUI => 'Nequi',
            self::METODO_BRE_B => 'Bre-B',
            self::METODO_DAVIPLATA => 'Daviplata',
            default => $this->metodoPago,
        };
    }

    public function __toString(): string
    {
        return sprintf('%s — %s (%s)', $this->codigoReferencia, $this->clienteNombre, $this->getTotalFormateado());
    }
}
