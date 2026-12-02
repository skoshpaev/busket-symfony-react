<?php

namespace App\Controller\Admin;

use App\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AdminUserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return AdminUser::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Администратор')
            ->setEntityLabelInPlural('Администраторы');
    }

    public function configureActions(Actions $actions): Actions
    {
        $canDelete = $this->entityManager->getRepository(AdminUser::class)->count([]) > 1;
        $currentUserId = ($this->getUser() instanceof AdminUser) ? $this->getUser()->getId() : null;
        $displayDelete = static fn (?AdminUser $user): bool => $canDelete && $user instanceof AdminUser && $user->getId() !== $currentUserId;

        return $actions
            ->remove(Crud::PAGE_INDEX, Action::BATCH_DELETE)
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $action) => $action->displayIf($displayDelete))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, static fn (Action $action) => $action->displayIf($displayDelete));
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield EmailField::new('email', 'Электронная почта')->setRequired(true);
        yield TextField::new('plainPassword', 'Новый пароль')
            ->setFormType(PasswordType::class)
            ->setFormTypeOption('always_empty', true)
            ->setRequired($pageName === Crud::PAGE_NEW)
            ->setHelp($pageName === Crud::PAGE_NEW
                ? 'Используйте не менее 12 символов.'
                : 'Оставьте пустым, чтобы не менять пароль.')
            ->hideOnIndex()
            ->hideOnDetail();
        yield TextField::new('plainPasswordConfirmation', 'Повторите новый пароль')
            ->setFormType(PasswordType::class)
            ->setFormTypeOption('always_empty', true)
            ->setRequired($pageName === Crud::PAGE_NEW)
            ->hideOnIndex()
            ->hideOnDetail();
        yield DateTimeField::new('createdAt', 'Создана')->hideOnForm();
    }

    public function createEntity(string $entityFqcn): ?object
    {
        return new AdminUser('', '');
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof AdminUser) {
            parent::persistEntity($entityManager, $entityInstance);

            return;
        }

        $plainPassword = $entityInstance->getPlainPassword();
        if ($plainPassword === null || mb_strlen($plainPassword) < 12) {
            throw new BadRequestHttpException($this->translator->trans('Пароль должен содержать не менее 12 символов.'));
        }
        if ($entityInstance->getPlainPasswordConfirmation() === null || !hash_equals($plainPassword, $entityInstance->getPlainPasswordConfirmation())) {
            throw new BadRequestHttpException($this->translator->trans('Пароли не совпадают.'));
        }

        $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
        $entityInstance->eraseCredentials();
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof AdminUser) {
            $plainPassword = $entityInstance->getPlainPassword();
            $confirmation = $entityInstance->getPlainPasswordConfirmation();
            if ($plainPassword === null && $confirmation !== null) {
                throw new BadRequestHttpException($this->translator->trans('Введите новый пароль, чтобы подтвердить его.'));
            }
            if ($plainPassword !== null && $plainPassword !== '') {
                if (mb_strlen($plainPassword) < 12) {
                    throw new BadRequestHttpException($this->translator->trans('Пароль должен содержать не менее 12 символов.'));
                }
                if ($confirmation === null || !hash_equals($plainPassword, $confirmation)) {
                    throw new BadRequestHttpException($this->translator->trans('Пароли не совпадают.'));
                }

                $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $plainPassword));
            }

            $entityInstance->eraseCredentials();
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof AdminUser || $this->entityManager->getRepository(AdminUser::class)->count([]) <= 1) {
            throw new AccessDeniedHttpException($this->translator->trans('Нельзя удалить последнего администратора.'));
        }

        $currentUser = $this->getUser();
        if ($currentUser instanceof AdminUser && $currentUser->getId() === $entityInstance->getId()) {
            throw new AccessDeniedHttpException($this->translator->trans('Нельзя удалить свою учётную запись.'));
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }
}
