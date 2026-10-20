# Security model

Livewire's request surface belongs to the client: **every public property can be written and
every public method can be called** by anyone who can load the page. The package defends the
boundary; the table class is part of it.

## What the package enforces

| Threat | Defence |
|---|---|
| Action reaches a row outside the table (`findOrFail($id)`) | row/bulk/edit/expand targets re-read through `query()` (`resolveRowInScope`, `resolveIdsInScope`); out-of-scope ⇒ silently nothing |
| Hidden action still callable by name | `isActionable()` evaluated at render **and** dispatch; `AuthorizationException` (403), no write |
| Bulk selection forged (`$wire.set('selectedRows', …100k ids)`) | re-resolved through `query()`, normalised, capped at `max_bulk_rows` |
| Sorting / per-column search as oracles (`?sort=password`, `columnSearch[password]`) | only `sortable()` / `columnSearchable()` declared columns; relations resolved only through real `Relation` instances, never `method_exists()` |
| Inline edit writes any attribute of any row | column re-checked against declared `editable()` set on save, row re-scoped, `$fillable` respected, `authorizeInlineEdit()` hook, `editingRowId/Column` locked |
| Filter value forged | undeclared keys pruned; option-bearing filters fail closed (`0 = 1`) on unknown values; arrays where scalars expected dropped |
| `?per_page=-1|0|1000000` | clamped to `per_page_options` (+ default) |
| `?dir=bogus`, malformed `multiSort` | normalised / dropped |
| Client-writable server state | `#[Locked]` on pending action, confirm copy, hidden columns, expanded rows, cache flag, editing identifiers, import state |
| Stored `javascript:` URL in a link/action | scheme allow-list `http https mailto tel` |
| Cached rows leaking across users/tenants | key = class + state + **auth user id** + `query()` SQL & bindings, hashed; `cacheKeySuffix()` for extra context |
| CSV formula injection | cells starting with `= + - @ \t \r` prefixed with `'` (`csv_escape_formulas`) |
| Import without permission / arbitrary attributes / out-of-scope rows | off by default (`import_enabled`), `canImport()`, `mapImportRow()` protected, attribute allow-list (`$fillable` minus PK, or `importAttributeAllowList()`), rows with PK re-scoped, created rows verified in scope (`importVerifiesRowScope()`), per-row transaction, caps |
| Base query with `orWhere()` letting rows escape filters | base wheres wrapped in one AND group before package constraints are appended |
| Handler typo / protected method reached via `$this->{$method}()` | `assertCallableAction`: must be a public, non-reserved component method |
| Expand-all / hidden-columns amplification | `max_expanded_rows`, locked `hiddenColumns` |
| Search amplification | trimmed, `max_search_length` |

## What you must still do

1. **Scope `query()`.** It is the only place tenancy lives.
2. **Authorize every dispatching action** with `->can()`/`->authorize()` and **again inside the
   handler** (`Gate::authorize`). `->visible()` is UI only.
3. **`resolveRowInScope($id)`** in id-based handlers (or type-hint the Model).
4. **Implement `authorizeInlineEdit()`** if any column is `editable()`; keep `$fillable` tight.
5. **`ToggleColumn::method()`** handlers are plain public methods: scope and authorize there too.
6. **Gate exports** (`canExport()`) when rows are sensitive; keep `max_export_rows` modest.
7. **Imports**: `canImport()`, `importRules()`/`validateImportRow()`, `importAttributeAllowList()`
   for `$guarded = []` models.
8. **Relationship filters**: `optionsQueryUsing()` scoped: the option list is the allow-list.
9. **Caching**: review the key against your model; add `cacheKeySuffix()` for request-only context.
10. **Custom views**: keep `wire:click="handleRowAction('{{ $action->getName() }}', {{ $column::jsKey($key) }})"`
    patterns; never interpolate raw keys into JS.
