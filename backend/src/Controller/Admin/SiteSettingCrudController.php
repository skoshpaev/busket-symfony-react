<?php

namespace App\Controller\Admin;

use App\Entity\SiteSetting;
use App\Enum\SiteSettingKey;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

final class SiteSettingCrudController extends AbstractCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Настройка сайта')
            ->setEntityLabelInPlural('Настройки сайта')
            ->overrideTemplate('crud/index', 'admin/site_setting_index.html.twig');
    }

    public static function getEntityFqcn(): string
    {
        return SiteSetting::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield ChoiceField::new('key', 'Параметр сайта')
            ->setChoices(SiteSettingKey::choices())
            ->setRequired(true)
            ->setHelp('Публичные ключи ограничены безопасным списком, который использует API.');
        yield TextareaField::new('valueText', 'Значение')
            ->setHelp('Введите обычный текст. Для списков используйте корректный JSON-массив, например ["первый пункт", "второй пункт"].');
        yield BooleanField::new('isPublic', 'Показывать на сайте');
    }

    public function createEntity(string $entityFqcn): ?object
    {
        return new SiteSetting('', '', true);
    }
}
