<?php
/**
 * Frontend footer: brand with description, up to three columns of links or
 * text lines, and a bottom bar with copyright and legal links. The upper part
 * only appears when a description or columns are configured; on its own the
 * brand would just repeat the navbar.
 *
 * @var \Cake\View\View $this
 */
use Cake\I18n\DateTime;
use function Cake\Core\h;
use function Cake\I18n\__d;

$footer = (array)$this->Theme->setting('footer', []);
$name = (string)$this->Theme->setting('name', 'Cronyx');
$columns = array_slice(array_values(array_filter((array)($footer['columns'] ?? []), 'is_array')), 0, 3);
$legal = $this->Menu->normalize((array)($footer['legal'] ?? []));
$copyright = $footer['copyright'] ?? null;
if (!is_string($copyright) || $copyright === '') {
    $copyright = '© ' . DateTime::now()->year . ' ' . $name;
}
$description = is_string($footer['description'] ?? null) ? $footer['description'] : '';
?>
<footer class="cronyx-footer">
    <div class="<?= h($this->Theme->containerClass()) ?>">
        <?php if ($description !== '' || $columns) : ?>
        <div class="row g-4 py-5">
            <div class="col-lg-4">
                <?= $this->element('Cronyx.common/brand', ['class' => 'mb-3']) ?>
                <?php if ($description !== '') : ?>
                    <p class="cronyx-footer-muted mb-0"><?= h($description) ?></p>
                <?php endif; ?>
            </div>
            <?php foreach ($columns as $column) : ?>
                <div class="col-6 col-md-4 col-lg">
                    <?php if (!empty($column['title'])) : ?>
                        <h2 class="cronyx-footer-title"><?= h((string)$column['title']) ?></h2>
                    <?php endif; ?>
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                        <?php foreach ($this->Menu->normalize((array)($column['links'] ?? [])) as $link) : ?>
                            <?php if (!empty($link['divider'])) : continue; endif; ?>
                            <li><a href="<?= h((string)$link['url']) ?>"<?= $link['target'] ? ' target="' . h($link['target']) . '"' : '' ?>><?= h($link['label']) ?></a></li>
                        <?php endforeach; ?>
                        <?php foreach ((array)($column['lines'] ?? []) as $line) : ?>
                            <li class="cronyx-footer-muted"><?= h((string)$line) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="cronyx-footer-bottom d-flex flex-wrap align-items-center gap-3 py-4">
            <span class="cronyx-footer-muted flex-grow-1"><?= h($copyright) ?></span>
            <?php if ($legal) : ?>
                <nav aria-label="<?= h(__d('cronyx', 'Legal')) ?>">
                    <ul class="list-inline mb-0">
                        <?php foreach ($legal as $link) : ?>
                            <?php if (!empty($link['divider'])) : continue; endif; ?>
                            <li class="list-inline-item"><a href="<?= h((string)$link['url']) ?>"><?= h($link['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</footer>
