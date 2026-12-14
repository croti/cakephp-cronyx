<?php
/**
 * Placeholder for empty lists and search results.
 *
 *     echo $this->Theme->component('empty_state', [
 *         'icon' => 'file-earmark-plus',
 *         'title' => 'No posts yet',
 *         'text' => 'Write your first post, it only takes a minute.',
 *         'action' => ['label' => 'New post', 'url' => ['action' => 'add'], 'icon' => 'plus-lg'],
 *         'tone' => 'primary',
 *         'compact' => false,    // less padding, e.g. inside a card
 *     ]);
 *
 * Text is escaped. `actions` (HTML) can replace the single `action` button.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

$tone = $this->Theme->tone($tone ?? null);
$icon ??= 'inbox';
?>
<div class="cronyx-empty<?= !empty($compact) ? ' cronyx-empty-compact' : '' ?><?= isset($class) ? ' ' . h($class) : '' ?>">
    <span class="cronyx-empty-icon bg-<?= $tone ?>-subtle text-<?= $tone ?>-emphasis">
        <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i>
    </span>
    <?php if (!empty($title)) : ?>
        <h2 class="cronyx-empty-title"><?= h($title) ?></h2>
    <?php endif; ?>
    <?php if (!empty($text)) : ?>
        <p class="cronyx-empty-text"><?= h($text) ?></p>
    <?php endif; ?>
    <?php if (!empty($actions)) : ?>
        <div class="cronyx-empty-actions"><?= $actions ?></div>
    <?php elseif (!empty($action['label']) && !empty($action['url'])) : ?>
        <div class="cronyx-empty-actions">
            <a href="<?= h($this->Url->build($action['url'])) ?>" class="btn btn-<?= $tone ?>">
                <?php if (!empty($action['icon'])) : ?><i class="bi bi-<?= h($action['icon']) ?>" aria-hidden="true"></i> <?php endif; ?>
                <?= h($action['label']) ?>
            </a>
        </div>
    <?php endif; ?>
</div>
