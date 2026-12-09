# Changelog

All notable changes to `anil/datatable` are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.0.0]: 2025-01-01

### Added

**Column types**
- `ColorColumn`: color swatch with optional hex label
- `ProgressColumn`: Bootstrap progress bar with auto traffic-light coloring
- `TagsColumn`: badge chips parsed from a delimited string or array
- `AvatarColumn`: photo with initials-circle fallback
- `IconColumn`: Bootstrap icon with value-to-icon and value-to-color mappings

**Filter types**
- `TrashedFilter`: show/include/only soft-deleted records
- `NullFilter`: filter by null / not null
- `ScopeFilter`: delegate to a named Eloquent scope

**Features**
- Multi-column sorting via Shift+click; numbered badge indicators show sort priority
- Column-level search inputs in a dedicated `<thead>` row (`HasColumnSearch`)
- Aggregates / totals `<tfoot>` row: `->sum()`, `->avg()`, `->count()`, `->min()`, `->max()` (`HasAggregates`)
- Inline cell editing with fillable guard and per-column validation hook (`HasInlineEditing`)
- Expandable rows: collapsible detail panel below each row (`HasExpandableRows`)
- CSV streaming export with chunk-based memory management (`HasExporting`)
- CSV import via file-upload modal with transactional row processing (`HasImporting`)
- Optional query result caching with automatic cache-key derivation (`HasQueryCaching`)
- `ActionGroup`: groups `RowAction` items inside a Bootstrap dropdown
- `MakeDataTableCommand`: `php artisan make:datatable {Name} {--model=}`

**Developer experience**
- `DataTableException` with static factory methods (`invalidModel`, `columnNotFillable`, `missingModelClass`, `exportDriverNotInstalled`, `importMapNotImplemented`)
- `DataTableContract` interface enforcing `query()`, `columns()`, `filters()`, `actions()`, `headerActions()`, `bulkActions()`
- PHPDoc `@return array<int, Column>` and similar shape hints on all collection methods
- Full localization: `lang/en/datatable.php` with 30+ keys; publishable via `--tag=datatable-lang`
- `config/datatable.php` expanded from 7 to 25+ options

**Column fluent API additions**
- `->alignLeft()` / `->alignCenter()` / `->alignRight()`
- `->sticky()`: fixes column to left/right edge on scroll
- `->description()`: subtitle below the cell value
- `->headerClass()`: extra CSS on `<th>`
- `->columnSearchable()`: enables per-column search input
- `->editable()`: enables inline editing
- `->excludeFromExport()`: skips column in CSV export
- `->exportUsing(fn)`: custom rendering for export

**View improvements**
- Alpine.js Bootstrap confirm modal replaces insecure `window.confirm()`
- `rel="noopener noreferrer"` on all `target="_blank"` links
- ARIA labels and roles throughout the table
- `wire:loading` overlay with blur backdrop
- Improved empty state with contextual "clear all filters" button
- Inline CSS for `.dt-editable`, `.dt-expanded-row`, `[x-cloak]`

### Changed

- `resetPage()` moved exclusively to `DataTableComponent`; removed from `HasFiltering` and `HasPagination` to prevent Livewire `setPage()` bypass
- `buildQuery()` now also calls `applyColumnSearch()`
- `rows()` respects `$cacheEnabled` flag
- `findRowAction()` recurses into `ActionGroup` children
- `exportCsv()` uses chunk streaming and `castValueForCsv()` helper
- Minimum PHP version: **8.2**
- Minimum Laravel version: **13.0**
- Minimum Livewire version: **4.0**

### Fixed

- Missing Blade views for `CurrencyColumn`, `NumberColumn`, `LinkColumn` (caused fatal runtime errors in v1)
- XSS in row-action and bulk-action confirm dialogs via `addslashes()`: replaced with Alpine modal
- `HasFiltering` and `HasPagination` defining `resetPage()` setting `$this->page` directly instead of using `$this->setPage()`

### Removed

- `window.confirm()` confirm dialogs

---

## [1.x]: Legacy

The 1.x releases were internal/unreleased iterations. See git history for details.

---

## Upgrade guide

See [Upgrade Guide](/guide/upgrade) for step-by-step migration instructions from 1.x to 2.x.
