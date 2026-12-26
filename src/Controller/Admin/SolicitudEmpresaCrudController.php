<?php

namespace App\Controller\Admin;

use App\Entity\SolicitudEmpresa;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<SolicitudEmpresa>
 */
#[IsGranted('ROLE_GESTOR_TIENDA')]
class SolicitudEmpresaCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return SolicitudEmpresa::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Solicitud B2B')
            ->setEntityLabelInPlural('Empresas y Alianzas (B2B)')
            ->setDefaultSort(['creadaEn' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('estado', 'Estado')->setChoices(SolicitudEmpresa::ESTADOS))
            ->add(ChoiceFilter::new('tipoInteres', 'Interés')->setChoices(SolicitudEmpresa::TIPOS_INTERES));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield TextField::new('empresaNombre', $esListado ? 'Empresa' : 'Empresa / Organización')->setMaxLength(26);
        yield TextField::new('contactoNombre', 'Contacto')->setMaxLength(22);
        yield EmailField::new('contactoEmail', 'Correo')->hideOnIndex();
        yield TextField::new('contactoTelefono', 'Teléfono / WhatsApp')->hideOnIndex();
        yield ChoiceField::new('tipoInteres', 'Interés')
            ->setChoices(SolicitudEmpresa::TIPOS_INTERES)
            ->hideOnIndex();
        yield IntegerField::new('cantidadEstimadaArboles', $esListado ? 'Árboles' : 'Árboles estimados')
            ->setRequired(false);
        yield ChoiceField::new('estado', 'Estado')
            ->setChoices(SolicitudEmpresa::ESTADOS)
            ->renderAsBadges([
                'nueva' => 'warning',
                'en_contacto' => 'info',
                'propuesta_enviada' => 'primary',
                'cerrada' => 'success',
            ]);
        yield TextareaField::new('mensaje', 'Mensaje')->hideOnIndex();
        yield DateTimeField::new('creadaEn', 'Fecha')
            ->setFormat('dd/MM/yy')
            ->hideOnForm();
    }
}
