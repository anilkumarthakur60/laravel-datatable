# Filters Overview

Filters are returned from the `filters()` method and appear in a collapsible panel below the toolbar. Each active filter is counted in a badge on the "Filters" button.

## Common API (all filter types)

```php
TextFilter::make('name')           // filter key (used in activeFilters array)
    ->label('Name')                // panel label (auto-derived)
    ->placeholder('Any')           // dropdown/input placeholder
    ->default('active')            // pre-selected value on mount

    // Override the query logic entirely
    ->queryUsing(fn ($query, $value) => $query->whereFullText('bio', $value))
```

A column can also carry its own filter in its header: see [Inline Column Filters](/features/inline-filters).

## Filter types

| Type | Best for |
|---|---|
| [TextFilter](/filters/text) | Free-text LIKE search on a column |
| [SelectFilter](/filters/select) | Single-value dropdown from a fixed list |
| [BooleanFilter](/filters/boolean) | Yes / No toggle for boolean columns |
| [DateRangeFilter](/filters/date-range) | From–To date picker pair |
| [MultiSelectFilter](/filters/multi-select) | Multiple values via `whereIn` |
| [NumberRangeFilter](/filters/number-range) | Min / Max numeric range |
| [RelationshipFilter](/filters/relationship) | Dropdown populated from a related model |
| [RelationshipMultiFilter](/filters/relationship-multi) | Multi-select populated from a related model |
| [TrashedFilter](/filters/trashed) | SoftDeletes, with trashed / only trashed |
| [NullFilter](/filters/null) | `whereNull` / `whereNotNull` |
| [ScopeFilter](/filters/scope) | Apply a named Eloquent scope |

## Resetting filters

Users can click **Reset** in the filter panel. You can also reset programmatically:

```php
$this->resetFilters();
```

## Active filter count

The badge count on the Filters button uses `getActiveFilterCount()`, which counts filters with non-empty values.
