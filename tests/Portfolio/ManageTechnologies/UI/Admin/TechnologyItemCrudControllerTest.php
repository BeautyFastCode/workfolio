<?php

declare(strict_types=1);

namespace App\Tests\Portfolio\ManageTechnologies\UI\Admin;

use App\Identity\Shared\Infrastructure\Persistence\Doctrine\Entity\AdminUser;
use App\Portfolio\ManageTechnologies\UI\Admin\TechnologyItemCrudController;
use App\Portfolio\Shared\Infrastructure\Persistence\Doctrine\Entity\TechnologyGroup;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class TechnologyItemCrudControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        new SchemaTool($this->entityManager)->createSchema($metadata);
    }

    public function test_routes_keep_their_names_paths_and_methods(): void
    {
        $router = self::getContainer()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);

        $routes = $router->getRouteCollection();
        $expectedRoutes = [
            'index' => ['/admin/{_locale}/technology-item', ['GET']],
            'new' => ['/admin/{_locale}/technology-item/new', ['GET', 'POST']],
            'batch_delete' => ['/admin/{_locale}/technology-item/batch-delete', ['POST']],
            'autocomplete' => ['/admin/{_locale}/technology-item/autocomplete', ['GET']],
            'render_filters' => ['/admin/{_locale}/technology-item/render-filters', ['GET']],
            'edit' => ['/admin/{_locale}/technology-item/{entityId}/edit', ['GET', 'POST', 'PATCH']],
            'delete' => ['/admin/{_locale}/technology-item/{entityId}/delete', ['POST']],
            'detail' => ['/admin/{_locale}/technology-item/{entityId}', ['GET']],
        ];

        foreach ($expectedRoutes as $action => [$path, $methods]) {
            $route = $routes->get('admin_technology_item_'.$action);

            self::assertNotNull($route);
            self::assertSame($path, $route->getPath());
            self::assertSame($methods, $route->getMethods());
            self::assertSame(TechnologyItemCrudController::class.'::'.self::controllerMethod($action), $route->getDefault('_controller'));
        }
    }

    public function test_anonymous_user_is_redirected_to_login(): void
    {
        $this->client->request('GET', '/admin/en/technology-item');

        self::assertResponseRedirects('/admin/en/login');
    }

    public function test_administrator_can_save_and_validate_nested_item_translations(): void
    {
        $administrator = new AdminUser();
        $administrator->setEmail('admin@example.com');
        $administrator->setUsername('admin');
        $administrator->setRoles(['ROLE_ADMIN']);
        $administrator->setEnabled(true);

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $passwordHasher);
        $administrator->setPassword($passwordHasher->hashPassword($administrator, 'Characteristic123!'));

        $this->entityManager->persist($administrator);
        $this->entityManager->flush();
        $this->client->loginUser($administrator, 'admin');

        $this->client->request('GET', '/admin/en/technology-item/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[name="TechnologyItem"]');
        self::assertSelectorExists('[data-form-type-name-placeholder="__translationsname__"]');
        self::assertSelectorExists('[name="TechnologyItem[position]"]');
        self::assertSelectorExists('[name="TechnologyItem[icon]"]');

        $url = '/admin/en/technology-group/new';
        $crawler = $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="TechnologyGroup"]');
        $itemPrototype = $form->filter('[data-form-type-name-placeholder="__itemsname__"]')->attr('data-prototype');
        self::assertNotNull($itemPrototype);
        self::assertStringContainsString('__translationsname__', $itemPrototype);

        $token = $form->filter('[name="TechnologyGroup[_token]"]')->attr('value');
        $data = [
            '_token' => $token,
            'position' => '1',
            'highlighted' => '1',
            'translations' => [['locale' => 'en', 'name' => 'E-commerce integrations']],
            'items' => [[
                'position' => '1',
                'icon' => 'fa-solid fa-credit-card',
                'translations' => [
                    ['locale' => 'pl', 'name' => 'Płatności'],
                    ['locale' => 'pl', 'name' => 'Payments'],
                ],
            ]],
        ];
        $withoutTranslations = $data;
        $withoutTranslations['items'][0]['translations'] = [];
        $this->client->request('POST', $url, ['TechnologyGroup' => $withoutTranslations]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Add at least one translation.');

        $this->client->request('POST', $url, ['TechnologyGroup' => $data]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'A translation for "PL" already exists.');
        $repository = $this->entityManager->getRepository(TechnologyGroup::class);
        self::assertSame(0, $repository->count());

        $data['items'][0]['translations'][1]['locale'] = 'en';
        $this->client->request('POST', $url, ['TechnologyGroup' => $data]);

        self::assertResponseRedirects();
        $this->entityManager->clear();
        $group = $repository->findOneBy([]);
        self::assertInstanceOf(TechnologyGroup::class, $group);
        $item = $group->getItems()->first();
        self::assertNotFalse($item);
        self::assertSame('Płatności', $item->getNamePl());
        self::assertSame('Payments', $item->getNameEn());

        $this->client->request('GET', '/admin/en/technology-item/'.$item->getId().'/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[name="TechnologyItem[translations][0][locale]"]');
        self::assertSelectorExists('[name="TechnologyItem[translations][0][name]"]');
    }

    private static function controllerMethod(string $action): string
    {
        return match ($action) {
            'batch_delete' => 'batchDelete',
            'render_filters' => 'renderFilters',
            default => $action,
        };
    }
}
