<?php

namespace App\Controller\Admin;

use App\Entity\BloqueContenido;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<BloqueContenido>
 */
#[IsGranted('ROLE_EDITOR')]
class BloqueContenidoCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BloqueContenido::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Bloque de Contenido')
            ->setEntityLabelInPlural('Bloques de Contenido')
            ->setPageTitle(Crud::PAGE_INDEX, 'Bloques Editables (Trasladables entre Páginas)')
            ->setDefaultSort(['pagina' => 'ASC', 'orden' => 'ASC'])
            ->setPaginatorPageSize(15);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('pagina', 'Página')->setChoices(BloqueContenido::PAGINAS))
            ->add(ChoiceFilter::new('tipo', 'Tipo de bloque')->setChoices(BloqueContenido::TIPOS))
            ->add(BooleanFilter::new('activo', 'Visible'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield FormField::addFieldset('Ubicación y Traslado')
            ->setHelp('Cambia el campo "Página" y el "Orden" para trasladar este bloque a cualquier sección del sitio.');
        yield ChoiceField::new('pagina', $esListado ? 'Página' : 'Página fija')
            ->setChoices(BloqueContenido::PAGINAS)
            ->renderAsBadges();
        yield AssociationField::new('paginaPersonalizada', 'O página personalizada')
            ->setRequired(false)
            ->setHelp('Si eliges una página creada en "Páginas Personalizadas", este bloque se trasladará allí en lugar de la página fija.')
            ->hideOnIndex();
        yield ChoiceField::new('tipo', $esListado ? 'Diseño' : 'Diseño del bloque')
            ->setChoices(BloqueContenido::TIPOS);
        yield IntegerField::new('orden', 'Orden')
            ->setHelp('Define el orden vertical dentro de la página (10, 20, 30...).');
        yield ChoiceField::new('estiloFondo', 'Fondo visual')
            ->setChoices(BloqueContenido::FONDOS)
            ->hideOnIndex();
        yield BooleanField::new('activo', 'Visible');

        yield FormField::addFieldset('Textos y Contenido');
        yield TextField::new('etiqueta', 'Etiqueta superior (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('titulo', $esListado ? 'Título' : 'Título principal')
            ->setMaxLength(34);
        yield TextareaField::new('subtitulo', 'Subtítulo / Resumen')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextEditorField::new('contenido', 'Contenido enriquecido (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('items', 'Ítems / Tarjetas, Indicadores o Preguntas FAQ (uno por línea)')
            ->setRequired(false)
            ->setHelp('Hero: "Etiqueta | Valor" (puedes usar variables automáticas de BD: {robles}, {robles+}, {jornadas}, {municipios}, {articulos}, {fotos}). Pilares: "Título | Descripción | /ruta | Texto enlace". FAQ (GEO): "Pregunta | Respuesta".')
            ->hideOnIndex();

        yield FormField::addFieldset('Imagen del Bloque');
        yield ImageField::new('imagen', 'Imagen subida')
            ->setBasePath('uploads/bloques')
            ->setUploadDir('public/uploads/bloques')
            ->setUploadedFileNamePattern('bloque-[slug]-[timestamp].[extension]')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('imagenNotaTitulo', 'Título nota bajo imagen (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('imagenNotaTexto', 'Texto nota bajo imagen (opcional)')
            ->setRequired(false)
            ->hideOnIndex();

        yield FormField::addFieldset('Botones de Acción');
        yield TextField::new('botonPrincipalTexto', 'Texto Botón Principal')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('botonPrincipalUrl', 'URL Botón Principal')
            ->setRequired(false)
            ->setHelp('Ejemplo: /mapa, /tienda o https://...')
            ->hideOnIndex();
        yield TextField::new('botonSecundarioTexto', 'Texto Botón Secundario')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('botonSecundarioUrl', 'URL Botón Secundario')
            ->setRequired(false)
            ->hideOnIndex();
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof BloqueContenido) {
            $entityInstance->setActualizadoEn(new \DateTimeImmutable());
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
