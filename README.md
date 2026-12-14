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

## License

MIT, see [LICENSE](LICENSE). Bundled third-party assets keep their own licenses.
