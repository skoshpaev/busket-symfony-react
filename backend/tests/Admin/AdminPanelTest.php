<?php

namespace App\Tests\Admin;

use App\Entity\AdminUser;
use App\Entity\Category;
use App\Entity\Enquiry;
use App\Entity\Product;
use App\Enum\EnquiryStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;

final class AdminPanelTest extends WebTestCase
{
    private AbstractBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->setServerParameter('REMOTE_ADDR', sprintf('127.0.%d.%d', random_int(1, 254), random_int(1, 254)));
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testAnonymousVisitorsCanOnlySeeTheLoginForm(): void
    {
        $router = static::getContainer()->get('router');
        self::assertSame('/admin', $router->getRouteCollection()->get('admin')->getPath());
        self::assertSame('', $router->getContext()->getBaseUrl());
        self::assertSame('admin', $router->match('/admin')['_route']);
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Вход для администратора', $crawler->filterXPath('//h1')->text());
        self::assertCount(1, $crawler->filterXPath('//input[@name="_csrf_token"]'));

        $this->client->request('GET', '/admin/register');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAdminLoginRequiresCsrfAndLogoutEndsTheSession(): void
    {
        $admin = $this->createAdmin('owner@example.test', 'A secure example passphrase 2026');
        $crawler = $this->client->request('GET', '/admin/login');
        $this->client->request('POST', '/admin/login', [
            'email' => $admin->getEmail(),
            'password' => 'A secure example passphrase 2026',
            '_csrf_token' => 'invalid-token',
        ]);
        self::assertResponseRedirects('/admin/login');

        $crawler = $this->client->request('GET', '/admin/login');
        $csrfToken = $crawler->filterXPath('//input[@name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/admin/login', [
            'email' => $admin->getEmail(),
            'password' => 'A secure example passphrase 2026',
            '_csrf_token' => $csrfToken,
        ]);
        self::assertResponseRedirects('/admin');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Обзор мастерской', $crawler->filterXPath('//h1')->text());

        $logout = $crawler->filterXPath('//a[normalize-space(.) = "Выйти"]');
        self::assertCount(1, $logout);
        $logoutPath = $logout->attr('href');
        self::assertStringContainsString('token', $logoutPath);

        $this->client->request('GET', $logoutPath);
        self::assertResponseRedirects('/admin/login');
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');
    }

    public function testLoginIsRateLimited(): void
    {
        $admin = $this->createAdmin('limit@example.test', 'A secure example passphrase 2026');
        $this->client->setServerParameter('REMOTE_ADDR', '127.0.88.17');
        $crawler = $this->client->request('GET', '/admin/login');
        $csrfToken = $crawler->filterXPath('//input[@name="_csrf_token"]')->attr('value');

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->client->request('POST', '/admin/login', [
                'email' => $admin->getEmail(),
                'password' => 'incorrect password',
                '_csrf_token' => $csrfToken,
            ]);
        }

        $this->client->request('POST', '/admin/login', [
            'email' => $admin->getEmail(),
            'password' => 'incorrect password',
            '_csrf_token' => $csrfToken,
        ]);
        self::assertResponseRedirects('/admin/login');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('слишком много неудачных попыток', mb_strtolower($crawler->text()));
    }

    public function testAuthenticatedAdminCanOpenManagementScreens(): void
    {
        $admin = $this->createAdmin('manager@example.test', 'A secure example passphrase 2026');
        $category = new Category('Storage baskets', 'storage-baskets');
        $product = new Product($category, 'Market basket', 'market-basket');
        $enquiry = new Enquiry('Visitor', 'email', 'A product question.', null, 'visitor@example.test', ['size' => 'Large'], $product);
        $this->entityManager->persist($category);
        $this->entityManager->persist($product);
        $this->entityManager->persist($enquiry);
        $this->entityManager->flush();

        $this->client->loginUser($admin);

        foreach ([
            '/admin',
            '/admin/category',
            '/admin/product',
            '/admin/product-photo',
            '/admin/enquiry',
            '/admin/customer',
            '/admin/site-setting',
            '/admin/category/new',
            '/admin/product/new',
            '/admin/product-photo/new',
            '/admin/customer/new',
            '/admin/site-setting/new',
            '/admin/enquiry/'.$enquiry->getId().'/edit',
        ] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
        }

        self::assertSame(EnquiryStatus::New, $this->entityManager->getRepository(Enquiry::class)->findOneBy([])->getStatus());
    }

    private function createAdmin(string $email, string $password): AdminUser
    {
        $admin = new AdminUser($email, '');
        $hasher = new UserPasswordHasher(new PasswordHasherFactory([AdminUser::class => ['algorithm' => 'auto']]));
        $admin->setPassword($hasher->hashPassword($admin, $password));
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        return $admin;
    }
}
