<?php
declare(strict_types=1);

namespace Cronyx\View\Widget;

use Cake\View\Form\ContextInterface;
use Cake\View\StringTemplate;
use Cake\View\View;
use Cake\View\Widget\TextareaWidget;

/**
 * Rich-text field: a textarea the editor (Quill or TinyMCE) takes over.
 * The textarea keeps the HTML, so forms work as usual and without script.
 *
 *     echo $this->Form->control('body', ['type' => 'richtext']);
 *     echo $this->Form->control('body', ['type' => 'richtext', 'editor' => 'tinymce']);
 *
 * Registered by the Theme helper; by hand:
 * `$this->Form->addWidget('richtext', [RichTextWidget::class, '_view'])`.
 */
class RichTextWidget extends TextareaWidget
{
    /**
     * @param \Cake\View\StringTemplate $templates Templates
     * @param \Cake\View\View $view View, to load the editor
     */
    public function __construct(StringTemplate $templates, protected View $view)
    {
        parent::__construct($templates);
    }

    /**
     * @param array<string, mixed> $data Field data; `editor` picks 'quill' or 'tinymce'
     * @param \Cake\View\Form\ContextInterface $context Form context
     * @return string
     */
    public function render(array $data, ContextInterface $context): string
    {
        $requested = isset($data['editor']) && is_string($data['editor']) ? $data['editor'] : null;
        unset($data['editor']);

        /** @var \Cronyx\View\Helper\ThemeHelper $theme */
        $theme = $this->view->helpers()->has('Theme')
            ? $this->view->helpers()->get('Theme')
            : $this->view->loadHelper('Cronyx.Theme');
        $editor = $theme->richtextEditor($requested);
        $theme->load($editor);

        $data['data-cronyx-richtext'] = $editor;
        $data['rows'] ??= 10;

        return parent::render($data, $context);
    }
}
