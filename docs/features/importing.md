# Importing

Upload a CSV file and insert or upsert rows via a modal dialog.

## Setup

Add the `HasImporting` concern and implement `mapImportRow()`:

```php
use Anil\DataTable\Concerns\HasImporting;

class ProductDataTable extends DataTableComponent
{
    use HasImporting;

    /**
     * Map one CSV row (0-indexed columns) to an array ready for insertion.
     * Return null to skip the row silently.
     *
     * @param array<int, string> $row
     */
    public function mapImportRow(array $row, int $lineNumber): ?array
    {
        if (empty($row[0])) {
            return null; // skip blank lines
        }

        return [
            'sku'        => trim($row[0]),
            'name'       => trim($row[1]),
            'unit_price' => (float) $row[2],
            'quantity'   => (int) $row[3],
        ];
    }
}
```

Add a header action to open the modal:

```php
public function headerActions(): array
{
    return [
        HeaderAction::make('import')
            ->label('Import CSV')
            ->icon('bi-upload')
            ->action(fn () => $this->openImportModal()),
    ];
}
```

## How it works

1. The user clicks **Import CSV**: a Bootstrap modal appears with a file picker.
2. They upload a `.csv` file and optionally tick **Skip header row** (default: on).
3. On submit Livewire validates the file (`mimes:csv,txt`, configurable max size), then:
   - Opens a DB transaction.
   - Reads the CSV line by line using PHP's native `fgetcsv`.
   - Calls `mapImportRow()` for each row; `null` skips the row.
   - Bulk-inserts in batches via `Model::insert()`.
4. On success: transaction commits, `$importedCount` is set, success flash shown.
5. On failure: transaction rolls back, `$importError` set, error shown in modal.

## Options

### Skip header row

```php
public bool $importSkipHeader = true;  // default
```

Toggle in the modal or override as a fixed setting.

### File size limit

```php
// config/datatable.php
'import_max_size' => 10240,  // KB: default 10 MB
```

### Upsert instead of insert

```php
public function mapImportRow(array $row, int $lineNumber): ?array
{
    return [
        'sku'        => $row[0],
        'name'       => $row[1],
        'unit_price' => $row[2],
    ];
}

// Override processImport() to use upsert:
public function processImport(): void
{
    // ... validate file, parse CSV ...
    Product::upsert($rows, uniqueBy: ['sku'], update: ['name', 'unit_price']);
}
```

## Validation per row

```php
public function mapImportRow(array $row, int $lineNumber): ?array
{
    $data = [
        'sku'   => trim($row[0] ?? ''),
        'price' => $row[1] ?? null,
    ];

    $validated = validator($data, [
        'sku'   => 'required|string|max:50',
        'price' => 'required|numeric|min:0',
    ])->validate();  // throws on failure: rolls back the whole import

    return $validated;
}
```

## Post-import hook

```php
protected function afterImport(int $importedCount): void
{
    cache()->forget('product-stats');
    $this->dispatch('productsImported', count: $importedCount);
}
```

## CSV format requirements

The importer reads raw column positions (0-indexed). Document the expected format for your users:

| Column | Field | Example |
|---|---|---|
| 0 | SKU | `PROD-001` |
| 1 | Name | `Widget Pro` |
| 2 | Price | `29.99` |
| 3 | Stock | `100` |

::: tip Column headers
Set `importSkipHeader = true` (default) and put column names in row 1 of the CSV. They are ignored during import, only position matters.
:::
