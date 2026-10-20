---
name: datatable
description: Complete guide to anil/datatable: server-side Livewire data tables for Laravel 12/13 (Livewire 4). Covers DataTableComponent and every overridable hook, all 17 column types and every column method, all 11 filters, row/header/bulk actions and groups, the security model (query() boundary, dispatch-time authorization, locked state, allow-listed sort/search/edit), search/sort/pagination/URL state, column visibility, aggregates, inline filters and inline editing, expandable rows, CSV export/import, query caching, config keys, make:datatable, theming/dark mode/icons/CSP, and Livewire::test recipes. Use whenever a task touches a class extending DataTableComponent, a `datatable.*` config key, a `<livewire:data-tables.*>` tag, or asks for a table/grid/listing with sorting, filtering, bulk actions, export or inline editing.
---

# datatable

Server-side data tables defined in PHP: a Livewire component declares the **model**, **columns**,
**filters** and **actions**; the package renders the table (framework-independent `dt-*` markup,
inline stylesheet, bundled SVG icons), handles search/sort/filter/pagination/visibility/export
state in the URL, and enforces a strict security boundary around every write.

Everything here is derived from the package source. Live facts about *this* application's
tables come from the `datatable` MCP server (`list_tables`, `describe_table`, `audit_table`,
`api_reference`): prefer them over guessing.

## Reference map

| Area | File | Covers |
|---|---|---|
| Component | `references/component.md` | required + overridable methods, public state & URL params, Livewire actions the view calls, request lifecycle, `resolveRowInScope`, handlers |
| Columns | `references/columns.md` | shared column API (all traits) + every method of all 17 column types, value rendering rules |
| Filters | `references/filters.md` | shared filter API + every filter type, option validation, defaults, `queryUsing` |
| Actions | `references/actions.md` | Action base API, RowAction/HeaderAction/BulkAction/ActionGroup, dispatch + authorization flow, confirm dialog, handler signatures |
| Security | `references/security.md` | the threat model and every defence, what you must still do |
| Features | `references/features.md` | search, sorting/multi-sort, pagination, visibility, aggregates, inline filters, inline editing, expandable rows, export, import, caching |
| Config | `references/config.md` | every `config/datatable.php` key, per-table overrides |
| Commands & styling | `references/commands.md` | `make:datatable`, `datatable:mcp`, `datatable:install-ai`, publish tags, theme/dark mode/icons/CSP/translations |
| Testing | `references/testing.md` | `Livewire::test` recipes for every feature |

## Golden rules

1. **Declare, don't render.** A table is `model()` + `columns()` (+ `filters()`, `actions()`,
   `headerActions()`, `bulkActions()`). Customise via the fluent column/filter/action API and the
   protected hooks (`query()`, `authorizeInlineEdit()`, `canExport()`, `canImport()`,
   `mapImportRow()`, `getExpandedContent()`, `expandedRowRelations()`, `cacheKeySuffix()`,
   `theme()`…). Publish views only for markup changes.
2. **`query()` is the authorization boundary.** Tenancy/ownership scopes go there; every row
   action, bulk action, inline edit, expansion and import target is re-read through it. An
   ungrouped `orWhere()` in `query()` is auto-wrapped so filters cannot bypass it.
3. **Every public method is an endpoint.** `->visible()` only hides a button. Use
   `->can('ability')` (row passed to the policy; `passRow: false` for header/bulk) or
   `->authorize(fn ($row) => …)`; both run at render *and* dispatch, and a denied action is not
   rendered and returns 403 when called. Authorize inside handlers too.
4. **Handlers receive the primary key unless they type-hint a Model.** `deleteRow(int $id)` must
   call `$this->resolveRowInScope($id)` (null = out of scope/stale → do nothing) and
   `Gate::authorize()`; `deleteRow(User $row)` receives the already-scoped record. Bulk handlers
   receive `array $ids` already filtered through `query()` and capped by `max_bulk_rows`.
5. **Only declared capabilities work from the browser.** `?sort=` must name a `sortable()`
   column, per-column search a `columnSearchable()` one, inline edits an `editable()` one, filter
   keys a declared filter, filter values an entry of `options()` (else the filter matches
   **nothing**), `?per_page=` a value in `per_page_options`. Undeclared input is dropped.
6. **`editable()` needs `authorizeInlineEdit()`.** Default is a no-op; the save path re-scopes
   the row, re-checks the column, respects `$fillable`, casts `''` → `null` for numeric/date casts.
7. **Relation columns** (`author.name`) search via `whereHas`, sort via correlated subquery,
   aggregate via subquery; eager-load them in `query()` (`->with('author')`) to avoid N+1.
   `virtual()` marks accessor columns that can never be sorted/searched.
8. **Writes must call `$this->invalidateCache()`**; hidden columns, search, sort, filters, page,
   user and `query()` SQL are all part of the cache key.
9. Styling: `dt-*` classes and CSS custom properties; theme follows the host page
   (`class="dark"`, `data-bs-theme`, `data-theme`) unless `theme` config / `theme()` says otherwise.
   No CDN by default (`icon_set = none`).
10. Run `vendor/bin/pint --dirty`; PHPStan level 6 is the package bar.

## Workflow: new table

```bash
php artisan make:datatable UsersTable --model=User     # → app/Livewire/DataTables/UsersTable.php, <livewire:data-tables.users-table />
```
1. `query()`: scope + `with()`.
2. Columns: pick types; flag `sortable()/searchable()/columnSearchable()/toggleable()/editable()` deliberately.
3. Filters: options as allow-lists; `RelationshipFilter::optionsQueryUsing()` scoped.
4. Actions: `->can()`/`->authorize()` on everything with `->action()`; `->confirm()` on
   destructive ones; handlers authorize and scope.
5. Hooks: `authorizeInlineEdit()`, `canExport()`, `getExpandedContent()` + `expandedRowRelations()`.
6. `audit_table` (MCP) until clean; Pest tests (`references/testing.md`).

## Cheat-sheet

```php
class UsersTable extends DataTableComponent
{
    public function model(): string { return User::class; }

    public function query(): Builder
    {
        return User::query()->where('team_id', auth()->user()->current_team_id)->with('roles');
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->sortable()->searchable()->columnSearchable()->editable(),
            TextColumn::make('email')->searchable()->copyable(),
            TextColumn::make('roles.name')->label('Role')->sortable(),
            BadgeColumn::make('status')->colors(['active' => 'success', 'banned' => 'danger'])->inlineSelectFilter(['active' => 'Active', 'banned' => 'Banned']),
            CountColumn::make('orders')->relation('orders')->summarizeSum(),
            DateColumn::make('created_at')->label('Joined')->sortable()->diffForHumans(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('status')->options(['active' => 'Active', 'banned' => 'Banned'])->default('active'),
            DateRangeFilter::make('created_at')->label('Joined'),
            RelationshipFilter::make('team')->relationship('team')->modelClass(Team::class)->labelColumn('name')
                ->optionsQueryUsing(fn ($q) => $q->where('org_id', auth()->user()->org_id)),
            TrashedFilter::make('trashed'),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('show')->icon('eye')->route('users.show', 'user'),
            RowAction::make('delete')->icon('trash')->class('dt-btn dt-btn--sm dt-btn--danger')->can('delete')->confirm('Delete this user?')->action('deleteRow'),
            ActionGroup::make('more')->actions([RowAction::make('impersonate')->can('impersonate')->action('impersonate')]),
        ];
    }

    public function headerActions(): array
    {
        return [
            HeaderAction::make('create')->icon('plus')->url(route('users.create')),
            HeaderAction::make('export')->icon('download')->action('exportCsv')->can('export', passRow: false),
        ];
    }

    public function bulkActions(): array
    {
        return [BulkAction::make('bulk_delete')->label('Delete selected')->can('deleteAny', passRow: false)->confirm('Delete all selected?')->action('bulkDelete')];
    }

    public function deleteRow(User $row): void { Gate::authorize('delete', $row); $row->delete(); $this->invalidateCache(); }
    public function bulkDelete(array $ids): void { User::whereKey($ids)->delete(); $this->invalidateCache(); }

    protected function authorizeInlineEdit(Model $row, string $column): void { Gate::authorize('update', $row); }
    public function canExport(): bool { return auth()->user()->can('export', User::class); }
}
```

## Debugging checklist

| Symptom | Check |
|---|---|
| Rows missing / too many | `query()` scope; a filter with a `default()`; a filter value outside `options()` matches nothing; `TrashedFilter`; `orWhere` in `query()` is grouped automatically |
| Sort header does nothing | column not `sortable()`, or `virtual()`; relation sort needs a resolvable relation; `?sort=` on undeclared column is dropped |
| Search finds nothing | column not `searchable()` (global) / `columnSearchable()` (per column); term > `max_search_length` truncated; relation column needs the relation on the model |
| Filter ignored | key not declared in `filters()`; value not in `options()` (fail closed): `allowArbitraryValues()` if intended; `queryUsing()` closure returns nothing *and* mutates? (both styles supported) |
| Action button not rendered | `can()`/`authorize()`/`visible()` false, or `disabled()` true → not rendered at all; header/bulk `can()` without `passRow: false` fails closed |
| Action click → 403 | dispatch-time `can()`/`authorize()` denied, or handler not public/reserved, or row outside `query()` (returns silently) |
| Handler not called | `->action('name')` must be a **public** method on the component; duplicate action names throw |
| Confirm dialog never runs the action | pending action re-resolved on confirm; make `actions()` pure (no transient state) |
| Inline edit refused | column not `editable()`, not `$fillable`, `authorizeInlineEdit()` threw, or row out of scope |
| Edit saved but table stale | caching on: `invalidateCache()` (inline edits do it automatically) |
| Export button missing | `export_enabled` false or `canExport()` false; export capped by `max_export_rows` (5000) |
| Import button missing | `import_enabled` false (default), no `HasImporting`, or `canImport()` false; `mapImportRow()` must be implemented (protected) |
| Aggregate footer shows `-` | relation column unresolvable / unknown function; `showAggregates` false |
| Expand toggle missing | `getExpandedContent()` not overridden (returning `''` hides it) |
| Table dark in light page | `theme` is `auto`/`dark`; use `host` (default) |
| Bootstrap `btn btn-primary` classes ignored | package uses `dt-btn dt-btn--sm dt-btn--primary|secondary|outline|danger` |
| UUID rows: actions inert | fixed in 1.x: keys are JSON-encoded via `Column::jsKey()`; upgrade |
| Two same-class tables share hidden columns | override `columnVisibilityKey()` |
