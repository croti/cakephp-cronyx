<?php
/**
 * Admin header: brand, horizontal main menu with rich dropdowns (icon tile,
 * label, description), optional search, `headerActions` block, colour mode
 * switch and user menu. Below `lg` the menu moves into an offcanvas.
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;

$items = $this->Menu->items('admin');
$search = $this->Theme->setting('admin.search');
$offcanvasId = 'cronyx-admin-nav';
?>
<header class="cronyx-admin-header sticky-top">
    <nav class="navbar navbar-expand-lg <?= h($this->Theme->containerClass()) ?> gap-2" aria-label="<?= h(__d('cronyx', 'Main navigation')) ?>">
        <?= $this->element('Cronyx.common/brand', ['class' => 'navbar-brand me-lg-4', 'url' => $this->Theme->setting('admin.home', '/')]) ?>

        <div class="offcanvas-lg offcanvas-start flex-grow-1" tabindex="-1" id="<?= $offcanvasId ?>" aria-labelledby="<?= $offcanvasId ?>-label">
            <div class="offcanvas-header">
                <span class="offcanvas-title" id="<?= $offcanvasId ?>-label"><?= $this->element('Cronyx.common/brand') ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#<?= $offcanvasId ?>" aria-label="<?= h(__d('cronyx', 'Close')) ?>"></button>
            </div>
            <div class="offcanvas-body">
                <ul class="navbar-nav gap-lg-1">
                    <?php foreach ($items as $item) : ?>
                        <?php if (!empty($item['divider'])) : continue; endif; ?>
                        <?php if ($item['children']) : ?>
                            <li class="nav-item dropdown">
                                <button type="button" class="nav-link dropdown-toggle<?= $item['active'] ? ' active' : '' ?>"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <?php if ($item['icon']) : ?><i class="bi bi-<?= h($item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                                    <?= h($item['label']) ?>
                                </button>
                                <ul class="dropdown-menu cronyx-rich-menu">
                                    <?php foreach ($item['children'] as $child) : ?>
                                        <?php if (!empty($child['divider'])) : ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <?php continue; ?>
                                        <?php endif; ?>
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
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php else : ?>
                            <li class="nav-item">
                                <a class="nav-link<?= $item['active'] ? ' active' : '' ?>"
                                    href="<?= h((string)$item['url']) ?>"
                                    <?= $item['active'] ? 'aria-current="page"' : '' ?>
                                    <?= $item['target'] ? 'target="' . h($item['target']) . '"' : '' ?>>
                                    <?php if ($item['icon']) : ?><i class="bi bi-<?= h($item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                                    <?= h($item['label']) ?>
                                    <?php if ($item['badge'] !== null) : ?>
                                        <span class="badge bg-<?= h($item['badgeVariant']) ?>-subtle text-<?= h($item['badgeVariant']) ?>-emphasis"><?= h($item['badge']) ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="d-flex align-items-center gap-1 ms-auto">
            <?php if (is_array($search) && isset($search['url'])) : ?>
                <form class="cronyx-search d-none d-xl-flex" role="search" method="get" action="<?= h($this->Url->build($search['url'])) ?>">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" name="<?= h((string)($search['param'] ?? 'q')) ?>"
                        value="<?= h((string)$this->getRequest()->getQuery((string)($search['param'] ?? 'q'), '')) ?>"
                        placeholder="<?= h((string)($search['placeholder'] ?? __d('cronyx', 'Search …'))) ?>"
                        aria-label="<?= h(__d('cronyx', 'Search')) ?>">
                </form>
            <?php endif; ?>
            <?= $this->fetch('headerActions') ?>
            <?= $this->element('Cronyx.common/color_mode_toggle') ?>
            <?= $this->element('Cronyx.admin/user_menu') ?>
            <button class="btn cronyx-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#<?= $offcanvasId ?>" aria-controls="<?= $offcanvasId ?>"
                aria-label="<?= h(__d('cronyx', 'Open menu')) ?>">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
        </div>
    </nav>
</header>
