# Installation

## 1. Require the package

```bash
composer require anil/datatable
```

The package auto-discovers its service provider via Laravel's package discovery.  
No manual registration is needed.

## 2. Publish assets

### Config (recommended)

```bash
php artisan vendor:publish --tag=datatable-config
```

Creates `config/datatable.php` which you can customise.

### Views (optional, only if you need to override templates)

```bash
php artisan vendor:publish --tag=datatable-views
```

Copies all Blade views to `resources/views/vendor/datatable/`.

### Language files (optional, for translations/overrides)

```bash
php artisan vendor:publish --tag=datatable-lang
```

Copies `lang/en/datatable.php` to `lang/vendor/datatable/en/datatable.php`.

### Publish everything at once

```bash
php artisan vendor:publish --tag=datatable
```

## 3. Styling

Nothing to include. The component injects its own stylesheet once per page, and the markup uses
namespaced `dt-*` classes, so it works with Tailwind, Bootstrap or hand-written CSS. The package
needs Livewire and Alpine.js (bundled with Livewire 4) and no CSS framework.

Icons are bundled inline SVG by default (`icon_set` = `'none'`), so a fresh install makes no
third-party request. See [Configuration](/guide/configuration) for the `material` and
`material-cdn` alternatives, and the README for dark mode and CSP nonces.

## 4. Verify

Run the Artisan generator to create your first table:

```bash
php artisan make:datatable User --model=User
```

Then embed it in a Blade view:

```blade
<livewire:data-tables.user-data-table />
```

→ [Quick Start](/guide/quick-start) for the full walkthrough.
