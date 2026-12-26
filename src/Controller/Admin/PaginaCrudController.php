<?php

namespace App\Controller\Admin;

use App\Entity\Pagina;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @extends AbstractCrudController<Pagina>
 */
#[IsGranted('ROLE_EDITOR')]
class PaginaCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly SluggerInterface $slugger,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Pagina::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Página')
            ->setEntityLabelInPlural('Páginas Personalizadas')
            ->setDefaultSort(['actualizadaEn' => 'DESC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(BooleanFilter::new('publicada', 'Publicada'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield FormField::addFieldset('Datos de la Página')
            ->setHelp('Cada página creada aquí queda disponible en /tu-slug, se incluye en el sitemap y puede recibir Bloques de Contenido y enlaces en el Menú o Footer.');
        yield TextField::new('titulo', 'Título')->setMaxLength(32);
        yield SlugField::new('slug', $esListado ? 'URL' : 'URL amigable (slug)')
            ->setTargetFieldName('titulo')
            ->setRequired(false)
            ->setHelp('Ejemplo: "podcast" creará la ruta /podcast.');
        yield TextareaField::new('subtitulo', 'Subtítulo / Introducción (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield BooleanField::new('mostrarCabecera', 'Mostrar cabecera con título')
            ->setHelp('Desactívalo si vas a construir toda la página usando un bloque tipo Hero.')
            ->hideOnIndex();
        yield BooleanField::new('publicada', 'Publicada');
        yield DateTimeField::new('actualizadaEn', 'Fecha')
            ->setFormat('dd/MM/yy')
            ->hideOnForm();

        yield FormField::addFieldset('Contenido Principal (Opcional)');
        yield TextEditorField::new('contenido', 'Contenido editorial')
            ->setRequired(false)
            ->setHelp('Puedes escribir contenido aquí y/o agregar bloques editables desde "Bloques de Contenido" seleccionando esta página.')
            ->hideOnIndex();

        yield FormField::addFieldset('SEO / GEO (Opcional)');
        yield TextField::new('metaTitulo', 'Meta Título (Google)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('metaDescripcion', 'Meta Descripción')
            ->setRequired(false)
            ->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararPagina($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararPagina($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function prepararPagina(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof Pagina) {
            return;
        }

        if ($entityInstance->getSlug() === '') {
            $entityInstance->setSlug(strtolower($this->slugger->slug($entityInstance->getTitulo())->toString()));
        }

        $entityInstance->setActualizadaEn(new \DateTimeImmutable());
    }
}
