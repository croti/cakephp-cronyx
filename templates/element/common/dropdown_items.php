<?php
/**
 * Entries of a dropdown menu, any depth: deeper levels follow their
 * parent indented (Bootstrap has no nested dropdowns). Items without a
 * link become headings, `divider` items separators.
 *
 * @var \Cake\View\View $this
 * @var array<array<string, mixed>> $items Normalised items (MenuHelper)
 * @var bool $rich Admin style: icon tile, description
 * @var int $level Nesting level, 0 for the first
 */
use function Cake\Core\h;

foreach ($items as $child) :
    if (!empty($child['divider'])) : ?>
        <li><hr class="dropdown-divider"></li>
        <?php continue;
    endif;
    $levelClass = $level > 0 ? ' cronyx-dropdown-level cronyx-dropdown-level-' . min($level, 4) : '';
    if ($child['url'] === null) : ?>
        <li><h6 class="dropdown-header<?= $levelClass ?>"><?= h($child['label']) ?></h6></li>
    <?php elseif ($rich && $level === 0) : ?>
        <li>
            <a class="dropdown-item<?= $child['active'] ? ' active' : '' ?>"
                href="<?= h((string)$child['url']) ?>"
                <?= $child['active'] ? 'aria-current="page"' : '' ?>
                <?= $child['target'] ? 'target="' . h($child['target']) . '"' : '' ?>>
                <?php if ($child['icon']) : ?>
                    <span class="cronyx-icon-tile cronyx-icon-tile-sm bg-<?= h($child['tone']) ?>-subtle text-<?= h($child['tone']) ?>-emphasis" aria-hidden="true"><i class="bi bi-<?= h($child['icon']) ?>"></i></span>
                <?php endif; ?>
                <span class="cronyx-rich-menu-text">
                    <span class="cronyx-rich-menu-label"><?= h($child['label']) ?></span>
                    <?php if ($child['description']) : ?>
                        <span class="cronyx-rich-menu-description"><?= h($child['description']) ?></span>
                    <?php endif; ?>
                </span>
                <?php if ($child['badge'] !== null) : ?>
                    <span class="badge bg-<?= h($child['badgeVariant']) ?>-subtle text-<?= h($child['badgeVariant']) ?>-emphasis ms-auto"><?= h($child['badge']) ?></span>
                <?php endif; ?>
            </a>
        </li>
    <?php else : ?>
        <li>
            <a class="dropdown-item d-flex align-items-center gap-2<?= $levelClass ?><?= $child['active'] ? ' active' : '' ?>"
                href="<?= h((string)$child['url']) ?>"
                <?= $child['active'] ? 'aria-current="page"' : '' ?>
                <?= $child['target'] ? 'target="' . h($child['target']) . '"' : '' ?>>
                <?php if ($child['icon']) : ?><i class="bi bi-<?= h($child['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                <?= h($child['label']) ?>
                <?php if ($child['badge'] !== null) : ?>
                    <span class="badge bg-<?= h($child['badgeVariant']) ?>-subtle text-<?= h($child['badgeVariant']) ?>-emphasis ms-auto"><?= h($child['badge']) ?></span>
                <?php endif; ?>
            </a>
        </li>
    <?php endif;
    if (!empty($child['children'])) {
        echo $this->element('Cronyx.common/dropdown_items', [
            'items' => $child['children'],
            'rich' => $rich,
            'level' => $level + 1,
        ]);
    }
endforeach;
