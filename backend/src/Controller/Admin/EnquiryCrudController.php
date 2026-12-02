<?php

namespace App\Controller\Admin;

use App\Entity\Customer;
use App\Entity\Enquiry;
use App\Enum\EnquiryStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

final class EnquiryCrudController extends AbstractCrudController
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Enquiry::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Заявка')
            ->setEntityLabelInPlural('Заявки');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('status', 'Состояние')->setChoices(self::statusChoices()))
            ->add(DateTimeFilter::new('createdAt', 'Дата обращения'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'Номер')->hideOnForm();
        yield DateTimeField::new('createdAt', 'Получена')->hideOnForm();
        yield TextField::new('name', 'Имя')->setDisabled();
        yield TextField::new('productNameSnapshot', 'Изделие на момент обращения')->hideOnForm();
        yield AssociationField::new('product', 'Связанная корзина')
            ->setRequired(false)
            ->setDisabled()
            ->autocomplete()
            ->hideOnIndex();
        yield ChoiceField::new('status', 'Состояние')->setChoices(self::statusChoices());
        yield ChoiceField::new('preferredContactMethod', 'Предпочтительный способ связи')
            ->setChoices([
                'Телефон' => 'phone',
                'Электронная почта' => 'email',
                'WhatsApp' => 'whatsapp',
            ])
            ->setDisabled()
            ->hideOnIndex();
        yield TextField::new('phone', 'Телефон')->setDisabled()->hideOnIndex();
        yield EmailField::new('email', 'Электронная почта')->setDisabled()->hideOnIndex();
        yield TextareaField::new('message', 'Сообщение')->setDisabled()->hideOnIndex();
        yield TextField::new('requestedOptions', 'Запрошенные параметры')
            ->formatValue(static fn ($value): string => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]')
            ->hideOnForm()
            ->hideOnIndex();
        yield AssociationField::new('customer', 'Клиент')
            ->setRequired(false)
            ->autocomplete()
            ->setHelp('Связь устанавливается администратором вручную; совпадения автоматически не создаются.');
        yield TextareaField::new('internalNotes', 'Внутренние заметки')->hideOnIndex();
    }

    public function createEntity(string $entityFqcn): ?object
    {
        throw new AccessDeniedHttpException($this->translator->trans('Заявки создаются только через публичную форму.'));
    }

    private static function statusChoices(): array
    {
        return [
            'Новая' => EnquiryStatus::New,
            'В работе' => EnquiryStatus::InProgress,
            'Связались' => EnquiryStatus::Contacted,
            'Завершена' => EnquiryStatus::Completed,
            'Закрыта' => EnquiryStatus::Closed,
        ];
    }
}
