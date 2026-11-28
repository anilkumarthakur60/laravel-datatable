# MultiSelectFilter

A `<select multiple>` that applies `whereIn(column, selectedValues)`.

## Basic usage

```php
use Anil\DataTable\Filters\MultiSelectFilter;

MultiSelectFilter::make('role')
    ->label('Roles')
    ->options([
        'admin'   => 'Admin',
        'editor'  => 'Editor',
        'viewer'  => 'Viewer',
    ]),
```

Hold <kbd>Ctrl</kbd> / <kbd>Cmd</kbd> to select multiple options.

## Options

### Target a different column

```php
MultiSelectFilter::make('status_filter')
    ->column('status')
    ->options(['open' => 'Open', 'closed' => 'Closed']),
```

### Dynamic options

```php
MultiSelectFilter::make('tag_id')
    ->label('Tags')
    ->options(fn () => Tag::pluck('name', 'id')->toArray()),
```

### Custom query

```php
MultiSelectFilter::make('department_ids')
    ->label('Departments')
    ->options(fn () => Department::pluck('name', 'id')->toArray())
    ->queryUsing(fn ($query, $ids) =>
        $query->whereHas('departments', fn ($q) => $q->whereIn('id', $ids))
    ),
```

## Full example

```php
MultiSelectFilter::make('categories')
    ->label('Categories')
    ->options(fn () => Category::orderBy('name')->pluck('name', 'id')->toArray()),
```
