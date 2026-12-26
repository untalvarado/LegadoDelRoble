<?php

namespace App\Controller\Admin;

use App\Entity\ConfiguracionSitio;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<ConfiguracionSitio>
 */
#[IsGranted('ROLE_ADMIN')]
class ConfiguracionSitioCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ConfiguracionSitio::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Identidad del Sitio')
            ->setEntityLabelInPlural('Identidad del Sitio')
            ->setPageTitle(Crud::PAGE_INDEX, 'Identidad del Sitio (Logos, Favicons y Footer)')
            ->setPageTitle(Crud::PAGE_EDIT, 'Editar Identidad del Sitio')
            ->showEntityActionsInlined();
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addFieldset('Información General y SEO');
        yield TextField::new('nombreSitio', 'Nombre del sitio');
        yield TextField::new('lema', 'Lema / Subtítulo');
        yield TextareaField::new('descripcionSeo', 'Descripción SEO (Google y redes)')
            ->hideOnIndex();

        yield FormField::addFieldset('Logos y Favicons')
            ->setHelp('Si dejas un campo de imagen vacío se usa el recurso oficial por defecto en /images/brand/.');
        yield ImageField::new('logoHeader', 'Logo del Header')
            ->setBasePath('uploads/identidad')
            ->setUploadDir('public/uploads/identidad')
            ->setUploadedFileNamePattern('logo-header-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Por defecto usa logo_header.png. Puedes subir PNG/SVG/WebP transparente.');
        yield IntegerField::new('alturaLogoHeader', 'Altura Logo Header (px)')
            ->setHelp('Recomendado entre 48 y 72 px para buena legibilidad (por defecto: 56).')
            ->hideOnIndex();
        yield ImageField::new('logoFooter', 'Logo del Footer')
            ->setBasePath('uploads/identidad')
            ->setUploadDir('public/uploads/identidad')
            ->setUploadedFileNamePattern('logo-footer-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Recomendado en versión blanca/clara para contraste sobre fondo verde oscuro.')
            ->hideOnIndex();
        yield IntegerField::new('alturaLogoFooter', 'Altura Logo Footer (px)')
            ->hideOnIndex();
        yield ImageField::new('favicon', 'Favicon del Sitio Público')
            ->setBasePath('uploads/identidad')
            ->setUploadDir('public/uploads/identidad')
            ->setUploadedFileNamePattern('favicon-[timestamp].[extension]')
            ->setRequired(false)
            ->setFormTypeOption('attr', ['accept' => '.png,.ico,.svg,.webp,image/png,image/x-icon,image/svg+xml,image/webp'])
            ->setHelp('Acepta PNG, ICO, SVG o WebP. Por defecto usa favicon.png.')
            ->hideOnIndex();
        yield ImageField::new('faviconAdmin', 'Favicon del Panel Admin')
            ->setBasePath('uploads/identidad')
            ->setUploadDir('public/uploads/identidad')
            ->setUploadedFileNamePattern('favicon-admin-[timestamp].[extension]')
            ->setRequired(false)
            ->setFormTypeOption('attr', ['accept' => '.png,.ico,.svg,.webp,image/png,image/x-icon,image/svg+xml,image/webp'])
            ->setHelp('Acepta PNG, ICO, SVG o WebP. Por defecto usa favicon_admin.png.')
            ->hideOnIndex();

        yield FormField::addFieldset('Botón Principal del Header');
        yield BooleanField::new('mostrarBotonHeader', 'Mostrar botón CTA en el Header')
            ->hideOnIndex();
        yield TextField::new('textoBotonHeader', 'Texto del botón Header')
            ->hideOnIndex();
        yield TextField::new('urlBotonHeader', 'URL del botón Header')
            ->setHelp('Ejemplo: /tienda, /mapa o un enlace externo https://...')
            ->hideOnIndex();

        yield FormField::addFieldset('Textos y Columnas del Footer');
        yield TextareaField::new('descripcionFooter', 'Descripción en el Footer')
            ->hideOnIndex();
        yield TextField::new('tituloColumnaFooter1', 'Título Columna 1 del Footer')
            ->hideOnIndex();
        yield TextField::new('tituloColumnaFooter2', 'Título Columna 2 del Footer')
            ->hideOnIndex();
        yield TextField::new('textoCopyright', 'Texto de Copyright (izquierda)')
            ->hideOnIndex();
        yield TextField::new('textoPieDerecho', 'Texto del pie (derecha)')
            ->hideOnIndex();

        yield FormField::addFieldset('Redes Sociales Oficiales');
        yield TextField::new('urlFacebook', 'Facebook')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('urlInstagram', 'Instagram')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('urlYoutube', 'YouTube (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('urlPatreon', 'Patreon (Guardianes del Bosque)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('urlRedbubble', 'Tienda Redbubble (Merchandising)')
            ->setRequired(false)
            ->hideOnIndex();

        yield FormField::addFieldset('Pagos Locales Sencillos (Nequi, Bre-B, Daviplata y WhatsApp)')
            ->setHelp('Estos datos se muestran automáticamente al cliente cuando realiza un pedido de plántulas o talleres.');
        yield TextField::new('nequiTitular', 'Nombre del titular / cuenta')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('nequiNumero', 'Número Nequi')
            ->setRequired(false)
            ->setHelp('Ej. 300 123 4567')
            ->hideOnIndex();
        yield ImageField::new('nequiQrImagen', 'Imagen Código QR Nequi (opcional)')
            ->setBasePath('uploads/identidad')
            ->setUploadDir('public/uploads/identidad')
            ->setUploadedFileNamePattern('qr-nequi-[timestamp].[extension]')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('brebLlave', 'Llave Bre-B (transferencia inmediata)')
            ->setRequired(false)
            ->setHelp('Ej. @ellegadodelroble o tu llave registrada en Bre-B.')
            ->hideOnIndex();
        yield TextField::new('daviplataNumero', 'Número Daviplata')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('whatsappPedidos', 'WhatsApp para recibir comprobantes (con indicativo 57)')
            ->setRequired(false)
            ->setHelp('Ej. 573001234567 — habilita el botón de envío de comprobante por WhatsApp.')
            ->hideOnIndex();

        yield FormField::addFieldset('Notificaciones por Correo Electrónico')
            ->setHelp('Define a qué correo llegan las solicitudes de Empresas B2B y los avisos de pedidos/comprobantes. Requiere MAILER_DSN configurado en Hostinger.');
        yield TextField::new('correoNotificaciones', 'Correo destinatario de notificaciones')
            ->setRequired(false)
            ->setHelp('Por defecto: info@legadodelroble.com')
            ->hideOnIndex();
        yield TextField::new('correoRemitente', 'Correo remitente (From)')
            ->setRequired(false)
            ->setHelp('Debe coincidir con la cuenta SMTP de Hostinger (ej. info@legadodelroble.com).')
            ->hideOnIndex();
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof ConfiguracionSitio) {
            $entityInstance->setActualizadoEn(new \DateTimeImmutable());
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
