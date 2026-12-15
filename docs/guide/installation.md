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

## 3. Include Bootstrap in your layout

The package renders Bootstrap 5 HTML. Make sure your layout includes Bootstrap CSS, Bootstrap JS (with Popper), and Bootstrap Icons:

```html
<!-- In your <head> -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1/font/bootstrap-icons.min.css">

<!-- Before </body> -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
```

::: info CDN vs. package manager
Installing with pnpm (`pnpm add bootstrap bootstrap-icons`) and importing via Vite is equally fine. The package itself doesn't bundle any CSS or JS: it relies on whatever Bootstrap is already in your project.
:::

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
