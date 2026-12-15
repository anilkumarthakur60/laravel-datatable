# Columns Overview

Columns are defined in your DataTable's `columns()` method and returned as an array.

## Common API (all column types)

Every column extends the `Column` base class and shares these fluent methods:

### Core

```php
TextColumn::make('name')           // column/relation name (dot notation ok)
    ->label('Full Name')           // header label (auto-derived from name)
    ->description('The user name') // ℹ️ info icon in header with tooltip
    ->hidden()                     // never shown: not in the table or the toggle menu (see Column Visibility)
    ->toggleable(false)            // prevent user from toggling visibility
```

### Searching & sorting

```php
    ->searchable()                 // included in global search
    ->sortable()                   // click header to sort
    ->columnSearchable()           // show per-column search input in thead
```

### Formatting

```php
    ->formatUsing(fn ($value, $row) => strtoupper($value))
```

### Appearance

```php
    ->cellClass('fw-bold text-danger')
    ->headerClass('bg-light')
    ->cellStyle('min-width:120px;')
    ->alignLeft()                  // text-start
    ->alignCenter()                // text-center
    ->alignRight()                 // text-end
    ->sticky()                     // sticky left (experimental)
```

### Row classes

Apply a CSS class to the whole row based on the row's data:

```php
    ->rowClass(fn ($row) => $row->is_overdue ? 'table-danger' : '')
```

### Tooltip

```php
    ->tooltip('Static tooltip text')
```

### Copyable

```php
    ->copyable()   // adds a clipboard icon that copies the cell value
```

### Editable (requires HasInlineEditing)

```php
    ->editable()   // click-to-edit the cell inline
```

### Aggregates (requires HasAggregates)

```php
    ->sum()                  // SUM in the tfoot row
    ->avg()                  // AVG in the tfoot row
    ->count()                // COUNT
    ->min()                  // MIN
    ->max()                  // MAX
    ->sum('amount', 'Total') // custom column + label
    ->aggregateFormat('%.2f') // sprintf format string
```

## Column types

| Type | Best for |
|---|---|
| [TextColumn](/columns/text) | Plain text, numbers-as-text, any scalar |
| [BadgeColumn](/columns/badge) | Status badges: maps value to a contextual color |
| [BooleanColumn](/columns/boolean) | True/false: icon or badge |
| [DateColumn](/columns/date) | Carbon dates: formatted or diffForHumans |
| [ImageColumn](/columns/image) | File path from Storage disk |
| [LinkColumn](/columns/link) | Hyperlinks: static, attribute, or closure |
| [CurrencyColumn](/columns/currency) | Monetary values with symbol and formatting |
| [NumberColumn](/columns/number) | Numeric values with separators, prefix, suffix |
| [ColorColumn](/columns/color) | Hex color swatch + code |
| [ProgressColumn](/columns/progress) | Progress bar (0–100 or custom `maxValue()`) |
| [RatingColumn](/columns/rating) | Star rating with half stars |
| [CountColumn](/columns/count) | Related-record count as a badge (adds `withCount()` for you) |
| [ToggleColumn](/columns/toggle) | On/off switch that calls a component method |
| [TagsColumn](/columns/tags) | Comma-separated or array value as badge chips |
| [AvatarColumn](/columns/avatar) | Image with generated initials fallback |
| [IconColumn](/columns/icon) | Map values to icons with colors |
| [ViewColumn](/columns/view) | Fully custom Blade view per cell |
