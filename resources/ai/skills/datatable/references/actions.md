# Actions (`Anil\DataTable\Actions`)

`abstract Action` → `RowAction` (per row), `HeaderAction` (toolbar), `BulkAction` (selected rows),
`ActionGroup` (dropdown of row actions). `Type::make('name')`: the name is what the browser sends
back, so it must be **unique per list** (duplicates throw) and `actions()` must be **pure**.

## Shared API (`Action`)

| Method | Effect |
|---|---|
| `label(string)` | default: translation `datatable::datatable.actions.{name}` if present, else headline of the name |
| `ariaLabel(string)`, `tooltip(string)`, `icon(string)`, `class(string)` | class default `dt-btn dt-btn--sm dt-btn--secondary`; variants `--primary --secondary --outline --danger` |
| `confirm(?message, ?title, ?confirmButton, ?cancelButton)` | opens the accessible dialog (`bulk_action_confirm_type` = `modal|native` for bulk); action re-authorized on confirm |
| `visible(Closure(row?): bool)` | **rendering only** |
| `disabled(Closure(row?): bool)` | true ⇒ not rendered and not dispatchable |
| `authorize(Closure(row?): bool)` | predicate checked at render and dispatch |
| `can(string $ability, bool $passRow = true)` | Gate check; the row is passed for row actions; header/bulk have no row → use `passRow: false` or it fails closed |
| `action(string $livewireMethod)` | public component method to call |
| getters: `getName() getLabel() getIcon() getClass() requiresConfirm() getConfirm*() getLivewireAction() isLivewireAction() isNewTab() resolveUrl($row) hasUrl($row) isVisible($row) isDisabled($row) isAuthorized($row) isActionable($row)` | `isActionable` = visible ∧ ¬disabled ∧ authorized: the single gate for rendering and dispatch |
| `Action::indexByName(iterable)` | static helper; throws on duplicates |

## `RowAction`
`route(string $routeName, string $routeParameter = 'id', ?string $modelKey = null)` (`route('users.show', 'user')` →
`route('users.show', ['user' => $row->getKey()])`), `routeParameters(array)`, `url(Closure|string)`
(closure receives the row), `newTab(bool)`. URLs are scheme-checked; a stored `javascript:` never
reaches `href`. With `->action()` the handler receives the PK, or the Model if type-hinted:

```php
public function deleteRow(int|string $rowId): void { $row = $this->resolveRowInScope($rowId); if (! $row) return; Gate::authorize('delete', $row); … }
public function editRow(User $row): void { Gate::authorize('update', $row); … }   // already scoped
```

## `HeaderAction`
`url(Closure|string)`, `urlUsing(Closure)`, `newTab(bool)`, or `action('method')` (no arguments).
Common: `HeaderAction::make('export')->action('exportCsv')`, `HeaderAction::make('import')->action('openImportModal')`.

## `BulkAction`
`action('method')` → `public function method(array $ids)` with ids re-resolved through `query()`
and capped by `max_bulk_rows`; or `actionUsing(Closure(array $ids))`; `deselectAfter(bool = true)`.
Selection UI: checkbox column, "select all on page", bulk bar with count.

## `ActionGroup`
`actions(array $rowActions)`; the group renders only when at least one child `isActionable($row)`;
`confirm()`/`action()` on the group itself are no-ops (each child carries its own).

## Authorization matrix

| Layer | Row action | Header action | Bulk action |
|---|---|---|---|
| `can('x')` | `Gate::allows('x', $row)` | `Gate::allows('x')` only with `passRow: false` | same as header |
| `authorize(fn)` | receives `$row` | receives `null` | receives `null` |
| Row scope | re-read via `query()` | - | ids ∩ `query()` |
| In the handler | `Gate::authorize(...)` again | `Gate::authorize(...)` | authorize the set / each row |

A denied action is **not rendered** (not greyed out) and returns **403** when dispatched by name.
`disabled()` actions are also not rendered.
