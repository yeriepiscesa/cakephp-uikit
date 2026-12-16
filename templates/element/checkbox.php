<?php
/**
 * @var \Cake\View\View $this
 * @var string $field
 * @var string $label
 * @var array<string, mixed> $options
 */
?>
<?= $this->Form->control($field, ['type' => 'checkbox', 'class' => 'uk-checkbox uk-margin-small-right', 'label' => $label] + ($options ?? [])) ?>
