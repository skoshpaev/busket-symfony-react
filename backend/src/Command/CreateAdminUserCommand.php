<?php

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:admin:create', description: 'Создать учётную запись администратора / Create an administrator account')]
final class CreateAdminUserCommand extends Command
{
    private const MESSAGES = [
        'ru' => [
            'title' => 'Создание администратора',
            'email' => 'Электронная почта администратора',
            'invalid_email' => 'Введите корректный адрес электронной почты.',
            'existing_email' => 'Администратор с этим адресом уже существует.',
            'password' => 'Пароль (не менее 12 символов)',
            'invalid_password' => 'Пароль должен содержать не менее 12 символов.',
            'password_confirmation' => 'Повторите пароль',
            'password_mismatch' => 'Пароли не совпадают. Администратор не создан.',
            'created' => 'Учётная запись администратора %s создана.',
        ],
        'en' => [
            'title' => 'Create administrator',
            'email' => 'Administrator email',
            'invalid_email' => 'Enter a valid email address.',
            'existing_email' => 'An administrator with this email address already exists.',
            'password' => 'Password (at least 12 characters)',
            'invalid_password' => 'The password must contain at least 12 characters.',
            'password_confirmation' => 'Confirm password',
            'password_mismatch' => 'Passwords do not match. The administrator was not created.',
            'created' => 'Administrator account %s was created.',
        ],
    ];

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
        $languageQuestion = new ChoiceQuestion(
            'Выберите язык / Choose language',
            ['ru' => 'Русский', 'en' => 'English'],
            'ru',
        );
        $languageQuestion->setErrorMessage('Неверный выбор / Invalid choice.');
        $language = (string) $io->askQuestion($languageQuestion);
        $messages = self::MESSAGES[$language];

        $io->title($messages['title']);

        $email = mb_strtolower(trim((string) $io->ask($messages['email'], null, static function ($value) use ($messages): string {
            $email = mb_strtolower(trim((string) $value));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 180) {
                throw new InvalidArgumentException($messages['invalid_email']);
            }

            return $email;
        })));

        if ($this->users->findOneBy(['email' => $email]) instanceof AdminUser) {
            $io->error($messages['existing_email']);

            return Command::FAILURE;
        }

        $password = $io->askHidden($messages['password'], static function ($value) use ($messages): string {
            if (!is_string($value) || mb_strlen($value) < 12) {
                throw new InvalidArgumentException($messages['invalid_password']);
            }

            return $value;
        });
        $confirmation = $io->askHidden($messages['password_confirmation']);
        if (!is_string($password) || !is_string($confirmation) || !hash_equals($password, $confirmation)) {
            $io->error($messages['password_mismatch']);

            return Command::FAILURE;
        }

        $user = new AdminUser($email, '');
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf($messages['created'], $email));

        return Command::SUCCESS;
    }
}
