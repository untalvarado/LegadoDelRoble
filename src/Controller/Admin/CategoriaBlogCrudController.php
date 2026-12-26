<?php

namespace App\Controller\Admin;

use App\Entity\CategoriaBlog;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @extends AbstractCrudController<CategoriaBlog>
 */
#[IsGranted('ROLE_EDITOR')]
class CategoriaBlogCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly SluggerInterface $slugger,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return CategoriaBlog::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Categoría del Blog')
            ->setEntityLabelInPlural('Categorías — Diario de Robleton')
            ->setDefaultSort(['orden' => 'ASC', 'nombre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield TextField::new('nombre', 'Nombre')->setMaxLength(28);
        yield SlugField::new('slug', $esListado ? 'URL' : 'Enlace (slug)')
            ->setTargetFieldName('nombre')
            ->setRequired(false);
        yield TextField::new('descripcion', 'Descripción breve')
            ->setRequired(false)
            ->hideOnIndex();
        yield IntegerField::new('orden', 'Orden');
        yield BooleanField::new('activa', 'Activa');
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->asegurarSlug($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->asegurarSlug($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function asegurarSlug(mixed $entityInstance): void
    {
        if ($entityInstance instanceof CategoriaBlog && $entityInstance->getSlug() === '') {
            $entityInstance->setSlug(strtolower($this->slugger->slug($entityInstance->getNombre())->toString()));
        }
    }
}
