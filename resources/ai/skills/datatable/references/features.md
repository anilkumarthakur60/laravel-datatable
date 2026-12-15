# Features

## Global search (`HasSearch`)
`?q=` → `$search`; `LIKE %term%` across every `searchable()` column (relation columns via
`whereHas`), OR-grouped, ANDed with everything else. Term trimmed, capped at `max_search_length`
(200); `search_debounce_ms` (300); `global_search_enabled` hides the box.

## Per-column search (`HasColumnSearch`)
`columnSearchable()` columns get an input row in `<thead>`; `$columnSearch[col] = term`; each is an
independent `LIKE` (AND). Undeclared keys pruned. `clearColumnSearch()`, `clearAllColumnSearch()`, `hasColumnSearch()`.

## Inline filters (`HasInlineFilters`)
Column-level header controls (`inlineSelectFilter`…); state `$columnFilters[filterColumn]`; types
`select|multiselect|radio|text|number|checkbox`; applied over **declared** columns even when hidden.
`clearColumnFilter()`, `hasInlineFilterColumns()`.

## Sorting (`HasSorting`)
Click header → `sortBy(column)` (toggle asc/desc); Shift+click → `addMultiSort(column)` cycling
asc → desc → removed, up to `max_sort_columns` (3); `clearSort()`. Only `sortable()` columns;
`sortable('other')` sorts by another column; `sortable(Closure)` custom; relation columns via
correlated subquery. The primary key is always appended as a tiebreaker so pagination is stable.
URL: `?sort=`, `?dir=`. Icons `sort|sort-up|sort-down`, numbered badge for multi-sort.

## Pagination (`HasPagination` + `WithPagination`)
`per_page_options` (`[10,25,50,100]`), `default_per_page` (10); pagination is
length-aware only (no cursor/simple mode); `?per_page=`, `?page=`; changing per-page resets to page 1; the
configured default is seeded once (`$perPageSeeded`) so a user's choice survives hydration.
Override `getPerPageOptions()` / `defaultPerPage()` per table.

## Column visibility (`HasColumnVisibility`)
`toggleable()` columns appear in the "Columns" menu; `hidden()` removes the column entirely (not toggleable; to start hidden but toggleable, seed `$hiddenColumns` in `mount()`); the last visible
column cannot be hidden; hiding never changes matched rows but does drop that column's aggregate
and cells. Persisted per user + class in the session when `persist_column_visibility`;
`columnVisibilityKey()` to separate two instances. `toggleColumn()`, `resetColumnVisibility()`,
`isColumnHidden()`, `getVisibleColumns()`, `getToggleableColumns()`.

## Aggregates (`HasAggregates`)
`sum/avg/count/min/max` per column (`summarize*` aliases), `aggregateFormat('%.2f')`; computed in
**one** query over the filtered set (grouped base queries combined exactly, AVG as SUM/COUNT),
relation columns via subquery; unresolvable → null → placeholder. `$showAggregates` (locked;
override in class), `aggregates()` computed, `formatAggregateValue()`.

## Inline editing (`HasInlineEditing`)
`editable()` → click cell → input → Enter saves (`saveInlineEdit()`), Esc cancels. Save path:
column must still be declared editable → row via `query()` → `authorizeInlineEdit($row, $column)`
→ must be `$fillable` (else `DataTableException::columnNotFillable`) → `castInlineEditValue()`
(`''` → null for numeric/date casts) → `update()` → `invalidateCache()`. Validation: there is no validation hook and the cell shows no
validation errors; enforce rules in a model observer/mutator or DB constraints. Throwing from
`authorizeInlineEdit()` blocks a write but is a workaround (that hook is for authorization).

## Expandable rows (`HasExpandableRows`)
Override `getExpandedContent(Model $row): string` (HTML/rendered view; non-empty enables the
expand column). `expandedRowRelations()` batch-loads relations for all expanded rows on the page
(avoid N+1). `toggleRowExpansion(id)`, `expandAllRows()` (capped `max_expanded_rows` = 100),
`collapseAllRows()`, `isRowExpanded(id)`. `$expandedRows` is locked.

## Export (`HasExporting`)
`exportCsv()` (call from a `HeaderAction`): respects search/filters/sort/visible columns
(`exportColumns()` to change), `exportable(false)` excludes, `formatUsing` applies, dates via
`csv_date_format`, formulas neutralised, chunked reads (`export_chunk_size`), capped at
`max_export_rows` (5000: Livewire buffers the whole file, ~2.5–3× memory). Gates:
`export_enabled` + `canExport()`. Filename `$exportFilename`/`export_filename` (+ date).
Different format: bind `Contracts\Exporter` (`extension()`, `contentType()`, `export(iterable $rows,
array $headings, string $filename): Response`). Large exports: queue a job using
`CsvExporter::writeTo($handle, $rows, $headings)`.

## Import (`HasImporting`, opt-in trait)
Requires `import_enabled = true` and `canImport()`. Modal with file input (`importValidationRules()`:
csv/txt, `import_max_size` KB), `importSkipHeader`. `processImport()` streams the file through the
bound `Contracts\Importer` (CSV: BOM, blank lines, duplicate/missing headers handled, `max_import_rows`,
`max_import_errors`, `importStopsOnError()` default false), calling per row:
`mapImportRow(array $row, int $line): ?array` (protected; `importRowByHeader($row)` gives
`[header => value]`; null skips) → `validateImportRow()` / `importRules()` → allow-list
(`importAttributeAllowList()` or `$fillable` minus PK) → `saveImportRow()` in its own transaction
(PK present ⇒ update only if in `query()` scope; else create and verify in scope). Result:
`$importedCount`, `$importSkippedCount`, `$importErrors[{line, message}]`, `$importError`.
Other formats: bind `Contracts\Importer` (`import($stream, Closure $persist, ImportOptions): ImportResult`).

## Query caching (`HasQueryCaching`)
`cache_enabled`, `cache_ttl` (60 s), `cache_store`; `setCacheTtl()`, `setCacheStore()`. Key covers
class, page, per-page, sort, multi-sort, search, filters, column search, inline filters, hidden
columns, auth user, `query()` SQL + bindings, `cacheKeySuffix()`, and a version counter that
`invalidateCache()` bumps (so every page/filter combination is dropped at once). Package writes
(inline edit) invalidate automatically; **your handlers must call `invalidateCache()`**.

## URL state
State is always bound to the URL (`q sort dir per_page filters page`); there is no config switch for it, and
changes replace the history entry instead of pushing one.
A filtered table is a shareable URL; hostile values are dropped.
