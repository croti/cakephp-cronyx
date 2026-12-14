<?php
/**
 * Logo (or coloured tile) plus site name, linking to the start page.
 *
 * @var \Cake\View\View $this
 * @var string|null $class Extra classes for the link
 * @var array<string, mixed>|string|null $url Link target, default '/'
 */
use function Cake\Core\h;

$name = (string)$this->Theme->setting('name', 'Cronyx');
$logo = $this->Theme->setting('logo');
$content = is_string($logo) && $logo !== ''
    ? $this->Html->image($logo, ['alt' => '', 'class' => 'cronyx-brand-logo'])
    : '<span class="cronyx-brand-tile" aria-hidden="true"><i class="bi bi-triangle-fill"></i></span>';

echo $this->Html->link(
    $content . '<span class="cronyx-brand-name">' . h($name) . '</span>',
    $url ?? '/',
    ['class' => trim('cronyx-brand ' . ($class ?? '')), 'escape' => false],
);
