<?php

namespace App\Controller\Admin;

use App\Entity\AlbumGaleria;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @extends AbstractCrudController<AlbumGaleria>
 */
#[IsGranted('ROLE_GESTOR_CAMPO')]
class AlbumGaleriaCrudController extends AbstractCrudController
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
        return AlbumGaleria::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Álbum')
            ->setEntityLabelInPlural('Álbumes de Galería')
            ->setDefaultSort(['orden' => 'ASC', 'fechaEvento' => 'DESC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(BooleanFilter::new('publicado', 'Publicado'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield TextField::new('titulo', $esListado ? 'Álbum' : 'Título del álbum')->setMaxLength(34);
        yield SlugField::new('slug', 'Enlace (slug)')
            ->setTargetFieldName('titulo')
            ->setRequired(false)
            ->hideOnIndex();
        yield DateField::new('fechaEvento', $esListado ? 'Fecha' : 'Fecha del evento / jornada')
            ->setFormat('yyyy-MM-dd')
            ->setRequired(false);
        yield AssociationField::new('siembra', 'Vincular a jornada del Mapa (opcional)')
            ->setRequired(false)
            ->setHelp('Si lo vinculas a una siembra, todas las fotos de este álbum aparecerán automáticamente en su ficha del mapa.')
            ->hideOnIndex();
        yield IntegerField::new('cantidadFotosPublicadas', 'Fotos')
            ->onlyOnIndex();
        yield ImageField::new('imagenPortada', 'Portada del álbum (opcional)')
            ->setBasePath('uploads/galeria')
            ->setUploadDir('public/uploads/galeria')
            ->setUploadedFileNamePattern('album-[slug]-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Si se deja vacío, toma automáticamente la primera foto del álbum.')
            ->hideOnIndex();
        yield TextareaField::new('descripcion', 'Descripción')
            ->setRequired(false)
            ->hideOnIndex();
        yield IntegerField::new('orden', 'Orden');
        yield BooleanField::new('publicado', $esListado ? 'Visible' : 'Publicado');
        yield TextField::new('metaTitulo', 'Meta Título SEO (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextareaField::new('metaDescripcion', 'Meta Descripción SEO (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararAlbum($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararAlbum($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function prepararAlbum(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof AlbumGaleria) {
            return;
        }

        if ($entityInstance->getSlug() === '') {
            $entityInstance->setSlug(strtolower($this->slugger->slug($entityInstance->getTitulo())->toString()));
        }

        if ($entityInstance->getImagenPortada()) {
            $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'galeria';
            $optimized = $this->imageOptimizer->optimizeInPlace($dir, $entityInstance->getImagenPortada(), 1400);
            $entityInstance->setImagenPortada($optimized);
        }
    }
}
