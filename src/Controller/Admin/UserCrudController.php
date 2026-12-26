<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<User>
 */
#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Usuario')
            ->setEntityLabelInPlural('Usuarios')
            ->setDefaultSort(['creadoEn' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $esListado = $pageName === Crud::PAGE_INDEX;

        yield IdField::new('id')->hideOnForm()->hideOnIndex();
        yield TextField::new('nombre', 'Nombre')->setMaxLength(26);
        yield EmailField::new('email', $esListado ? 'Correo' : 'Correo electrónico');
        yield TextField::new('password', 'Contraseña')
            ->setFormType(PasswordType::class)
            ->onlyOnForms()
            ->setRequired($pageName === Crud::PAGE_NEW)
            ->setHelp($pageName === Crud::PAGE_EDIT ? 'Déjalo igual para mantener la contraseña actual o escribe una nueva.' : 'Mínimo 8 caracteres.');
        yield ChoiceField::new('roles', 'Roles')
            ->setChoices($esListado ? [
                'Admin' => 'ROLE_ADMIN',
                'Editor' => 'ROLE_EDITOR',
                'Campo' => 'ROLE_GESTOR_CAMPO',
                'Tienda' => 'ROLE_GESTOR_TIENDA',
                'Usuario' => 'ROLE_USER',
            ] : [
                'Administrador General (acceso total + caché + usuarios)' => 'ROLE_ADMIN',
                'Editor de Contenidos (bloques, mapa, blog, galería)' => 'ROLE_EDITOR',
                'Gestor de Campo (solo siembras y puntos del mapa)' => 'ROLE_GESTOR_CAMPO',
                'Gestor de Tienda (pedidos, talleres y pagos)' => 'ROLE_GESTOR_TIENDA',
                'Usuario base (sin panel admin)' => 'ROLE_USER',
            ])
            ->allowMultipleChoices()
            ->renderAsBadges([
                'ROLE_ADMIN' => 'danger',
                'ROLE_EDITOR' => 'success',
                'ROLE_GESTOR_CAMPO' => 'primary',
                'ROLE_GESTOR_TIENDA' => 'warning',
                'ROLE_USER' => 'secondary',
            ]);
        yield BooleanField::new('activo', 'Activo');
        yield DateTimeField::new('creadoEn', 'Creado en')->hideOnForm()->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPasswordIfNeeded($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPasswordIfNeeded($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function hashPasswordIfNeeded(mixed $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            return;
        }

        $plainPassword = $entityInstance->getPassword();
        if ($plainPassword !== null && $plainPassword !== '' && !str_starts_with($plainPassword, '$2y$') && !str_starts_with($plainPassword, '$argon2')) {
            $entityInstance->setPassword(
                $this->passwordHasher->hashPassword($entityInstance, $plainPassword)
            );
        }
    }
}
