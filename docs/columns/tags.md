# TagsColumn

Renders a comma-separated string or an array of values as Bootstrap badge chips.

## Basic usage

```php
use Anil\DataTable\Columns\TagsColumn;

TagsColumn::make('tags')
    ->label('Tags'),
```

If the stored value is `"laravel,vue,php"`, it renders three badges.

## Options

### Custom separator

```php
TagsColumn::make('skills')
    ->separator('|'),
```

### Badge color

```php
TagsColumn::make('tags')
    ->color('primary'),       // same color for all tags
```

### Per-tag color

```php
TagsColumn::make('roles')
    ->colorUsing(fn ($tag) => match ($tag) {
        'admin'  => 'danger',
        'editor' => 'warning',
        default  => 'secondary',
    }),
```

### Per-tag label transform

```php
TagsColumn::make('statuses')
    ->labelUsing(fn ($tag) => ucfirst($tag)),
```

### Pill style

```php
TagsColumn::make('categories')
    ->pill(),
```

### Limit visible tags

```php
TagsColumn::make('tags')
    ->limit(3),              // show max 3 tags
```

### Array values

Works directly with JSON-cast arrays:

```php
// In your model
protected $casts = ['tags' => 'array'];

// In your DataTable
TagsColumn::make('tags')->label('Tags'),
```

## Full example

```php
TagsColumn::make('technologies')
    ->label('Tech Stack')
    ->separator(',')
    ->colorUsing(fn ($tag) => match (strtolower($tag)) {
        'php', 'laravel' => 'danger',
        'vue', 'react'   => 'info',
        'mysql'          => 'warning',
        default          => 'secondary',
    })
    ->pill()
    ->limit(5),
```
