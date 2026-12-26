<?php

namespace App\Controller\Admin;

use App\Entity\Pedido;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Pedido>
 */
#[IsGranted('ROLE_GESTOR_TIENDA')]
class PedidoCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Pedido::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Pedido')
            ->setEntityLabelInPlural('Pedidos y Reservas (Nequi / Bre-B / Daviplata)')
            ->setDefaultSort(['creadoEn' => 'DESC'])
            ->setPaginatorPageSize(15);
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
            ->add(ChoiceFilter::new('estado', 'Estado')->setChoices(Pedido::ESTADOS))
            ->add(ChoiceFilter::new('metodoPago', 'Método de pago')->setChoices(Pedido::METODOS_PAGO));
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield TextField::new('codigoReferencia', $esListado ? 'Ref.' : 'Referencia')->setFormTypeOption('disabled', true);
        yield AssociationField::new('producto', $esListado ? 'Producto' : 'Producto / Taller')->setFormTypeOption('disabled', true);
        yield IntegerField::new('cantidad', 'Cant.')->setFormTypeOption('disabled', true)->hideOnIndex();
        yield IntegerField::new('totalCop', $esListado ? 'Total' : 'Total (COP)')->setFormTypeOption('disabled', true);
        yield ChoiceField::new('metodoPago', 'Pago')
            ->setChoices(Pedido::METODOS_PAGO)
            ->renderAsBadges()
            ->hideOnIndex();
        yield ChoiceField::new('estado', 'Estado')
            ->setChoices(Pedido::ESTADOS)
            ->renderAsBadges([
                Pedido::ESTADO_PENDIENTE => 'warning',
                Pedido::ESTADO_COMPROBANTE => 'info',
                Pedido::ESTADO_VERIFICADO => 'primary',
                Pedido::ESTADO_COMPLETADO => 'success',
                Pedido::ESTADO_CANCELADO => 'danger',
            ]);
        yield TextField::new('clienteNombre', 'Cliente')->setMaxLength(22);
        yield TextField::new('clienteWhatsapp', 'WhatsApp')->hideOnIndex();
        yield EmailField::new('clienteEmail', 'Correo')->hideOnIndex();
        yield TextField::new('ciudadEntrega', 'Ciudad / Entrega')->hideOnIndex();
        yield TextareaField::new('notasCliente', 'Notas del cliente')->hideOnIndex();
        yield ImageField::new('comprobanteImagen', 'Comprobante de pago')
            ->setBasePath('uploads/comprobantes')
            ->setUploadDir('public/uploads/comprobantes')
            ->setRequired(false)
            ->hideOnIndex();
        yield DateTimeField::new('creadoEn', 'Fecha')
            ->setFormat('dd/MM/yy')
            ->hideOnForm();
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance instanceof Pedido) {
            $entityInstance->setActualizadoEn(new \DateTimeImmutable());
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
}
