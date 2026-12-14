# Cronyx

Dark, elegant Bootstrap 5 theme for CakePHP 5, with a frontend layout and an admin layout.

> Status: in development. Not ready for production use yet.

## Requirements

- PHP 8.1+
- CakePHP 5.1+
- [friendsofcake/bootstrap-ui](https://github.com/FriendsOfCake/bootstrap-ui) 5.x (installed automatically)

## Installation

```bash
composer require croti/cakephp-cronyx
bin/cake plugin load Cronyx
bin/cake plugin load BootstrapUI
```

Let BootstrapUI provide the helpers while Cronyx provides the layouts, in `src/View/AppView.php`:

```php
use BootstrapUI\View\UIViewTrait;

class AppView extends View
{
    use UIViewTrait;

    public function initialize(): void
    {
        parent::initialize();
        $this->initializeUI(['layout' => false]);
        $this->addHelper('Cronyx.Theme');
        $this->addHelper('Cronyx.Menu');
    }
}
```

Activate the theme in a controller:

```php
$this->viewBuilder()->setTheme('Cronyx');
// admin area:
$this->viewBuilder()->setLayout('admin');
```

## Layouts

| Layout | Use |
|---|---|
| `default` | Frontend: navbar, content, footer |
| `admin` | Admin area: header menu, toolbar (title, breadcrumbs, `actions` block) |
| `login` | Centred card for sign-in and password forms |
| `error` | Error pages (`templates/Error/error400.php`, `error500.php`); in debug mode CakePHP's developer page is shown |

Pages below a routing prefix in `Cronyx.adminPrefixes` (default `Admin`) belong to the admin area.

## Components

Render components with `$this->Theme->component()`; text is escaped, keys ending in HTML (`body`, `actions`, `footer`) are not.

```php
echo $this->Theme->component('stat_card', ['label' => 'Orders', 'value' => '1,284', 'icon' => 'cart', 'trend' => '+12 %']);
echo $this->Theme->component('card', ['title' => 'Latest posts', 'body' => $this->fetch('table'), 'flush' => true]);
echo $this->Theme->component('empty_state', ['title' => 'No posts yet', 'action' => ['label' => 'New post', 'url' => ['action' => 'add']]]);
echo $this->Theme->component('page_header', ['title' => 'About us', 'lead' => 'Who we are.']);
echo $this->Theme->badge('Published', 'success');
```

The options of each component are documented at the top of its element in `templates/element/components/`.

## Menus

Menus come from `Cronyx.menus` (`frontend`, `admin`): label, url, icon, description, badge, children (any depth), `header` and `divider` entries. Dropdown entries without a URL become section headings; deeper levels are indented.

Another plugin can supply the menus instead, through `Cronyx.menuProvider`: a callable (or invokable class name) receiving the menu name and the view. It returns the items, or `null` to fall back to the configuration. [Croute](https://github.com/croti/cakephp-croute) ships such a provider:

```php
'menuProvider' => new \Croute\Integration\CronyxMenuProvider(['frontend' => 'main', 'admin' => 'admin']),
```

## Extensions

JavaScript libraries are bundled but only loaded on the pages that ask for them. Load them in a template; data attributes start them, no page script needed:

```php
$this->Theme->load('datatables', 'tomselect', 'flatpickr');
```

| Extension | Library | Start with |
|---|---|---|
| `datatables` | DataTables 3 (no jQuery) | `<table data-cronyx-table>` |
| `tomselect` | Tom Select 2 | `'data-cronyx-select' => true` on a select (`'{"create": true}'` for new entries) |
| `flatpickr` | Flatpickr 4 | `'data-cronyx-date' => true` or `'datetime'` on a text input |
| `chartjs` | Chart.js 4 | `<canvas data-cronyx-chart='{"type": "line", "data": …}'>`; theme colours where none are set |
| `sweetalert2` | SweetAlert2 11 | replaces the browser dialog of CakePHP's `confirm` option; `Cronyx.confirm()`, `Cronyx.alert()`, `Cronyx.toast()` |
| `dropzone` | Dropzone 6 | `<div data-cronyx-upload data-url="/upload">` (CSRF token sent as header) |
| `quill` | Quill 2 | rich-text fields, see below |
| `tinymce` | TinyMCE (not bundled) | rich-text fields, see below |
| `highlightjs` | highlight.js 11 | every `<pre><code class="language-php">`, copy button; `<pre data-line-numbers>` |

A non-empty attribute value is read as JSON options for the library. For content added later call `Cronyx.init(element)`. All libraries follow the light and dark mode.

Own extensions are added to the configuration the same way:

```php
'Cronyx' => [
    'extensions' => [
        'maps' => ['css' => ['maps.css'], 'js' => ['maps.js'], 'requires' => ['sweetalert2']],
    ],
],
```

### Rich-text fields

```php
echo $this->Form->control('body', ['type' => 'richtext']);
echo $this->Form->control('body', ['type' => 'richtext', 'editor' => 'tinymce']);
```

The field stays a textarea holding HTML, so the form works as usual. The editor is `Cronyx.richtext.editor` (`quill` by default) or the field's `editor`. Sanitise the HTML before you output it again (e.g. with HTML Purifier).

TinyMCE is GPL-licensed and therefore not bundled. To use it, install it (`composer require tinymce/tinymce`), copy its folder to `webroot/js/tinymce` and set its script:

```php
'Cronyx' => [
    'extensions' => ['tinymce' => ['js' => ['/js/tinymce/tinymce.min.js']]],
    'richtext' => ['editor' => 'tinymce'],
],
```

Without that script, fields fall back to Quill.

## Translations

All texts of the plugin are in English and run through `__d('cronyx', …)`. A German translation is bundled (`resources/locales/de_DE/cronyx.po`); it is used when the app's locale is `de_DE`.

To translate into another language, translate a copy of `resources/locales/cronyx.pot` and save it as `resources/locales/<locale>/cronyx.po` in your app. A file there takes precedence over the plugin's own, so the same way replaces the German texts. The script texts (confirm dialogs, tables, uploads) are translated on the server and passed to the page, so the JavaScript needs no language files of its own; the date picker switches to German together with the app.

## Development

```bash
composer install
composer check      # coding standard, PHPStan and PHPUnit
```

GitHub Actions runs the tests on PHP 8.1 to 8.4, once with the lowest allowed dependencies, and checks the coding standard and PHPStan (level 8).

## License

MIT, see [LICENSE](LICENSE). Bundled third-party assets keep their own licenses.

Bundled third-party code, each under its own license (files in `webroot/vendor/`): Bootstrap and Bootstrap Icons (MIT), Inter (OFL 1.1), DataTables (MIT), Tom Select (Apache 2.0), Flatpickr (MIT), Chart.js (MIT), SweetAlert2 (MIT), Dropzone (MIT), Quill (BSD-3-Clause), highlight.js (BSD-3-Clause).
