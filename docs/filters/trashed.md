# TrashedFilter

A dropdown for models that use `SoftDeletes`. Allows filtering to show trashed records alongside live ones.

## Basic usage

```php
use Anil\DataTable\Filters\TrashedFilter;

TrashedFilter::make('trashed')
    ->label('Deleted Records'),
```

The three options are:

| Option value | SQL effect |
|---|---|
| `""` (empty) | Normal query: deleted_at IS NULL only |
| `"with"` | Removes `SoftDeletingScope`: includes both live and trashed |
| `"only"` | Live records excluded, trashed only (`deleted_at IS NOT NULL`) |

## Options

### Custom labels

```php
TrashedFilter::make('trashed')
    ->withLabel('Include archived')
    ->onlyLabel('Archived only'),
```

### Custom placeholder

```php
TrashedFilter::make('trashed')
    ->placeholder('Active only'),
```

## Requirements

Your model must use `Illuminate\Database\Eloquent\SoftDeletes`:

```php
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use SoftDeletes;
}
```

## Full example

```php
TrashedFilter::make('deleted')
    ->label('Archive')
    ->placeholder('Active only')
    ->withLabel('With archived')
    ->onlyLabel('Archived only'),
```
