# Filters (`Anil\DataTable\Filters`)

All extend `Filter`; `Type::make('key')`. The key is the `?filters[key]=` URL parameter and, by
default, the column constrained. Rendered in the collapsible panel above the table.

## Shared API

| Method | Effect |
|---|---|
| `label(string)` | panel label |
| `column(string)` | constrain a column whose name differs from the key |
| `default(mixed)` | seeded on **mount** only when the URL has no value; `resetFilters()` returns to it (never to empty); `''` from clearing a select is respected |
| `placeholder(string)` | |
| `maxValues(?int)` | cap for array-shaped filters (default `filter_max_values` = 500) |
| `visible(Closure\|bool = true)` / `hidden(Closure\|bool = true)` | offered **and** applied only when true |
| `queryUsing(Closure(Builder $query, mixed $value))` | replace the constraint; closure may mutate and return nothing, or return a builder |
| getters: `getName() getLabel() getColumn() getDefault() hasDefault() getPlaceholder() isVisible() hasValue($v) resolveValue($v) apply($query, $v) getView()` | |

Behaviour shared by all: `hasValue()` decides both whether the constraint runs and whether the
"N filters applied" badge counts it; malformed values (arrays where scalars are expected,
unknown sentinels) are dropped, not cast; LIKE metacharacters in user terms are escaped.

## Option-bearing filters (`InteractsWithOptions`)

`options(array|Closure)` → `[value => label]` (closure resolved once per instance; use for DB-backed
lists); **a submitted value not in the options matches nothing** (fail closed, `0 = 1`): call
`allowArbitraryValues()` when the list is only a convenience; `restrictsToOptions()`, `getOptions()`.

## Types

| Filter | Value | Constraint | Extra methods |
|---|---|---|---|
| `TextFilter` | string | `LIKE %term%` | `caseInsensitive(bool)` (lower() both sides) |
| `SelectFilter` | one option | `=` | options API |
| `MultiSelectFilter` | list of options | `WHERE IN` (capped) | options API, `getHint()` |
| `BooleanFilter` | `'1'`/`'0'` | `= true/false`; empty = any | `trueLabel()`, `falseLabel()` |
| `NullFilter` | `null`/`not_null` sentinels | `IS NULL` / `IS NOT NULL` | `nullLabel()`, `notNullLabel()` |
| `NumberRangeFilter` | `['min' => , 'max' => ]` | `>=` / `<=` (either bound optional) | `minKey()`, `maxKey()` |
| `DateRangeFilter` | `['from' => , 'to' => ]` | `>= from 00:00` and `< to + 1 day` in the display timezone (index-friendly, end-inclusive); unparseable bound ignored | `fromKey()`, `toKey()`, `timezone(?string)`, `dateOnly(bool)` (auto from `date` cast) |
| `RelationshipFilter` | one related key | `whereHas(relation, key)` / FK equality | `relationship(string)`, `modelClass(string)`, `labelColumn(string)`, `valueColumn(string)`, `optionsLimit(?int)` (default `filter_options_limit` = 1000), `optionsQueryUsing(Closure(Builder))`: **the option list is the allow-list**, scope it |
| `RelationshipMultiFilter` | list of related keys | `whereHas … whereIn` | same + `foreignKey(string)`, `respectRelatedScopes(bool)` |
| `ScopeFilter` | option value | calls the model scope `scope{Name}` / `#[Scope]` with the value (or no arg when the scope takes none); a value the scope cannot accept drops the clause | `scope(string)` (default: filter name), options API |
| `TrashedFilter` | `with` / `only` | `withTrashed()` / `onlyTrashed()`; requires `SoftDeletes` | `withLabel()`, `onlyLabel()` |

Custom filters: extend `Filter`, implement `getView()` (a `datatable::filters.*` view or your own)
and `applyDefault(Builder, mixed)`; override `valueIsPresent(mixed)` to define "has a value".

## Inline (header) filters vs panel filters

Inline filters live on **columns** (`inlineSelectFilter()`…) and are keyed by the *filter column*
(`author_id` for `author.name`); they apply even when the column is hidden. Panel filters live in
`filters()`. Both AND with search and with each other.
