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
 * Keep it below the header while the page scrolls with
 * `$this->set('cronyxToolbarSticky', true)`, or for every admin page with the
 * setting `Cronyx.admin.stickyToolbar`; the view variable wins.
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
$sticky = $this->get('cronyxToolbarSticky');
if (!is_bool($sticky)) {
    $sticky = (bool)$this->Theme->setting('admin.stickyToolbar', false);
}
?>
<div class="cronyx-toolbar<?= $sticky ? ' cronyx-toolbar-sticky' : '' ?> <?= h($this->Theme->containerClass()) ?>"<?= $sticky ? ' data-cronyx-sticky' : '' ?>>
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
