<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Anil\DataTable\Contracts\Exporter;
use Anil\DataTable\Support\CsvExporter;
use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Generator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use JsonSerializable;
use Livewire\Attributes\Renderless;
use ReflectionMethod;
use ReflectionNamedType;
use Stringable;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use UnitEnum;

/**
 * Export the table's current result set.
 *
 * This trait knows *what* to export, which columns, which rows, in which order,
 * under which authorization, and delegates *how* to write it to an
 * {@see Exporter} resolved from the container. That seam is what lets a host app
 * register an XLSX writer without editing the package.
 *
 * Two limits are worth stating plainly, because the previous implementation
 * claimed otherwise:
 *
 * - The export is **not** streamed to the browser when it is triggered from a
 *   Livewire action. Livewire's download effect runs the response callback inside
 *   an output buffer and base64-encodes the whole result into its JSON response,
 *   so peak memory is roughly 2.5× the file size no matter how the file is
 *   produced. `datatable.max_export_rows` is therefore a real safety limit, not a
 *   formality. For genuinely large exports, dispatch a queued job that writes to
 *   a disk and hand the user a temporary signed URL.
 * - Row memory *is* bounded: rows are pulled a chunk at a time and each record is
 *   converted to strings and released before the next one is read.
 */
trait HasExporting
{
    /**
     * Override to gate CSV export.
     *
     * Livewire exposes every public method as a callable action, so hiding the
     * export button does nothing: the download is one POST away. This is the only
     * check that stops it.
     */
    public function canExport(): bool
    {
        return true;
    }

    /**
     * Whether the export UI should be offered at all (config + authorization).
     *
     * Views should consult this rather than rendering the button unconditionally.
     */
    public function exportEnabled(): bool
    {
        return (bool) config('datatable.export_enabled', true) && $this->canExport();
    }

    /**
     * Stream the current result set as CSV.
     *
     * Kept as the public entry point the views (and host apps) already call. The
     * return type widened from `StreamedResponse` to its parent `Response` so a
     * user-registered exporter is free to return a different response kind; the
     * bundled CSV exporter still returns a `StreamedResponse`.
     *
     * @throws AuthorizationException when export is disabled or not permitted
     */
    #[Renderless]
    public function exportCsv(): Response
    {
        if (! $this->exportEnabled()) {
            throw new AuthorizationException('DataTable export is not permitted.');
        }

        return $this->exporter()->export(
            $this->exportRows(),
            $this->exportHeadings(),
            $this->exportBaseFilename(),
        );
    }

    /**
     * The exporter used to write the file.
     *
     * Resolved through the container so `Exporter::class` can be rebound to an
     * XLSX/ODS implementation, with the CSV writer as the default.
     */
    protected function exporter(): Exporter
    {
        if (app()->bound(Exporter::class)) {
            /** @var Exporter $exporter */
            $exporter = app(Exporter::class);

            return $exporter;
        }

        return app(CsvExporter::class);
    }

    /**
     * Columns included in the export. Defaults to what is on screen, so the file
     * matches the table the user is looking at, including columns they toggled
     * off. A column's own `->exportable()` flag wins over visibility, so a visible
     * column can be kept out of the file and a hidden one put into it.
     *
     * @return array<int, Column>
     */
    protected function exportColumns(): array
    {
        return array_values(array_filter(
            $this->columns(),
            fn (Column $column): bool => $column->isExportable(
                ! $column->isHidden() && ! $this->isColumnHidden($column->getName()),
            ),
        ));
    }

    /**
     * Header labels for the export, in column order.
     *
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return array_map(
            static fn (Column $column): string => $column->getLabel(),
            $this->exportColumns(),
        );
    }

    /**
     * Filename (without extension) for the downloaded file.
     *
     * Reads `$exportFilename`, declared by the component this trait is mixed
     * into; `config()` returns mixed, so that one still needs checking.
     */
    protected function exportBaseFilename(): string
    {
        if (trim($this->exportFilename) !== '') {
            return $this->exportFilename;
        }

        $configured = config('datatable.export_filename', 'export');

        return is_string($configured) && trim($configured) !== '' ? $configured : 'export';
    }

    /**
     * The rows to export, one array of cell strings at a time.
     *
     * A generator, not an array: the whole point is that the result set never
     * exists in memory at once.
     *
     * Three things happen here that the naive version got wrong:
     * - the primary key is appended to the ORDER BY, because offset-based chunking
     *   over a non-unique sort column silently duplicates and drops rows;
     * - relations referenced by dotted column names are eager-loaded, otherwise
     *   every exported row fires its own SELECT;
     * - the row cap is enforced by counting, because `lazy()` rewrites the query's
     *   LIMIT on every chunk and would discard an outer `limit()`.
     *
     * @return Generator<int, array<int, string>>
     */
    protected function exportRows(): Generator
    {
        $columns = $this->exportColumns();
        $maxRows = $this->maxExportRows();
        $chunkSize = max(1, (int) config('datatable.export_chunk_size', 500));

        $query = $this->buildQuery();

        $eagerLoads = $this->exportEagerLoads($columns);

        if ($eagerLoads !== []) {
            $query->with($eagerLoads);
        }

        $query->orderBy($this->getModel()->getQualifiedKeyName());

        $emitted = 0;

        foreach ($query->lazy($chunkSize) as $row) {
            yield array_map(
                fn (Column $column): string => $this->exportCellValue($column, $row),
                $columns,
            );

            $emitted++;

            if ($maxRows > 0 && $emitted >= $maxRows) {
                return;
            }
        }
    }

    /**
     * Hard cap on exported rows.
     *
     * A non-positive value means "no cap": deliberately, because the previous
     * behaviour of `0` was a valid CSV containing nothing but a header row, which
     * looked like an empty table rather than a misconfiguration.
     */
    protected function maxExportRows(): int
    {
        return (int) config('datatable.max_export_rows', 5000);
    }

    /**
     * One cell's exported text.
     *
     * A column that implements `toExportValue()` formats its own value (so the
     * file matches the screen for dates, money, booleans and tags); everything
     * else falls back to the generic caster.
     */
    protected function exportCellValue(Column $column, Model $row): string
    {
        if (method_exists($column, 'toExportValue')) {
            return (string) $column->toExportValue($row);
        }

        return $this->castValueForCsv($column->getValue($row));
    }

    /**
     * Relation paths to eager-load for the exported columns, derived from dotted
     * column names (`author.name` → `author`).
     *
     * Each segment is verified by reflection rather than `method_exists()`: a
     * column named after a plain model method (`save`) must never cause that
     * method to be called, and a dotted name that is a JSON path rather than a
     * relation must not become an invalid `with()`.
     *
     * @param array<int, Column> $columns
     *
     * @return array<int, string>
     */
    protected function exportEagerLoads(array $columns): array
    {
        $model = $this->getModel();

        /** @var array<string, string> $paths */
        $paths = [];

        foreach ($columns as $column) {
            $name = $column->getName();

            if (! str_contains($name, '.')) {
                continue;
            }

            $path = Str::beforeLast($name, '.');

            if ($path !== '' && ! isset($paths[$path]) && $this->isRelationPath($model, $path)) {
                $paths[$path] = $path;
            }
        }

        return array_values($paths);
    }

    /**
     * Generic value → CSV text conversion, used for columns that do not format
     * their own export value.
     *
     * Everything here exists because the value silently became an empty cell
     * before: `false` was indistinguishable from `NULL`, a `Collection` or a
     * value object exported as nothing at all, and a nested array raised
     * "Array to string conversion" *into the CSV byte stream*.
     */
    protected function castValueForCsv(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        // Before is_scalar(): (string) false is '', which is the same cell as NULL.
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value instanceof DateTimeInterface) {
            return $this->formatDateForCsv($value);
        }

        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif ($value instanceof JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        if (is_array($value)) {
            if (! array_is_list($value)) {
                return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            return implode(', ', array_map(
                fn (mixed $item): string => $this->castValueForCsv($item),
                $value,
            ));
        }

        if ($value instanceof Stringable || (is_object($value) && method_exists($value, '__toString'))) {
            return (string) $value;
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Dates export in a sortable, re-importable format by default: a CSV is read
     * by machines as often as by people, and `d M Y` cannot be parsed back. Set
     * `datatable.csv_date_format` to change it; `datatable.timezone` is honoured.
     */
    protected function formatDateForCsv(DateTimeInterface $value): string
    {
        $format = config('datatable.csv_date_format', 'Y-m-d H:i:s');
        $format = is_string($format) && $format !== '' ? $format : 'Y-m-d H:i:s';

        $timezone = config('datatable.timezone');

        if (is_string($timezone) && $timezone !== '') {
            try {
                $value = DateTimeImmutable::createFromInterface($value)
                    ->setTimezone(new DateTimeZone($timezone));
            } catch (Throwable) {
                // An invalid timezone in config must not break the download.
            }
        }

        return $value->format($format);
    }

    /** Whether every segment of a dotted path resolves to an Eloquent relation. */
    private function isRelationPath(Model $model, string $path): bool
    {
        $current = $model;

        foreach (explode('.', $path) as $segment) {
            if (! $this->declaresRelation($current, $segment)) {
                return false;
            }

            /** @var Relation<Model, Model, mixed> $relation */
            $relation = $current->{$segment}();
            $current = $relation->getRelated();
        }

        return true;
    }

    /**
     * A relation is only assumed when the method is public, takes no required
     * arguments and *declares* a Relation return type, so nothing is invoked to
     * find out.
     */
    private function declaresRelation(Model $model, string $segment): bool
    {
        if ($segment === '' || ! method_exists($model, $segment)) {
            return false;
        }

        $method = new ReflectionMethod($model, $segment);

        if (! $method->isPublic() || $method->isStatic() || $method->getNumberOfRequiredParameters() > 0) {
            return false;
        }

        $type = $method->getReturnType();

        return $type instanceof ReflectionNamedType
            && ! $type->isBuiltin()
            && is_a($type->getName(), Relation::class, true);
    }
}
