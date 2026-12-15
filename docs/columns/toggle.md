# ToggleColumn

Renders an on/off switch in the cell. Clicking it calls a method on your component.

::: danger The handler is a public endpoint
The method a toggle calls is an ordinary **public Livewire method**, so the browser can call it directly with any id.
It must **authorize the row and validate the change itself**. Rendering the switch, hiding it, or disabling it is
not a permission check. Always load the row with `resolveRowInScope()` (it re-reads the row through `query()`).
:::

## Basic usage

```php
use Anil\DataTable\Columns\ToggleColumn;

ToggleColumn::make('is_active')
    ->label('Active'),
```

By default the switch calls `toggle` + the studly-cased last segment of the column name, so `is_active` calls
`toggleIsActive($id)`. For a relation column such as `author.active` it calls `toggleActive($id)`.

Write the handler on your component:

```php
use Illuminate\Support\Facades\Gate;

public function toggleIsActive(int $id): void
{
    $user = $this->resolveRowInScope($id);   // scoped through query(); null if it is not in this table

    if ($user === null) {
        return;
    }

    Gate::authorize('update', $user);

    $user->update(['is_active' => ! $user->is_active]);

    $this->invalidateCache();
}
```

## Options

### Choose the method

```php
ToggleColumn::make('is_active')
    ->method('setActive'),    // must be a valid PHP method name, otherwise an InvalidArgumentException is thrown
```

### Colors and labels

```php
ToggleColumn::make('is_active')
    ->onColor('success')      // default: success
    ->offColor('secondary')   // default: secondary
    ->onLabel('Active')       // default: Active
    ->offLabel('Inactive'),   // default: Inactive
```

The label is the accessible name of the switch for the current state.

### Disable the switch for some rows

```php
ToggleColumn::make('is_active')
    ->disabledUsing(fn ($row) => $row->isOwner()),
```

This only changes the UI. Enforce the same rule inside the handler.

## Reading the state

A boolean is used as is, and `null` or an empty string is off. Strings are read with PHP's boolean filter, so `'1'`,
`'true'`, `'on'` and `'yes'` are on and `'0'`, `'false'`, `'off'` and `'no'` are off. Any other value follows PHP truthiness.

## Full example

```php
ToggleColumn::make('is_published')
    ->label('Published')
    ->method('togglePublished')
    ->onLabel('Published')
    ->offLabel('Draft')
    ->disabledUsing(fn ($post) => $post->locked)
    ->sortable(),
```
