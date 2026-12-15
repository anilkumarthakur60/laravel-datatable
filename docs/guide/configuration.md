# Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=datatable-config
```

Then edit `config/datatable.php`:

## All options

```php
<?php

declare(strict_types=1);

return [
    // ── Pagination ────────────────────────────────────────────────────────────

    'per_page_options' => [10, 25, 50, 100],
    'default_per_page' => 10,

    // 'length-aware' (default) | 'cursor' | 'simple'
    'pagination_type' => 'length-aware',

    // ── Date / time formatting ────────────────────────────────────────────────

    'date_format'     => 'd M Y',
    'datetime_format' => 'd M Y H:i',
    'timezone'        => null, // null = app timezone

    // ── Value formatting ──────────────────────────────────────────────────────

    // null = keep each column type's own default (CurrencyColumn ships 'Rs').
    // Set a string to override the symbol for every currency column at once.
    'currency_symbol' => null,

    'boolean_true_label'  => 'Yes',
    'boolean_false_label' => 'No',

    // ── Table appearance ──────────────────────────────────────────────────────

    // null = use the bundled translation, so a published lang file is honoured.
    // Set a string here only to override the message for every table at once.
    'empty_message'        => null,
    'loading_message'      => null,
    'striped'              => false,
    'hover'                => true,
    'bordered'             => true,
    'compact'              => false,
    'sticky_header'        => false,
    'sticky_header_offset' => '0px',

    // Optional max height for the scroll container, e.g. '32rem'. null = unbounded.
    'table_max_height' => null,

    // Which theme signal the table follows:
    //   'host'  (default) inherit the host page: the stylesheet already reacts
    //           to <html class="dark"> (Tailwind), data-bs-theme="dark"
    //           (Bootstrap 5.3) and data-theme="dark" (generic). Light otherwise.
    //   'auto'  follow the operating system via prefers-color-scheme. Only sensible
    //           when the surrounding page follows the OS too; otherwise a dark-mode
    //           visitor gets a dark table inside your light layout.
    //   'dark' / 'light'  force one, whatever the page and OS say.
    'theme' => 'host',

    // How the bundled stylesheet reaches the page:
    //   'inline'    (default) a <style> tag emitted once per page: zero setup
    //   'published' you published the CSS and link it yourself
    //   'none'      you supply all styling
    'styles' => 'inline',

    // Nonce for the inline <style> tag under a nonce-based CSP. A string, or a
    // callable returning one (e.g. fn () => app('csp-nonce')).
    'style_nonce' => null,

    // Extra HTML attributes merged onto the page-size <select>.
    'select_attributes' => [],

    // ── Export ────────────────────────────────────────────────────────────────

    'export_enabled'  => true,
    'export_filename' => 'export',
    'csv_delimiter'   => ',',
    'csv_encoding'    => 'UTF-8',

    // Prefix cells that begin with =, +, -, @, tab or CR with an apostrophe, so a
    // stored value cannot execute as a formula in the spreadsheet that opens it.
    // There is no good reason to turn this off.
    'csv_escape_formulas' => true,

    // Date format used in exports: sortable, and re-importable.
    'csv_date_format' => 'Y-m-d H:i:s',

    // How many records are hydrated at a time while building the file. This
    // bounds model memory; it does not make the download a stream.
    'export_chunk_size' => 500,

    // ── Search ────────────────────────────────────────────────────────────────

    'search_debounce_ms'    => 300,
    'global_search_enabled' => true,

    // Longest accepted search term; longer input is truncated rather than run.
    'max_search_length' => 200,

    // ── Sorting ───────────────────────────────────────────────────────────────

    // How many columns one multi-sort may stack.
    'max_sort_columns' => 3,

    // ── Rows ──────────────────────────────────────────────────────────────────

    // Cap on how many rows may be expanded at once.
    'max_expanded_rows' => 100,

    // Remember each user's hidden columns in the session, per table class.
    'persist_column_visibility' => true,

    // ── Filters ───────────────────────────────────────────────────────────────

    // Cap on how many values a single filter may put in one WHERE IN clause.
    'filter_max_values' => 500,

    // Cap on relationship filter option lists (0 or non-numeric = no cap).
    'filter_options_limit' => 1000,

    // ── Bulk selection ────────────────────────────────────────────────────────

    // Hard ceiling on how many rows one bulk action may touch.
    'max_bulk_rows' => 1000,

    // ── Caching ───────────────────────────────────────────────────────────────

    'cache_enabled' => false,
    'cache_ttl'     => 60,   // seconds
    'cache_store'   => null, // null = default cache store

    // ── Icon set ──────────────────────────────────────────────────────────────

    // How icons are rendered:
    //   'none'         (default) bundled inline SVG: no network request at all
    //   'material'     Material Symbols from a font you host yourself at
    //                  public/vendor/datatable/fonts/material-symbols-subset.woff2
    //   'material-cdn' Material Symbols from Google Fonts
    //
    // 'material-cdn' contacts fonts.googleapis.com and fonts.gstatic.com on every
    // page. That needs those hosts in your CSP, fails visibly on an air-gapped
    // deployment, blocks rendering for three round trips, and has been held to be
    // a GDPR violation in the EU. Opt in deliberately.
    'icon_set' => 'none',

    // Optional per-key overrides for Material Symbols ligature names, e.g.
    // ['trash' => 'delete_forever', 'pencil' => 'edit_note'].
    'material_icons' => [],

    // ── Bulk actions ──────────────────────────────────────────────────────────

    'bulk_action_confirm_type' => 'modal', // 'modal' | 'native'

    // ── Import ────────────────────────────────────────────────────────────────

    'import_enabled'  => false,
    'import_max_size' => 10240, // KB

    // Row cap for a single import, and how many per-row failures to report back.
    'max_import_rows'   => 5000,
    'max_import_errors' => 25,

    // ── Localization ──────────────────────────────────────────────────────────

    'locale' => null, // null = app locale

    // ── Query ─────────────────────────────────────────────────────────────────

    // Hard cap for the synchronous CSV export. Livewire buffers the whole file in
    // memory and base64-encodes it into its JSON response, so peak memory is
    // roughly 3x the file size no matter how the rows are read. Keep this modest
    // and use a queued export for anything larger.
    'max_export_rows' => 5000,

    // ── Livewire URL persistence ──────────────────────────────────────────────

    'url_persist' => true,   // bind state to URL query string
    'url_history' => false,  // push history entries on state change
];
```

## Per-component overrides

Most config values can also be overridden per-component by setting public properties or overriding methods:

```php
use Livewire\Attributes\Locked;

class OrderDataTable extends DataTableComponent
{
    // Override default per-page
    public int $perPage = 25;

    // Override export filename (locked: the browser must not change it)
    #[Locked]
    public string $exportFilename = 'orders';

    // Enable query caching for this component only (locked: see the warning below)
    #[Locked]
    public bool $cacheEnabled = true;

    // Custom per-page options
    public function getPerPageOptions(): array
    {
        return [5, 10, 20];
    }
}
```

::: warning Repeat `#[Locked]` on locked properties
Several properties are `#[Locked]` so the browser cannot write them: `$cacheEnabled`, `$exportFilename`,
`$showAggregates`, `$hiddenColumns` and `$expandedRows`, among others. **A property you redeclare in your class loses the
attribute**, so repeat `#[Locked]` as above. A bare `public bool $cacheEnabled = true;` can be changed from the browser.
:::
