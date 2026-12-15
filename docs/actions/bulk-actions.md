# Bulk Actions

Bulk actions appear in a highlighted bar above the table **only when rows are selected**. They receive an array of selected row IDs.

## Basic usage

```php
use Anil\DataTable\Actions\BulkAction;
use Illuminate\Support\Facades\Gate;

public function bulkActions(): array
{
    return [
        BulkAction::make('export_selected')
            ->label('Export Selected')
            ->icon('download')
            ->class('dt-btn dt-btn--sm dt-btn--outline')
            ->can('export', passRow: false)
            ->action('exportSelected'),

        BulkAction::make('delete_selected')
            ->label('Delete Selected')
            ->icon('trash')
            ->class('dt-btn dt-btn--sm dt-btn--danger')
            ->can('deleteAny', passRow: false)
            ->action('bulkDelete')
            ->confirm('Delete all selected records?'),
    ];
}

public function exportSelected(array $ids): void
{
    // $ids = ['1', '3', '7', ...]: only ids the table's own query() returns,
    // capped at `datatable.max_bulk_rows`.
}

public function bulkDelete(array $ids): void
{
    // This is a public Livewire method, so the browser can call it directly with
    // any argument. Re-read the selection through query() and authorize each row.
    $items = $this->query()->whereKey($this->resolveSelectedIdsInScope())->get();

    $items->each(fn (Item $item) => Gate::authorize('delete', $item));

    $items->each->delete();
}
```

::: warning The ids you receive are scoped, the method is still public
When a bulk action is dispatched from the bar, `$ids` is the selection re-resolved through `query()`
and capped by `max_bulk_rows`. The handler itself is an ordinary public method, though, so a direct call
skips all of that. Use `resolveSelectedIdsInScope()` (or `$this->query()`) inside it, and authorize.
:::

## Using a closure instead of a Livewire method

A closure is not a public endpoint: it only runs through the dispatcher, after the action's authorization has been
checked and the selection re-resolved through `query()`. That makes it the safer choice for simple operations.

```php
BulkAction::make('mark_read')
    ->label('Mark as Read')
    ->actionUsing(fn (array $ids) => Notification::whereIn('id', $ids)->update(['read_at' => now()])), // $ids are already scoped
```

## Deselect after action

By default rows are deselected after the action runs. Disable this:

```php
BulkAction::make('tag')
    ->action('tagSelected')
    ->deselectAfter(false),
```

## Select all

The checkbox in the `<thead>` selects all rows **on the current page**.  
When the select-all checkbox is checked, it fetches all matching IDs from the database (applying current search/filter) and adds them to `$selectedRows`.

## Selection state API

```php
$this->selectedRows        // array of selected IDs
$this->selectAll           // bool: header checkbox state
$this->getSelectedCount()  // int
$this->hasSelectedRows()   // bool
$this->deselectAll()       // clear selection
```
