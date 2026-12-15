# Pagination

## Default behaviour

The package uses Eloquent's `paginate()` with a `LengthAwarePaginator` that shows page numbers, previous/next buttons, and a summary line.

## Per-page selector

A `<select>` in the footer lets users choose how many rows per page. Options come from config:

```php
// config/datatable.php
'per_page_options' => [10, 25, 50, 100],
'default_per_page' => 10,
```

Override per-component:

```php
public int $perPage = 25;

public function getPerPageOptions(): array
{
    return [5, 10, 25];
}
```

## Changing per-page resets the page

`updatedPerPage()` calls `resetPage()` automatically, so users are always sent back to page 1 when changing the row count.

## URL persistence

```
/orders?per_page=50&page=3
```

## Summary line

The footer shows:
```
Showing 11–20 of 347 result(s)
```
Rendered using `__('datatable::datatable.showing', [...])`: fully localizable.

## Custom pagination view

Publish views and edit `resources/views/vendor/datatable/components/pagination.blade.php`.

## Programmatic page reset

All search / filter / sort updates call `resetPage()` internally.  
Call it yourself after programmatic data changes:

```php
public function applyBulkApprove(): void
{
    $orders = $this->query()->whereKey($this->resolveSelectedIdsInScope())->get();

    $orders->each(fn (Order $order) => Gate::authorize('approve', $order));
    $orders->each->update(['status' => 'approved']);

    $this->deselectAll();
    $this->resetPage();   // jump back to page 1
}
```
