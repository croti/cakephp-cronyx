<?php
/**
 * Frontend navbar: brand, main menu (with dropdowns and mega menus), colour
 * mode switch, an optional call-to-action and, for signed-in users, the user menu
 * (`navbar.userMenu`). Below `lg` the menu moves into an offcanvas; the user menu is then
 * shown there as a plain list (a dropdown would open off screen).
 *
 * @var \Cake\View\View $this
 */
use function Cake\Core\h;
use function Cake\I18n\__d;

$items = $this->Menu->items('frontend');
$cta = $this->Theme->setting('navbar.cta');
$showToggle = (bool)$this->Theme->setting('navbar.colorModeToggle', true);
$showUser = $this->Theme->setting('navbar.userMenu', true) !== false && $this->Theme->user() !== null;
$offcanvasId = 'cronyx-frontend-nav';
?>
<header class="cronyx-navbar navbar navbar-expand-lg sticky-top">
    <nav class="<?= h($this->Theme->containerClass()) ?> gap-2" aria-label="<?= h(__d('cronyx', 'Main navigation')) ?>">
        <?= $this->element('Cronyx.common/brand', ['class' => 'navbar-brand me-lg-4']) ?>

        <div class="d-flex align-items-center gap-1 ms-auto d-lg-none">
            <?php if ($showToggle) : ?>
                <?= $this->element('Cronyx.common/color_mode_toggle') ?>
            <?php endif; ?>
            <button class="btn cronyx-icon-btn" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#<?= $offcanvasId ?>" aria-controls="<?= $offcanvasId ?>"
                aria-label="<?= h(__d('cronyx', 'Open menu')) ?>">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
        </div>

        <div class="offcanvas offcanvas-end" tabindex="-1" id="<?= $offcanvasId ?>" aria-labelledby="<?= $offcanvasId ?>-label">
            <div class="offcanvas-header">
                <span class="offcanvas-title" id="<?= $offcanvasId ?>-label">
                    <?= $this->element('Cronyx.common/brand') ?>
                </span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= h(__d('cronyx', 'Close')) ?>"></button>
            </div>
            <div class="offcanvas-body align-items-lg-center">
                <ul class="navbar-nav flex-grow-1 gap-lg-1">
                    <?php foreach ($items as $i => $item) : ?>
                        <?php if (!empty($item['divider'])) : continue; endif; ?>
                        <?php if (!empty($item['mega'])) : ?>
                            <li class="nav-item dropdown cronyx-mega-item position-static">
                                <button type="button" class="nav-link dropdown-toggle<?= $item['active'] ? ' active' : '' ?>"
                                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                    <?php if ($item['icon']) : ?><i class="bi bi-<?= h($item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                                    <?= h($item['label']) ?>
                                </button>
                                <?= $this->element('Cronyx.frontend/mega', ['item' => $item]) ?>
                            </li>
                        <?php elseif ($item['children']) : ?>
                            <li class="nav-item dropdown">
                                <button type="button" class="nav-link dropdown-toggle<?= $item['active'] ? ' active' : '' ?>"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <?php if ($item['icon']) : ?><i class="bi bi-<?= h($item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                                    <?= h($item['label']) ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <?php if ($item['url'] !== null) : ?>
                                        <?= $this->element('Cronyx.common/dropdown_items', [
                                            'items' => [['active' => $this->Menu->isCurrent($item['url'], true), 'children' => [], 'description' => null] + $item],
                                            'rich' => false,
                                            'level' => 0,
                                        ]) ?>
                                        <li><hr class="dropdown-divider"></li>
                                    <?php endif; ?>
                                    <?= $this->element('Cronyx.common/dropdown_items', ['items' => $item['children'], 'rich' => false, 'level' => 0]) ?>
                                </ul>
                            </li>
                        <?php elseif ($item['url'] === null) : ?>
                            <li class="nav-item"><span class="nav-link cronyx-nav-text"><?= h($item['label']) ?></span></li>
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
                <div class="d-flex align-items-center gap-2 mt-4 mt-lg-0">
                    <?php if ($showToggle) : ?>
                        <div class="d-none d-lg-block"><?= $this->element('Cronyx.common/color_mode_toggle') ?></div>
                    <?php endif; ?>
                    <?php if (is_array($cta) && isset($cta['label'], $cta['url'])) : ?>
                        <?= $this->Html->link((string)$cta['label'], $cta['url'], ['class' => 'btn btn-primary']) ?>
                    <?php endif; ?>
                    <?php if ($showUser) : ?>
                        <div class="d-none d-lg-block">
                            <?= $this->element('Cronyx.common/user_menu', ['textClass' => 'd-none d-xl-flex']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($showUser) : ?>
                    <div class="d-lg-none mt-4 pt-3 border-top">
                        <?= $this->element('Cronyx.common/user_menu', ['inline' => true]) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
