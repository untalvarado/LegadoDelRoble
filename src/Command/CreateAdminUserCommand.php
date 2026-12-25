<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:crear-admin',
    description: 'Crea o actualiza un usuario administrador para el panel de El Legado del Roble',
)]
class CreateAdminUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Correo electrónico del usuario')
            ->addArgument('password', InputArgument::REQUIRED, 'Contraseña inicial (mínimo 8 caracteres)')
            ->addArgument('nombre', InputArgument::OPTIONAL, 'Nombre visible', 'Administrador')
            ->addOption('rol', 'r', InputOption::VALUE_OPTIONAL, 'Rol del usuario (ROLE_ADMIN, ROLE_EDITOR, ROLE_GESTOR_CAMPO, ROLE_GESTOR_TIENDA)', 'ROLE_ADMIN');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = mb_strtolower(trim((string) $input->getArgument('email')));
        $plainPassword = (string) $input->getArgument('password');
        $nombre = trim((string) $input->getArgument('nombre'));
        $rol = strtoupper(trim((string) $input->getOption('rol')));

        $rolesValidos = ['ROLE_ADMIN', 'ROLE_EDITOR', 'ROLE_GESTOR_CAMPO', 'ROLE_GESTOR_TIENDA', 'ROLE_USER'];
        if (!in_array($rol, $rolesValidos, true)) {
            $io->error('Rol inválido. Opciones permitidas: ' . implode(', ', $rolesValidos));

            return Command::FAILURE;
        }

        if (mb_strlen($plainPassword) < 8) {
            $io->error('La contraseña debe tener al menos 8 caracteres.');

            return Command::FAILURE;
        }

        $user = $this->userRepository->findOneBy(['email' => $email]);
        $isNew = $user === null;

        if ($isNew) {
            $user = new User();
            $user->setEmail($email);
        }

        $user->setNombre($nombre);
        $user->setRoles([$rol]);
        $user->setActivo(true);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf(
            'Usuario %s correctamente: %s (%s) [%s]',
            $isNew ? 'creado' : 'actualizado',
            $user->getEmail(),
            $user->getNombre(),
            $rol,
        ));

        return Command::SUCCESS;
    }
}
