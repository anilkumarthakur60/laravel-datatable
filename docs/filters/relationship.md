# RelationshipFilter

A dropdown filter that populates options from a related Eloquent model.

## Basic usage

```php
use Anil\DataTable\Filters\RelationshipFilter;

RelationshipFilter::make('department_id')
    ->label('Department')
    ->relationship('department')
    ->modelClass(Department::class)
    ->labelColumn('name')
    ->valueColumn('id'),
```

## Options

### Label and value columns

```php
RelationshipFilter::make('country_id')
    ->modelClass(Country::class)
    ->labelColumn('name')   // shown in the dropdown
    ->valueColumn('id'),    // stored in activeFilters
```

### Custom filter column

When the FK column differs from the filter name:

```php
RelationshipFilter::make('branch')
    ->modelClass(Branch::class)
    ->column('branch_id'),
```

### Custom query

Filter using a `whereHas` instead of a direct FK match:

```php
RelationshipFilter::make('tag')
    ->modelClass(Tag::class)
    ->labelColumn('name')
    ->valueColumn('id')
    ->queryUsing(fn ($query, $id) =>
        $query->whereHas('tags', fn ($q) => $q->where('id', $id))
    ),
```

## Full example

```php
RelationshipFilter::make('assigned_to')
    ->label('Assigned To')
    ->relationship('assignee')
    ->modelClass(User::class)
    ->labelColumn('name')
    ->valueColumn('id')
    ->placeholder('Any agent'),
```
