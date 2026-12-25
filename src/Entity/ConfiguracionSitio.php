<?php

namespace App\Entity;

use App\Repository\ConfiguracionSitioRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConfiguracionSitioRepository::class)]
#[ORM\Table(name: 'configuracion_sitio')]
class ConfiguracionSitio
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $nombreSitio = 'Mi Sitio CMS';

    #[ORM\Column(length: 160)]
    private string $lema = 'Plataforma Web Administrable';

    #[ORM\Column(type: Types::TEXT)]
    private string $descripcionSeo = 'Sitio web administrable en Symfony 7 con blog, galería optimizada en WebP, bloques de contenido y SEO técnico.';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoHeader = null;

    #[ORM\Column]
    private int $alturaLogoHeader = 44;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoFooter = null;

    #[ORM\Column]
    private int $alturaLogoFooter = 44;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $favicon = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $faviconAdmin = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $descripcionFooter = 'Descripción institucional editable desde Panel Admin → Identidad y Redes.';

    #[ORM\Column(length: 80)]
    private string $tituloColumnaFooter1 = 'Explorar';

    #[ORM\Column(length: 80)]
    private string $tituloColumnaFooter2 = 'Información';

    #[ORM\Column(length: 180)]
    private string $textoCopyright = 'Mi Sitio CMS. Todos los derechos reservados.';

    #[ORM\Column(length: 180)]
    private string $textoPieDerecho = 'Construido con Symfony 7 + Tailwind CSS.';

    #[ORM\Column]
    private bool $mostrarBotonHeader = true;

    #[ORM\Column(length: 60)]
    private string $textoBotonHeader = 'Contacto';

    #[ORM\Column(length: 255)]
    private string $urlBotonHeader = '/contacto';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlFacebook = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlInstagram = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlYoutube = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlPatreon = null;

    #[ORM\Column]
    private \DateTimeImmutable $actualizadoEn;

    public function __construct()
    {
        $this->actualizadoEn = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getNombreSitio(): string { return $this->nombreSitio; }
    public function setNombreSitio(string $v): static { $this->nombreSitio = $v; return $this; }
    public function getLema(): string { return $this->lema; }
    public function setLema(string $v): static { $this->lema = $v; return $this; }
    public function getDescripcionSeo(): string { return $this->descripcionSeo; }
    public function setDescripcionSeo(string $v): static { $this->descripcionSeo = $v; return $this; }
    public function getLogoHeader(): ?string { return $this->logoHeader; }
    public function setLogoHeader(?string $v): static { $this->logoHeader = $v; return $this; }
    public function getLogoHeaderPublicPath(): string { return $this->logoHeader ? 'uploads/identidad/' . ltrim($this->logoHeader, '/') : 'images/brand/logo-header.svg'; }
    public function getAlturaLogoHeader(): int { return max(28, min(110, $this->alturaLogoHeader)); }
    public function setAlturaLogoHeader(int $v): static { $this->alturaLogoHeader = $v; return $this; }
    public function getLogoFooter(): ?string { return $this->logoFooter; }
    public function setLogoFooter(?string $v): static { $this->logoFooter = $v; return $this; }
    public function getLogoFooterPublicPath(): string { return $this->logoFooter ? 'uploads/identidad/' . ltrim($this->logoFooter, '/') : 'images/brand/logo-footer.svg'; }
    public function getAlturaLogoFooter(): int { return max(28, min(110, $this->alturaLogoFooter)); }
    public function setAlturaLogoFooter(int $v): static { $this->alturaLogoFooter = $v; return $this; }
    public function getFavicon(): ?string { return $this->favicon; }
    public function setFavicon(?string $v): static { $this->favicon = $v; return $this; }
    public function getFaviconPublicPath(): string { return $this->favicon ? 'uploads/identidad/' . ltrim($this->favicon, '/') : 'images/brand/favicon.svg'; }
    public function getFaviconAdmin(): ?string { return $this->faviconAdmin; }
    public function setFaviconAdmin(?string $v): static { $this->faviconAdmin = $v; return $this; }
    public function getFaviconAdminPublicPath(): string { return $this->faviconAdmin ? 'uploads/identidad/' . ltrim($this->faviconAdmin, '/') : 'images/brand/favicon-admin.svg'; }
    public function getDescripcionFooter(): string { return $this->descripcionFooter; }
    public function setDescripcionFooter(string $v): static { $this->descripcionFooter = $v; return $this; }
    public function getTituloColumnaFooter1(): string { return $this->tituloColumnaFooter1; }
    public function setTituloColumnaFooter1(string $v): static { $this->tituloColumnaFooter1 = $v; return $this; }
    public function getTituloColumnaFooter2(): string { return $this->tituloColumnaFooter2; }
    public function setTituloColumnaFooter2(string $v): static { $this->tituloColumnaFooter2 = $v; return $this; }
    public function getTextoCopyright(): string { return $this->textoCopyright; }
    public function setTextoCopyright(string $v): static { $this->textoCopyright = $v; return $this; }
    public function getTextoPieDerecho(): string { return $this->textoPieDerecho; }
    public function setTextoPieDerecho(string $v): static { $this->textoPieDerecho = $v; return $this; }
    public function isMostrarBotonHeader(): bool { return $this->mostrarBotonHeader; }
    public function setMostrarBotonHeader(bool $v): static { $this->mostrarBotonHeader = $v; return $this; }
    public function getTextoBotonHeader(): string { return $this->textoBotonHeader; }
    public function setTextoBotonHeader(string $v): static { $this->textoBotonHeader = $v; return $this; }
    public function getUrlBotonHeader(): string { return $this->urlBotonHeader; }
    public function setUrlBotonHeader(string $v): static { $this->urlBotonHeader = $v; return $this; }
    public function getUrlFacebook(): ?string { return $this->urlFacebook; }
    public function setUrlFacebook(?string $v): static { $this->urlFacebook = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getUrlInstagram(): ?string { return $this->urlInstagram; }
    public function setUrlInstagram(?string $v): static { $this->urlInstagram = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getUrlYoutube(): ?string { return $this->urlYoutube; }
    public function setUrlYoutube(?string $v): static { $this->urlYoutube = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getUrlPatreon(): ?string { return $this->urlPatreon; }
    public function setUrlPatreon(?string $v): static { $this->urlPatreon = $v !== null && trim($v) !== '' ? trim($v) : null; return $this; }
    public function getActualizadoEn(): \DateTimeImmutable { return $this->actualizadoEn; }
    public function setActualizadoEn(\DateTimeImmutable $v): static { $this->actualizadoEn = $v; return $this; }
    public function __toString(): string { return $this->nombreSitio; }
}
