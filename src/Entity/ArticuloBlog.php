<?php

namespace App\Entity;

use App\Repository\ArticuloBlogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ArticuloBlogRepository::class)]
#[ORM\Table(name: 'articulos_blog')]
#[UniqueEntity(fields: ['slug'], message: 'Ya existe un artículo con este enlace (slug).')]
class ArticuloBlog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'El título del artículo es obligatorio.')]
    private string $titulo = '';

    #[ORM\Column(length: 220, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'El extracto o resumen es obligatorio.')]
    private string $extracto = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'El contenido del artículo es obligatorio.')]
    private string $contenido = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPortada = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPorDefecto = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?CategoriaBlog $categoria = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Siembra $siembraRelacionada = null;

    #[ORM\Column(length: 120)]
    private string $autorNombre = 'General Robleton';

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $metaTitulo = null;

    #[ORM\Column(length: 320, nullable: true)]
    private ?string $metaDescripcion = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $resumenClave = null;

    #[ORM\Column]
    private bool $destacado = false;

    #[ORM\Column]
    private bool $publicado = true;

    #[ORM\Column]
    private \DateTimeImmutable $publicadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->publicadoEn = $now;
        $this->creadoEn = $now;
        $this->actualizadoEn = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function setTitulo(string $titulo): static
    {
        $this->titulo = trim($titulo);

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): static
    {
        $this->slug = trim((string) $slug);

        return $this;
    }

    public function getExtracto(): string
    {
        return $this->extracto;
    }

    public function setExtracto(string $extracto): static
    {
        $this->extracto = trim($extracto);

        return $this;
    }

    public function getContenido(): string
    {
        return $this->contenido;
    }

    public function setContenido(string $contenido): static
    {
        $this->contenido = $contenido;

        return $this;
    }

    public function getImagenPortada(): ?string
    {
        return $this->imagenPortada;
    }

    public function setImagenPortada(?string $imagenPortada): static
    {
        $this->imagenPortada = $imagenPortada;

        return $this;
    }

    public function getImagenPorDefecto(): ?string
    {
        return $this->imagenPorDefecto;
    }

    public function setImagenPorDefecto(?string $imagenPorDefecto): static
    {
        $this->imagenPorDefecto = $imagenPorDefecto;

        return $this;
    }

    public function getImagenPublicPath(): ?string
    {
        if ($this->imagenPortada) {
            return 'uploads/blog/' . ltrim($this->imagenPortada, '/');
        }

        return $this->imagenPorDefecto;
    }

    public function getCategoria(): ?CategoriaBlog
    {
        return $this->categoria;
    }

    public function setCategoria(?CategoriaBlog $categoria): static
    {
        $this->categoria = $categoria;

        return $this;
    }

    public function getSiembraRelacionada(): ?Siembra
    {
        return $this->siembraRelacionada;
    }

    public function setSiembraRelacionada(?Siembra $siembraRelacionada): static
    {
        $this->siembraRelacionada = $siembraRelacionada;

        return $this;
    }

    public function getAutorNombre(): string
    {
        return $this->autorNombre;
    }

    public function setAutorNombre(string $autorNombre): static
    {
        $this->autorNombre = trim($autorNombre) ?: 'General Robleton';

        return $this;
    }

    public function isDestacado(): bool
    {
        return $this->destacado;
    }

    public function setDestacado(bool $destacado): static
    {
        $this->destacado = $destacado;

        return $this;
    }

    public function isPublicado(): bool
    {
        return $this->publicado;
    }

    public function setPublicado(bool $publicado): static
    {
        $this->publicado = $publicado;

        return $this;
    }

    public function getPublicadoEn(): \DateTimeImmutable
    {
        return $this->publicadoEn;
    }

    public function setPublicadoEn(\DateTimeInterface $publicadoEn): static
    {
        $this->publicadoEn = $publicadoEn instanceof \DateTimeImmutable
            ? $publicadoEn
            : \DateTimeImmutable::createFromInterface($publicadoEn);

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function getActualizadoEn(): \DateTimeImmutable
    {
        return $this->actualizadoEn;
    }

    public function setActualizadoEn(\DateTimeImmutable $actualizadoEn): static
    {
        $this->actualizadoEn = $actualizadoEn;

        return $this;
    }

    public function getTiempoLecturaMinutos(): int
    {
        $palabras = str_word_count(strip_tags($this->contenido));

        return max(1, (int) ceil($palabras / 200));
    }

    public function getMetaTitulo(): ?string
    {
        return $this->metaTitulo;
    }

    public function setMetaTitulo(?string $metaTitulo): static
    {
        $this->metaTitulo = $metaTitulo !== null && trim($metaTitulo) !== '' ? trim($metaTitulo) : null;

        return $this;
    }

    public function getMetaDescripcion(): ?string
    {
        return $this->metaDescripcion;
    }

    public function setMetaDescripcion(?string $metaDescripcion): static
    {
        $this->metaDescripcion = $metaDescripcion !== null && trim($metaDescripcion) !== '' ? trim($metaDescripcion) : null;

        return $this;
    }

    public function getSeoTitle(): string
    {
        return $this->metaTitulo ?: $this->titulo;
    }

    public function getSeoDescription(): string
    {
        return $this->metaDescripcion ?: $this->extracto;
    }

    public function getResumenClave(): ?string
    {
        return $this->resumenClave;
    }

    public function setResumenClave(?string $resumenClave): static
    {
        $this->resumenClave = $resumenClave !== null && trim($resumenClave) !== '' ? trim($resumenClave) : null;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getPuntosClaveLista(): array
    {
        if ($this->resumenClave === null) {
            return [];
        }

        $lineas = preg_split('/\r\n|\r|\n/', $this->resumenClave) ?: [];

        return array_values(array_filter(array_map('trim', $lineas), static fn (string $l): bool => $l !== ''));
    }

    public function __toString(): string
    {
        return $this->titulo;
    }
}
