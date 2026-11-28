# Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=datatable-config
```

Then edit `config/datatable.php`:

## All options

```php
<?php

return [

    // ── Pagination ────────────────────────────────────────────────────────────

    // Options shown in the per-page selector
    'per_page_options'  => [10, 25, 50, 100],

    // Default rows per page (must be one of the above values)
    'default_per_page'  => 10,

    // Pagination type: 'length-aware' | 'simple' | 'cursor'
    'pagination_type'   => 'length-aware',

    // ── Date / time formatting ────────────────────────────────────────────────

    // Default format for DateColumn (PHP date format string)
    'date_format'       => 'd M Y',
    'datetime_format'   => 'd M Y H:i',

    // Override timezone for date display (null = use app timezone)
    'timezone'          => null,

    // ── Table appearance ──────────────────────────────────────────────────────

    'empty_message'         => 'No records found.',
    'loading_message'       => 'Loading...',

    'striped'               => false,   // table-striped
    'hover'                 => true,    // table-hover
    'bordered'              => true,    // table-bordered
    'compact'               => false,   // table-sm

    // Stick the <thead> when scrolling
    'sticky_header'         => false,
    'sticky_header_offset'  => '0px',  // e.g. '64px' to clear a fixed navbar

    // ── Export ────────────────────────────────────────────────────────────────

    'export_filename'   => 'export',
    'csv_delimiter'     => ',',
    'csv_encoding'      => 'UTF-8',

    // Rows per chunk when streaming large CSV exports
    'export_chunk_size' => 500,

    // Safety cap on the total number of rows exported
    'max_export_rows'   => 100000,

    // ── Search ────────────────────────────────────────────────────────────────

    // Debounce in milliseconds for the global search input
    'search_debounce_ms'    => 300,

    // Set to false to hide the global search input entirely
    'global_search_enabled' => true,

    // ── Caching ───────────────────────────────────────────────────────────────

    // Default off. Enable per-component with $cacheEnabled = true
    'cache_enabled'     => false,
    'cache_ttl'         => 60,   // seconds
    'cache_store'       => null, // null = use the default cache store

    // ── Icon set ──────────────────────────────────────────────────────────────

    // 'bootstrap' (bi-*) | 'none'
    'icon_set'          => 'bootstrap',

    // ── Bulk actions ──────────────────────────────────────────────────────────

    // Confirmation type: 'modal' (Alpine.js modal) | 'native' (browser confirm())
    'bulk_action_confirm_type' => 'modal',

    // ── Import ────────────────────────────────────────────────────────────────

    'import_enabled'    => false,
    'import_max_size'   => 10240, // KB (10 MB)

    // ── Localization ──────────────────────────────────────────────────────────

    'locale'            => null, // null = use app locale

    // ── URL state persistence ─────────────────────────────────────────────────

    // Bind search/sort/filter state to URL query string
    'url_persist'       => true,
    'url_history'       => false,

];
```

## Per-component overrides

Most config values can also be overridden per-component by setting public properties or overriding methods:

```php
class OrderDataTable extends DataTableComponent
{
    // Override default per-page
    public int $perPage = 25;

    // Override export filename
    public string $exportFilename = 'orders';

    // Enable query caching for this component only
    public bool $cacheEnabled = true;

    // Custom per-page options
    public function getPerPageOptions(): array
    {
        return [5, 10, 20];
    }
}
```
