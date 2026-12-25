<?php

namespace App\Entity;

use App\Repository\ElementoMenuRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ElementoMenuRepository::class)]
#[ORM\Table(name: 'elementos_menu')]
class ElementoMenu
{
    public const UBICACION_HEADER = 'header';
    public const UBICACION_FOOTER_1 = 'footer_col1';
    public const UBICACION_FOOTER_2 = 'footer_col2';

    public const UBICACIONES = [
        'Menú Principal (Header)' => self::UBICACION_HEADER,
        'Footer — Columna 1' => self::UBICACION_FOOTER_1,
        'Footer — Columna 2' => self::UBICACION_FOOTER_2,
    ];

    public const RUTAS_INTERNAS = [
        'Inicio (/)' => 'app_home',
        'El Mapa del Legado (/mapa)' => 'app_mapa',
        'El General Robleton (/general-robleton)' => 'app_general_robleton',
        'El Diario de Robleton (/blog)' => 'app_blog',
        'Galería de Fotos (/galeria)' => 'app_galeria',
        'Adopta / Talleres (/tienda)' => 'app_tienda',
        'Guardianes del Bosque (/comunidad)' => 'app_comunidad',
        'Empresas B2B (/empresas)' => 'app_empresas',
        'Acceso Administración (/ingresar)' => 'app_login',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'La etiqueta del enlace es obligatoria.')]
    private string $etiqueta = '';

    #[ORM\Column(length: 30)]
    private string $ubicacion = self::UBICACION_HEADER;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $rutaInterna = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Pagina $paginaPersonalizada = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlExterna = null;

    #[ORM\Column]
    private bool $abrirNuevaPestana = false;

    #[ORM\Column]
    private int $orden = 10;

    #[ORM\Column]
    private bool $activo = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEtiqueta(): string
    {
        return $this->etiqueta;
    }

    public function setEtiqueta(string $etiqueta): static
    {
        $this->etiqueta = trim($etiqueta);

        return $this;
    }

    public function getUbicacion(): string
    {
        return $this->ubicacion;
    }

    public function setUbicacion(string $ubicacion): static
    {
        $this->ubicacion = $ubicacion;

        return $this;
    }

    public function getRutaInterna(): ?string
    {
        return $this->rutaInterna;
    }

    public function setRutaInterna(?string $rutaInterna): static
    {
        $this->rutaInterna = $rutaInterna;

        return $this;
    }

    public function getPaginaPersonalizada(): ?Pagina
    {
        return $this->paginaPersonalizada;
    }

    public function setPaginaPersonalizada(?Pagina $paginaPersonalizada): static
    {
        $this->paginaPersonalizada = $paginaPersonalizada;

        return $this;
    }

    public function getUrlExterna(): ?string
    {
        return $this->urlExterna;
    }

    public function setUrlExterna(?string $urlExterna): static
    {
        $this->urlExterna = $urlExterna !== null ? trim($urlExterna) : null;

        return $this;
    }

    public function isAbrirNuevaPestana(): bool
    {
        return $this->abrirNuevaPestana;
    }

    public function setAbrirNuevaPestana(bool $abrirNuevaPestana): static
    {
        $this->abrirNuevaPestana = $abrirNuevaPestana;

        return $this;
    }

    public function getOrden(): int
    {
        return $this->orden;
    }

    public function setOrden(int $orden): static
    {
        $this->orden = $orden;

        return $this;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;

        return $this;
    }

    public function __toString(): string
    {
        return $this->etiqueta;
    }
}
