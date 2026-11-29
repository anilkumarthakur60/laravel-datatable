# Bulk Actions

Bulk actions appear in a highlighted bar above the table **only when rows are selected**. They receive an array of selected row IDs.

## Basic usage

```php
use Anil\DataTable\Actions\BulkAction;

public function bulkActions(): array
{
    return [
        BulkAction::make('export_selected')
            ->label('Export Selected')
            ->icon('download')
            ->class('btn btn-sm btn-outline-primary')
            ->action('exportSelected'),

        BulkAction::make('delete_selected')
            ->label('Delete Selected')
            ->icon('trash')
            ->class('btn btn-sm btn-danger')
            ->action('bulkDelete')
            ->confirm('Delete all selected records?'),
    ];
}

public function exportSelected(array $ids): void
{
    // $ids = ['1', '3', '7', ...]
    // handle export...
}

public function bulkDelete(array $ids): void
{
    Item::whereIn('id', $ids)->delete();
    $this->deselectAll();
}
```

## Using a closure instead of a Livewire method

```php
BulkAction::make('mark_read')
    ->label('Mark as Read')
    ->actionUsing(fn (array $ids) => Notification::whereIn('id', $ids)->update(['read_at' => now()])),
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
