<?php

namespace App\Entity;

use App\Repository\ProductoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[ORM\Table(name: 'productos')]
#[UniqueEntity(fields: ['slug'], message: 'Ya existe un producto con este slug.')]
class Producto
{
    public const TIPO_PLANTULA = 'plantula';
    public const TIPO_TALLER = 'taller';
    public const TIPO_MERCH = 'merch_redbubble';

    public const TIPOS = [
        'Plántula / Adopción de Roble' => self::TIPO_PLANTULA,
        'Taller / Experiencia' => self::TIPO_TALLER,
        'Merchandising (Redbubble externo)' => self::TIPO_MERCH,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'El nombre del producto o taller es obligatorio.')]
    private string $nombre = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    #[ORM\Column(length: 30)]
    private string $tipo = self::TIPO_PLANTULA;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $precioCop = 25000;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'La descripción corta es obligatoria.')]
    private string $descripcionCorta = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagen = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPorDefecto = null;

    #[ORM\Column(length: 300, nullable: true)]
    private ?string $urlExterna = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $cuposDisponibles = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fechaEvento = null;

    #[ORM\Column]
    private bool $destacado = false;

    #[ORM\Column]
    private int $orden = 10;

    #[ORM\Column]
    private bool $activo = true;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $v): static { $this->nombre = trim($v); return $this; }
    public function getSlug(): string { return $this->slug; }
    public function setSlug(?string $v): static { $this->slug = strtolower(trim((string) $v)); return $this; }
    public function getTipo(): string { return $this->tipo; }
    public function setTipo(string $v): static { $this->tipo = $v; return $this; }
    public function getPrecioCop(): ?int { return $this->precioCop; }
    public function setPrecioCop(?int $v): static { $this->precioCop = $v; return $this; }
    public function getDescripcionCorta(): string { return $this->descripcionCorta; }
    public function setDescripcionCorta(string $v): static { $this->descripcionCorta = trim($v); return $this; }
    public function getDescripcion(): ?string { return $this->descripcion; }
    public function setDescripcion(?string $v): static { $this->descripcion = $v; return $this; }
    public function getImagen(): ?string { return $this->imagen; }
    public function setImagen(?string $v): static { $this->imagen = $v; return $this; }
    public function getImagenPorDefecto(): ?string { return $this->imagenPorDefecto; }
    public function setImagenPorDefecto(?string $v): static { $this->imagenPorDefecto = $v; return $this; }
    public function getImagenPublicPath(): ?string { return $this->imagen ? 'uploads/productos/' . ltrim($this->imagen, '/') : $this->imagenPorDefecto; }
    public function getUrlExterna(): ?string { return $this->urlExterna; }
    public function setUrlExterna(?string $v): static { $this->urlExterna = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getCuposDisponibles(): ?int { return $this->cuposDisponibles; }
    public function setCuposDisponibles(?int $v): static { $this->cuposDisponibles = $v; return $this; }
    public function getFechaEvento(): ?\DateTimeImmutable { return $this->fechaEvento; }
    public function setFechaEvento(?\DateTimeInterface $v): static { $this->fechaEvento = $v === null ? null : ($v instanceof \DateTimeImmutable ? $v : \DateTimeImmutable::createFromInterface($v)); return $this; }
    public function isDestacado(): bool { return $this->destacado; }
    public function setDestacado(bool $v): static { $this->destacado = $v; return $this; }
    public function getOrden(): int { return $this->orden; }
    public function setOrden(int $v): static { $this->orden = $v; return $this; }
    public function isActivo(): bool { return $this->activo; }
    public function setActivo(bool $v): static { $this->activo = $v; return $this; }
    public function getCreadoEn(): \DateTimeImmutable { return $this->creadoEn; }

    public function getPrecioFormateado(): string
    {
        if ($this->precioCop === null || $this->precioCop <= 0) {
            return 'Ver precio en tienda';
        }

        return '$' . number_format($this->precioCop, 0, ',', '.') . ' COP';
    }

    public function esExterno(): bool
    {
        return $this->tipo === self::TIPO_MERCH;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->nombre, $this->getPrecioFormateado());
    }
}
