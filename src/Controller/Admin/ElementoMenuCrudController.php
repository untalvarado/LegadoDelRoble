<?php

namespace App\Controller\Admin;

use App\Entity\ElementoMenu;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<ElementoMenu>
 */
#[IsGranted('ROLE_ADMIN')]
class ElementoMenuCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ElementoMenu::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Enlace de Menú')
            ->setEntityLabelInPlural('Menú y Enlaces del Footer')
            ->setDefaultSort(['ubicacion' => 'ASC', 'orden' => 'ASC'])
            ->setPaginatorPageSize(15);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('ubicacion', 'Ubicación')->setChoices(ElementoMenu::UBICACIONES))
            ->add(BooleanFilter::new('activo', 'Activo'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield TextField::new('etiqueta', $esListado ? 'Etiqueta' : 'Etiqueta visible')->setMaxLength(26);
        yield ChoiceField::new('ubicacion', 'Ubicación')
            ->setChoices($esListado ? [
                'Header' => ElementoMenu::UBICACION_HEADER,
                'Footer 1' => ElementoMenu::UBICACION_FOOTER_1,
                'Footer 2' => ElementoMenu::UBICACION_FOOTER_2,
            ] : ElementoMenu::UBICACIONES)
            ->renderAsBadges([
                ElementoMenu::UBICACION_HEADER => 'success',
                ElementoMenu::UBICACION_FOOTER_1 => 'primary',
                ElementoMenu::UBICACION_FOOTER_2 => 'info',
            ]);
        yield ChoiceField::new('rutaInterna', $esListado ? 'Destino' : 'Página interna fija')
            ->setChoices(ElementoMenu::RUTAS_INTERNAS)
            ->setRequired(false)
            ->setHelp('Elige una sección fija del sitio, o déjalo vacío si eliges una página personalizada o URL externa.');
        yield AssociationField::new('paginaPersonalizada', 'Página personalizada')
            ->setRequired(false)
            ->setHelp('Enlaza directamente a una página creada desde "Páginas Personalizadas".')
            ->hideOnIndex();
        yield TextField::new('urlExterna', 'URL externa / personalizada')
            ->setRequired(false)
            ->setHelp('Si se llena, tiene prioridad sobre la página interna (ej. https://patreon.com/... o /mapa).')
            ->hideOnIndex();
        yield IntegerField::new('orden', 'Orden')
            ->setHelp('Menor número aparece primero (ej. 10, 20, 30).');
        yield BooleanField::new('abrirNuevaPestana', 'Nueva pestaña')
            ->hideOnIndex();
        yield BooleanField::new('activo', 'Visible');
    }
}
