<?php
/**
 * Body of the Cronyx error pages: status code, icon, heading, text and
 * links back. Rendered by templates/Error/error400.php and error500.php.
 *
 * @var \Cake\View\View $this
 * @var int|string $errorCode HTTP status
 * @var string $errorIcon Bootstrap Icons name
 * @var string $errorTone Theme colour
 * @var string $errorHeading Heading
 * @var string $errorText Explanation
 * @var string|null $errorDetail Extra line, e.g. the requested address (escaped)
 */
use function Cake\Core\h;
use function Cake\I18n\__d;

$home = $this->Theme->area() === 'admin' ? $this->Theme->setting('admin.home', '/') : '/';
$tone = $this->Theme->tone($errorTone);
?>
<div class="cronyx-error">
    <span class="cronyx-empty-icon bg-<?= $tone ?>-subtle text-<?= $tone ?>-emphasis">
        <i class="bi bi-<?= h($errorIcon) ?>" aria-hidden="true"></i>
    </span>
    <div class="cronyx-error-code"><?= h((string)$errorCode) ?></div>
    <h1 class="cronyx-error-title"><?= h($errorHeading) ?></h1>
    <p class="cronyx-error-text"><?= h($errorText) ?></p>
    <?php if (!empty($errorDetail)) : ?>
        <p class="cronyx-error-detail"><code><?= h($errorDetail) ?></code></p>
    <?php endif; ?>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="<?= h($this->Url->build($home)) ?>" class="btn btn-primary">
            <i class="bi bi-house" aria-hidden="true"></i> <?= h(__d('cronyx', 'Back to start')) ?>
        </a>
        <a href="<?= h($this->Url->build($home)) ?>" class="btn btn-soft" data-cronyx-back>
            <i class="bi bi-arrow-left" aria-hidden="true"></i> <?= h(__d('cronyx', 'Go back')) ?>
        </a>
    </div>
</div>
