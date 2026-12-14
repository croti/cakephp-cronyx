<?php
/**
 * Admin toolbar below the header: page title, optional subtitle,
 * breadcrumbs and the `actions` view block on the right.
 *
 * In a template:
 *
 *     $this->assign('title', 'Posts');
 *     $this->set('subtitle', '24 entries');
 *     $this->Breadcrumbs->add('Content')->add('Posts');
 *     $this->start('actions');
 *     echo $this->Html->link('New post', ['action' => 'add'], ['class' => 'btn btn-primary']);
 *     $this->end();
 *
 * Hide it with `$this->set('cronyxToolbar', false)`.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

$title = $this->fetch('title');
$subtitle = $this->get('subtitle');
$actions = $this->fetch('actions');
$crumbs = $this->helpers()->has('Breadcrumbs') ? $this->Breadcrumbs->getCrumbs() : [];
if ($title === '' && !$crumbs && $actions === '') {
    return;
}
?>
<div class="cronyx-toolbar <?= h($this->Theme->containerClass()) ?>">
    <div class="flex-grow-1 min-w-0">
        <?php if ($title !== '') : ?>
            <h1 class="cronyx-page-title"><?= h($title) ?></h1>
        <?php endif; ?>
        <?php if ($crumbs) : ?>
            <?= $this->Breadcrumbs->render(['class' => 'breadcrumb cronyx-breadcrumb mb-0']) ?>
        <?php elseif (is_string($subtitle) && $subtitle !== '') : ?>
            <p class="cronyx-page-subtitle"><?= h($subtitle) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($actions !== '') : ?>
        <div class="cronyx-toolbar-actions"><?= $actions ?></div>
    <?php endif; ?>
</div>
