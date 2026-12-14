<?php
/**
 * Cronyx error layout: a centred message without navigation, so it also
 * works when the menus or the database are the problem. Pages below an
 * admin prefix (Cronyx.adminPrefixes) get the admin colour mode.
 *
 * In debug mode the error templates switch to CakePHP's `dev_error`
 * layout instead.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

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
</head>
<body class="cronyx-centered">
    <div class="cronyx-centered-top">
        <?= $this->element('Cronyx.common/brand', ['url' => '/', 'class' => null]) ?>
    </div>

    <main id="content" class="cronyx-centered-main">
        <?= $this->fetch('content') ?>
    </main>

    <?= $this->element('Cronyx.common/simple_footer') ?>

    <?= $this->Theme->scripts() ?>
</body>
</html>
