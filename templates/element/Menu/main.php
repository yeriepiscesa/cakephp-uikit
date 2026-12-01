<?php
$menu = $menu ?? $this->Menu->mainMenu();
$current = $this->Menu->IcingsMenu->getCurrentItem($menu);
$trail = [];
for ($item = $current; $item !== null; $item = $item->getParent()) {
    $trail[] = $item;
}

$render = static function ($item, bool $topLevel = false) use (&$render, $current, $trail): void {
    if (!$item->isDisplayed()) {
        return;
    }
    $active = in_array($item, $trail, true);
    $hasChildren = $item->hasChildren() && $item->getDisplayChildren();
    $url = $item->getUri() ?? '#';
    $label = h($item->getLabel());
    $currentPage = $item === $current ? ' aria-current="page"' : '';
    ?>
    <li<?= $active ? ' class="uk-active"' : '' ?>>
        <?php if ($hasChildren) : ?>
            <details<?= $active ? ' open' : '' ?>>
                <summary<?= $topLevel ? ' class="uk-navbar-item"' : '' ?>><?= $label ?></summary>
                <ul class="uk-list uk-margin-small">
                    <?php if ($url !== '#') : ?>
                        <li><a href="<?= h($url) ?>"<?= $currentPage ?>><?= $label ?></a></li>
                    <?php endif; ?>
                    <?php foreach ($item->getChildren() as $child) : ?>
                        <?php $render($child); ?>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php else : ?>
            <a href="<?= h($url) ?>"<?= $currentPage ?>><?= $label ?></a>
        <?php endif; ?>
    </li>
    <?php
};
?>
<ul class="uk-navbar-nav uk-flex-1">
    <?php foreach ($menu->getChildren() as $item) : ?>
        <?php $render($item, true); ?>
    <?php endforeach; ?>
</ul>
