<?php

namespace App\Entity;

use App\Repository\AlbumGaleriaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AlbumGaleriaRepository::class)]
#[ORM\Table(name: 'albumes_galeria')]
#[UniqueEntity(fields: ['slug'], message: 'Ya existe un álbum con este slug.')]
class AlbumGaleria
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'El título del álbum es obligatorio.')]
    private string $titulo = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $metaTitulo = null;

    #[ORM\Column(length: 320, nullable: true)]
    private ?string $metaDescripcion = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fechaEvento = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPortada = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPorDefecto = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Siembra $siembra = null;

    #[ORM\Column]
    private int $orden = 10;

    #[ORM\Column]
    private bool $publicado = true;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    /**
     * @var Collection<int, FotoGaleria>
     */
    #[ORM\OneToMany(targetEntity: FotoGaleria::class, mappedBy: 'album', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['orden' => 'ASC', 'id' => 'ASC'])]
    private Collection $fotos;

    public function __construct()
    {
        $this->creadoEn = new \DateTimeImmutable();
        $this->fotos = new ArrayCollection();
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

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function setDescripcion(?string $descripcion): static
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    public function getFechaEvento(): ?\DateTimeImmutable
    {
        return $this->fechaEvento;
    }

    public function setFechaEvento(?\DateTimeInterface $fechaEvento): static
    {
        $this->fechaEvento = $fechaEvento === null
            ? null
            : ($fechaEvento instanceof \DateTimeImmutable ? $fechaEvento : \DateTimeImmutable::createFromInterface($fechaEvento));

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

    public function getPortadaPublicPath(): ?string
    {
        if ($this->imagenPortada) {
            return 'uploads/galeria/' . ltrim($this->imagenPortada, '/');
        }

        if ($this->imagenPorDefecto) {
            return $this->imagenPorDefecto;
        }

        foreach ($this->fotos as $foto) {
            if ($foto->isPublicado() && $foto->getArchivoPublicPath()) {
                return $foto->getArchivoPublicPath();
            }
        }

        return null;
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

    /**
     * @return Collection<int, FotoGaleria>
     */
    public function getFotos(): Collection
    {
        return $this->fotos;
    }

    public function addFoto(FotoGaleria $foto): static
    {
        if (!$this->fotos->contains($foto)) {
            $this->fotos->add($foto);
            $foto->setAlbum($this);
        }

        return $this;
    }

    public function removeFoto(FotoGaleria $foto): static
    {
        if ($this->fotos->removeElement($foto) && $foto->getAlbum() === $this) {
            $foto->setAlbum(null);
        }

        return $this;
    }

    public function getCantidadFotosPublicadas(): int
    {
        $count = 0;
        foreach ($this->fotos as $foto) {
            if ($foto->isPublicado()) {
                ++$count;
            }
        }

        return $count;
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
        return $this->metaDescripcion ?: ($this->descripcion ?: $this->titulo);
    }

    public function __toString(): string
    {
        return $this->titulo;
    }
}
