<?php
/**
 * Cronyx admin layout: sticky header with horizontal menu, toolbar
 * (title, breadcrumbs, actions), content and a thin footer.
 * Starts in dark mode (configurable via Cronyx.colorMode.admin).
 *
 * View blocks:
 * - `title`: page title, shown in the toolbar and the <title>
 * - `actions`: buttons on the right of the toolbar
 * - `headerActions`: extra icon buttons in the header (e.g. notifications)
 * - `meta`, `css`, `script`: the usual extra tags
 *
 * View variables: `subtitle`, `cronyxUser`, `cronyxToolbar` (false hides it),
 * `cronyxToolbarSticky` (true keeps the toolbar below the header).
 *
 * @var \Cake\View\View $this
 */
use Cake\I18n\DateTime;
use function Cake\Core\h;
use function Cake\I18n\__d;

foreach (['Theme', 'Menu'] as $helper) {
    if (!$this->helpers()->has($helper)) {
        $this->loadHelper('Cronyx.' . $helper);
    }
}
$siteName = (string)$this->Theme->setting('name', 'Cronyx');
$title = $this->fetch('title');
?>
<!DOCTYPE html>
<html <?= $this->Theme->htmlAttributes() ?>>
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($title !== '' ? $title . ' | ' . $siteName : $siteName) ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Theme->head() ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>
<body class="cronyx-admin d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable cronyx-skip-link" href="#content"><?= h(__d('cronyx', 'Skip to content')) ?></a>

    <?= $this->element('Cronyx.admin/header') ?>

    <?php if ($this->get('cronyxToolbar') !== false) : ?>
        <?= $this->element('Cronyx.admin/toolbar') ?>
    <?php endif; ?>

    <main id="content" class="<?= h($this->Theme->containerClass()) ?> flex-grow-1 py-4">
        <?= $this->Theme->flash() ?>
        <?= $this->fetch('content') ?>
    </main>

    <?php if ($this->Theme->setting('admin.footer', true)) : ?>
        <footer class="cronyx-admin-footer">
            <div class="<?= h($this->Theme->containerClass()) ?>">
                © <?= DateTime::now()->year ?> <?= h($siteName) ?>
            </div>
        </footer>
    <?php endif; ?>

    <?= $this->Theme->scripts() ?>
    <?= $this->fetch('script') ?>
</body>
</html>
