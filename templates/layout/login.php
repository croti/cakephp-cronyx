<?php
/**
 * Cronyx login layout: a centred card for sign-in, registration and
 * password forms. Belongs to the admin area (dark by default).
 *
 * View blocks:
 * - `title`: heading in the card and the <title>
 * - `below`: text under the card, e.g. "No account yet? Sign up"
 * - `meta`, `css`, `script`: the usual extra tags
 *
 * View variable: `subtitle` (text under the heading).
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
$subtitle = $this->get('subtitle');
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
<body class="cronyx-centered">
    <div class="cronyx-centered-top">
        <?php if ($this->Theme->setting('navbar.colorModeToggle', true)) : ?>
            <?= $this->element('Cronyx.common/color_mode_toggle', ['class' => null, 'align' => 'end']) ?>
        <?php endif; ?>
    </div>

    <main id="content" class="cronyx-centered-main">
        <div class="cronyx-auth-box">
            <div class="text-center mb-4">
                <?= $this->element('Cronyx.common/brand', ['url' => '/', 'class' => 'cronyx-brand-lg']) ?>
            </div>

            <?= $this->Flash->render() ?>

            <div class="card cronyx-auth-card">
                <div class="card-body">
                    <?php if ($title !== '') : ?>
                        <h1 class="cronyx-auth-title"><?= h($title) ?></h1>
                    <?php endif; ?>
                    <?php if (is_string($subtitle) && $subtitle !== '') : ?>
                        <p class="cronyx-auth-subtitle"><?= h($subtitle) ?></p>
                    <?php endif; ?>
                    <?= $this->fetch('content') ?>
                </div>
            </div>

            <?php if ($this->fetch('below') !== '') : ?>
                <div class="cronyx-auth-below"><?= $this->fetch('below') ?></div>
            <?php endif; ?>
        </div>
    </main>

    <?= $this->element('Cronyx.common/simple_footer') ?>

    <?= $this->Theme->scripts() ?>
    <?= $this->fetch('script') ?>
</body>
</html>
