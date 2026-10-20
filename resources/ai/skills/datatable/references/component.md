# `DataTableComponent` (`Anil\DataTable\Livewire`)

`abstract class DataTableComponent extends Livewire\Component implements DataTableContract`
using `HasAggregates, HasBulkSelection, HasColumnSearch, HasColumnVisibility, HasExpandableRows,
HasExporting, HasFiltering, HasInlineEditing, HasInlineFilters, HasPagination, HasQueryCaching,
HasSearch, HasSorting, ResolvesRows, WithPagination`. Opt-in trait: `HasImporting`.

## Methods you implement / override

| Method | Required | Purpose |
|---|---|---|
| `model(): string` | yes | Eloquent class (`class-string<Model>`); `DataTableException::invalidModel` otherwise |
| `columns(): array` | yes | `Column[]` |
| `filters(): array` | no (`[]`) | `Filter[]` |
| `actions(): array` | no | `RowAction|ActionGroup[]`: must be **pure** (rebuilt every request; render and dispatch are different requests) |
| `headerActions(): array` | no | `HeaderAction[]` |
| `bulkActions(): array` | no | `BulkAction[]` |
| `query(): Builder` | strongly recommended | base query = authorization boundary; default `getModel()->newQuery()` |
| `theme(): string` | no | `host|auto|dark|light`, read every render (default from config) |
| `getExpandedContent(Model $row): string` | no | non-empty ⇒ expand column appears |
| `expandedRowRelations(): array` | no | relations batch-loaded for expanded rows |
| `authorizeInlineEdit(Model $row, string $column): void` | when any `editable()` | throw to deny; default no-op |
| `canExport(): bool` / `canImport(): bool` | no | default `true`; combined with `export_enabled` / `import_enabled` config |
| `mapImportRow(array $row, int $line): ?array` | with `HasImporting` | protected; header-keyed row via `importRowByHeader($row)`; return null to skip |
| `importRules(): array`, `validateImportRow()`, `importAttributeAllowList(): array`, `importStopsOnError(): bool`, `importVerifiesRowScope(): bool` | no | import tuning |
| `cacheKeySuffix(): string` | no | extra cache key material |
| `getPerPageOptions(): array`, `defaultPerPage(): int` | no | page sizes (default config) |
| `exportColumns()`, `exportHeadings()`, `exportBaseFilename()`, `maxExportRows()`, `exportCellValue()`, `exportEagerLoads()` | no | export tuning |
| `maxSortColumns()`, `maxSelectableRows()`, `maxExpandedRows()` | no | caps (default config) |
| `columnVisibilityKey(): string` | no | session key for hidden columns (default: class) |
| `castInlineEditValue(Model $model, string $column, string $value): mixed` | no | `''` → null for numeric/date casts by default |
| `reservedActionMethods(): array` | no | method names actions may never target |
| `buildQuery(): Builder` | rarely | full pipeline: `query()` → wrap base wheres → search → column search → inline filters → filters → sorting (+ PK tiebreaker) |

## Public state (all client-writable unless `#[Locked]`)

| Property | URL | Meaning |
|---|---|---|
| `$search` | `?q=` | global search (trimmed, capped at `max_search_length`) |
| `$sortColumn`, `$sortDirection` | `?sort=`, `?dir=` | validated against `sortable()` columns; direction normalised |
| `$multiSort` | - | `[['column' => , 'direction' => ], …]` validated, capped at `max_sort_columns` |
| `$perPage` | `?per_page=` | clamped to `per_page_options` (+ configured default) |
| `$activeFilters` | `?filters[key]=` | undeclared keys pruned; seeded from `default()` on mount |
| `$columnSearch` | - | per-column terms, keys must be `columnSearchable()` |
| `$columnFilters` | - | inline filter values keyed by **filter column** |
| `$selectedRows`, `$selectAll` | - | wire:model; re-resolved through `query()` before any bulk action |
| `$showFilters` | - | filter panel open |
| `$editingValue`, `$importSkipHeader`, `$importFile` | - | wire:model bound inputs |
| `#[Locked]` `$hiddenColumns`, `$expandedRows`, `$showAggregates`, `$cacheEnabled`, `$exportFilename`, `$perPageSeeded`, `$editingRowId`, `$editingColumn`, `$pendingAction*`, `$confirmModal*`, `$showConfirmModal`, `$showImportModal`, `$imported*`, `$importError*` | - | server-set; writing them from the client is rejected by Livewire |

`WithPagination` adds `$paginators` and `?page=`.

## Livewire actions the views call (public, therefore callable by anyone)

`sortBy(string)`, `addMultiSort(string)`, `clearSort()`, `toggleFilters()`, `resetFilters()`
(back to declared defaults, not empty), `clearColumnSearch(string)`, `clearAllColumnSearch()`,
`clearColumnFilter(string)`, `toggleColumn(string)`, `resetColumnVisibility()`,
`toggleRowExpansion(id)`, `expandAllRows()` (capped), `collapseAllRows()`, `startEditing(id,
column, value)`, `saveInlineEdit()`, `cancelInlineEdit()`, `handleRowAction(name, id)`,
`handleHeaderAction(name)`, `executeBulkAction(name, confirmed = false)`, `confirmAction()`,
`cancelAction()`, `stagePendingBulkAction(name)`, `clearPendingAction()`, `deselectAll()`,
`exportCsv()`, `openImportModal()`, `closeImportModal()`, `processImport()`, `updated*` hooks,
`gotoPage/nextPage/previousPage/resetPage`.

## Computed / helpers

`rows()` (`#[Computed]`, `LengthAwarePaginator`), `aggregates()` (`#[Computed]`), `getModel()`,
`getVisibleColumns()`, `getToggleableColumns()`, `isColumnHidden()`, `getRowClass($row)`,
`hasColumnSearchableColumns()`, `hasInlineFilterColumns()`, `hasAnyAggregate()`,
`hasExpandableContent()`, `isRowExpanded()`, `isEditing()`, `getSelectedCount()`,
`hasSelectedRows()`, `getActiveFilterCount()`, `getSortIcon()`, `getMultiSortIndex()`,
`exportEnabled()`, `importEnabled()`, `invalidateCache()`, `setCacheTtl()`, `setCacheStore()`.

Protected scoping seam (`ResolvesRows`): `resolveRowInScope($id): ?Model`,
`resolveSelectedIdsInScope(): array`, `resolveIdsInScope(array): array`.

## Action dispatch lifecycle

1. View renders only actions where `isActionable($row)` (visible ∧ ¬disabled ∧ authorized).
2. Click → `handleRowAction(name, id)` / `handleHeaderAction(name)` / `executeBulkAction(name)`.
3. Action re-resolved **by name** from `actions()` (duplicate names throw), row re-read via
   `query()`, `isActionable()` re-evaluated → `AuthorizationException` (403) if false.
4. `confirm()` set → dialog opens with the action staged (`#[Locked]`); `confirmAction()`
   re-resolves and re-authorizes before running. Bulk: `executeBulkAction(name, confirmed: true)`.
5. Handler = `->action('method')`: must be a public method on the component, not reserved.
   Row handlers get the PK, or the Model when the first parameter is type-hinted with one.
   Bulk handlers get `array $ids` (scoped, capped); `BulkAction::actionUsing(Closure)` receives the same.
   `->url()`/`->route()` actions navigate instead.

## Rendering

`render()` → `datatable::datatable` view. Sections (publish with `--tag=datatable-views`):
`partials/toolbar*`, `filters-panel`, `head-row/head-cell`, `column-filter`, `body-row/body-cell`,
`expanded-row`, `footer-row` (aggregates), `footer` (pagination), `bulk-bar`, `empty-state`,
`status-region` (aria-live), `modals/*`, `columns/{type}.blade.php`, `filters/{type}.blade.php`.
`@dataTableStyles` directive inlines the stylesheet once per page.
