<?php

namespace App\Entity;

use App\Repository\SolicitudEmpresaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SolicitudEmpresaRepository::class)]
#[ORM\Table(name: 'solicitudes_empresas')]
class SolicitudEmpresa
{
    public const TIPOS_INTERES = [
        'Compensación ecológica / Siembra de robles' => 'compensacion_ecologica',
        'Jornada corporativa de siembra en equipo' => 'jornada_corporativa',
        'Patrocinio de vivero / Plántulas' => 'patrocinio_vivero',
        'Consultoría y educación ambiental' => 'consultoria_ambiental',
        'Otra alianza estratégica' => 'otro',
    ];

    public const ESTADOS = [
        'Nueva' => 'nueva',
        'En contacto' => 'en_contacto',
        'Propuesta enviada' => 'propuesta_enviada',
        'Cerrada / Aliado' => 'cerrada',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'El nombre de la empresa u organización es obligatorio.')]
    private string $empresaNombre = '';

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank(message: 'El nombre de la persona de contacto es obligatorio.')]
    private string $contactoNombre = '';

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'El correo corporativo es obligatorio.')]
    #[Assert\Email(message: 'Ingresa un correo electrónico válido.')]
    private string $contactoEmail = '';

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'El teléfono o WhatsApp es obligatorio.')]
    private string $contactoTelefono = '';

    #[ORM\Column(length: 60)]
    private string $tipoInteres = 'compensacion_ecologica';

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $cantidadEstimadaArboles = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Cuéntanos brevemente tu objetivo o consulta.')]
    private string $mensaje = '';

    #[ORM\Column(length: 30)]
    private string $estado = 'nueva';

    #[ORM\Column]
    private \DateTimeImmutable $creadaEn;

    public function __construct()
    {
        $this->creadaEn = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getEmpresaNombre(): string { return $this->empresaNombre; }
    public function setEmpresaNombre(string $v): static { $this->empresaNombre = trim($v); return $this; }
    public function getContactoNombre(): string { return $this->contactoNombre; }
    public function setContactoNombre(string $v): static { $this->contactoNombre = trim($v); return $this; }
    public function getContactoEmail(): string { return $this->contactoEmail; }
    public function setContactoEmail(string $v): static { $this->contactoEmail = mb_strtolower(trim($v)); return $this; }
    public function getContactoTelefono(): string { return $this->contactoTelefono; }
    public function setContactoTelefono(string $v): static { $this->contactoTelefono = trim($v); return $this; }
    public function getTipoInteres(): string { return $this->tipoInteres; }
    public function setTipoInteres(string $v): static { $this->tipoInteres = $v; return $this; }
    public function getCantidadEstimadaArboles(): ?int { return $this->cantidadEstimadaArboles; }
    public function setCantidadEstimadaArboles(?int $v): static { $this->cantidadEstimadaArboles = $v; return $this; }
    public function getMensaje(): string { return $this->mensaje; }
    public function setMensaje(string $v): static { $this->mensaje = trim($v); return $this; }
    public function getEstado(): string { return $this->estado; }
    public function setEstado(string $v): static { $this->estado = $v; return $this; }
    public function getCreadaEn(): \DateTimeImmutable { return $this->creadaEn; }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->empresaNombre, $this->contactoNombre);
    }
}
