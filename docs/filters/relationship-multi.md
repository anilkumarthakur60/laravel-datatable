# RelationshipMultiFilter

A multi-select filter whose options come from a related Eloquent model. It matches rows that are related to **any** of
the selected records. It uses the same multi-select control as [MultiSelectFilter](/filters/multi-select) and the same
option settings as [RelationshipFilter](/filters/relationship).

## Basic usage

```php
use Anil\DataTable\Filters\RelationshipMultiFilter;

RelationshipMultiFilter::make('tags')
    ->label('Tags')
    ->relationship('tags')
    ->modelClass(Tag::class)
    ->labelColumn('name')
    ->valueColumn('id'),
```

`modelClass()` is required; without it a `DataTableException` explains what is missing. The relationship defaults to the
filter's name, and `labelColumn` and `valueColumn` default to `name` and `id`.

## How it matches

For a many-to-many or any other relation the filter runs:

```php
$query->whereHas('tags', fn ($related) => $related->whereIn('tags.id', $selected));
```

The related model's own scopes, including soft deletes, take part in that match.

### Match on a foreign key instead

For a `belongsTo` relation you can skip the sub-query and compare the foreign key directly, which is faster:

```php
RelationshipMultiFilter::make('department')
    ->relationship('department')
    ->modelClass(Department::class)
    ->respectRelatedScopes(false),   // matches whereIn('department_id', [...]); the key is read from the belongsTo relation
```

Or name the column yourself:

```php
RelationshipMultiFilter::make('department')
    ->modelClass(Department::class)
    ->foreignKey('department_id'),
```

::: warning Soft deletes
With `respectRelatedScopes(false)` or `foreignKey()` the filter no longer consults the related model's scopes, so it
also matches rows whose related record is soft-deleted.
:::

## Options

```php
RelationshipMultiFilter::make('tags')
    ->modelClass(Tag::class)
    ->optionsLimit(500)                                   // cap on fetched options (default: datatable.filter_options_limit, 1000; 0 = no cap)
    ->optionsQueryUsing(fn ($q) => $q->where('active', 1)) // scope the option list
    ->allowArbitraryValues(),                              // accept values outside the option list
```

The option query doubles as an **allow-list**: a submitted value that is not one of the offered options matches
nothing, instead of being queried. That makes a tenant-scoped option list a tenant-scoped filter. Call
`allowArbitraryValues()` only for a filter that genuinely accepts free input.

## Full example

```php
RelationshipMultiFilter::make('assignees')
    ->label('Assigned to')
    ->relationship('assignees')
    ->modelClass(User::class)
    ->labelColumn('name')
    ->valueColumn('id')
    ->optionsQueryUsing(fn ($q) => $q->where('team_id', auth()->user()->team_id)),
```
