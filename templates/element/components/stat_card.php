<?php
/**
 * Key figure card.
 *
 *     echo $this->Theme->component('stat_card', [
 *         'label' => 'Orders',
 *         'value' => '1,284',
 *         'icon' => 'cart',
 *         'tone' => 'success',
 *         'trend' => '+12.5 %',      // a leading "-" or "−" shows it as falling
 *         'hint' => 'vs. last month',
 *         'progress' => 64,          // optional bar, 0–100
 *         'url' => ['controller' => 'Orders', 'action' => 'index'],
 *     ]);
 *
 * `trendUp` (bool) overrides the direction, `trendGood` (bool) its colour,
 * e.g. falling costs are good. All text is escaped.
 *
 * @var \Cake\View\View $this
 * @var string $label
 */
use function Cake\Core\h;

$tone = $this->Theme->tone($tone ?? null);
$value ??= '';
$trend = isset($trend) && $trend !== '' ? (string)$trend : null;
$trendUp ??= $trend === null || !preg_match('/^\s*[-−–]/u', $trend);
$trendGood ??= $trendUp;
$progress = isset($progress) && is_numeric($progress) ? max(0, min(100, (float)$progress)) : null;
?>
<div class="card cronyx-stat h-100<?= isset($class) ? ' ' . h($class) : '' ?>">
    <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-3">
            <div class="min-w-0">
                <div class="cronyx-stat-label"><?= h($label) ?></div>
                <div class="cronyx-stat-value"><?= h((string)$value) ?></div>
            </div>
            <?php if (!empty($icon)) : ?>
                <span class="cronyx-icon-tile bg-<?= $tone ?>-subtle text-<?= $tone ?>-emphasis">
                    <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
        </div>
        <?php if ($trend !== null || !empty($hint)) : ?>
            <div class="cronyx-stat-meta">
                <?php if ($trend !== null) : ?>
                    <span class="cronyx-trend text-<?= $trendGood ? 'success' : 'danger' ?>">
                        <i class="bi bi-arrow-<?= $trendUp ? 'up' : 'down' ?>-right" aria-hidden="true"></i><?= h($trend) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($hint)) : ?>
                    <span><?= h($hint) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($progress !== null) : ?>
            <div class="progress cronyx-stat-progress" role="progressbar" aria-label="<?= h($label) ?>"
                aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-<?= $tone ?>" style="width: <?= $progress ?>%"
                    data-cronyx-progress="<?= $progress ?>"></div>
            </div>
        <?php endif; ?>
        <?php if (!empty($url)) : ?>
            <a href="<?= h($this->Url->build($url)) ?>" class="stretched-link"><span class="visually-hidden"><?= h($label) ?></span></a>
        <?php endif; ?>
    </div>
</div>
