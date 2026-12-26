<?php

namespace App\Controller\Admin;

use App\Entity\Producto;
use App\Service\ImageOptimizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @extends AbstractCrudController<Producto>
 */
#[IsGranted('ROLE_GESTOR_TIENDA')]
class ProductoCrudController extends AbstractCrudController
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
        return Producto::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Producto / Taller')
            ->setEntityLabelInPlural('Catálogo (Plántulas, Talleres y Redbubble)')
            ->setDefaultSort(['tipo' => 'ASC', 'orden' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('tipo', 'Tipo')->setChoices(Producto::TIPOS))
            ->add(BooleanFilter::new('activo', 'Activo'));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield FormField::addFieldset('Información Principal');
        yield TextField::new('nombre', 'Nombre')->setMaxLength(30);
        yield SlugField::new('slug', 'Enlace (slug)')
            ->setTargetFieldName('nombre')
            ->setRequired(false)
            ->hideOnIndex();
        yield ChoiceField::new('tipo', $esListado ? 'Tipo' : 'Categoría')
            ->setChoices($esListado ? [
                'Plántula' => Producto::TIPO_PLANTULA,
                'Taller' => Producto::TIPO_TALLER,
                'Merch' => Producto::TIPO_MERCH,
            ] : Producto::TIPOS)
            ->renderAsBadges([
                Producto::TIPO_PLANTULA => 'success',
                Producto::TIPO_TALLER => 'primary',
                Producto::TIPO_MERCH => 'warning',
            ]);
        yield IntegerField::new('precioCop', $esListado ? 'Precio' : 'Precio (COP)')
            ->setRequired(false)
            ->setHelp('Ej. 25000 (sin puntos ni símbolos). Para merchandising Redbubble puedes dejarlo en 0.');
        yield IntegerField::new('cuposDisponibles', 'Cupos / Stock (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield DateField::new('fechaEvento', 'Fecha del taller (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield BooleanField::new('destacado', 'Destacado')
            ->hideOnIndex();
        yield BooleanField::new('activo', 'Visible');
        yield IntegerField::new('orden', 'Orden')->hideOnIndex();

        yield FormField::addFieldset('Imagen, Descripción y Enlace Externo');
        yield ImageField::new('imagen', 'Fotografía')
            ->setBasePath('uploads/productos')
            ->setUploadDir('public/uploads/productos')
            ->setUploadedFileNamePattern('prod-[slug]-[timestamp].[extension]')
            ->setRequired(false)
            ->setHelp('Se optimiza automáticamente a WebP al guardar.')
            ->hideOnIndex();
        yield TextField::new('descripcionCorta', 'Descripción corta (tarjeta)')
            ->hideOnIndex();
        yield TextareaField::new('descripcion', 'Descripción detallada (opcional)')
            ->setRequired(false)
            ->hideOnIndex();
        yield TextField::new('urlExterna', 'URL externa (Redbubble o Link Wompi/Bold opcional)')
            ->setRequired(false)
            ->setHelp('Obligatorio para productos de Merchandising Redbubble. Para plántulas/talleres déjalo vacío para usar el flujo Nequi/Bre-B/Daviplata.')
            ->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararProducto($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->prepararProducto($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function prepararProducto(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof Producto) {
            return;
        }

        if ($entityInstance->getSlug() === '') {
            $entityInstance->setSlug(strtolower($this->slugger->slug($entityInstance->getNombre())->toString()));
        }

        if ($entityInstance->getImagen()) {
            $dir = $this->projectDir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'productos';
            $optimized = $this->imageOptimizer->optimizeInPlace($dir, $entityInstance->getImagen(), 1200);
            $entityInstance->setImagen($optimized);
        }
    }
}
