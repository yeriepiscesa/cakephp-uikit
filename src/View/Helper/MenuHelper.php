<?php
declare(strict_types=1);

namespace Uikit\View\Helper;

use Cake\Core\Configure;
use Cake\Routing\Router;
use Cake\View\Helper;
use Knp\Menu\ItemInterface;
use Laminas\Diactoros\Uri;

/**
 * Builds shared menu trees from adapters registered by domain plugins.
 *
 * @property \Icings\Menu\View\Helper\MenuHelper $IcingsMenu
 */
class MenuHelper extends Helper
{
    protected array $helpers = [
        'IcingsMenu' => ['className' => 'Icings/Menu.Menu'],
    ];

    private ?ItemInterface $adminMenu = null;
    private ?ItemInterface $mainMenu = null;

    /** Build the admin tree for the current view. */
    public function adminMenu(): ItemInterface
    {
        if ($this->adminMenu !== null) {
            return $this->adminMenu;
        }

        $menu = $this->IcingsMenu->create('admin');
        $this->adminMenu = $menu;
        if ($this->populateManaged($menu, 'admin')) {
            return $menu;
        }

        foreach ((array)Configure::read('Menu.adminAdapters', []) as $adapter) {
            if (!is_string($adapter) || !is_callable([$adapter, 'getAdminMenuItems'])) {
                continue;
            }
            foreach ($adapter::getAdminMenuItems() as $item) {
                $this->addItem($menu, $item, $adapter);
            }
        }

        return $menu;
    }

    /** Build the app tree for the current view. */
    public function mainMenu(): ItemInterface
    {
        if ($this->mainMenu === null) {
            $this->mainMenu = $this->IcingsMenu->create('main');
            $this->populateManaged($this->mainMenu, 'app');
        }

        return $this->mainMenu;
    }

    /**
     * Build a surface tree from the host's approved canonical URLs.
     *
     * @param string $surface Stable surface identifier.
     * @param list<array> $items Resolved menu entries with id, label, URL and children.
     * @return \Knp\Menu\ItemInterface
     */
    public function surfaceMenu(string $surface, array $items): ItemInterface
    {
        $menu = $this->IcingsMenu->create('surface-' . $surface);
        $request = $this->getView()->getRequest();
        $current = $request->getUri()->withQuery('')->withFragment('');
        $current = $current->withPath($request->getAttribute('base', '') . ($current->getPath() ?: '/'));
        $this->populateSurface($menu, $items, (string)$current);

        return $menu;
    }

    /** Preserve full origin and path when marking entries current. */
    private function populateSurface(ItemInterface $parent, array $items, string $current): void
    {
        foreach ($items as $item) {
            $url = $item['url'] ?? null;
            $isCurrent = false;
            if ($url !== null) {
                $uri = new Uri($url);
                if ($uri->getScheme() !== 'https' || $uri->getHost() === '' || $uri->getUserInfo() !== '') {
                    continue;
                }
                $isCurrent = (string)$uri->withQuery('')->withFragment('') === $current;
            }
            $child = $parent->addChild($item['id'], ['label' => $item['label'], 'uri' => $url ?? '#']);
            $child->setCurrent($isCurrent)->setExtra('managedNavigation', true);
            $this->populateSurface($child, $item['children'], $current);
            if ($url === null && !$child->hasChildren()) {
                $parent->removeChild($child);
            }
        }
    }

    /** Replace the surface when the provider returns a tree, including an empty one. */
    private function populateManaged(ItemInterface $menu, string $surface): bool
    {
        $provider = Configure::read('Menu.treeProvider');
        $items = is_callable($provider) ? $provider($this->getView()->getRequest(), $surface) : null;
        if ($items === null) {
            return false;
        }
        foreach ($items as $item) {
            $this->addItem($menu, $item, null);
        }

        return true;
    }

    /** Add a resolved or legacy item and its children. */
    private function addItem(ItemInterface $parent, array $item, ?string $adapter): bool
    {
        if ($adapter !== null && !$this->isAllowed($item, $adapter)) {
            return false;
        }

        $id = (string)($item['id'] ?? '');
        if ($id === '' || !isset($item['label'])) {
            return false;
        }
        $route = $item['route'] ?? '#';
        $uri = $adapter === null ? $route : (is_array($route) ? Router::url($route) : (string)$route);
        $child = $parent->addChild($id, ['label' => (string)$item['label'], 'uri' => $uri]);
        if ($adapter === null) {
            $child->setExtra('managedNavigation', true);
        }
        $icon = (string)($item['icon'] ?? '');
        if ($icon !== '') {
            $child->setExtra('templateVars', ['icon' => '<span uk-icon="icon: ' . h($icon) . '"></span>']);
        }

        foreach (($item['children'] ?? []) as $nested) {
            $this->addItem($child, $nested, $adapter);
        }
        if (!empty($item['children']) && !$child->hasChildren() && ($uri === '' || $uri === '#')) {
            $parent->removeChild($id);

            return false;
        }

        return true;
    }

    /** Preserve the legacy adapter and controller authorization rules. */
    private function isAllowed(array $item, string $adapter): bool
    {
        $auth = $item['auth'] ?? [];
        if (!$auth) {
            return true;
        }

        $request = $this->getView()->getRequest();
        $identity = $request->getAttribute('identity');
        if ($identity === null) {
            return false;
        }

        if (isset($auth['roles']) || !empty($auth['superuser'])) {
            $data = method_exists($identity, 'getOriginalData') ? $identity->getOriginalData() : $identity;
            $role = (string)($data['role'] ?? '');
            $isSuperuser = !empty($data['is_superuser']) || in_array($role, ['superuser', 'superadmin'], true);
            if (isset($auth['roles']) && !in_array($role, (array)$auth['roles'], true) && !$isSuperuser) {
                return false;
            }
            if (!empty($auth['superuser']) && !$isSuperuser) {
                return false;
            }
        }

        if (isset($auth['permission'])) {
            return is_callable([$adapter, 'isMenuItemAllowed'])
                && $adapter::isMenuItemAllowed($request, (string)$auth['permission']);
        }

        if (isset($auth['controller'])) {
            if (!method_exists($identity, 'can')) {
                return false;
            }
            $route = is_array($item['route'] ?? null) ? $item['route'] : [];
            foreach (['plugin', 'prefix', 'controller', 'action'] as $key) {
                $request = $request->withParam($key, $route[$key] ?? $auth[$key] ?? null);
            }

            return $identity->can('access', $request);
        }

        return true;
    }
}
