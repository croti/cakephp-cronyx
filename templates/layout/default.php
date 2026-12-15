<?php
/**
 * Cronyx frontend layout: sticky navbar, content container, footer.
 *
 * View blocks:
 * - `title`: page title (the site name is appended)
 * - `hero`: optional full-width area between navbar and content
 * - `meta`, `css`, `script`: the usual extra tags
 *
 * @var \Cake\View\View $this
 */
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
    <title><?= h($title !== '' ? $title . ' | ' . $siteName : $siteName) ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Theme->head() ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>
<body class="cronyx-frontend d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable cronyx-skip-link" href="#content"><?= h(__d('cronyx', 'Skip to content')) ?></a>

    <?= $this->element('Cronyx.frontend/navbar') ?>

    <?= $this->fetch('hero') ?>

    <main id="content" class="<?= h($this->Theme->containerClass()) ?> flex-grow-1 py-4 py-lg-5">
        <?= $this->Theme->flash() ?>
        <?= $this->fetch('content') ?>
    </main>

    <?= $this->element('Cronyx.frontend/footer') ?>

    <?= $this->Theme->scripts() ?>
    <?= $this->fetch('script') ?>
</body>
</html>
