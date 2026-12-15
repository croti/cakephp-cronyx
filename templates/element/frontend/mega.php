<?php
/**
 * Mega menu panel of a frontend navbar item with `'mega' => true`.
 *
 * Every child with children of its own becomes a column headed by it;
 * children without children are gathered in columns without heading.
 * Links show their icon as a tile and the description below the label.
 *
 * @var \Cake\View\View $this
 * @var array<string, mixed> $item Normalised item (MenuHelper)
 */
use function Cake\Core\h;

$columns = [];
$loose = null;
foreach ($item['children'] as $child) {
    if (!empty($child['divider'])) {
        continue;
    }
    if ($child['children']) {
        if ($loose !== null) {
            $columns[] = $loose;
            $loose = null;
        }
        $columns[] = ['heading' => $child, 'items' => array_filter($child['children'], fn($entry) => empty($entry['divider']))];
    } elseif ($child['url'] !== null) {
        $loose ??= ['heading' => null, 'items' => []];
        $loose['items'][] = $child;
    }
}
if ($loose !== null) {
    $columns[] = $loose;
}
$count = $item['columns'] ?? max(1, min(count($columns), 4));
$grid = 'row row-cols-1 g-3' . ($count > 1 ? ' row-cols-md-2' : '') . ($count > 2 ? ' row-cols-lg-' . $count : '');

$link = function (array $entry, string $extra = ''): string {
    $html = '<a class="dropdown-item cronyx-mega-link' . $extra . ($entry['active'] ? ' active' : '') . '"'
        . ' href="' . h((string)$entry['url']) . '"'
        . ($entry['active'] ? ' aria-current="page"' : '')
        . ($entry['target'] ? ' target="' . h($entry['target']) . '"' : '') . '>';
    if ($entry['icon']) {
        $html .= '<span class="cronyx-icon-tile cronyx-icon-tile-sm bg-' . h($entry['tone']) . '-subtle text-' . h($entry['tone'])
            . '-emphasis" aria-hidden="true"><i class="bi bi-' . h($entry['icon']) . '"></i></span>';
    }
    $html .= '<span class="cronyx-rich-menu-text"><span class="cronyx-rich-menu-label">' . h($entry['label']);
    if ($entry['badge'] !== null) {
        $html .= ' <span class="badge bg-' . h($entry['badgeVariant']) . '-subtle text-' . h($entry['badgeVariant']) . '-emphasis">'
            . h($entry['badge']) . '</span>';
    }
    $html .= '</span>';
    if ($entry['description']) {
        $html .= '<span class="cronyx-rich-menu-description">' . h($entry['description']) . '</span>';
    }

    return $html . '</span></a>';
};
?>
<div class="dropdown-menu cronyx-mega<?= $item['megaWidth'] === 'full' ? ' cronyx-mega-full' : '' ?>">
    <?php if ($item['url'] !== null) : ?>
        <div class="cronyx-mega-intro"><?= $link($item, ' cronyx-mega-overview') ?></div>
    <?php endif; ?>
    <div class="<?= h($grid) ?>">
        <?php foreach ($columns as $column) : ?>
            <div class="col">
                <?php if ($column['heading'] !== null) : ?>
                    <?php $heading = $column['heading']; ?>
                    <p class="cronyx-mega-heading">
                        <?php if ($heading['url'] !== null) : ?>
                            <a href="<?= h((string)$heading['url']) ?>"<?= $heading['active'] ? ' class="active"' : '' ?>><?= h($heading['label']) ?></a>
                        <?php else : ?>
                            <?= h($heading['label']) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <ul class="list-unstyled cronyx-mega-links">
                    <?php foreach ($column['items'] as $entry) : ?>
                        <li>
                            <?php if ($entry['url'] !== null) : ?>
                                <?= $link($entry) ?>
                            <?php else : ?>
                                <span class="dropdown-header"><?= h($entry['label']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</div>
