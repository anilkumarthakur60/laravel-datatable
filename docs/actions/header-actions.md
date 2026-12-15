# Header Actions

Header actions render in the **toolbar** at the top-left of the card, before the search input. Use them for global operations like creating a new record.

## Basic usage

```php
use Anil\DataTable\Actions\HeaderAction;
use Illuminate\Support\Facades\Gate;

public function headerActions(): array
{
    return [
        HeaderAction::make('create')
            ->label('New Record')
            ->icon('plus-lg')
            ->class('dt-btn dt-btn--sm dt-btn--primary')
            ->authorize(fn () => auth()->user()?->can('create', Item::class) ?? false)
            ->action('create'),
    ];
}

public function create(): void
{
    Gate::authorize('create', Item::class);   // public method: the browser can call it directly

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
            ->class('dt-btn dt-btn--sm dt-btn--primary')
            ->action('openCreateModal'),

        HeaderAction::make('export_all')
            ->label('Export All')
            ->icon('download')
            ->class('dt-btn dt-btn--sm dt-btn--success')
            ->action('exportAll'),
    ];
}
```

::: tip Export and import need no header action
The toolbar already shows an **Export** button when `exportEnabled()` is true and an **Import** button when
`importEnabled()` is true (see [Exporting](/features/exporting) and [Importing](/features/importing)). Add a
header action only for your own operations. A header action's `->action()` takes the *name* of a public
method on the component, and a header action has no row, so gate it with `->authorize(fn () => ...)` or
`->can('ability', passRow: false)`.
:::

