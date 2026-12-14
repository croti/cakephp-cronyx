<?php
/**
 * One-line footer for the login and error layouts: copyright and the
 * legal links from `Cronyx.footer.legal`.
 *
 * @var \Cake\View\View $this
 */
use Cake\I18n\DateTime;
use function Cake\Core\h;

$name = (string)$this->Theme->setting('name', 'Cronyx');
$legal = $this->Menu->normalize((array)$this->Theme->setting('footer.legal', []));
$copyright = $this->Theme->setting('footer.copyright');
if (!is_string($copyright) || $copyright === '') {
    $copyright = '© ' . DateTime::now()->year . ' ' . $name;
}
?>
<footer class="cronyx-simple-footer">
    <span><?= h($copyright) ?></span>
    <?php foreach ($legal as $link) : ?>
        <?php if (!empty($link['divider'])) : continue; endif; ?>
        <a href="<?= h((string)$link['url']) ?>"><?= h($link['label']) ?></a>
    <?php endforeach; ?>
</footer>
