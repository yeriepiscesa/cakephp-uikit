<?php
/**
 * UIkit Layout Template
 *
 * @var \App\View\AppView $this
 */

$siteName = $platformShell['siteName'] ?? (string)\Cake\Core\Configure::read('Uikit.siteName', 'Application');
?>
<!DOCTYPE html>
<html lang="<?= h(str_replace('_', '-', \Cake\I18n\I18n::getLocale())) ?>">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        <?= h($siteName) ?>:
        <?= $this->fetch('title') ?>
    </title>
    <?= $this->Html->meta('icon') ?>

    <?php
    // Load Vite assets for Uikit theme
    $this->Vite->script([
        'devEntries' => ['resources/js/uikit.js'],
        'prodFilter' => 'uikit.js',
        'config' => 'uikit',
    ]);
    ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->element('Uikit.branding_styles') ?>
</head>
<body>
    <?php if (isset($platformShell)): ?>
    <header class="uk-background-default uk-box-shadow-small">
        <div class="uk-container uk-flex uk-flex-between uk-flex-middle uk-flex-wrap uk-padding-small">
            <span class="uk-logo"><?= h($siteName) ?></span>
            <?php if ($platformShell['menu']): ?>
                <nav aria-label="<?= h(__('Navigation')) ?>">
                    <?= $this->element('Uikit.Menu/main', [
                        'menu' => $this->Menu->surfaceMenu($platformShell['surface'], $platformShell['menu']),
                    ]) ?>
                </nav>
            <?php endif; ?>
            <?php if ($languageSwitcher = \Cake\Core\Configure::read('Uikit.languageSwitcherElement')): ?>
                <?= $this->element($languageSwitcher) ?>
            <?php endif; ?>
        </div>
    </header>
    <?php else: ?>
    <?php if ($languageSwitcher = \Cake\Core\Configure::read('Uikit.languageSwitcherElement')): ?>
        <div class="uk-flex uk-flex-right uk-padding-small">
            <?= $this->element($languageSwitcher) ?>
        </div>
    <?php endif; ?>
    <div class="uk-container"><?= $this->Flash->render() ?></div>
    <?php endif; ?>

    <!-- Main Content -->
    <?= $this->fetch('content') ?>
    <?= $this->fetch('deleteForms') ?>
    <?= $this->fetch('script') ?>
</body>
</html>

