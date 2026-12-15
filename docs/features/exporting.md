# Exporting

Download the current filtered, searched and sorted result set as a CSV file.

## Quick setup

Exporting is on by default and needs no header action: the toolbar shows an **Export** button whenever
`exportEnabled()` is true (`datatable.export_enabled` is `true` **and** `canExport()` returns `true`).

```php
public function canExport(): bool
{
    return auth()->user()?->can('export', Order::class) ?? false;
}
```

`canExport()` is the real gate. Livewire exposes every public method, so hiding the button does nothing:
the download is one request away, and `exportCsv()` re-checks `exportEnabled()` and throws an
`AuthorizationException` (403) when it is false.

## How it works

`exportCsv()` is a `#[Renderless]` Livewire action that:

1. Builds the same query the table uses, so search, filters, column search and sorting all apply.
2. Pulls rows a chunk at a time (`export_chunk_size`, default `500`) and converts each record to strings before
   reading the next, so **row memory is bounded**.
3. Appends the primary key to the `ORDER BY`, so chunking over a non-unique sort column cannot duplicate or drop rows.
4. Eager-loads the relations referenced by dotted column names (`author.name`), so rows do not fire their own queries.
5. Writes a UTF-8 BOM, CRLF line endings and one header row, taken from the exported columns' labels.
6. Stops after `max_export_rows` rows.

## Large exports: the download is buffered

::: warning Browser downloads are not streamed
When the download is triggered from a Livewire action, Livewire runs the response inside an output buffer and
base64-encodes the **whole file** into its JSON response. Peak memory is therefore roughly **2.5x the file size**,
however the file was produced. Row reading is chunked, but the file is not streamed to the browser.
:::

That is why `max_export_rows` is a real safety limit rather than a formality:

```php
// config/datatable.php
'max_export_rows' => 5000,   // default. A value <= 0 removes the cap: only do that with a queue.
'export_chunk_size' => 500,
```

Rows beyond the cap are **not** exported; the file simply stops at the limit. For anything larger, do not raise
the cap: write the file in a queued job to a disk and give the user a temporary signed URL.

```php
// 1. A header action that queues the job. The action takes a method NAME.
HeaderAction::make('export_all')
    ->label('Export everything')
    ->can('export', passRow: false)
    ->action('queueExport'),

// 2. The handler: authorize, then hand the filters to a job.
public function queueExport(): void
{
    Gate::authorize('export', Order::class);

    ExportOrders::dispatch(auth()->id(), $this->activeFilters, $this->search);

    $this->dispatch('notify', message: 'We will email you a download link.');
}
```

Inside the job, use `->lazy()` / `->cursor()` and write to a file on a disk (for example with `fputcsv` or
`openspout`), then notify the user with `Storage::temporaryUrl()`. For CSV, reuse `config('datatable.csv_*')`.

## Which columns are exported

By default the file matches the table on screen: the **visible** columns, in order. Columns the user hid with the
column toggle are left out. A column's own flag overrides visibility:

```php
TextColumn::make('actions_menu')->exportable(false),   // visible on screen, kept out of the file
TextColumn::make('internal_ref')->hidden()->exportable(), // not on screen, included in the file
```

Override `exportColumns()` on the component for full control:

```php
protected function exportColumns(): array
{
    return array_values(array_filter($this->columns(), fn ($column) => $column->getName() !== 'avatar'));
}
```

## Cell values

Each cell is converted to text so nothing is silently lost:

| Value | Exported as |
|---|---|
| `null` | empty cell |
| `true` / `false` | `1` / `0` |
| `DateTimeInterface` | `datatable.csv_date_format` in `datatable.timezone` (sortable, re-importable) |
| `BackedEnum` / `UnitEnum` | its value / its name |
| `Collection`, `Arrayable`, `JsonSerializable` | converted to an array first |
| list array | items joined with `, ` |
| associative array | JSON |
| `Stringable` object | its string form |

The value is the column's `getValue()`, so `->formatUsing()` on a column changes what is exported too.

### Formula injection

`csv_escape_formulas` (default `true`) neutralises cells that start with `=`, `+`, `-`, `@`, a tab or a carriage
return, so a stored `=HYPERLINK(...)` cannot run when the file is opened in a spreadsheet.

## Filename

```php
// Per table: a public, locked property on the component
#[Locked]
public string $exportFilename = 'orders';

// Or for every table
// config/datatable.php
'export_filename' => 'export',
```

The name is sanitised and a `.csv` extension is added. If the property is empty, the config value is used.

## Configuration

| Key | Default | |
|---|---|---|
| `export_enabled` | `true` | Master switch for the export UI and `exportCsv()` |
| `export_filename` | `'export'` | Default base name |
| `export_chunk_size` | `500` | Rows read per chunk |
| `max_export_rows` | `5000` | Hard cap for the synchronous download |
| `csv_delimiter` / `csv_encoding` | `,` / `UTF-8` | CSV dialect |
| `csv_date_format` | `Y-m-d H:i:s` | How dates are written |
| `csv_escape_formulas` | `true` | Formula-injection protection |

## XLSX, PDF and other formats

The format is a swappable service. Bind your own `Exporter` and `exportCsv()` will use it; no other change is needed.

```php
use Anil\DataTable\Contracts\Exporter;

$this->app->bind(Exporter::class, XlsxExporter::class);
```

See `Anil\DataTable\Contracts\Exporter` for the interface, and `Anil\DataTable\Support\CsvExporter` for the
bundled implementation. The same buffering limit applies to any exporter returned from a Livewire action.
