<?php

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:admin:create', description: 'Создать учётную запись администратора')]
final class CreateAdminUserCommand extends Command
{
    public function __construct(
        private readonly AdminUserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Создание администратора');

        $email = mb_strtolower(trim((string) $io->ask('Электронная почта администратора', null, static function ($value): string {
            $email = mb_strtolower(trim((string) $value));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 180) {
                throw new InvalidArgumentException('Введите корректный адрес электронной почты.');
            }

            return $email;
        })));

        if ($this->users->findOneBy(['email' => $email]) instanceof AdminUser) {
            $io->error('Администратор с этим адресом уже существует.');

            return Command::FAILURE;
        }

        $password = $io->askHidden('Пароль (не менее 12 символов)', static function ($value): string {
            if (!is_string($value) || mb_strlen($value) < 12) {
                throw new InvalidArgumentException('Пароль должен содержать не менее 12 символов.');
            }

            return $value;
        });
        $confirmation = $io->askHidden('Повторите пароль');
        if (!is_string($password) || !is_string($confirmation) || !hash_equals($password, $confirmation)) {
            $io->error('Пароли не совпадают. Администратор не создан.');

            return Command::FAILURE;
        }

        $user = new AdminUser($email, '');
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('Учётная запись администратора %s создана.', $email));

        return Command::SUCCESS;
    }
}
