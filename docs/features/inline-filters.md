# Inline Column Filters

A column can carry its own filter, opened from a **funnel button in the column header**. Use it for quick, per-column
narrowing without opening the main filters panel.

```php
TextColumn::make('status')
    ->inlineFilter([
        'draft'     => 'Draft',
        'published' => 'Published',
    ]),
```

The funnel turns solid and a badge with the chosen value appears next to it while the filter is active. The badge has a
clear button, and the popover has a **Clear** link.

## Filter types

| Method | Control | Match |
|---|---|---|
| `inlineFilter($options, $column, $placeholder)` | select | exact (`=`) |
| `inlineSelectFilter($options, $column, $placeholder)` | select | exact (`=`), alias of `inlineFilter()` |
| `inlineRadioFilter($options, $column, $placeholder)` | radio group | exact (`=`) |
| `inlineMultiSelectFilter($options, $column)` | checkbox group | any of the selected (`whereIn`) |
| `inlineTextFilter($column, $placeholder)` | text input | contains (`LIKE`, wildcards escaped) |
| `inlineNumberFilter($column, $placeholder)` | number input | exact (`=`) |
| `inlineCheckboxFilter($column, $label)` | single checkbox | truthy rows when checked |

`inlineFilterUsing('select'|'multiselect'|'radio'|'text'|'number'|'checkbox', $options, $column)` is the general form.

## Options

`$options` is an array of `value => label`, or a closure that returns one (evaluated when the table renders):

```php
TextColumn::make('role')
    ->inlineMultiSelectFilter(fn () => Role::orderBy('name')->pluck('name', 'id')->all()),
```

## Filtering a different column

By default the filter applies to the column it sits on. The second argument names the database column to filter instead,
which is what you want when a relation is *displayed* but the *foreign key* is filtered:

```php
TextColumn::make('author.name')
    ->label('Author')
    ->inlineSelectFilter(
        fn () => Author::orderBy('name')->pluck('name', 'id')->all(),
        'author_id',                       // filter the FK, display the name
    ),
```

Dotted names such as `author.name` are resolved through the relationship with `whereHas`, the same way search does.

## State and API

Values live in the public array `$columnFilters`, keyed by the **filter column** (`author_id` above), not by the display
column. A multi-select key holds an array.

```php
$this->columnFilters                      // ['status' => 'published', 'author_id' => '7']
$this->clearColumnFilter('status')        // clear one
$this->hasInlineFilterColumns()           // bool: any visible column has an inline filter
```

Changing a filter resets pagination, and the result is part of the [cache key](/features/query-caching).

## Behavior worth knowing

- **Visibility never changes the result.** Inline filters are applied for every declared column, so hiding a column
  with the [column toggle](/features/column-visibility) does not drop its filter and silently widen the table.
- **Values are checked against their type.** A value that does not fit the control (an array sent to a text filter, say)
  is ignored instead of being queried.
- **Combines with everything else.** A row must satisfy the global search, the per-column search, the main filters and
  every active inline filter.

## Inline filters or per-column search?

| | Use it for |
|---|---|
| `inlineFilter()` and friends | choosing among known values (status, role, author) |
| [`columnSearchable()`](/features/column-search) | free-text `LIKE` search on one column |

Both open from the same funnel button in the header, and a column can use either.
