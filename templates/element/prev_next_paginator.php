<?php
/**
 * @var \Uikit\View\AppView $this
 * @var \Cake\Datasource\Paging\PaginatedInterface<array-key, mixed> $results
 */
$this->Paginator->setPaginated($results);
?>
<?php if ($this->Paginator->hasPrev()) : ?>
    <?php $previous = $this->Paginator->generateUrlParams(['page' => $results->currentPage() - 1]); ?>
    <?= $this->Html->link(__('Previous'), '?' . http_build_query($previous['?'], '', '&', PHP_QUERY_RFC3986)) ?>
<?php endif; ?>
<?php if ($this->Paginator->hasNext()) : ?>
    <?php $next = $this->Paginator->generateUrlParams(['page' => $results->currentPage() + 1]); ?>
    <?= $this->Html->link(__('Next'), '?' . http_build_query($next['?'], '', '&', PHP_QUERY_RFC3986)) ?>
<?php endif; ?>
