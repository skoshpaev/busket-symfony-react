<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Product;
use App\Service\BasketPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ProductCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketPhotoStorage $photoStorage,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Корзина')
            ->setEntityLabelInPlural('Корзины');
    }

    public function configureActions(Actions $actions): Actions
    {
        if ($this->entityManager->getRepository(Category::class)->count([]) === 0) {
            $actions->remove(Crud::PAGE_INDEX, Action::NEW);
        }

        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield TextField::new('name', 'Название')->setRequired(true);
        yield TextField::new('slug', 'Адрес страницы')
            ->setRequired(true)
            ->setHelp('Латинские строчные буквы, цифры и дефисы.');
        yield AssociationField::new('category', 'Категория')
            ->setRequired(true)
            ->autocomplete();
        yield TextareaField::new('shortDescription', 'Краткое описание')->hideOnIndex();
        yield TextareaField::new('description', 'Подробное описание')->hideOnIndex();
        yield TextareaField::new('configurationOptionsJson', 'Варианты настройки')
            ->setHelp('Укажите JSON-массив подтверждённых вариантов, например ["маленькая", "большая"]. Не добавляйте неподтверждённые материалы и размеры.')
            ->hideOnIndex();
        yield IntegerField::new('sortOrder', 'Порядок')->setHelp('Меньшее число показывается выше.')->hideOnDetail();
        yield BooleanField::new('isPublished', 'Опубликована');
        yield BooleanField::new('isFeatured', 'Показывать на главной');
        yield TextField::new('priceFrom', 'Цена от')->setHelp('Оставьте пустым, пока цена не подтверждена.')->hideOnIndex();
        yield TextField::new('currency', 'Код валюты')->setHelp('Например, ZAR — только если подтверждено мастерской.')->hideOnIndex();
        yield TextField::new('availabilityStatus', 'Наличие или изготовление')
            ->setHelp('Оставьте пустым, пока доступность не подтверждена.')
            ->hideOnIndex();
        yield TextField::new('seoTitle', 'Заголовок для поиска')->hideOnIndex();
        yield TextareaField::new('seoDescription', 'Описание для поиска')->hideOnIndex();
        if ($pageName === Crud::PAGE_DETAIL) {
            yield DateTimeField::new('createdAt', 'Создана');
            yield DateTimeField::new('updatedAt', 'Изменена');
        }
    }

    public function createEntity(string $entityFqcn): ?object
    {
        $category = $this->entityManager->getRepository(Category::class)->findOneBy([], ['sortOrder' => 'ASC', 'id' => 'ASC']);
        if (!$category instanceof Category) {
            throw new NotFoundHttpException($this->translator->trans('Сначала создайте категорию, затем добавляйте корзину.'));
        }

        return new Product($category, '', '');
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $photoPaths = $entityInstance instanceof Product
            ? array_map(static fn ($photo): string => $photo->getStoragePath(), $entityInstance->getPhotos()->toArray())
            : [];

        parent::deleteEntity($entityManager, $entityInstance);

        foreach ($photoPaths as $photoPath) {
            $this->photoStorage->remove($photoPath);
        }
    }
}
