<?php
/**
 * User avatar with dropdown (name, role, extra links, logout), used in the admin header and
 * the frontend navbar. Renders nothing when nobody is signed in. Links and logout come from
 * `Cronyx.admin.user.links` and `Cronyx.admin.user.logout`.
 *
 * Options: `textClass`, the classes of the name and role next to the avatar (default: shown
 * from `xxl` on); `inline`, true for the offcanvas menu below `lg`: the same entries as a
 * plain list instead of a dropdown, which could not be placed there (it opened off screen).
 *
 * @var \Cake\View\View $this
 * @var string|null $textClass
 * @var bool|null $inline
 */
use function Cake\Core\h;
use function Cake\I18n\__d;

$user = $this->Theme->user();
if ($user === null) {
    return;
}
$links = $this->Menu->normalize((array)$this->Theme->setting('admin.user.links', []));
$logout = $this->Theme->setting('admin.user.logout');
$textClass ??= 'd-none d-xxl-flex';
$avatar = function (string $class) use ($user): string {
    if ($user['avatar'] !== null) {
        return '<img class="' . $class . '" src="' . h($user['avatar']) . '" alt="">';
    }

    return '<span class="' . $class . '" aria-hidden="true">' . h($user['initials']) . '</span>';
};
$logoutTitle = '<i class="bi bi-box-arrow-right" aria-hidden="true"></i>' . h(__d('cronyx', 'Sign out'));
?>
<?php if (!empty($inline)) : ?>
<div class="cronyx-user-inline">
    <div class="d-flex align-items-center gap-3 mb-2">
        <?= $avatar('cronyx-avatar cronyx-avatar-lg') ?>
        <span class="d-flex flex-column lh-sm min-w-0">
            <strong class="text-truncate"><?= h($user['name']) ?></strong>
            <?php if ($user['email']) : ?><span class="small text-body-secondary text-truncate"><?= h($user['email']) ?></span><?php endif; ?>
            <?php if ($user['role']) : ?><span class="badge bg-primary-subtle text-primary-emphasis align-self-start mt-1"><?= h($user['role']) ?></span><?php endif; ?>
        </span>
    </div>
    <ul class="navbar-nav">
        <?php foreach ($links as $link) : ?>
            <?php if (!empty($link['divider'])) : continue; endif; ?>
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center gap-2" href="<?= h((string)$link['url']) ?>">
                    <?php if ($link['icon']) : ?><i class="bi bi-<?= h($link['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                    <?= h($link['label']) ?>
                </a>
            </li>
        <?php endforeach; ?>
        <?php if ($logout) : ?>
            <li class="nav-item">
                <?= $this->Form->postLink($logoutTitle, $logout, [
                    'class' => 'nav-link d-flex align-items-center gap-2 text-danger-emphasis',
                    'escapeTitle' => false,
                ]) ?>
            </li>
        <?php endif; ?>
    </ul>
</div>
<?php return; endif; ?>
<div class="dropdown">
    <button type="button" class="btn cronyx-user-btn" data-bs-toggle="dropdown" aria-expanded="false"
        aria-label="<?= h(__d('cronyx', 'User menu')) ?>">
        <?= $avatar('cronyx-avatar') ?>
        <span class="cronyx-user-text <?= h($textClass) ?>">
            <span class="cronyx-user-name"><?= h($user['name']) ?></span>
            <?php if ($user['role']) : ?><span class="cronyx-user-role"><?= h($user['role']) ?></span><?php endif; ?>
        </span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end cronyx-user-menu">
        <li class="d-flex align-items-center gap-3 px-2 py-2">
            <?= $avatar('cronyx-avatar cronyx-avatar-lg') ?>
            <span class="d-flex flex-column lh-sm min-w-0">
                <strong class="text-truncate"><?= h($user['name']) ?></strong>
                <?php if ($user['email']) : ?><span class="small text-body-secondary text-truncate"><?= h($user['email']) ?></span><?php endif; ?>
                <?php if ($user['role']) : ?><span class="badge bg-primary-subtle text-primary-emphasis align-self-start mt-1"><?= h($user['role']) ?></span><?php endif; ?>
            </span>
        </li>
        <?php if ($links || $logout) : ?>
            <li><hr class="dropdown-divider"></li>
        <?php endif; ?>
        <?php foreach ($links as $link) : ?>
            <?php if (!empty($link['divider'])) : ?>
                <li><hr class="dropdown-divider"></li>
                <?php continue; ?>
            <?php endif; ?>
            <li>
                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= h((string)$link['url']) ?>">
                    <?php if ($link['icon']) : ?><i class="bi bi-<?= h($link['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                    <?= h($link['label']) ?>
                </a>
            </li>
        <?php endforeach; ?>
        <?php if ($logout) : ?>
            <li>
                <?= $this->Form->postLink(
                    $logoutTitle,
                    $logout,
                    ['class' => 'dropdown-item d-flex align-items-center gap-2 text-danger-emphasis', 'escapeTitle' => false],
                ) ?>
            </li>
        <?php endif; ?>
    </ul>
</div>
