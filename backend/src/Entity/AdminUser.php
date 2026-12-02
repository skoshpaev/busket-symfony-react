<?php

namespace App\Entity;

use App\Repository\AdminUserRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AdminUserRepository::class)]
#[ORM\Table(name: 'admin_user')]
#[ORM\UniqueConstraint(name: 'uniq_admin_user_email', columns: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Администратор с этим адресом уже существует.')]
#[Assert\Callback('validatePlainPassword')]
class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Укажите адрес электронной почты.')]
    #[Assert\Email(message: 'Введите корректный адрес электронной почты.')]
    #[Assert\Length(max: 180)]
    private string $email;

    #[ORM\Column(length: 255)]
    private string $password;

    private ?string $plainPassword = null;

    private ?string $plainPasswordConfirmation = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(string $email, string $password, array $roles = ['ROLE_ADMIN'])
    {
        $this->email = mb_strtolower(trim($email));
        $this->password = $password;
        $this->roles = array_values(array_unique($roles));
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_ADMIN';

        return array_values(array_unique($roles));
    }

    public function setRoles(array $roles): self
    {
        $this->roles = array_values(array_unique($roles));

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = $plainPassword === '' ? null : $plainPassword;

        return $this;
    }

    public function getPlainPasswordConfirmation(): ?string
    {
        return $this->plainPasswordConfirmation;
    }

    public function setPlainPasswordConfirmation(?string $plainPasswordConfirmation): self
    {
        $this->plainPasswordConfirmation = $plainPasswordConfirmation === '' ? null : $plainPasswordConfirmation;

        return $this;
    }

    public function validatePlainPassword(ExecutionContextInterface $context): void
    {
        if ($this->plainPassword !== null && mb_strlen($this->plainPassword) < 12) {
            $context->buildViolation('Пароль должен содержать не менее 12 символов.')
                ->atPath('plainPassword')
                ->addViolation();
        }

        if ($this->plainPassword !== null && $this->plainPasswordConfirmation !== $this->plainPassword) {
            $context->buildViolation('Пароли не совпадают.')
                ->atPath('plainPasswordConfirmation')
                ->addViolation();
        }

        if ($this->plainPassword === null && $this->plainPasswordConfirmation !== null) {
            $context->buildViolation('Введите новый пароль, чтобы подтвердить его.')
                ->atPath('plainPasswordConfirmation')
                ->addViolation();
        }
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
        $this->plainPasswordConfirmation = null;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
