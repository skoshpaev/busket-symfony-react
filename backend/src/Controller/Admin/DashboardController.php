<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Enquiry;
use App\Entity\Product;
use App\Enum\EnquiryStatus;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'newEnquiries' => $this->entityManager->getRepository(Enquiry::class)->count(['status' => EnquiryStatus::New]),
            'publishedProducts' => $this->entityManager->getRepository(Product::class)->count(['isPublished' => true]),
            'publishedCategories' => $this->entityManager->getRepository(Category::class)->count(['isPublished' => true]),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle($this->translator->trans('Мастерская корзин'))
            ->setTranslationDomain('messages');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Обзор', 'fa fa-house');
        yield MenuItem::section('Каталог');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Категории', 'fa fa-layer-group');
        yield MenuItem::linkTo(ProductCrudController::class, 'Корзины', 'fa fa-basket-shopping');
        yield MenuItem::linkTo(ProductPhotoCrudController::class, 'Фотографии', 'fa fa-image');
        yield MenuItem::section('Обращения');
        yield MenuItem::linkTo(EnquiryCrudController::class, 'Заявки', 'fa fa-envelope');
        yield MenuItem::linkTo(CustomerCrudController::class, 'Клиенты', 'fa fa-address-book');
        yield MenuItem::section('Сайт');
        yield MenuItem::linkTo(SiteSettingCrudController::class, 'Настройки', 'fa fa-sliders');
        yield MenuItem::section('Управление доступом');
        yield MenuItem::linkTo(AdminUserCrudController::class, 'Администраторы', 'fa fa-user-shield');
        yield MenuItem::section();
        yield MenuItem::linkToLogout('Выйти', 'fa fa-right-from-bracket');
    }
}
