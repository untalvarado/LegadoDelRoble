<?php

namespace App\Entity;

use App\Repository\SiembraRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SiembraRepository::class)]
#[ORM\Table(name: 'siembras')]
class Siembra
{
    public const TIPO_SIEMBRA = 'siembra';
    public const TIPO_SEDE_PRINCIPAL = 'sede_principal';
    public const TIPO_VIVERO_SEDE = 'vivero_sede';

    public const TIPOS_PUNTO = [
        'Jornada / Siembra comunitaria' => self::TIPO_SIEMBRA,
        'Sede Principal — El Legado del Roble' => self::TIPO_SEDE_PRINCIPAL,
        'Vivero / Sede Aliada' => self::TIPO_VIVERO_SEDE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, nullable: true, unique: true)]
    private ?string $codigoExterno = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'El nombre del lugar es obligatorio.')]
    private string $nombreLugar = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $municipio = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $fechaSiembra;

    #[ORM\Column]
    #[Assert\Positive(message: 'El número de plantas sembradas debe ser mayor que cero.')]
    private int $numeroPlantas = 1;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'La especie principal es obligatoria.')]
    private string $especiePrincipal = 'Roble andino';

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $urlGoogleMapsOriginal = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7)]
    #[Assert\Range(min: -90, max: 90, notInRangeMessage: 'La latitud debe estar entre -90 y 90.')]
    private string $latitud = '5.5352800';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7)]
    #[Assert\Range(min: -180, max: 180, notInRangeMessage: 'La longitud debe estar entre -180 y 180.')]
    private string $longitud = '-73.3677800';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $videosYoutube = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagenPrincipal = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $reportadoPorNombre = null;

    #[ORM\Column(length: 160, nullable: true)]
    #[Assert\Email(message: 'Ingresa un correo electrónico válido.')]
    private ?string $reportadoPorEmail = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $codigoDescuentoEnviado = null;

    #[ORM\Column(length: 30, options: ['default' => 'siembra'])]
    private string $tipoPunto = self::TIPO_SIEMBRA;

    #[ORM\Column]
    private bool $publicado = true;

    #[ORM\Column]
    private \DateTimeImmutable $creadoEn;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $this->fechaSiembra = new \DateTimeImmutable('today');
        $this->creadoEn = new \DateTimeImmutable();
        $this->actualizadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodigoExterno(): ?string
    {
        return $this->codigoExterno;
    }

    public function setCodigoExterno(?string $codigoExterno): static
    {
        $this->codigoExterno = $codigoExterno;

        return $this;
    }

    public function getNombreLugar(): string
    {
        return $this->nombreLugar;
    }

    public function setNombreLugar(string $nombreLugar): static
    {
        $this->nombreLugar = trim($nombreLugar);

        return $this;
    }

    public function getMunicipio(): ?string
    {
        return $this->municipio;
    }

    public function setMunicipio(?string $municipio): static
    {
        $this->municipio = $municipio !== null && trim($municipio) !== '' ? trim($municipio) : null;

        return $this;
    }

    public function getFechaSiembra(): \DateTimeImmutable
    {
        return $this->fechaSiembra;
    }

    public function setFechaSiembra(\DateTimeInterface $fechaSiembra): static
    {
        $this->fechaSiembra = $fechaSiembra instanceof \DateTimeImmutable
            ? $fechaSiembra
            : \DateTimeImmutable::createFromInterface($fechaSiembra);

        return $this;
    }

    public function getNumeroPlantas(): int
    {
        return $this->numeroPlantas;
    }

    public function setNumeroPlantas(int $numeroPlantas): static
    {
        $this->numeroPlantas = max(1, $numeroPlantas);

        return $this;
    }

    public function getEspeciePrincipal(): string
    {
        return $this->especiePrincipal;
    }

    public function setEspeciePrincipal(string $especiePrincipal): static
    {
        $this->especiePrincipal = trim($especiePrincipal);

        return $this;
    }

    public function getUrlGoogleMapsOriginal(): ?string
    {
        return $this->urlGoogleMapsOriginal;
    }

    public function setUrlGoogleMapsOriginal(?string $urlGoogleMapsOriginal): static
    {
        $this->urlGoogleMapsOriginal = $urlGoogleMapsOriginal !== null && trim($urlGoogleMapsOriginal) !== ''
            ? trim($urlGoogleMapsOriginal)
            : null;

        return $this;
    }

    public function getLatitud(): string
    {
        return $this->latitud;
    }

    public function getLatitudFloat(): float
    {
        return (float) $this->latitud;
    }

    public function setLatitud(float|string $latitud): static
    {
        $this->latitud = number_format((float) $latitud, 7, '.', '');

        return $this;
    }

    public function getLongitud(): string
    {
        return $this->longitud;
    }

    public function getLongitudFloat(): float
    {
        return (float) $this->longitud;
    }

    public function setLongitud(float|string $longitud): static
    {
        $this->longitud = number_format((float) $longitud, 7, '.', '');

        return $this;
    }

    public function getGoogleMapsNavUrl(): string
    {
        return sprintf('https://www.google.com/maps?q=%s,%s', $this->latitud, $this->longitud);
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

    public function getVideosYoutube(): ?string
    {
        return $this->videosYoutube;
    }

    public function setVideosYoutube(?string $videosYoutube): static
    {
        $this->videosYoutube = $videosYoutube;

        return $this;
    }

    /**
     * @return list<array{url: string, videoId: ?string, embedUrl: ?string}>
     */
    public function getVideosYoutubeLista(): array
    {
        if ($this->videosYoutube === null || trim($this->videosYoutube) === '') {
            return [];
        }

        $lista = [];
        $lineas = preg_split('/[\r\n\s]+/', trim($this->videosYoutube)) ?: [];

        foreach ($lineas as $url) {
            $url = trim($url);
            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                continue;
            }

            $videoId = null;
            if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $url, $m)) {
                $videoId = $m[1];
            }

            $lista[] = [
                'url' => $url,
                'videoId' => $videoId,
                'embedUrl' => $videoId ? sprintf('https://www.youtube.com/embed/%s', $videoId) : null,
            ];
        }

        return $lista;
    }

    public function getImagenPrincipal(): ?string
    {
        return $this->imagenPrincipal;
    }

    public function setImagenPrincipal(?string $imagenPrincipal): static
    {
        $this->imagenPrincipal = $imagenPrincipal;

        return $this;
    }

    public function getImagenPublicPath(): ?string
    {
        return $this->imagenPrincipal ? 'uploads/siembras/' . ltrim($this->imagenPrincipal, '/') : null;
    }

    public function getReportadoPorNombre(): ?string
    {
        return $this->reportadoPorNombre;
    }

    public function setReportadoPorNombre(?string $reportadoPorNombre): static
    {
        $this->reportadoPorNombre = $reportadoPorNombre !== null && trim($reportadoPorNombre) !== ''
            ? trim($reportadoPorNombre)
            : null;

        return $this;
    }

    public function getReportadoPorEmail(): ?string
    {
        return $this->reportadoPorEmail;
    }

    public function setReportadoPorEmail(?string $reportadoPorEmail): static
    {
        $this->reportadoPorEmail = $reportadoPorEmail !== null && trim($reportadoPorEmail) !== ''
            ? mb_strtolower(trim($reportadoPorEmail))
            : null;

        return $this;
    }

    public function getCodigoDescuentoEnviado(): ?string
    {
        return $this->codigoDescuentoEnviado;
    }

    public function setCodigoDescuentoEnviado(?string $codigoDescuentoEnviado): static
    {
        $this->codigoDescuentoEnviado = $codigoDescuentoEnviado !== null && trim($codigoDescuentoEnviado) !== ''
            ? strtoupper(trim($codigoDescuentoEnviado))
            : null;

        return $this;
    }

    public function getTipoPunto(): string
    {
        return $this->tipoPunto;
    }

    public function setTipoPunto(string $tipoPunto): static
    {
        $this->tipoPunto = in_array($tipoPunto, array_values(self::TIPOS_PUNTO), true)
            ? $tipoPunto
            : self::TIPO_SIEMBRA;

        return $this;
    }

    public function getTipoPuntoEtiqueta(): string
    {
        return match ($this->tipoPunto) {
            self::TIPO_SEDE_PRINCIPAL => 'Sede Principal — El Legado del Roble',
            self::TIPO_VIVERO_SEDE => 'Vivero / Sede Aliada',
            default => 'Jornada de siembra',
        };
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
        return sprintf('%s (%s — %d plantas)', $this->nombreLugar, $this->fechaSiembra->format('Y-m-d'), $this->numeroPlantas);
    }
}
