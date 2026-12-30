# Cronyx

[![CI](https://github.com/croti/cakephp-cronyx/actions/workflows/ci.yml/badge.svg)](https://github.com/croti/cakephp-cronyx/actions/workflows/ci.yml)

Dark, elegant Bootstrap 5 theme for CakePHP 5: a frontend layout for the public site and a dense admin layout, both in light and dark.

![Admin area in dark mode](docs/admin-dark.png)

| Light admin | Frontend | Extensions |
|---|---|---|
| ![Admin area in light mode](docs/admin-light.png) | ![Frontend in dark mode](docs/frontend-dark.png) | ![Tables, selects and charts](docs/extensions-dark.png) |

- **Two areas:** a frontend layout (navbar, hero, footer) and an admin layout (header menu with rich dropdowns, toolbar with title, breadcrumbs and actions), plus sign-in and error layouts.
- **Light, dark and auto** per area; the visitor's choice is remembered, a stored user setting can take precedence.
- **Your brand:** name, logo, primary colour, corner radius, font and content width from the configuration.
- **Components:** stat cards, cards, empty states and page headers, toned badges and buttons.
- **Forms through [BootstrapUI](https://github.com/FriendsOfCake/bootstrap-ui)**, styled for both modes, plus a `richtext` field type.
- **Extensions loaded per page:** DataTables, Tom Select, Flatpickr, Chart.js, SweetAlert2, Dropzone, Quill and highlight.js, started by data attributes.
- **Everything local:** Bootstrap, icons, the Inter font and all libraries are bundled; no CDN.
- English texts with a German translation.

> Status: 0.x. Usable, but options may still change before 1.0.

## Requirements

- PHP 8.2+
- CakePHP 5.1+
- [friendsofcake/bootstrap-ui](https://github.com/FriendsOfCake/bootstrap-ui) 5.x (installed automatically)

## Installation

```bash
composer require croti/cakephp-cronyx
bin/cake plugin load Cronyx
bin/cake plugin load BootstrapUI
bin/cake cronyx install
```

`bin/cake cronyx install` asks for the brand name, the primary colour and the routing prefixes of the admin area, then checks what the app still needs (BootstrapUI, the helpers in `AppView`, the theme) and writes them to `config/cronyx.php` of your app, which the plugin reads by itself (`config/app.php` still wins over it). Options answer the questions (`bin/cake cronyx install --help`); `--yes` asks nothing and keeps the current values. Run it again at any time, e.g. after an update.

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

Activate the theme in a controller, e.g. in `AppController::beforeRender()`:

```php
$this->viewBuilder()->setTheme('Cronyx');
// admin area:
$this->viewBuilder()->setLayout('admin');
```

Check that `config/plugins.php` now lists `BootstrapUI` and `Cronyx`: Composer only installs the packages, CakePHP loads only the plugins listed there. Without them the theme, its helpers and its assets (`/cronyx/css/cronyx.css`) are not found.

The home page of a new CakePHP app (`templates/Pages/home.php`) brings its own HTML and uses no layout, so it never shows the theme. Replace it with your own page, or open any other page to see Cronyx.

## Configuration

Set what differs from the defaults under the `Cronyx` key, e.g. in `config/app.php`. Your values are merged over the defaults, lists are replaced.

```php
'Cronyx' => [
    'name' => 'My App',
    'logo' => 'logo.svg',
    'colors' => ['primary' => '#7c5cff'],
    'colorMode' => ['frontend' => 'auto', 'admin' => 'dark'],
    'admin' => [
        'search' => ['url' => ['controller' => 'Search', 'action' => 'index'], 'placeholder' => 'Search …'],
        'user' => ['logout' => ['controller' => 'Users', 'action' => 'logout']],
    ],
    'footer' => [
        'legal' => [['label' => 'Imprint', 'url' => '/imprint'], ['label' => 'Privacy', 'url' => '/privacy']],
    ],
],
```

| Key | Default | Purpose |
|---|---|---|
| `name`, `logo` | `'Cronyx'`, `null` | Brand next to the logo and in the page title; without a logo a coloured tile is shown |
| `colors` | `primary` `#2f6fed` | Primary colour; `linkLight` and `linkDark` tune link contrast per mode |
| `radius`, `font` | `0.5rem`, `'inter'` | Corner radius; `'inter'` (bundled) or `'system'` |
| `container` | frontend `xl`, admin `xxl` | Content width: `sm` … `xxl` or `fluid` |
| `colorMode` | frontend `auto`, admin `dark` | Start mode per area, cookie name, optional `userPreference` callable |
| `adminLayouts`, `adminPrefixes` | `admin`, `login`; `Admin` | What counts as the admin area |
| `menus`, `menuProvider` | empty | Navigation, see [Menus](#menus) |
| `admin` | | Brand link target, header search, user menu fields, links and logout, footer line, `stickyToolbar` (default `false`) |
| `navbar` | | Frontend call-to-action button, colour mode switch, user menu |
| `footer` | | Frontend footer: description, up to three columns, legal links, copyright |
| `extensions`, `richtext` | | See [Extensions](#extensions) |

Every option is described in [config/cronyx.php](config/cronyx.php).

## Layouts

| Layout | Use |
|---|---|
| `default` | Frontend: navbar, content, footer |
| `admin` | Admin area: header menu, toolbar (title, breadcrumbs, `actions` block) |
| `login` | Centred card for sign-in and password forms |
| `error` | Error pages (`templates/Error/error400.php`, `error500.php`); in debug mode CakePHP's developer page is shown |

Pages below a routing prefix in `Cronyx.adminPrefixes` (default `Admin`) belong to the admin area.

The layouts read these blocks and view variables:

| Block / variable | Layout | Content |
|---|---|---|
| `title` block | all | Page title (toolbar, sign-in card, `<title>`) |
| `$this->Breadcrumbs` | `admin`, `page_header` | Breadcrumbs in the toolbar or page header |
| `actions` block | `admin` | Buttons on the right of the toolbar |
| `headerActions` block | `admin` | Icon buttons in the header, before the colour mode switch and user menu |
| `subtitle` variable | `admin`, `login` | Line below the title |
| `cronyxToolbar` variable | `admin` | `false` hides the toolbar |
| `cronyxToolbarSticky` variable | `admin` | `true` keeps the toolbar below the header while the page scrolls (from 768px width up), slim while it sticks; overrides the setting `admin.stickyToolbar` |
| `cronyxUser` variable | `admin` | Signed-in user (`name`, `email`, `role`, optionally `avatar`: URL of a picture instead of the initials) when the Authentication plugin's `identity` is not used |
| `hero` block | `default` | Full-width area between navbar and content |
| `below` block | `login` | Text below the card, e.g. a sign-up link |

```php
$this->assign('title', 'Posts');
$this->Breadcrumbs->add('Content')->add('Posts');
$this->start('actions');
echo $this->Html->link('New post', ['action' => 'add'], ['class' => 'btn btn-primary']);
$this->end();
```

## Colour mode

Each area starts in its configured mode (`light`, `dark` or `auto`, which follows the operating system). The switch in the navbar and in the admin header stores the visitor's choice in a cookie per area, and the page is rendered in that mode right away, without a flash of the wrong colours. To keep the choice per user, pass a callable that returns the stored setting:

```php
'colorMode' => [
    'userPreference' => fn ($request, string $area) => $request->getAttribute('identity')?->get('color_mode'),
],
```

From JavaScript: `Cronyx.setColorMode('dark')`.

## Bootstrap and extra classes

Pages use plain Bootstrap 5.3 markup, so its documentation applies; buttons, alerts, tables, forms, tabs, modals and the rest follow the theme in both modes. Cronyx adds a few classes:

| Class | Use |
|---|---|
| `btn-soft`, `btn-soft-primary` | Toned buttons for secondary actions |
| `cronyx-icon-btn` | Icon-only button, e.g. in the header or table rows |
| `cronyx-icon-tile` (`-sm`) | Toned square with an icon; combine with `bg-success-subtle text-success-emphasis` |
| `cronyx-avatar` (`-lg`) | Initials of a user: `$this->Theme->initials('Anna Becker')` |
| `cronyx-eyebrow` | Small upper-case label above a heading |

Tooltips (`data-bs-toggle="tooltip"`) and popovers start on their own.

Required form fields get a red asterisk after their label. It follows CakePHP: a field is required when its validation does not allow an empty value (FormHelper then gives its container the class `required`). Change the colour with `--cronyx-required-color`, or hide the mark:

```css
.required > label::after { content: none; }
```

Password fields get an eye inside the field (`cronyx.js`): it shows the password and hides it again, keeps the caret where it was, and turns the field back into a password field before the form is sent. Labels follow the page language (German or English). Leave a field out with `data-cronyx-no-reveal`; fields inside an `input-group` or `form-floating` are left alone. For fields added later: `Cronyx.passwordReveal(container)`.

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

Menus come from `Cronyx.menus` (`frontend`, `admin`): label, url, icon, description, badge, children (any depth), `header` and `divider` entries. Dropdown entries without a URL become section headings; deeper levels are indented. URLs may be routes, paths, anchors, `http(s)`, `mailto` and `tel`; anything else (`javascript:`, `data:`, also hidden by tabs or control characters) gives no link, since menus may come from a database that editors fill.

A top item of the `frontend` menu with `'mega' => true` opens a mega menu: a wide panel whose columns are its children. A child with children of its own becomes a column headed by it; children without children share a column without heading. Links show their icon as a tile (in `tone`), the badge and the description. `'columns' => 2…4` fixes the number of columns (default: as many as found, up to 4), `'megaWidth' => 'full'` spans the whole navbar. A child with `'teaser' => true` is shown as a card beside the columns instead, with `'image'` (a URL or path the page can load), label, badge and description:

```php
['label' => 'Products', 'url' => '/products', 'mega' => true, 'columns' => 3, 'children' => [
    ['label' => 'Software', 'children' => [
        ['label' => 'Editor', 'url' => '/editor', 'icon' => 'pencil', 'description' => 'Write together'],
    ]],
    ['label' => 'Pricing', 'url' => '/pricing'],
    ['label' => 'New: Teams', 'url' => '/teams', 'teaser' => true, 'image' => '/img/teams.jpg', 'description' => 'Work together'],
]],
```

**User menu.** Signed-in users get the same menu in the frontend navbar as in the admin header: their picture or initials, name and role, the links of `admin.user.links` and *Sign out* (a POST to `admin.user.logout`). On small screens it sits in the offcanvas with the name beside the avatar. `'navbar' => ['userMenu' => false]` hides it in the frontend. The user comes from the `cronyxUser` view variable or the request's identity (fields in `admin.user`).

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

### SweetAlert2 on every page

Pages that load `sweetalert2` already get its dialog for CakePHP's `confirm` option. To use it everywhere, switch it on:

```php
'Cronyx' => [
    'sweetalert' => [
        'enabled' => true,
        'flash' => false,                 // true: flash messages too
        'toast' => ['success', 'info'],   // with 'flash': these close on their own; warnings and errors open a dialog
        'replaceAlert' => false,          // true: window.alert() shows Cronyx.alert()
    ],
],
```

Then SweetAlert2 is loaded on every page for `confirm` and `Cronyx.alert()`, `Cronyx.confirm()` and `Cronyx.toast()`. Flash messages stay alerts in the page.

SweetAlert2 takes over CakePHP's `confirm` option (`data-confirm-message`), but not the browser dialogs your own JavaScript opens. `window.confirm()` cannot be replaced: it has to answer at once, a dialog answers later. Ask first in one of these ways instead:

- **In markup**, on any link, button or form, with or without CakePHP's helpers: `data-cronyx-confirm="Delete this post?"`, optionally `data-cronyx-confirm-title="Delete?"` and `data-cronyx-confirm-ok="Delete"` (all three are plain text, never HTML). Danger classes (`btn-danger`, `btn-outline-danger`, `text-danger`, `dropdown-item-danger`) or `data-cronyx-danger` make it a red warning. It works on every page: with SweetAlert2 when loaded, else with the browser's dialog. Put it on the form or on its submit button, not on both.

  ```php
  <?= $this->Form->create($post, ['data-cronyx-confirm' => __('Publish this post now?')]) ?>
  <button type="button" class="btn btn-outline-danger" data-cronyx-confirm="Remove the picture?" data-cronyx-confirm-ok="Remove">…</button>
  ```

- **In JavaScript**: `if (await Cronyx.confirm('Delete this post?', { danger: true, swal: { title: 'Delete?', confirmButtonText: 'Delete' } })) { … }`. `swal` passes options to SweetAlert2; without SweetAlert2 the browser's dialog answers.

`window.alert()` can be replaced: with `'replaceAlert' => true` it shows `Cronyx.alert()` on the pages that load SweetAlert2. Unlike the browser's dialog it does not wait, the code after `alert()` runs on at once; the original stays available as `Cronyx.nativeAlert()`.

With `'flash' => true` the layouts hand the flash messages to SweetAlert2 instead of printing alerts: dialogs first, then the toasts. Messages set with `'escape' => false` keep their HTML. The alerts are still printed and only hidden while scripts run: without JavaScript, or when SweetAlert2 does not load, the usual alerts are shown. In your own layouts print the messages with `$this->Theme->flash()` instead of `$this->Flash->render()`.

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

## Content Security Policy

Cronyx works under a strict policy without `'unsafe-inline'`, for example:

```
default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'
```

- The colour mode is set by a small file in `<head>` (`cronyx-mode.js`), the settings for the scripts are a JSON data block (`<script type="application/json" id="cronyx-config">`).
- The theme colours come as a `<style>` element and as a meta element that `cronyx-mode.js` applies through the CSSOM: without a style nonce the browser drops the element, the colours stay.
- If your app sets nonces as request attributes (`cspScriptNonce`, `cspStyleNonce`, as CakePHP's helpers read them), Cronyx adds them to its script tags and to the `<style>` element.
- CakePHP renders `confirm` and `Form->postLink()` as `onclick` attributes, which the policy blocks. `cronyx.js` takes these clicks over: it asks (SweetAlert2 when loaded, else the browser's dialog), then follows the link, submits the button or posts the postLink's form, with or without a policy.
- CakePHP sets the message of an empty required field (`data-validity-message`) through `oninvalid`/`oninput` attributes, which the policy blocks too. `cronyx.js` sets it instead, so the form's own message shows, not the browser's.
- Progress bars in `stat_card` get their width through the CSSOM (`data-cronyx-progress`).
- `img-src data:` is needed for Bootstrap's built-in icons (form controls, close buttons). The browser still reports the blocked attributes (`onclick`, `style`); they have no effect.

## Bake templates

With [CakePHP Bake](https://github.com/cakephp/bake) installed, Cronyx can generate the pages of a CRUD controller in its own look: `index`, `view`, `add` and `edit`.

```bash
bin/cake bake template Posts --theme Cronyx --prefix Admin
```

Existing files are kept: for each one Bake asks *Do you want to overwrite?* and skips it unless you answer `y` (or `a` for all). Do not add Bake's `--force` option, it overwrites them without asking. The pages are meant for the `admin` layout, so use them below the `Admin` prefix or set the layout in the controller; the prefix does not change the generated code, only where the files go.

- **index:** a card with a sortable table. Foreign keys show the linked record under the name of the association, booleans become badges and the display field links to the record. Timestamps and text columns longer than 100 characters stay out of the list; they are on the record's page. Enums show their label. Icon buttons view, edit and delete; the delete question names the record and uses the themed confirm dialog. Below the table are a counter and, from two pages on, the pagination. With no records you get an empty state.
- **view:** two cards side by side. The fields are on the left; the id, the switches and the dates are on the right. Related records follow as tables in cards, titled with the association name (*Child Categories*, *Tags*): up to five columns with the display field first, yes/no badges, enum labels and shortened text.
- **add** and **edit:** the fields in a card, with *Cancel* and *Save* also at its foot; the switches, and when editing the timestamps, sit in a narrow card next to it. Every control gets its label through `__()`, so the form can be translated as well. *Cancel*, *Delete* and *Save* sit in the toolbar too, and the breadcrumbs of *edit* lead back to the record.

Titles, breadcrumbs and buttons use the `title` and `actions` blocks of the admin layout. Texts go through `__()`, or `__d()` with the plugin name when you bake for a plugin, so they land in your translation files.

The templates are in `templates/bake/` and follow Bake's own structure. To change them for one app, copy a file to the same path in the app's `templates/bake/` folder; that one is used first.

## Changing layouts and elements

Every layout and element of the theme can be copied into the app's `templates/` folder and edited there. CakePHP looks in the theme before the app, so add the `CronyxViewTrait` to `src/View/AppView.php` once; it puts the app's files first:

```php
use Cronyx\View\CronyxViewTrait;

class AppView extends View
{
    use CronyxViewTrait;
    use UIViewTrait;
    // ...
}
```

Then copy what you want to change:

```bash
bin/cake cronyx copy                          # list all files
bin/cake cronyx copy element/frontend/footer  # one file
bin/cake cronyx copy element/components       # a whole folder
bin/cake cronyx copy all                      # all layouts, elements and templates
```

A copy keeps its path, so `element/frontend/footer` becomes `templates/element/frontend/footer.php`, and is used from then on instead of the theme's file. Files you did not copy still come from the theme, so updates of Cronyx reach them. Copies do not change with updates, so after `all` the app keeps its own version of every file; copy only what you want to change if you want the updates. The command never overwrites a file the app has already; it skips it. To go back to the theme's version, delete the copy.

**Files of the app skeleton.** A new CakePHP app ships its own `templates/layout/default.php`, `templates/layout/error.php`, `templates/Error/error400.php` and `templates/Error/error500.php`. With the trait these replace the theme's files of the same name, so the frontend and the error pages lose the Cronyx look. `bin/cake cronyx copy` marks such files in its list with *(the app's file is used)*. Delete them to get the theme's look back; to edit the theme's version instead, delete the file first and then copy it.

Templates of other plugins, such as the flash messages of BootstrapUI, still go to `templates/plugin/<Plugin>/` and win over the theme as well.

## Translations

All texts of the plugin are in English and run through `__d('cronyx', …)`. A German translation is bundled (`resources/locales/de_DE/cronyx.po`); it is used when the app's locale is `de_DE`.

To translate into another language, translate a copy of `resources/locales/cronyx.pot` and save it as `resources/locales/<locale>/cronyx.po` in your app. A file there takes precedence over the plugin's own, so the same way replaces the German texts. The script texts (confirm dialogs, tables, uploads) are translated on the server and passed to the page, so the JavaScript needs no language files of its own; the date picker switches to German together with the app.

## Development

```bash
composer install
composer check      # coding standard, PHPStan and PHPUnit
```

GitHub Actions runs the tests on PHP 8.2 to 8.4, once with the lowest allowed dependencies, and checks the coding standard and PHPStan (level 8).

## License

MIT, see [LICENSE](LICENSE). Bundled third-party assets keep their own licenses.

Bundled third-party code, each under its own license (files in `webroot/vendor/`): Bootstrap and Bootstrap Icons (MIT), Inter (OFL 1.1), DataTables (MIT), Tom Select (Apache 2.0), Flatpickr (MIT), Chart.js (MIT), SweetAlert2 (MIT), Dropzone (MIT), Quill (BSD-3-Clause), highlight.js (BSD-3-Clause).
