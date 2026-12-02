<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class CategoryCrudController extends AbstractCrudController
{
    public function __construct()
    {
    }

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Категория')
            ->setEntityLabelInPlural('Категории');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield TextField::new('name', 'Название')->setRequired(true);
        yield TextField::new('slug', 'Адрес в каталоге')
            ->setRequired(true)
            ->setHelp('Латинские строчные буквы, цифры и дефисы. Например: storage-baskets.');
        yield TextareaField::new('description', 'Описание')->hideOnIndex();
        yield IntegerField::new('sortOrder', 'Порядок')->setHelp('Меньшее число показывается выше.');
        yield BooleanField::new('isPublished', 'Опубликована');
        if ($pageName !== 'new' && $pageName !== 'edit') {
            yield DateTimeField::new('createdAt', 'Создана')->hideOnIndex();
            yield DateTimeField::new('updatedAt', 'Изменена')->hideOnIndex();
        }
    }

    public function createEntity(string $entityFqcn): ?object
    {
        return new Category('', '');
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if ($entityInstance instanceof Category && $entityManager->getRepository(Product::class)->count(['category' => $entityInstance]) > 0) {
            $this->addFlash('warning', 'Категория не удалена: сначала перенесите или удалите связанные корзины.');

            return;
        }

        parent::deleteEntity($entityManager, $entityInstance);
    }
}
