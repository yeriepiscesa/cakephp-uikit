<?php
declare(strict_types=1);

namespace Uikit\Test\TestCase;

use App\Application;
use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Laminas\Diactoros\Uri;
use PHPUnit\Framework\TestCase;
use Uikit\View\AppView;
use Uikit\View\Helper\MenuHelper;

class MenuHelperIntegrationTest extends TestCase
{
    private mixed $previousAdapters;
    private mixed $previousProvider;

    public static function setUpBeforeClass(): void
    {
        $app = new Application(CONFIG);
        $app->bootstrap();
        $app->pluginBootstrap();
    }

    protected function setUp(): void
    {
        $this->previousAdapters = Configure::read('Menu.adminAdapters');
        $this->previousProvider = Configure::read('Menu.treeProvider');
        Configure::delete('Menu.treeProvider');
        Configure::write('Menu.adminAdapters', [MenuTestAdapter::class]);
    }

    protected function tearDown(): void
    {
        Configure::write('Menu.adminAdapters', $this->previousAdapters);
        Configure::write('Menu.treeProvider', $this->previousProvider);
    }

    public function testAdapterItemsRespectPermissionAndRender(): void
    {
        $request = (new ServerRequest(['url' => '/admin/demo']))->withAttribute('identity', new MenuTestIdentity());
        $view = new AppView($request);
        $menu = $view->helpers()->get('Menu');
        self::assertInstanceOf(MenuHelper::class, $menu);
        $tree = $menu->adminMenu();
        self::assertNotNull($tree->getChild('section'));
        self::assertNotNull($tree['section']->getChild('allowed'));
        self::assertNull($tree['section']->getChild('denied'));
        self::assertNull($tree->getChild('super_only'));
        self::assertNotNull($tree['section']->getChild('route_allowed'));
        self::assertNull($tree['section']->getChild('route_denied'));
        $html = $view->element('Uikit.Menu/admin');
        self::assertStringContainsString('Visible', $html);
        self::assertStringNotContainsString('Hidden', $html);
    }

    public function testManagedSurfaceHonorsEmptyReplacementAndUrlVoter(): void
    {
        $request = (new ServerRequest(['url' => '/active', 'query' => ['page' => '2']]))
            ->withAttribute('identity', new MenuTestIdentity());
        Configure::write('Menu.treeProvider', static fn(ServerRequest $request, string $surface): array => match ($surface) {
            'admin' => [],
            'app' => [
                [
                    'id' => 'parent',
                    'label' => 'Parent',
                    'children' => [['id' => 'leaf', 'label' => 'Current', 'route' => '/active']],
                ],
            ],
        });
        $view = new AppView($request);
        $menu = $view->helpers()->get('Menu');
        self::assertFalse($menu->adminMenu()->hasChildren());
        self::assertSame('leaf', $menu->IcingsMenu->getCurrentItem($menu->mainMenu())?->getName());
        self::assertStringContainsString('<details open>', $view->element('Uikit.Menu/main'));
        Configure::write('Menu.treeProvider', static fn(): ?array => null);
        $legacy = (new AppView($request))->helpers()->get('Menu');
        self::assertNotNull($legacy->adminMenu()->getChild('section'));
        self::assertFalse($legacy->mainMenu()->hasChildren());
    }

    public function testAccountingPermissionWithoutTenantIsDenied(): void
    {
        self::assertFalse(\Accounting\Menu\AdminMenuAdapter::isMenuItemAllowed(new ServerRequest(), 'accounting.coa.read'));
    }

    public function testSurfaceMenuOpensOnlyTheActiveTrailOnItsOwnOrigin(): void
    {
        $request = (new ServerRequest(['base' => '/lab']))->withUri(new Uri('https://app.alpha.test/reports?page=2'));
        $view = new AppView($request);
        $helper = $view->helpers()->get('Menu');
        $menu = $helper->surfaceMenu('workspace', [
            ['id' => 'reports', 'label' => 'Reports', 'url' => null, 'children' => [
                ['id' => 'beta', 'label' => 'Beta', 'url' => 'https://app.beta.test/lab/reports', 'children' => []],
                ['id' => 'alpha', 'label' => 'Alpha', 'url' => 'https://app.alpha.test/lab/reports', 'children' => []],
            ]],
        ]);
        self::assertFalse($menu['reports']['beta']->isCurrent());
        self::assertSame('alpha', $helper->IcingsMenu->getCurrentItem($menu)?->getName());
        $html = $view->element('Uikit.Menu/admin', ['menu' => $menu]);
        self::assertStringContainsString('uk-active uk-parent uk-open', $html);
        self::assertStringContainsString('/lab/reports" aria-current="page"', $html);
        self::assertSame(1, substr_count($html, 'aria-current="page"'));
    }

    public function testAnonymousUserCannotSeeRestrictedItems(): void
    {
        $view = new AppView(new ServerRequest());
        $tree = $view->helpers()->get('Menu')->adminMenu();
        self::assertFalse($tree->hasChildren());
    }
}

class MenuTestIdentity
{
    public function getOriginalData(): array
    {
        return ['role' => 'user'];
    }

    public function can(string $action, mixed $resource): bool
    {
        return $action === 'access' && $resource->getParam('controller') === 'Allowed';
    }
}

class MenuTestAdapter
{
    public static function getAdminMenuItems(): array
    {
        return [
            ['id' => 'section', 'label' => 'Section', 'route' => '#', 'children' => [
                ['id' => 'allowed', 'label' => 'Visible', 'route' => '/visible', 'auth' => ['permission' => 'allowed']],
                ['id' => 'denied', 'label' => 'Hidden', 'route' => '/hidden', 'auth' => ['permission' => 'denied']],
                ['id' => 'route_allowed', 'label' => 'Allowed', 'route' => '/allowed', 'auth' => ['controller' => 'Allowed']],
                ['id' => 'route_denied', 'label' => 'Denied', 'route' => '/denied', 'auth' => ['controller' => 'Denied']],
            ]],
            ['id' => 'super_only', 'label' => 'Superuser', 'route' => '/super', 'auth' => ['superuser' => true]],
        ];
    }

    public static function isMenuItemAllowed(ServerRequest $request, string $permission): bool
    {
        return $permission === 'allowed';
    }
}
