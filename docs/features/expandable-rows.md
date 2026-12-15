# Expandable Rows

Toggle a detail panel beneath any row to show extra content without leaving the table.

## Setup

`HasExpandableRows` is included by default. Override `getExpandedContent()` to return the HTML for the panel. Prefer a Blade view, which escapes every `{{ }}` value for you:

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

`getExpandedContent()` renders inside a full-width `<tr>` with `colspan` equal to your column count.

::: danger The returned string is output as raw HTML
The panel is printed **without escaping**. Whatever you return is trusted markup, so interpolating a value a user can
write (a name, a note, a product title) into an HTML string is **stored XSS**. Build the panel with a Blade view and
`{{ }}`, or escape every value with `e()`.
:::

```php
public function getExpandedContent(Model $row): string
{
    // resources/views/orders/detail.blade.php escapes everything with {{ }}
    return view('orders.detail', ['order' => $row])->render();
}
```

If you must build the string by hand, escape each value:

```php
public function getExpandedContent(Model $row): string
{
    $items = $row->items
        ->map(fn ($item) => '<li>' . e($item->product->name) . ' × ' . (int) $item->quantity . ': ' . e($item->subtotal) . '</li>')
        ->join('');

    return '<div class="dt-p-3"><h6>Line items for order #' . (int) $row->getKey() . '</h6><ul>' . $items . '</ul></div>';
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
