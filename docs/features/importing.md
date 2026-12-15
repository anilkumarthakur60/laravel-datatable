# Importing

Upload a CSV file from a modal and create or update rows, one validated row at a time.

::: warning Import is off by default
`processImport()` is a public Livewire action, which makes it an HTTP endpoint. Importing therefore needs **both**:

1. `'import_enabled' => true` in `config/datatable.php` (the default is `false`), **and**
2. `canImport()` returning `true` for the current user.

`importEnabled()` is the combination of the two. When it is false the toolbar button is not rendered, and
`openImportModal()` / `processImport()` throw an `AuthorizationException` (403) if called directly.
:::

## Setup

Add the `HasImporting` concern and implement `mapImportRow()`:

```php
use Anil\DataTable\Concerns\HasImporting;

class ProductDataTable extends DataTableComponent
{
    use HasImporting;

    public function canImport(): bool
    {
        return auth()->user()?->can('import', Product::class) ?? false;
    }

    /**
     * Map one CSV row to the attributes to save. Return null to skip the row.
     *
     * Note `protected`: it is an extension point, not an endpoint. A public
     * method would be callable straight from the browser.
     *
     * @param array<int, string|null> $row  0-indexed cells of this line
     */
    protected function mapImportRow(array $row, int $lineNumber): ?array
    {
        if (blank($row[0] ?? null)) {
            return null; // skipped, not an error
        }

        return [
            'sku'        => trim($row[0]),
            'name'       => trim($row[1] ?? ''),
            'unit_price' => (float) ($row[2] ?? 0),
            'quantity'   => (int) ($row[3] ?? 0),
        ];
    }
}
```

A table that uses `HasImporting` without implementing `mapImportRow()` throws a `DataTableException` instead of
silently importing nothing.

No header action is needed: when `importEnabled()` is true the toolbar shows an **Import** button that opens the modal.

## What may be written

An import can only write **allow-listed attributes**. The default allow-list is the model's `$fillable`
minus its primary key, and anything outside it is dropped rather than passed to `fill()`.

```php
// Required when the model has an empty $fillable (for example $guarded = [])
protected function importAllowedAttributes(): array
{
    return ['sku', 'name', 'unit_price', 'quantity'];
}
```

If neither the model nor the table declares any, the import fails with a `DataTableException` before reading a row.

## How it works

1. The user clicks **Import**: a modal appears with a file picker and a **Skip header row** checkbox (on by default).
2. On submit the upload is validated: `required|file`, extension `csv`/`txt`, a CSV/text MIME type sniffed from the
   content, and a maximum size of `import_max_size` KB.
3. The file is read line by line. Blank lines are skipped, a UTF-8 BOM is stripped, and short rows are padded to the header width.
4. For **each row**:
   - `mapImportRow()` turns the cells into attributes (`null` skips the row),
   - the attributes are validated against `importRules()` (if you defined any),
   - the row is saved **inside its own database transaction**.
5. Rows that fail are recorded and the import **continues with the next row**.
6. The result is shown in the modal, the cache is invalidated and the table returns to page 1.

There is **no single transaction around the file** and rows are **not bulk-inserted**: one bad row never discards the
good ones. A file with a trailing blank line or a typo on row 40 still imports the other rows.

### Create or update

- A mapped row **without** the model's primary key is **created**.
- A mapped row **with** the primary key **updates** that record, but only after the key has been re-read through the
  table's `query()`. An import file cannot edit a row the table would never show.
- A created row is checked against `query()` afterwards; if it would land outside the table's scope the row is rejected.
  Turn that off with `importVerifiesRowScope()` for tables whose scope depends on something an import cannot set.

```php
protected function mapImportRow(array $row, int $lineNumber): ?array
{
    return [
        'id'    => $row[0] ?: null,   // present: update that product; empty: create a new one
        'name'  => $row[1],
        'price' => $row[2],
    ];
}
```

There is no upsert-by-column: to match on a business key such as `sku`, look the id up inside `mapImportRow()`
(for example `Product::where('sku', $row[0])->value('id')`) and return it as `id`.

## Validation

Declare rules for every mapped row. A failing row is rejected and reported; the rest continue.

```php
protected function importRules(): array
{
    return [
        'sku'        => ['required', 'string', 'max:50'],
        'unit_price' => ['required', 'numeric', 'min:0'],
    ];
}
```

Throwing a `ValidationException` from `mapImportRow()` or overriding `validateImportRow()` rejects just that row too.

## Stopping at the first error

```php
protected function importStopsOnError(): bool
{
    return true;   // default: false
}
```

Rows saved before the failure stay saved, because each row has its own transaction.

## Using header names instead of positions

```php
protected function mapImportRow(array $row, int $lineNumber): ?array
{
    $data = $this->importRowByHeader($row);   // ['sku' => 'PROD-001', 'name' => 'Widget', ...]

    return [
        'sku'  => $data['sku'] ?? null,
        'name' => $data['name'] ?? null,
    ];
}
```

Header names come from the first row, so leave **Skip header row** ticked. They are trimmed, a stray BOM is removed,
blank headers are given a name and duplicates are made unique.

## Results and limits

| Property | |
|---|---|
| `$importedCount` | Rows saved |
| `$importSkippedCount` | Rows skipped (`null` from `mapImportRow()`, or blank) |
| `$importErrors` | `[['line' => 7, 'message' => '...'], ...]`, capped |
| `$importError` | A summary such as "12 row(s) imported, 3 row(s) could not be imported." |

```php
// config/datatable.php
'import_enabled'    => false,   // must be true to import at all
'import_max_size'   => 10240,   // upload limit in KB (10 MB)
'max_import_rows'   => 5000,    // rows processed per file; <= 0 removes the cap
'max_import_errors' => 25,      // per-row errors kept for the report
'csv_delimiter'     => ',',
```

When a file has more rows than `max_import_rows`, only the first rows are imported and the modal says so.

When at least one row is saved the component dispatches the browser event `datatable:import-complete` with the
`count`, which you can listen for:

```blade
<div x-on:datatable:import-complete.window="alert($event.detail.count + ' imported')"></div>
```

## Other formats

The parser is a swappable service. Bind your own `Importer` and `processImport()` will use it:

```php
use Anil\DataTable\Contracts\Importer;

$this->app->bind(Importer::class, XlsxImporter::class);
```

The uploaded file is deleted as soon as it has been processed, because it may contain personal data.

## CSV format

`mapImportRow()` receives cells by position, so document the expected layout for your users:

| Column | Field | Example |
|---|---|---|
| 0 | SKU | `PROD-001` |
| 1 | Name | `Widget Pro` |
| 2 | Price | `29.99` |
| 3 | Stock | `100` |
