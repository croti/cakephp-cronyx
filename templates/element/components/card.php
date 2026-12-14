<?php
/**
 * Card with header (icon, title, subtitle, actions), body and footer.
 *
 *     $this->start('postsTable');
 *     // ... <table class="table"> ...
 *     $this->end();
 *
 *     echo $this->Theme->component('card', [
 *         'title' => 'Latest posts',
 *         'subtitle' => '4 entries',
 *         'icon' => 'file-earmark-text',
 *         'actions' => $this->Html->link('All posts', [...], ['class' => 'btn btn-sm btn-soft']),
 *         'body' => $this->fetch('postsTable'),
 *         'flush' => true,       // no body padding: for tables and list groups
 *         'footer' => '...',
 *     ]);
 *
 * `title`, `subtitle` and `icon` are escaped; `body`, `actions` and
 * `footer` are HTML and must be escaped by the caller.
 * Tables in a flush card get matching side padding and scroll horizontally.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

$tone = $this->Theme->tone($tone ?? null);
$flush = !empty($flush);
$hasHeader = !empty($title) || !empty($actions);
$classes = 'card' . ($flush ? ' cronyx-card-flush' : '') . (isset($class) ? ' ' . $class : '');
?>
<div class="<?= h($classes) ?>"<?= isset($id) ? ' id="' . h($id) . '"' : '' ?>>
    <?php if ($hasHeader) : ?>
        <div class="card-header cronyx-card-header">
            <?php if (!empty($icon)) : ?>
                <span class="cronyx-icon-tile cronyx-icon-tile-sm bg-<?= $tone ?>-subtle text-<?= $tone ?>-emphasis">
                    <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <div class="flex-grow-1 min-w-0">
                <?php if (!empty($title)) : ?>
                    <h2 class="cronyx-card-title"><?= h($title) ?></h2>
                <?php endif; ?>
                <?php if (!empty($subtitle)) : ?>
                    <div class="cronyx-card-subtitle"><?= h($subtitle) ?></div>
                <?php endif; ?>
            </div>
            <?php if (!empty($actions)) : ?>
                <div class="cronyx-card-actions"><?= $actions ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($flush) : ?>
        <div class="table-responsive"><?= $body ?? '' ?></div>
    <?php else : ?>
        <div class="card-body"><?= $body ?? '' ?></div>
    <?php endif; ?>
    <?php if (!empty($footer)) : ?>
        <div class="card-footer"><?= $footer ?></div>
    <?php endif; ?>
</div>
