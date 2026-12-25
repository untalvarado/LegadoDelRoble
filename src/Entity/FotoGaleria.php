<?php

namespace App\Entity;

use App\Repository\FotoGaleriaRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FotoGaleriaRepository::class)]
#[ORM\Table(name: 'fotos_galeria')]
class FotoGaleria
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'fotos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?AlbumGaleria $album = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Siembra $siembra = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $archivo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $rutaEstatica = null;

    #[ORM\Column(length: 140, nullable: true)]
    private ?string $titulo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pieDeFoto = null;

    #[ORM\Column]
    private int $orden = 10;

    #[ORM\Column]
    private bool $publicado = true;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAlbum(): ?AlbumGaleria
    {
        return $this->album;
    }

    public function setAlbum(?AlbumGaleria $album): static
    {
        $this->album = $album;

        return $this;
    }

    public function getSiembra(): ?Siembra
    {
        return $this->siembra;
    }

    public function setSiembra(?Siembra $siembra): static
    {
        $this->siembra = $siembra;

        return $this;
    }

    public function getArchivo(): ?string
    {
        return $this->archivo;
    }

    public function setArchivo(?string $archivo): static
    {
        $this->archivo = $archivo;

        return $this;
    }

    public function getRutaEstatica(): ?string
    {
        return $this->rutaEstatica;
    }

    public function setRutaEstatica(?string $rutaEstatica): static
    {
        $this->rutaEstatica = $rutaEstatica;

        return $this;
    }

    public function getArchivoPublicPath(): ?string
    {
        if ($this->archivo) {
            return 'uploads/galeria/' . ltrim($this->archivo, '/');
        }

        return $this->rutaEstatica;
    }

    public function getTitulo(): ?string
    {
        return $this->titulo;
    }

    public function setTitulo(?string $titulo): static
    {
        $this->titulo = $titulo !== null && trim($titulo) !== '' ? trim($titulo) : null;

        return $this;
    }

    public function getPieDeFoto(): ?string
    {
        return $this->pieDeFoto;
    }

    public function setPieDeFoto(?string $pieDeFoto): static
    {
        $this->pieDeFoto = $pieDeFoto !== null && trim($pieDeFoto) !== '' ? trim($pieDeFoto) : null;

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

    public function isPublicado(): bool
    {
        return $this->publicado;
    }

    public function setPublicado(bool $publicado): static
    {
        $this->publicado = $publicado;

        return $this;
    }

    public function getCreadoEn(): \DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function __toString(): string
    {
        return $this->titulo ?: ($this->archivo ?: ('Foto #' . $this->id));
    }
}
