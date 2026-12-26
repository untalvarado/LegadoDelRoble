<?php

namespace App\Controller\Admin;

use App\Entity\ArticuloBlog;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @extends AbstractCrudController<ArticuloBlog>
 */
#[IsGranted('ROLE_EDITOR')]
class ArticuloBlogCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly ImageOptimizer $imageOptimizer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ArticuloBlog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Artículo')
            ->setEntityLabelInPlural('El Diario de Robleton (Artículos)')
            ->setDefaultSort(['publicadoEn' => 'DESC'])
            ->setPaginatorPageSize(15);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('categoria', 'Categoría'))
            ->add(BooleanFilter::new('destacado', 'Destacado'))
            ->add(BooleanFilter::new('publicado', 'Publicado'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield FormField::addFieldset('Información del Artículo');
        yield TextField::new('titulo', 'Título')->setMaxLength(36);
        yield SlugField::new('slug', 'Enlace amigable (slug)')
            ->setTargetFieldName('titulo')
            ->setRequired(false)
            ->hideOnIndex();
        yield AssociationField::new('categoria', 'Categoría');
        yield TextField::new('autorNombre', 'Autor')
            ->setHelp('Por defecto: General Robleton.')
            ->hideOnIndex();
        yield DateTimeField::new('publicadoEn', $esListado ? 'Fecha' : 'Fecha de publicación')
            ->setFormat('dd/MM/yy');
        yield BooleanField::new('destacado', 'Destacado')
            ->hideOnIndex();
        yield BooleanField::new('publicado', 'Publicado');

        yield FormField::addFieldset('Portada y Conexión con el Mapa');
        yield ImageField::new('imagenPortada', 'Imagen de portada')
            ->setBasePath('uploads/blog')
            ->setUploadDir('public/uploads/blog')
            ->setUploadedFileNamePattern('blog-[slug]-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Se optimiza automáticamente a formato WebP ligero al guardar.')
            ->hideOnIndex();
        yield AssociationField::new('siembraRelacionada', 'Siembra relacionada (opcional)')
            ->setRequired(false)
            ->setHelp('Si esta crónica habla de una jornada del mapa, vincúlala aquí.')
            ->hideOnIndex();

        yield FormField::addFieldset('Contenido Editorial');
        yield TextareaField::new('extracto', 'Extracto / Resumen')
            ->setHelp('Aparece en las tarjetas del blog y al compartir en Facebook o WhatsApp.')
            ->hideOnIndex();
        yield TextEditorField::new('contenido', 'Contenido del artículo')
            ->hideOnIndex();

        yield FormField::addFieldset('SEO y GEO (Optimización para Buscadores e IA)')
            ->setHelp('Si se dejan vacíos, se utilizan automáticamente el título y el extracto.');
        yield TextareaField::new('resumenClave', 'Puntos clave / Resumen rápido GEO (uno por línea)')
            ->setRequired(false)
            ->setHelp('Se muestra en un recuadro "En resumen" al inicio del artículo para facilitar lectura rápida y citas por motores de IA.')
            ->hideOnIndex();
        yield TextField::new('metaTitulo', 'Meta Título (Google)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('metaDescripcion', 'Meta Descripción (Google y redes)')
            ->setRequired(false)
            ->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararArticulo($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararArticulo($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function prepararArticulo(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof ArticuloBlog) {
            return;
        }

        if ($entityInstance->getSlug() === '') {
            $entityInstance->setSlug(strtolower($this->slugger->slug($entityInstance->getTitulo())->toString()));
        }

        $entityInstance->setActualizadoEn(new \DateTimeImmutable());

        if ($entityInstance->getImagenPortada()) {
            $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'blog';
            $optimized = $this->imageOptimizer->optimizeInPlace($dir, $entityInstance->getImagenPortada(), 1600);
            $entityInstance->setImagenPortada($optimized);
        }
    }
}
