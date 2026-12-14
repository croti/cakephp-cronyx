<?php
/**
 * Page header for frontend pages: breadcrumbs, eyebrow, title, lead text
 * and actions. (Admin pages use the toolbar of the admin layout instead.)
 *
 *     echo $this->Theme->component('page_header', [
 *         'eyebrow' => 'Company',
 *         'title' => 'About us',          // default: the `title` view block
 *         'lead' => 'Who we are and what drives us.',
 *         'actions' => $this->Html->link('Contact', '#contact', ['class' => 'btn btn-primary']),
 *     ]);
 *
 * Breadcrumbs added with `$this->Breadcrumbs->add()` are shown above the title.
 * Text is escaped; `actions` is HTML.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

$title ??= $this->fetch('title');
$crumbs = $this->helpers()->has('Breadcrumbs') ? $this->Breadcrumbs->getCrumbs() : [];
?>
<header class="cronyx-page-header<?= isset($class) ? ' ' . h($class) : '' ?>">
    <?php if ($crumbs) : ?>
        <?= $this->Breadcrumbs->render(['class' => 'breadcrumb cronyx-breadcrumb mb-3']) ?>
    <?php endif; ?>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div class="min-w-0">
            <?php if (!empty($eyebrow)) : ?>
                <div class="cronyx-eyebrow"><?= h($eyebrow) ?></div>
            <?php endif; ?>
            <h1 class="cronyx-page-header-title"><?= h($title) ?></h1>
            <?php if (!empty($lead)) : ?>
                <p class="cronyx-page-header-lead"><?= h($lead) ?></p>
            <?php endif; ?>
        </div>
        <?php if (!empty($actions)) : ?>
            <div class="d-flex flex-wrap gap-2"><?= $actions ?></div>
        <?php endif; ?>
    </div>
</header>
