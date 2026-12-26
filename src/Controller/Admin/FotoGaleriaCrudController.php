<?php

namespace App\Controller\Admin;

use App\Entity\FotoGaleria;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<FotoGaleria>
 */
#[IsGranted('ROLE_GESTOR_CAMPO')]
class FotoGaleriaCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ImageOptimizer $imageOptimizer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return FotoGaleria::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Fotografía')
            ->setEntityLabelInPlural('Fotografías de la Galería')
            ->setDefaultSort(['album' => 'ASC', 'orden' => 'ASC', 'id' => 'DESC'])
            ->setPaginatorPageSize(15);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('album', 'Álbum'))
            ->add(EntityFilter::new('siembra', 'Siembra'))
            ->add(BooleanFilter::new('publicado', 'Publicada'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield ImageField::new('archivo', $esListado ? 'Foto' : 'Fotografía')
            ->setBasePath('uploads/galeria')
            ->setUploadDir('public/uploads/galeria')
            ->setUploadedFileNamePattern('foto-[slug]-[timestamp].[extension]')
            ->setRequired($pageName === Crud::PAGE_NEW)
            ->setHelp('Se convierte y comprime automáticamente a WebP (máx. 1600px) al guardar.');
        yield AssociationField::new('album', 'Álbum');
        yield TextField::new('titulo', $esListado ? 'Título' : 'Título (opcional)')
            ->setMaxLength(28)
            ->setRequired(false);
        yield TextField::new('pieDeFoto', 'Pie de foto (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield AssociationField::new('siembra', 'Siembra en el mapa (opcional)')
            ->setRequired(false)
            ->setHelp('Asocia esta foto directamente a una jornada del mapa para mostrarla en su ficha.')
            ->hideOnIndex();
        yield IntegerField::new('orden', 'Orden');
        yield BooleanField::new('publicado', $esListado ? 'Visible' : 'Publicada');
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->optimizarFoto($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->optimizarFoto($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function optimizarFoto(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof FotoGaleria || !$entityInstance->getArchivo()) {
            return;
        }

        $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'galeria';
        $optimized = $this->imageOptimizer->optimizeInPlace($dir, $entityInstance->getArchivo(), 1600);
        $entityInstance->setArchivo($optimized);
    }
}
