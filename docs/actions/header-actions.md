# Header Actions

Header actions render in the **toolbar** at the top-left of the card, before the search input. Use them for global operations like creating a new record.

## Basic usage

```php
use Anil\DataTable\Actions\HeaderAction;

public function headerActions(): array
{
    return [
        HeaderAction::make('create')
            ->label('New Record')
            ->icon('plus-lg')
            ->class('btn btn-primary btn-sm')
            ->action('create'),

        HeaderAction::make('import')
            ->label('Import')
            ->icon('upload')
            ->class('btn btn-outline-secondary btn-sm')
            ->action('openImportModal'),
    ];
}

public function create(): void
{
    $this->redirect(route('items.create'));
}
```

## URL header action

Navigate to a URL instead of calling a Livewire method:

```php
HeaderAction::make('create')
    ->label('New Order')
    ->url(route('orders.create')),

// Dynamic URL via closure
HeaderAction::make('report')
    ->label('Download Report')
    ->urlUsing(fn () => route('reports.generate', ['month' => now()->month]))
    ->newTab(),
```

## Multiple header actions

```php
public function headerActions(): array
{
    return [
        HeaderAction::make('create')
            ->label('Create')
            ->icon('plus-lg')
            ->class('btn btn-primary btn-sm')
            ->action('openCreateModal'),

        HeaderAction::make('export_all')
            ->label('Export All')
            ->icon('download')
            ->class('btn btn-outline-success btn-sm')
            ->action('exportAll'),
    ];
}
```
