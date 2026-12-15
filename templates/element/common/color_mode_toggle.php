<?php
/**
 * Light / dark / auto switch as a dropdown. cronyx.js handles the clicks,
 * stores the choice and keeps the icon in sync.
 *
 * @var \Cake\View\View $this
 * @var string|null $class Extra classes for the toggle button
 * @var string|null $align 'end' (default) or 'start' for the menu
 */
use function Cake\Core\h;
use function Cake\I18n\__d;

$mode = $this->Theme->colorMode();
$options = [
    'light' => ['bi-sun', __d('cronyx', 'Light')],
    'dark' => ['bi-moon-stars', __d('cronyx', 'Dark')],
    'auto' => ['bi-circle-half', __d('cronyx', 'Auto')],
];
?>
<div class="dropdown">
    <button type="button"
        class="<?= h(trim('btn cronyx-icon-btn ' . ($class ?? ''))) ?>"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        aria-label="<?= h(__d('cronyx', 'Colour mode')) ?>"
        title="<?= h(__d('cronyx', 'Colour mode')) ?>">
        <i class="bi bi-sun" data-cronyx-mode-icon="light" aria-hidden="true"<?= $mode === 'light' ? '' : ' hidden' ?>></i>
        <i class="bi bi-moon-stars" data-cronyx-mode-icon="dark" aria-hidden="true"<?= $mode === 'light' ? ' hidden' : '' ?>></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-<?= ($align ?? 'end') === 'start' ? 'start' : 'end' ?>">
        <?php foreach ($options as $value => [$icon, $label]) : ?>
            <li>
                <button type="button"
                    class="dropdown-item d-flex align-items-center gap-2<?= $mode === $value ? ' active' : '' ?>"
                    data-cronyx-mode-set="<?= h($value) ?>"
                    aria-pressed="<?= $mode === $value ? 'true' : 'false' ?>">
                    <i class="bi <?= h($icon) ?>" aria-hidden="true"></i><?= h($label) ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
