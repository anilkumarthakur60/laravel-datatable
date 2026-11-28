# ColorColumn

Renders a hex color value as a visual swatch with optional hex code label.

## Basic usage

```php
use Anil\DataTable\Columns\ColorColumn;

ColorColumn::make('brand_color')
    ->label('Brand Color'),
```

The stored value should be a hex color string, with or without `#` (e.g. `#3b82f6` or `3b82f6`).

## Options

### Swatch size

```php
ColorColumn::make('color')
    ->size(32),             // pixels (default: 20)
```

### Circle shape

```php
ColorColumn::make('color')
    ->circular(),           // rounded-circle swatch
```

### Hide hex code

```php
ColorColumn::make('color')
    ->showHex(false),       // swatch only, no text
```

## Full example

```php
ColorColumn::make('label_color')
    ->label('Color')
    ->size(24)
    ->circular()
    ->showHex(true),
```

## Data format

The column reads the raw attribute value. Both `#ff5733` and `ff5733` are normalized automatically.
