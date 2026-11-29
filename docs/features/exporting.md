# Exporting

Stream a CSV download of the current filtered/searched result set with a single button click.

## Quick setup

`HasExporting` is included by default. Add a header action to expose the button:

```php
use Anil\DataTable\Actions\HeaderAction;

public function headerActions(): array
{
    return [
        HeaderAction::make('export')
            ->label('Export CSV')
            ->icon('bi-download')
            ->action(fn () => $this->exportCsv()),
    ];
}
```

## How it works

`exportCsv()` returns a `StreamedResponse` that:

1. Clones the current query (same WHERE clauses as the main table: search, filters, column search all apply).
2. Streams rows in chunks (`config('datatable.export_chunk_size', 500)`) so memory stays constant regardless of result set size.
3. Writes headers from `columns()`: respecting `->label()` overrides.
4. Skips columns where `->isVisible()` returns `false`.
5. Casts values: `DateTimeInterface` → formatted string, `BackedEnum` → value, `UnitEnum` → name, arrays → JSON.

## Filename

```php
protected function exportFilename(): string
{
    return 'export-'.now()->format('Y-m-d').'.csv';
}
```

Override in your component:

```php
protected function exportFilename(): string
{
    return 'orders-'.now()->format('Y-m-d-His').'.csv';
}
```

## Excluding columns from export

```php
TextColumn::make('actions')
    ->excludeFromExport(),

ImageColumn::make('avatar')
    ->excludeFromExport(),
```

## Custom cell rendering for export

```php
TextColumn::make('status')
    ->exportUsing(fn ($value, $row) => strtoupper($value)),
```

## Row limit

Prevent accidental huge exports:

```php
// config/datatable.php
'max_export_rows' => 50_000,
```

When the result set exceeds this limit the export throws a `DataTableException` and a flash error is shown.

## Chunk size

```php
// config/datatable.php
'export_chunk_size' => 500,
```

Larger chunks are faster but use more memory per iteration. 500 is a safe default for most setups.

## Custom export logic

Override `buildExportQuery()` if you need a different query than the table uses:

```php
protected function buildExportQuery(): Builder
{
    return parent::buildExportQuery()->with('customer');
}
```

## XLSX / PDF

The built-in exporter writes plain CSV. For Excel or PDF:

1. Install `maatwebsite/excel` or `barryvdh/laravel-dompdf`.
2. Override `exportCsv()` (or add a separate header action) and call the third-party package from there.
3. `buildExportQuery()` gives you the correctly filtered builder to hand off.

```php
use Maatwebsite\Excel\Facades\Excel;

public function exportXlsx()
{
    return Excel::download(
        new OrdersExport($this->buildExportQuery()),
        'orders.xlsx'
    );
}
```
