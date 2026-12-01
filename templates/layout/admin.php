<?php
/**
 *
 * @var \App\View\AppView $this
 */

$siteName = $platformShell['siteName'] ?? (string)\Cake\Core\Configure::read('Uikit.siteName', 'Application');
$platform = isset($platformShell);
$home = $platform ? $platformShell['home'] : $this->Url->build('/');
$surfaceLabel = $platformShell['label'] ?? __('Admin');
$user = $this->getRequest()->getAttribute('identity');
$profileUrl = \Cake\Core\Plugin::isLoaded('BusinessUsers')
    ? ['plugin' => 'BusinessUsers', 'prefix' => 'Admin', 'controller' => 'Users', 'action' => 'profile']
    : ['plugin' => 'CakeDC/Users', 'prefix' => false, 'controller' => 'Users', 'action' => 'profile'];
?>
<!DOCTYPE html>
<html lang="<?= h(str_replace('_', '-', \Cake\I18n\I18n::getLocale())) ?>">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= h($siteName) ?> - <?= h($surfaceLabel) ?>:
        <?= $this->fetch('title') ?>
    </title>
    <?= $this->Html->meta('icon') ?>

    <?php
    // Load Vite assets for Uikit theme
    // CRITICAL: uikit-admin.js MUST load first, before any other scripts

    // Load uikit-admin.js first
    $this->Vite->script([
        'devEntries' => ['resources/js/uikit-admin.js'],
        'prodFilter' => 'uikit-admin.js',
        'config' => 'uikit',
    ]);

    // Then load additional scripts (like form.js)
    $additionalDevScripts = $devScripts ?? [];
    $additionalProdScripts = $prodScripts ?? [];

    if (!empty($additionalDevScripts) || !empty($additionalProdScripts)) {
        $this->Vite->script([
            'devEntries' => $additionalDevScripts,
            'prodFilter' => $additionalProdScripts,
            'config' => 'uikit',
        ]);
    }
    ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->element('Uikit.branding_styles') ?>
</head>
<?php $formWidth = $this->fetch('formWidth') ?: '1-1'; ?>
<body class="admin-form-width-<?= h(in_array($formWidth, ['1-1', '1-2', '1-3', '1-4'], true) ? $formWidth : '1-1') ?>">
    <!-- Header -->
    <header class="admin-header">
        <nav class="uk-navbar-container" uk-navbar>
            <div class="uk-navbar-left">
                <div class="uk-navbar-item">
                    <button class="sidebar-toggle" type="button" onclick="toggleSidebar()" aria-controls="adminSidebar" aria-expanded="true" aria-label="<?= h(__('Toggle navigation')) ?>">
                        <span uk-icon="icon: menu; ratio: 1.2"></span>
                    </button>
                </div>
                <?php if ($home !== null): ?>
                    <a class="uk-navbar-item uk-logo" href="<?= h($home) ?>">
                        <strong><?= h($siteName) ?></strong>
                        <span class="uk-text-muted uk-text-small<?= $platform ? ' uk-visible@s' : '' ?>">
                            <?= h($surfaceLabel) ?>
                        </span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="uk-navbar-right">
            <?php if ($languageSwitcher = \Cake\Core\Configure::read('Uikit.languageSwitcherElement')): ?>
                <?= $this->element($languageSwitcher) ?>
            <?php endif; ?>

                <?php if ($platform): ?>
                    <div class="admin-account">
                        <button class="admin-account-trigger uk-button uk-button-text" type="button"
                            aria-label="<?= h(__('Account menu')) ?>" aria-haspopup="true">
                            <span uk-icon="icon: user" aria-hidden="true"></span>
                            <span class="uk-visible@s"><?= h(__('Account menu')) ?></span>
                        </button>
                        <div uk-dropdown="mode: click; pos: bottom-right">
                            <?= $this->fetch('platformAccount') ?>
                        </div>
                    </div>
                <?php else: ?>
                <div class="admin-account">
                    <a class="admin-account-trigger" href="#admin-account-menu" aria-label="<?= h(__('Account menu')) ?>">
                        <span class="admin-account-initial"><?= h(strtoupper(substr((string)($user->first_name ?? $user->email ?? 'A'), 0, 1))) ?></span>
                        <span><?= h($user ? ($user->first_name ?? $user->email) : __('Guest')) ?></span>
                        <span uk-icon="icon: chevron-down"></span>
                    </a>
                    <div id="admin-account-menu" uk-dropdown="mode: click; pos: bottom-right">
                        <ul class="uk-nav uk-dropdown-nav">
                            <li><?= $this->Html->link('<span uk-icon="icon: user" aria-hidden="true"></span> ' . h(__('Profile')), $profileUrl, ['escape' => false]) ?></li>
                            <li><?= $this->Html->link('<span uk-icon="icon: sign-out" aria-hidden="true"></span> ' . h(__('Logout')), ['controller' => 'Users', 'action' => 'logout', 'plugin' => 'CakeDC/Users', 'prefix' => false], ['escape' => false]) ?></li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <?php if ($home !== null): ?>
        <a class="theme-brand theme-brand-light" href="<?= h($home) ?>">
            <?php if ($logo = \Cake\Core\Configure::read('Uikit.branding.logo')): ?>
                <img class="theme-brand-logo" src="<?= h($this->Url->build((string)$logo)) ?>" alt="">
            <?php else: ?><span class="theme-brand-mark" aria-hidden="true">✦</span><?php endif; ?>
            <span><?= h($siteName) ?><small><?= h($platform
                ? $surfaceLabel
                : (string)\Cake\Core\Configure::read('Uikit.branding.tagline', __('Workspace'))) ?></small></span>
        </a>
        <?php endif; ?>
        <?php if ($platform): ?>
            <?php if ($platformShell['switches']): ?>
                <nav class="uk-margin-small" aria-label="<?= h(__('Switch surface')) ?>">
                    <ul class="uk-nav uk-nav-default">
                        <?php foreach ($platformShell['switches'] as $choice): ?>
                            <li><?= $this->Html->link($choice['label'], $choice['url']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
        <!-- User Info -->
        <div class="admin-user-info">
            <a class="admin-user-avatar" href="<?= h($this->Url->build($profileUrl)) ?>" aria-label="<?= h(__('Go to profile')) ?>">
                <?php if ($user && !empty($user['id']) && \Cake\Core\Plugin::isLoaded('BusinessUsers')): ?>
                    <img src="<?= h($this->Url->build([
                        'plugin' => 'BusinessUsers', 'prefix' => false,
                        'controller' => 'ProfilePhotos', 'action' => 'view', $user['id'],
                    ])) ?>" alt="<?= h(__('Your profile photo')) ?>">
                <?php else: ?>
                    <?= h(strtoupper(substr((string)($user->first_name ?? $user->email ?? 'A'), 0, 1))) ?>
                <?php endif; ?>
            </a>
            <h4 class="admin-user-name uk-margin-remove"><a href="<?= h($this->Url->build($profileUrl)) ?>"><?= h($user ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: $user->email : __('Admin User')) ?></a></h4>
            <p class="admin-user-role uk-margin-remove"><?= h($user->role ?? __('Administrator')) ?></p>
        </div>
        <?php endif; ?>

        <!-- Menu -->
        <?php if ($platform): ?>
            <nav class="admin-menu" aria-label="<?= h(__('Navigation')) ?>">
                <?php if ($platformShell['menu']): ?>
                    <?= $this->element('Uikit.Menu/admin', [
                        'menu' => $this->Menu->surfaceMenu($platformShell['surface'], $platformShell['menu']),
                    ]) ?>
                <?php else: ?>
                    <p class="uk-text-small uk-padding-small"><?= h(__('No navigation available.')) ?></p>
                <?php endif; ?>
            </nav>
        <?php else: ?>
            <div class="admin-menu"><?= $this->element('Menu/admin') ?></div>
        <?php endif; ?>
        <?php if (!$platform && ($systemMenu = \Cake\Core\Configure::read('Menu.systemElement'))) : ?>
            <?= $this->element($systemMenu, ['surface' => 'admin', 'account' => false]) ?>
        <?php endif; ?>
    </aside>

    <!-- Main Content -->
    <main class="admin-content" id="adminContent">
        <div class="admin-content-inner uk-card uk-card-body">
            <!-- Page navigation -->
            <?php if ($this->fetch('breadcrumbs')): ?>
                <?= $this->fetch('breadcrumbs') ?>
            <?php elseif ($this->fetch('title')): ?>
                <?php
                $currentAction = (string)$this->getRequest()->getParam('action');
                $controllerLabel = \Cake\Utility\Inflector::humanize(
                    \Cake\Utility\Inflector::underscore((string)$this->getRequest()->getParam('controller')),
                );
                ?>
                <nav class="admin-breadcrumb" aria-label="<?= h(__('Breadcrumb')) ?>">
                    <?php if (!$platform || $home !== null): ?>
                        <?= $this->Html->link($platform ? $surfaceLabel : __('Dashboard'), $platform ? $home : '/admin') ?>
                        <span aria-hidden="true">/</span>
                    <?php endif; ?>
                    <?php if (!$platform && in_array($currentAction, ['add', 'edit', 'view'], true)): ?>
                        <?= $this->Html->link($controllerLabel, $returnUrl ?? ['action' => 'index']) ?>
                        <span aria-hidden="true">/</span>
                    <?php endif; ?>
                    <span aria-current="page"><?= h(strip_tags($this->fetch('title'))) ?></span>
                </nav>
            <?php endif; ?>
            <!-- Page Title -->
            <div class="admin-page-header uk-flex uk-flex-between uk-flex-middle uk-margin-small-bottom">
                <div>
                <?php if ($this->fetch('title')): ?>
                    <<?= $platform ? 'h1' : 'h2' ?> class="uk-margin-remove">
                        <?= $this->fetch('title') ?>
                    </<?= $platform ? 'h1' : 'h2' ?>>
                <?php endif; ?>
                <?php if ($this->fetch('subtitle')): ?>
                    <p class="admin-page-subtitle"><?= $this->fetch('subtitle') ?></p>
                <?php endif; ?>
                </div>
                <div class="action-buttons">
                    <?= $this->fetch('actionButtons') ?>
                    <?php if (isset($returnUrl) && in_array($this->getRequest()->getParam('action'), ['add', 'edit'], true)): ?>
                        <?= $this->Html->link(__('Back to list'), $returnUrl, ['class' => 'uk-button uk-button-default']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <hr class="uk-margin-medium-bottom">

            <!-- Flash Messages -->
            <?= $this->Flash->render() ?>

            <!-- Page Content -->
            <?php if ($this->getRequest()->getParam('action') === 'view'): ?>
                <div class="admin-view-container">
                    <?= $this->fetch('content') ?>
                </div>
            <?php else: ?>
                <?= $this->fetch('content') ?>
            <?php endif; ?>
        </div>
    </main>

    <?= $this->fetch('deleteForms') ?>
    <?= $this->fetch('script') ?>
</body>
</html>
