# Cronyx

Dark, elegant Bootstrap 5 theme for CakePHP 5, with a frontend layout and an admin layout.

> Status: in development. Not ready for production use yet.

## Requirements

- PHP 8.1+
- CakePHP 5.1+
- [friendsofcake/bootstrap-ui](https://github.com/FriendsOfCake/bootstrap-ui) 5.x (installed automatically)

## Installation

```bash
composer require vendor-name/cakephp-cronyx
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

## License

MIT, see [LICENSE](LICENSE). Bundled third-party assets keep their own licenses.
