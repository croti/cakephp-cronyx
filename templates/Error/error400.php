<?php
/**
 * Client errors (4xx). In debug mode CakePHP's developer page is shown.
 *
 * @var \Cake\View\View $this
 * @var string $message
 * @var string $url Requested address, already escaped by the renderer
 * @var int|null $code
 */
use Cake\Core\Configure;
use function Cake\Core\h;
use function Cake\I18n\__d;

$this->setLayout('error');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error400.php');

    $this->start('file');
    echo $this->element('auto_table_warning');
    $this->end();
    ?>
    <h2><?= h($message) ?></h2>
    <p class="error">
        <strong><?= __d('cake', 'Error') ?>: </strong>
        <?= __d('cake', 'The requested address {0} was not found on this server.', "<strong>'{$url}'</strong>") ?>
    </p>
    <?php
    return;
endif;

$status = (int)($code ?? 400);
[$icon, $tone, $heading, $text] = match ($status) {
    401 => ['person-lock', 'warning', __d('cronyx', 'Please sign in'), __d('cronyx', 'You need to sign in to view this page.')],
    403 => ['shield-lock', 'danger', __d('cronyx', 'Access denied'), __d('cronyx', 'You do not have permission to view this page.')],
    404 => ['signpost-split', 'primary', __d('cronyx', 'Page not found'), __d('cronyx', 'The page you are looking for does not exist or has been moved.')],
    default => ['exclamation-circle', 'warning', (string)$message, __d('cronyx', 'The request could not be processed.')],
};
$this->assign('title', $heading);

echo $this->element('Cronyx.common/error_page', [
    'errorCode' => $status,
    'errorIcon' => $icon,
    'errorTone' => $tone,
    'errorHeading' => $heading,
    'errorText' => $text,
    'errorDetail' => $status === 404 ? html_entity_decode((string)$url, ENT_QUOTES) : null,
]);
