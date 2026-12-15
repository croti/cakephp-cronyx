<?php
/**
 * Server errors (5xx). In debug mode CakePHP's developer page is shown.
 * The exception message is never shown in production.
 *
 * @var \Cake\View\View $this
 * @var string $message
 * @var \Throwable $error
 * @var int|null $code
 */
use Cake\Core\Configure;
use Cake\Error\Debugger;
use function Cake\Core\h;
use function Cake\I18n\__d;

$this->setLayout('error');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error500.php');

    $this->start('file');
    if ($error instanceof Error) :
        $file = $error->getFile();
        $line = $error->getLine();
        ?>
        <strong>Error in: </strong>
        <?= $this->Html->link(sprintf('%s, line %s', Debugger::trimPath($file), $line), Debugger::editorUrl($file, $line)) ?>
        <?php
    endif;
    echo $this->element('auto_table_warning');
    $this->end();
    ?>
    <h2><?= __d('cake', 'An Internal Error Has Occurred.') ?></h2>
    <p class="error">
        <strong><?= __d('cake', 'Error') ?>: </strong>
        <?= h($message) ?>
    </p>
    <?php
    return;
endif;

$heading = __d('cronyx', 'Something went wrong');
$this->assign('title', $heading);

echo $this->element('Cronyx.common/error_page', [
    'errorCode' => max(500, (int)($code ?? 500)),
    'errorIcon' => 'cone-striped',
    'errorTone' => 'danger',
    'errorHeading' => $heading,
    'errorText' => __d('cronyx', 'An unexpected error occurred. Please try again in a moment.'),
    'errorDetail' => null,
]);
