<?php

namespace App\Entity;

use App\Repository\BloqueContenidoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BloqueContenidoRepository::class)]
#[ORM\Table(name: 'bloques_contenido')]
class BloqueContenido
{
    public const PAGINAS = [
        'Inicio (/)' => 'inicio',
        'El Mapa del Legado (/mapa)' => 'mapa',
        'El General Robleton (/general-robleton)' => 'general_robleton',
        'El Diario de Robleton (/blog)' => 'blog',
        'Galería de Fotos (/galeria)' => 'galeria',
        'Adopta / Talleres (/tienda)' => 'tienda',
        'Guardianes del Bosque (/comunidad)' => 'comunidad',
        'Empresas B2B (/empresas)' => 'empresas',
    ];

    public const TIPO_HERO = 'hero';
    public const TIPO_PILARES = 'pilares';
    public const TIPO_CTA_BANNER = 'cta_banner';
    public const TIPO_TEXTO_IMAGEN = 'texto_imagen';
    public const TIPO_TEXTO_SIMPLE = 'texto_simple';
    public const TIPO_FAQ = 'faq';

    public const TIPOS = [
        'Hero Principal (con imagen e indicadores)' => self::TIPO_HERO,
        'Cuadrícula de Tarjetas / Pilares' => self::TIPO_PILARES,
        'Banner Destacado (Llamado a la acción)' => self::TIPO_CTA_BANNER,
        'Texto + Imagen (2 columnas)' => self::TIPO_TEXTO_IMAGEN,
        'Bloque de Texto / Editorial' => self::TIPO_TEXTO_SIMPLE,
        'Preguntas Frecuentes (FAQ + Schema GEO)' => self::TIPO_FAQ,
    ];

    public const FONDOS = [
        'Crema natural' => 'crema',
        'Blanco' => 'blanco',
        'Arena suave' => 'arena',
        'Verde bosque oscuro' => 'bosque',
        'Patrón sutil de hojas' => 'patron_hojas',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, nullable: true, unique: true)]
    private ?string $codigo = null;

    #[ORM\Column(length: 40)]
    private string $pagina = 'inicio';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Pagina $paginaPersonalizada = null;

    #[ORM\Column(length: 40)]
    private string $tipo = self::TIPO_TEXTO_SIMPLE;

    #[ORM\Column(length: 30)]
    private string $estiloFondo = 'crema';

    #[ORM\Column]
    private int $orden = 10;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $etiqueta = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: 'El título del bloque es obligatorio.')]
    private string $titulo = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $subtitulo = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contenido = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagen = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPorDefecto = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $imagenNotaTitulo = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $imagenNotaTexto = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $botonPrincipalTexto = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $botonPrincipalUrl = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $botonSecundarioTexto = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $botonSecundarioUrl = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $items = null;

    #[ORM\Column]
    private bool $activo = true;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $this->actualizadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodigo(): ?string
    {
        return $this->codigo;
    }

    public function setCodigo(?string $codigo): static
    {
        $this->codigo = $codigo !== null && trim($codigo) !== '' ? trim($codigo) : null;

        return $this;
    }

    public function getPagina(): string
    {
        return $this->pagina;
    }

    public function setPagina(string $pagina): static
    {
        $this->pagina = $pagina;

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

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getEstiloFondo(): string
    {
        return $this->estiloFondo;
    }

    public function setEstiloFondo(string $estiloFondo): static
    {
        $this->estiloFondo = $estiloFondo;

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

    public function getEtiqueta(): ?string
    {
        return $this->etiqueta;
    }

    public function setEtiqueta(?string $etiqueta): static
    {
        $this->etiqueta = $etiqueta;

        return $this;
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function setTitulo(string $titulo): static
    {
        $this->titulo = $titulo;

        return $this;
    }

    public function getSubtitulo(): ?string
    {
        return $this->subtitulo;
    }

    public function setSubtitulo(?string $subtitulo): static
    {
        $this->subtitulo = $subtitulo;

        return $this;
    }

    public function getContenido(): ?string
    {
        return $this->contenido;
    }

    public function setContenido(?string $contenido): static
    {
        $this->contenido = $contenido;

        return $this;
    }

    public function getImagen(): ?string
    {
        return $this->imagen;
    }

    public function setImagen(?string $imagen): static
    {
        $this->imagen = $imagen;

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
        if ($this->imagen) {
            return 'uploads/bloques/' . ltrim($this->imagen, '/');
        }

        return $this->imagenPorDefecto;
    }

    public function getImagenNotaTitulo(): ?string
    {
        return $this->imagenNotaTitulo;
    }

    public function setImagenNotaTitulo(?string $imagenNotaTitulo): static
    {
        $this->imagenNotaTitulo = $imagenNotaTitulo;

        return $this;
    }

    public function getImagenNotaTexto(): ?string
    {
        return $this->imagenNotaTexto;
    }

    public function setImagenNotaTexto(?string $imagenNotaTexto): static
    {
        $this->imagenNotaTexto = $imagenNotaTexto;

        return $this;
    }

    public function getBotonPrincipalTexto(): ?string
    {
        return $this->botonPrincipalTexto;
    }

    public function setBotonPrincipalTexto(?string $botonPrincipalTexto): static
    {
        $this->botonPrincipalTexto = $botonPrincipalTexto;

        return $this;
    }

    public function getBotonPrincipalUrl(): ?string
    {
        return $this->botonPrincipalUrl;
    }

    public function setBotonPrincipalUrl(?string $botonPrincipalUrl): static
    {
        $this->botonPrincipalUrl = $botonPrincipalUrl;

        return $this;
    }

    public function getBotonSecundarioTexto(): ?string
    {
        return $this->botonSecundarioTexto;
    }

    public function setBotonSecundarioTexto(?string $botonSecundarioTexto): static
    {
        $this->botonSecundarioTexto = $botonSecundarioTexto;

        return $this;
    }

    public function getBotonSecundarioUrl(): ?string
    {
        return $this->botonSecundarioUrl;
    }

    public function setBotonSecundarioUrl(?string $botonSecundarioUrl): static
    {
        $this->botonSecundarioUrl = $botonSecundarioUrl;

        return $this;
    }

    public function getItems(): ?string
    {
        return $this->items;
    }

    public function setItems(?string $items): static
    {
        $this->items = $items;

        return $this;
    }

    /**
     * Convierte líneas "Título | Descripción o Valor | Enlace opcional | Texto enlace opcional" en arreglo estructurado.
     *
     * @return list<array{titulo: string, texto: string, url: ?string, enlaceTexto: ?string}>
     */
    public function getItemsEstructurados(): array
    {
        if ($this->items === null || trim($this->items) === '') {
            return [];
        }

        $resultado = [];
        $lineas = preg_split('/\r\n|\r|\n/', $this->items) ?: [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map('trim', explode('|', $linea));
            $resultado[] = [
                'titulo' => $partes[0] ?? '',
                'texto' => $partes[1] ?? '',
                'url' => ($partes[2] ?? '') !== '' ? $partes[2] : null,
                'enlaceTexto' => ($partes[3] ?? '') !== '' ? $partes[3] : null,
            ];
        }

        return $resultado;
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

    public function getActualizadoEn(): \DateTimeImmutable
    {
        return $this->actualizadoEn;
    }

    public function setActualizadoEn(\DateTimeImmutable $actualizadoEn): static
    {
        $this->actualizadoEn = $actualizadoEn;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('[%s] %s', strtoupper($this->pagina), $this->titulo);
    }
}
