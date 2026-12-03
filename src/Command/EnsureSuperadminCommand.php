<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Enum\AccessLevel;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:ensure-superadmin', description: 'Create the superadmin from SUPERADMIN_EMAIL and SUPERADMIN_PASSWORD when missing.')]
final class EnsureSuperadminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = (string) ($_SERVER['SUPERADMIN_EMAIL'] ?? $_ENV['SUPERADMIN_EMAIL'] ?? '');
        $password = (string) ($_SERVER['SUPERADMIN_PASSWORD'] ?? $_ENV['SUPERADMIN_PASSWORD'] ?? '');

        if ($email === '' || $password === '') {
            $io->warning('SUPERADMIN_EMAIL or SUPERADMIN_PASSWORD is empty, skipping.');

            return Command::SUCCESS;
        }

        if ($this->users->findOneByEmail($email) !== null) {
            $io->note(sprintf('User %s already exists.', $email));

            return Command::SUCCESS;
        }

        $user = new User($email, 'UTC');
        $user->setRoles(['ROLE_SUPER_ADMIN']);
        $user->setAccessLevel(AccessLevel::Full);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $io->success(sprintf('Superadmin %s created.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
