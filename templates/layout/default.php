<?php
/**
 * Cronyx frontend layout (base). Navbar and footer follow in phase 3.
 *
 * @var \Cake\View\View $this
 */
if (!$this->helpers()->has('Theme')) {
    $this->loadHelper('Cronyx.Theme');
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
<body>
    <main class="<?= h($this->Theme->containerClass()) ?> py-4">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </main>
    <?= $this->Theme->scripts() ?>
    <?= $this->fetch('script') ?>
</body>
</html>
