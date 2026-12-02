<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Entity\ProductPhoto;
use App\Service\BasketPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Validator\Constraints\Image;

final class ProductPhotoCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketPhotoStorage $photoStorage,
        private readonly TranslatorInterface $translator,
        #[Autowire('%env(resolve:UPLOAD_DIR)%')]
        private readonly string $uploadDirectory,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ProductPhoto::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Фотография')
            ->setEntityLabelInPlural('Фотографии');
    }

    public function configureActions(Actions $actions): Actions
    {
        if ($this->entityManager->getRepository(Product::class)->count([]) === 0) {
            $actions->remove(Crud::PAGE_INDEX, Action::NEW);
        }

        return $actions;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield AssociationField::new('product', 'Корзина')->setRequired(true)->autocomplete();
        yield ImageField::new('storagePath', 'Фотография')
            ->setUploadDir($this->uploadDirectory)
            ->setBasePath('/media')
            ->setUploadedFileNamePattern('[uuid].[extension]')
            ->setFileConstraints(new Image(maxSize: '8M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp']))
            ->mimeTypes('image/jpeg,image/png,image/webp')
            ->maxSize('8M')
            ->keepReplacedFile()
            ->isDeletable(false)
            ->setRequired($pageName === Crud::PAGE_NEW);
        yield TextField::new('altText', 'Описание для доступности')->setRequired(true);
        yield IntegerField::new('position', 'Порядок')->setHelp('Меньшее число показывается раньше.');
        yield BooleanField::new('isPrimary', 'Главная фотография');
        if ($pageName !== Crud::PAGE_NEW && $pageName !== Crud::PAGE_EDIT) {
            yield TextField::new('mimeType', 'Формат');
            yield IntegerField::new('sizeBytes', 'Размер, байт');
            yield IntegerField::new('width', 'Ширина');
            yield IntegerField::new('height', 'Высота');
        }
    }

    public function createEntity(string $entityFqcn): ?object
    {
        $product = $this->entityManager->getRepository(Product::class)->findOneBy([], ['id' => 'ASC']);
        if (!$product instanceof Product) {
            throw new NotFoundHttpException($this->translator->trans('Сначала создайте корзину, затем добавляйте её фотографии.'));
        }

        return new ProductPhoto($product, '', '', 'application/octet-stream', 0);
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof ProductPhoto) {
            parent::persistEntity($entityManager, $entityInstance);

            return;
        }

        $entityInstance->getProduct()->addPhoto($entityInstance);
        $this->makePrimaryPhotoExclusive($entityManager, $entityInstance);

        try {
            $this->photoStorage->refreshMetadata($entityInstance);
            parent::persistEntity($entityManager, $entityInstance);
        } catch (\Throwable $exception) {
            $this->photoStorage->remove($entityInstance->getStoragePath());
            throw $exception;
        }
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof ProductPhoto) {
            parent::updateEntity($entityManager, $entityInstance);

            return;
        }

        $originalData = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance);
        $oldPath = $originalData['storagePath'] ?? null;
        $oldProduct = $originalData['product'] ?? null;
        $newPath = $entityInstance->getStoragePath();

        if ($oldProduct instanceof Product && $oldProduct !== $entityInstance->getProduct()) {
            $oldProduct->removePhoto($entityInstance);
        }
        $entityInstance->getProduct()->addPhoto($entityInstance);
        $this->makePrimaryPhotoExclusive($entityManager, $entityInstance);

        try {
            $this->photoStorage->refreshMetadata($entityInstance);
            parent::updateEntity($entityManager, $entityInstance);
        } catch (\Throwable $exception) {
            if (is_string($oldPath) && $oldPath !== $newPath) {
                $this->photoStorage->remove($newPath);
            }
            throw $exception;
        }

        if (is_string($oldPath) && $oldPath !== $newPath) {
            $this->photoStorage->remove($oldPath);
        }
    }

    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $path = $entityInstance instanceof ProductPhoto ? $entityInstance->getStoragePath() : null;
        parent::deleteEntity($entityManager, $entityInstance);
        if (is_string($path)) {
            $this->photoStorage->remove($path);
        }
    }

    private function makePrimaryPhotoExclusive(EntityManagerInterface $entityManager, ProductPhoto $photo): void
    {
        if (!$photo->isPrimary()) {
            return;
        }

        foreach ($entityManager->getRepository(ProductPhoto::class)->findBy(['product' => $photo->getProduct()]) as $otherPhoto) {
            if ($otherPhoto !== $photo) {
                $otherPhoto->setPrimary(false);
            }
        }
    }
}
