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
    private string $nombreSitio = 'El Legado del Roble';

    #[ORM\Column(length: 160)]
    private string $lema = 'Reforestación y Comunidad';

    #[ORM\Column(type: Types::TEXT)]
    private string $descripcionSeo = 'Proyecto de reforestación de roble andino en Boyacá, Colombia. Explora El Mapa del Legado, El Diario de Robleton y adopta tu plántula.';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoHeader = null;

    #[ORM\Column]
    private int $alturaLogoHeader = 56;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoFooter = null;

    #[ORM\Column]
    private int $alturaLogoFooter = 56;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $favicon = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $faviconAdmin = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $descripcionFooter = 'Iniciativa comunitaria de reforestación con roble andino en Boyacá, Colombia. Construimos bosque nativo con trazabilidad real, educación ambiental y alianzas sostenibles.';

    #[ORM\Column(length: 80)]
    private string $tituloColumnaFooter1 = 'Explorar';

    #[ORM\Column(length: 80)]
    private string $tituloColumnaFooter2 = 'Comunidad';

    #[ORM\Column(length: 180)]
    private string $textoCopyright = 'El Legado del Roble. Todos los derechos reservados.';

    #[ORM\Column(length: 180)]
    private string $textoPieDerecho = 'Sembrando roble andino con propósito en Boyacá, Colombia.';

    #[ORM\Column]
    private bool $mostrarBotonHeader = true;

    #[ORM\Column(length: 60)]
    private string $textoBotonHeader = 'Sembrar un Roble';

    #[ORM\Column(length: 255)]
    private string $urlBotonHeader = '/tienda';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlFacebook = 'https://www.facebook.com/profile.php?id=100084062697254';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlInstagram = 'https://www.instagram.com/ellegadodelroble/';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlYoutube = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlPatreon = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $urlRedbubble = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $nequiNumero = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $nequiTitular = 'El Legado del Roble';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nequiQrImagen = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $brebLlave = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $daviplataNumero = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $whatsappPedidos = null;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $correoNotificaciones = 'info@legadodelroble.com';

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $correoRemitente = 'info@legadodelroble.com';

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

    public function getNombreSitio(): string
    {
        return $this->nombreSitio;
    }

    public function setNombreSitio(string $nombreSitio): static
    {
        $this->nombreSitio = $nombreSitio;

        return $this;
    }

    public function getLema(): string
    {
        return $this->lema;
    }

    public function setLema(string $lema): static
    {
        $this->lema = $lema;

        return $this;
    }

    public function getDescripcionSeo(): string
    {
        return $this->descripcionSeo;
    }

    public function setDescripcionSeo(string $descripcionSeo): static
    {
        $this->descripcionSeo = $descripcionSeo;

        return $this;
    }

    public function getLogoHeader(): ?string
    {
        return $this->logoHeader;
    }

    public function setLogoHeader(?string $logoHeader): static
    {
        $this->logoHeader = $logoHeader;

        return $this;
    }

    public function getLogoHeaderPublicPath(): string
    {
        return $this->logoHeader
            ? 'uploads/identidad/' . ltrim($this->logoHeader, '/')
            : 'images/brand/logo_header.png';
    }

    public function getAlturaLogoHeader(): int
    {
        return max(32, min(110, $this->alturaLogoHeader));
    }

    public function setAlturaLogoHeader(int $alturaLogoHeader): static
    {
        $this->alturaLogoHeader = $alturaLogoHeader;

        return $this;
    }

    public function getLogoFooter(): ?string
    {
        return $this->logoFooter;
    }

    public function setLogoFooter(?string $logoFooter): static
    {
        $this->logoFooter = $logoFooter;

        return $this;
    }

    public function getLogoFooterPublicPath(): string
    {
        return $this->logoFooter
            ? 'uploads/identidad/' . ltrim($this->logoFooter, '/')
            : 'images/brand/logo-horizontal-blanco.png';
    }

    public function getAlturaLogoFooter(): int
    {
        return max(32, min(110, $this->alturaLogoFooter));
    }

    public function setAlturaLogoFooter(int $alturaLogoFooter): static
    {
        $this->alturaLogoFooter = $alturaLogoFooter;

        return $this;
    }

    public function getFavicon(): ?string
    {
        return $this->favicon;
    }

    public function setFavicon(?string $favicon): static
    {
        $this->favicon = $favicon;

        return $this;
    }

    public function getFaviconPublicPath(): string
    {
        return $this->favicon
            ? 'uploads/identidad/' . ltrim($this->favicon, '/')
            : 'images/brand/favicon.png';
    }

    public function getFaviconAdmin(): ?string
    {
        return $this->faviconAdmin;
    }

    public function setFaviconAdmin(?string $faviconAdmin): static
    {
        $this->faviconAdmin = $faviconAdmin;

        return $this;
    }

    public function getFaviconAdminPublicPath(): string
    {
        return $this->faviconAdmin
            ? 'uploads/identidad/' . ltrim($this->faviconAdmin, '/')
            : 'images/brand/favicon_admin.png';
    }

    public function getDescripcionFooter(): string
    {
        return $this->descripcionFooter;
    }

    public function setDescripcionFooter(string $descripcionFooter): static
    {
        $this->descripcionFooter = $descripcionFooter;

        return $this;
    }

    public function getTituloColumnaFooter1(): string
    {
        return $this->tituloColumnaFooter1;
    }

    public function setTituloColumnaFooter1(string $tituloColumnaFooter1): static
    {
        $this->tituloColumnaFooter1 = $tituloColumnaFooter1;

        return $this;
    }

    public function getTituloColumnaFooter2(): string
    {
        return $this->tituloColumnaFooter2;
    }

    public function setTituloColumnaFooter2(string $tituloColumnaFooter2): static
    {
        $this->tituloColumnaFooter2 = $tituloColumnaFooter2;

        return $this;
    }

    public function getTextoCopyright(): string
    {
        return $this->textoCopyright;
    }

    public function setTextoCopyright(string $textoCopyright): static
    {
        $this->textoCopyright = $textoCopyright;

        return $this;
    }

    public function getTextoPieDerecho(): string
    {
        return $this->textoPieDerecho;
    }

    public function setTextoPieDerecho(string $textoPieDerecho): static
    {
        $this->textoPieDerecho = $textoPieDerecho;

        return $this;
    }

    public function isMostrarBotonHeader(): bool
    {
        return $this->mostrarBotonHeader;
    }

    public function setMostrarBotonHeader(bool $mostrarBotonHeader): static
    {
        $this->mostrarBotonHeader = $mostrarBotonHeader;

        return $this;
    }

    public function getTextoBotonHeader(): string
    {
        return $this->textoBotonHeader;
    }

    public function setTextoBotonHeader(string $textoBotonHeader): static
    {
        $this->textoBotonHeader = $textoBotonHeader;

        return $this;
    }

    public function getUrlBotonHeader(): string
    {
        return $this->urlBotonHeader;
    }

    public function setUrlBotonHeader(string $urlBotonHeader): static
    {
        $this->urlBotonHeader = $urlBotonHeader;

        return $this;
    }

    public function getUrlFacebook(): ?string
    {
        return $this->urlFacebook;
    }

    public function setUrlFacebook(?string $urlFacebook): static
    {
        $this->urlFacebook = $urlFacebook !== null && trim($urlFacebook) !== '' ? trim($urlFacebook) : null;

        return $this;
    }

    public function getUrlInstagram(): ?string
    {
        return $this->urlInstagram;
    }

    public function setUrlInstagram(?string $urlInstagram): static
    {
        $this->urlInstagram = $urlInstagram !== null && trim($urlInstagram) !== '' ? trim($urlInstagram) : null;

        return $this;
    }

    public function getUrlYoutube(): ?string
    {
        return $this->urlYoutube;
    }

    public function setUrlYoutube(?string $urlYoutube): static
    {
        $this->urlYoutube = $urlYoutube !== null && trim($urlYoutube) !== '' ? trim($urlYoutube) : null;

        return $this;
    }

    public function getUrlPatreon(): ?string
    {
        return $this->urlPatreon;
    }

    public function setUrlPatreon(?string $urlPatreon): static
    {
        $this->urlPatreon = $urlPatreon !== null && trim($urlPatreon) !== '' ? trim($urlPatreon) : null;

        return $this;
    }

    public function getUrlRedbubble(): ?string
    {
        return $this->urlRedbubble;
    }

    public function setUrlRedbubble(?string $urlRedbubble): static
    {
        $this->urlRedbubble = $urlRedbubble !== null && trim($urlRedbubble) !== '' ? trim($urlRedbubble) : null;

        return $this;
    }

    public function getNequiNumero(): ?string
    {
        return $this->nequiNumero;
    }

    public function setNequiNumero(?string $nequiNumero): static
    {
        $this->nequiNumero = $nequiNumero !== null && trim($nequiNumero) !== '' ? trim($nequiNumero) : null;

        return $this;
    }

    public function getNequiTitular(): ?string
    {
        return $this->nequiTitular;
    }

    public function setNequiTitular(?string $nequiTitular): static
    {
        $this->nequiTitular = $nequiTitular !== null && trim($nequiTitular) !== '' ? trim($nequiTitular) : null;

        return $this;
    }

    public function getNequiQrImagen(): ?string
    {
        return $this->nequiQrImagen;
    }

    public function setNequiQrImagen(?string $nequiQrImagen): static
    {
        $this->nequiQrImagen = $nequiQrImagen;

        return $this;
    }

    public function getNequiQrPublicPath(): ?string
    {
        return $this->nequiQrImagen ? 'uploads/identidad/' . ltrim($this->nequiQrImagen, '/') : null;
    }

    public function getBrebLlave(): ?string
    {
        return $this->brebLlave;
    }

    public function setBrebLlave(?string $brebLlave): static
    {
        $this->brebLlave = $brebLlave !== null && trim($brebLlave) !== '' ? trim($brebLlave) : null;

        return $this;
    }

    public function getDaviplataNumero(): ?string
    {
        return $this->daviplataNumero;
    }

    public function setDaviplataNumero(?string $daviplataNumero): static
    {
        $this->daviplataNumero = $daviplataNumero !== null && trim($daviplataNumero) !== '' ? trim($daviplataNumero) : null;

        return $this;
    }

    public function getWhatsappPedidos(): ?string
    {
        return $this->whatsappPedidos;
    }

    public function getWhatsappPedidosLimpio(): ?string
    {
        if ($this->whatsappPedidos === null) {
            return null;
        }
        $digitos = preg_replace('/\D+/', '', $this->whatsappPedidos) ?? '';

        return $digitos !== '' ? $digitos : null;
    }

    public function setWhatsappPedidos(?string $whatsappPedidos): static
    {
        $this->whatsappPedidos = $whatsappPedidos !== null && trim($whatsappPedidos) !== '' ? trim($whatsappPedidos) : null;

        return $this;
    }

    public function getCorreoNotificaciones(): ?string
    {
        return $this->correoNotificaciones;
    }

    public function setCorreoNotificaciones(?string $correoNotificaciones): static
    {
        $this->correoNotificaciones = $correoNotificaciones !== null && trim($correoNotificaciones) !== ''
            ? mb_strtolower(trim($correoNotificaciones))
            : null;

        return $this;
    }

    public function getCorreoRemitente(): ?string
    {
        return $this->correoRemitente;
    }

    public function setCorreoRemitente(?string $correoRemitente): static
    {
        $this->correoRemitente = $correoRemitente !== null && trim($correoRemitente) !== ''
            ? mb_strtolower(trim($correoRemitente))
            : null;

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
        return $this->nombreSitio;
    }
}
