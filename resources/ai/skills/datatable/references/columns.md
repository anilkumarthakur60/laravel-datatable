# Columns (`Anil\DataTable\Columns`)

All extend `Column`; construct with `Type::make('attribute')`. Dot notation (`author.name`,
`author.company.name`) reaches relations for display, search (`whereHas`), sort (correlated
subquery) and aggregates. Every fluent method returns `static`.

## Shared API (every column)

| Method | Effect |
|---|---|
| `label(string)` / `description(string)` | header text / info tooltip |
| `sortable(Closure\|string\|bool = true)` | click-to-sort; `'other_col'` sorts by another column; `Closure(Builder, string $direction)` custom ordering (only way to sort computed columns) |
| `virtual(bool = true)` | accessor column: never sorted, searched, filtered or aggregated |
| `searchable(bool = true)` | included in global `?q=` (`LIKE %term%`, OR-grouped) |
| `columnSearchable(bool = true)` | per-column input in a second header row |
| `editable(bool = true)` | click-to-edit (see features.md): implement `authorizeInlineEdit()` |
| `copyable(bool = true)` | copy-to-clipboard button |
| `toggleable(bool = true)` | user may hide via "Columns" menu (default true); `toggleable(false)` pins it |
| `hidden(bool = true)` | removed from the table AND the toggle menu (never shown); to start hidden but toggleable, set `$hiddenColumns` in `mount()` |
| `exportable(bool = true)` | included in CSV (`exportable(false)` excludes) |
| `formatUsing(Closure(mixed $value, mixed $row))` | display transform (also used for export) |
| `emptyValue(string)` | placeholder for null/empty (default `-`) |
| `cellClass(string)`, `headerClass(string)`, `cellStyle(string)` | static classes/inline style |
| `rowClass(Closure(row): string)` | class on the whole `<tr>` |
| `tooltip(string)` | title attribute |
| `sticky(bool = true, string $position = 'left')` | sticky column |
| `alignLeft()` / `alignCenter()` / `alignRight()` | |
| **Aggregates**: `sum(?column, label='Total')`, `avg(?column, label='Avg')`, `count(label='Count')`, `min(?column, label='Min')`, `max(?column, label='Max')`; aliases `summarizeSum()`, `summarizeAvg()`, `summarizeCount()`, `summarizeMin()`, `summarizeMax()`; `aggregateFormat(string $sprintf)` | one footer aggregate per column over the *filtered* set, all computed in one query |
| **Inline filters** (header control filtering on `$column ?? name`): `inlineSelectFilter(options, ?column, placeholder='All')` (alias `inlineFilter`), `inlineMultiSelectFilter(options, ?column)`, `inlineRadioFilter(...)`, `inlineTextFilter(?column, placeholder='')`, `inlineNumberFilter(?column, placeholder='')`, `inlineCheckboxFilter(?column, label='Yes')`, `inlineFilterUsing(type, options, ?column)` | options: array or Closure returning `[value => label]`; relation display columns filter a FK via `$column` |

Getters (for views/tests): `getName() getKey() getLabel() getDescription() isSortable() getSortColumn()
getSortUsing() isVirtual() hasDatabaseBacking() isSearchable() isColumnSearchable() isEditable()
isCopyable() isToggleable() isHidden() isExportable() hasAggregate() getAggregateFunction()
getAggregateColumn() getAggregateLabel() getAggregateFormat() hasInlineFilter()
getInlineFilterType() getInlineFilterColumn() getInlineFilterOptions() getInlineFilterPlaceholder()
getRawValue($row) getValue($row) getExportValue($row) hasCustomFormatter() toDisplayString($v)
toValueString($v) stringify($v) toKeyString($v) safeUrl($url) resolveRowKey($row)
Column::jsKey($key) getView() applyToQuery(Builder)`.

Value rendering: enums (backed → value, pure → name), `Arrayable`, `Collection`, arrays (JSON),
`DateTimeInterface`, `Stringable`, bool, null are all stringified safely: a cell can never throw
"could not be converted to string".

Colour tokens accepted everywhere a colour is expected: `primary secondary success danger
warning info light dark` (unknown → `secondary`).

## Types

### `TextColumn` (+ `HasLink`)
`prefix(string)`, `suffix(string)`, `wrap(bool)`, `limit(int $characters)`;
link: `url(string)`, `urlUsing(Closure(row))`, `urlAttribute(string)`, `openInNewTab(bool)`, `linkClass(string)`.

### `BadgeColumn` (+ `HasPill`, `ResolvesColor`, `ResolvesLabel`)
`colors(array $valueToColor, string $default = 'secondary')`, `color(string)`, `colorUsing(Closure(value))`,
`labels(array $valueToLabel)`, `labelUsing(Closure(value))`, `pill(bool)`.

### `BooleanColumn`
`trueLabel()`, `falseLabel()`, `nullLabel()`, `trueColor()`, `falseColor()`, `icons(bool)` (icon vs text).
Labels default to `boolean_true_label` / `boolean_false_label` config.

### `ToggleColumn`
`method(string $componentMethod)`: called with the row id on toggle (**authorize inside it**),
`onColor()`, `offColor()`, `onLabel()`, `offLabel()`, `disabledUsing(Closure(row))`.

### `DateColumn`
`format(string)` (default `date_format` config), `showTime(bool)` (uses `datetime_format`),
`timeFormat(string)`, `timezone(string)` (default config → app), `locale(string)`,
`diffForHumans(bool)` (relative text, absolute in tooltip). Empty → empty value; unparseable → empty, never throws.

### `NumberColumn` (+ `FormatsNumbers`)
`prefix()`, `suffix()`, `decimals(int)`, `thousandsSeparator(string)`, `decimalSeparator(string)`, `emptyValue()`.

### `CurrencyColumn` (+ `FormatsNumbers`)
`symbol(string)` (default `currency_symbol` config, else `Rs`), `symbolBefore()` / `symbolAfter()`,
`minorUnits(int $factor = 100)` (stored cents → divided), `decimals()`, separators. Export writes the plain number.

### `ProgressColumn` (+ `ResolvesColor`)
`maxValue(int|float)` (denominator; **not** `max()`, which is the aggregate), `autoColor(bool)`,
`showLabel(bool)`, `labelSuffix(string)`, `striped(bool)`, `animated(bool)`, `colors()`.

### `RatingColumn`
`stars(int)`, `allowHalf(bool)`, `showValue(bool)`, `filledColor()`, `emptyColor()`, `emptyLabel()`, `size(string $class)`.

### `ColorColumn`
`size(int px)`, `showHex(bool)`, `circular(bool)`; swatch from a CSS colour value.

### `IconColumn` (+ `ResolvesColor`)
`icons(array $valueToIcon, string $default = 'question-circle')`, `iconUsing(Closure)`,
`size(string $class)`, `showTooltip(bool)`, `colors()`.
Bundled icon keys: `search funnel x x-lg x-circle check check-lg check-circle chevron-left/right/up/down
chevron-bar-contract download upload clipboard filetype-csv pencil trash plus plus-lg plus-circle
info-circle exclamation-triangle question-circle inbox columns sort sort-up sort-down star
star-fill star-half record-circle toggle-on ui-checks hash eye people fingerprint` (Bootstrap-icon
names; mapped to Material Symbols when `icon_set` is `material*`).

### `ImageColumn` (+ `RendersImages`)
`width(int)`, `height(int)`, `rounded(bool)`, `circular(bool)`, `defaultImage(string $url)`,
`disk(string)` (Storage disk when the value is a path), `srcUsing(Closure(value, row))`, `altFrom(string $column)`.

### `AvatarColumn` (+ `RendersImages`)
`size(int px = 36)`, `initialsFrom(string $column)`, `initialsUsing(Closure(row))`,
`fallbackColor(hex)`, `fallbackTextColor(hex)`, `disk()`, `srcUsing()`, `altFrom()`.

### `LinkColumn` (+ `HasLink`)
`href(string)`, `hrefUsing(Closure(row))`, `hrefAttribute(string)`, `newTab(bool)`, `labelUsing(Closure(row))`
(+ `url()/urlUsing()/urlAttribute()/openInNewTab()/linkClass()`). URLs are scheme-checked (`http https mailto tel`).

### `TagsColumn` (+ `HasPill`, `ResolvesColor`, `ResolvesLabel`)
Value may be array, JSON string, delimited string, Collection or relation. `separator(string)`,
`limit(int)` / `maxItems(int)`, `showRemaining(bool)` ("+N"), `colors()`, `labels()`, `pill()`.

### `CountColumn` (+ `HasPill`, `ResolvesColor`)
`relation(string)` (default: the column name): adds `withCount`; `counts(Closure(Builder))`
constrains the counted relation; `thresholds([5 => 'warning', 10 => 'danger'])` (numeric-sorted),
`showZero(bool)`, `hrefUsing(Closure(row))`, `pill()`, `colors()`. Aggregates on `{relation}_count`.

### `ViewColumn`
`view(string $bladeView)`: receives `$row`, `$column`, `$value`. For anything custom.
