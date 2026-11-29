# Expandable Rows

Toggle a detail panel beneath any row to show extra content without leaving the table.

## Setup

`HasExpandableRows` is included by default. Override `getExpandedContent()` to return an HTML string for the panel:

```php
public function getExpandedContent(\Illuminate\Database\Eloquent\Model $row): string
{
    return view('components.order-detail', ['order' => $row])->render();
}
```

A toggle arrow (▸ / ▾) column is automatically prepended to the table when the trait is active.

## Controlling expansion

```php
// Expand a specific row
$this->expandedRows[] = $rowId;

// Collapse a specific row
$this->toggleRowExpansion($rowId);

// Check if a row is expanded
$this->isRowExpanded($rowId);

// Bulk controls
$this->expandAllRows();
$this->collapseAllRows();
```

In Blade you can wire to these:

```html
<button wire:click="expandAllRows">Expand all</button>
<button wire:click="collapseAllRows">Collapse all</button>
```

## Eager loading

Load relationships upfront so the expanded panel renders without extra queries:

```php
public function query(): Builder
{
    return Order::with(['items.product', 'customer', 'shipments']);
}
```

## Expanded panel view

`getExpandedContent()` renders inside a full-width `<tr>` with `colspan` equal to your column count. Any valid HTML or Blade-rendered string works:

```php
public function getExpandedContent(Model $row): string
{
    return <<<HTML
    <div class="p-3">
        <h6 class="mb-2">Line items for order #{$row->id}</h6>
        <ul>
            {$this->renderItems($row->items)}
        </ul>
    </div>
    HTML;
}

private function renderItems($items): string
{
    return $items->map(fn ($item) =>
        "<li>{$item->product->name} × {$item->quantity}: \${$item->subtotal}</li>"
    )->join('');
}
```

::: tip Livewire components inside panels
Render a full `<livewire:…>` tag from inside `getExpandedContent()`. Because the string is output directly in the Blade template, Livewire will mount the nested component normally.
:::

## State persistence

Expanded row IDs are stored in `$expandedRows` (a public array). They persist across pagination unless you reset them in `updatedPage()`:

```php
public function updatedPage(): void
{
    $this->collapseAllRows();
}
```

## Styling

The detail row gets the CSS class `dt-expanded-row`. Override it in your own stylesheet:

```css
.dt-expanded-row td {
    background-color: #f8f9fa;
    border-top: none;
}
```
