# `config/datatable.php`: every key

Publish: `php artisan vendor:publish --tag=datatable-config`.

| Key | Default | Effect |
|---|---|---|
| `per_page_options` | `[10, 25, 50, 100]` | offered page sizes; URL values outside are clamped |
| `default_per_page` | `10` | |
| `pagination_type` | `length-aware` | `length-aware \| cursor \| simple` |
| `date_format` / `datetime_format` | `d M Y` / `d M Y H:i` | DateColumn defaults |
| `timezone` | `null` | display timezone (null = app) |
| `currency_symbol` | `null` | overrides CurrencyColumn symbol globally (`Rs` default) |
| `boolean_true_label` / `boolean_false_label` | `Yes` / `No` | BooleanColumn |
| `empty_message` / `loading_message` | `null` | null = translation; string overrides |
| `striped`, `hover`, `bordered`, `compact` | `false`, `true`, `true`, `false` | table modifiers |
| `sticky_header`, `sticky_header_offset` | `false`, `'0px'` | |
| `table_max_height` | `null` | scroll container max height |
| `theme` | `host` | `host \| auto \| dark \| light` (see commands.md) |
| `styles` | `inline` | `inline \| published \| none` |
| `style_nonce` | `null` | string or callable for CSP nonce on the inline `<style>` |
| `select_attributes` | `[]` | extra attributes on the page-size select |
| `export_enabled` | `true` | |
| `export_filename` | `export` | |
| `csv_delimiter`, `csv_encoding` | `,`, `UTF-8` | |
| `csv_escape_formulas` | `true` | keep on |
| `csv_date_format` | `Y-m-d H:i:s` | |
| `export_chunk_size` | `500` | rows hydrated per chunk |
| `max_export_rows` | `5000` | hard cap (memory) |
| `search_debounce_ms` | `300` | |
| `global_search_enabled` | `true` | |
| `max_search_length` | `200` | |
| `max_sort_columns` | `3` | |
| `max_expanded_rows` | `100` | |
| `persist_column_visibility` | `true` | session |
| `filter_max_values` | `500` | WHERE IN cap |
| `filter_options_limit` | `1000` | relationship option lists (0 = none) |
| `max_bulk_rows` | `1000` | |
| `cache_enabled`, `cache_ttl`, `cache_store` | `false`, `60`, `null` | |
| `icon_set` | `none` | `none` (bundled SVG) \| `material` (self-hosted woff2 at `public/vendor/datatable/fonts/material-symbols-subset.woff2`) \| `material-cdn` (Google Fonts; CSP + GDPR caveats) |
| `material_icons` | `[]` | per-key ligature overrides |
| `bulk_action_confirm_type` | `modal` | `modal \| native` |
| `import_enabled` | `false` | |
| `import_max_size` | `10240` | KB |
| `max_import_rows`, `max_import_errors` | `5000`, `25` | |
| `locale` | `null` | null = app locale |
| `url_persist`, `url_history` | `true`, `false` | |

## Per-table overrides
Methods: `getPerPageOptions()`, `defaultPerPage()`, `maxSortColumns()`, `maxSelectableRows()`,
`maxExpandedRows()`, `maxExportRows()`, `exportBaseFilename()`, `theme()`, `columnVisibilityKey()`,
`cacheKeySuffix()`, `setCacheTtl()`, `setCacheStore()`. Properties: `$exportFilename` (locked, set
in class), `$showAggregates` (locked, set in class). `$cacheEnabled` is seeded from config and locked.
