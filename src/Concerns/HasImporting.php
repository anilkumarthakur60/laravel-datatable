<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Contracts\Importer;
use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Support\CsvImporter;
use Anil\DataTable\Support\ImportOptions;
use Anil\DataTable\Support\ImportResult;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use ReflectionMethod;
use SplFileInfo;
use Throwable;

/**
 * Import records from an uploaded CSV.
 *
 * Import writes to the database, so this trait's job is mostly saying no:
 *
 * - `processImport()` is a public Livewire action, i.e. an HTTP endpoint. It is
 *   gated by `datatable.import_enabled` (which the previous version never read,
 *   so a developer who set it to `false` still had a live import endpoint) *and*
 *   by an overridable {@see canImport()} authorization hook.
 * - `mapImportRow()` is `protected`. As a public method it was itself callable by
 *   name, which handed an attacker the developer's mapper: typically a
 *   `firstOrCreate`, with no file, no validation and no transaction.
 * - Mapped attributes are filtered through an allow-list before they reach a
 *   model, so a header-driven mapper cannot smuggle `is_admin` or a chosen `id`.
 * - Rows that address an existing record are re-resolved through the table's own
 *   `query()` (the {@see ResolvesRows} seam), so an import cannot reach outside
 *   the table's scope, and a newly created row is verified to land inside it.
 *
 * Failures are contained per row: one bad line is reported against its line
 * number and the rest of the file still imports.
 */
trait HasImporting
{
    use WithFileUploads;

    /**
     * The uploaded file.
     *
     * Left `mixed` on purpose: `wire:model` assigns a `TemporaryUploadedFile`,
     * but host apps and tests legitimately assign a plain `UploadedFile`, and a
     * typed property would turn either of those into a TypeError on the wire.
     * {@see openImportStream()} narrows it safely instead.
     */
    public mixed $importFile = null;

    #[Locked]
    public bool $showImportModal = false;

    #[Locked]
    public int $importedCount = 0;

    /** Human-readable summary of the last failure, if any. Rendered by the view. */
    #[Locked]
    public string $importError = '';

    /**
     * Per-row failures from the last run, for a detailed report.
     *
     * @var array<int, array{line: int, message: string}>
     */
    #[Locked]
    public array $importErrors = [];

    /** Rows the mapper declined, plus blank lines. */
    #[Locked]
    public int $importSkippedCount = 0;

    public bool $importSkipHeader = true;

    /**
     * Header labels of the file currently being imported, normalised.
     *
     * Available to {@see mapImportRow()} via {@see importRowByHeader()}.
     *
     * @var array<int, string>
     */
    protected array $importHeaders = [];

    /** Override to gate CSV import. */
    public function canImport(): bool
    {
        return true;
    }

    /**
     * Whether the import UI should be offered at all (config + authorization).
     *
     * Views should consult this rather than testing for the trait's presence.
     */
    public function importEnabled(): bool
    {
        return (bool) config('datatable.import_enabled', false) && $this->canImport();
    }

    /** @throws AuthorizationException */
    public function openImportModal(): void
    {
        $this->assertImportAllowed();

        $this->showImportModal = true;
        $this->resetImportState();
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->deleteImportFile();
        $this->resetImportState();
    }

    /**
     * Read the uploaded file and persist its rows.
     *
     * @throws AuthorizationException when import is disabled or not permitted
     * @throws DataTableException when the table is not configured for import
     */
    public function processImport(): void
    {
        $this->assertImportAllowed();

        if (! $this->hasCustomImportMapper()) {
            throw DataTableException::importMapNotImplemented(static::class);
        }

        // Checked once, before a single row is read: an empty allow-list is a
        // configuration error, not a per-row failure.
        $this->importAttributeAllowList();

        $this->resetImportState();

        $this->validate($this->importValidationRules());

        $stream = $this->openImportStream();

        if ($stream === null) {
            $this->importError = $this->importMessage(
                'import_file_unreadable',
                [],
                'The uploaded file could not be read. Please try uploading it again.',
            );

            return;
        }

        try {
            $result = $this->importer()->import(
                $stream,
                $this->persistImportRow(...),
                $this->importOptions(),
            );
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }

            // The upload may contain PII and Livewire's own janitor only sweeps
            // files older than a day, and only when something else is uploaded.
            $this->deleteImportFile();
        }

        $this->applyImportResult($result);
    }

    /**
     * Map one CSV row to a model attribute array; return null to skip the row.
     *
     * Protected, not public: this is an extension point, not an endpoint.
     *
     * @param array<int, string|null> $row
     *
     * @return array<string, mixed>|null
     */
    protected function mapImportRow(array $row, int $lineNumber): ?array
    {
        return null;
    }

    /**
     * Validation rules for the upload.
     *
     * `extensions` checks the actual filename and `mimetypes` the sniffed type:
     * `mimes:csv` alone rejects plenty of real CSVs, because it compares the
     * guessed extension of a text/plain file against `csv`.
     *
     * @return array<string, string>
     */
    protected function importValidationRules(): array
    {
        $maxSize = max(1, (int) config('datatable.import_max_size', 10240));

        return [
            'importFile' => 'required|file|extensions:csv,txt|mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel|max:' . $maxSize,
        ];
    }

    /** The parser used to read the upload; rebind `Importer::class` to change format. */
    protected function importer(): Importer
    {
        if (app()->bound(Importer::class)) {
            /** @var Importer $importer */
            $importer = app(Importer::class);

            return $importer;
        }

        return app(CsvImporter::class);
    }

    protected function importOptions(): ImportOptions
    {
        $delimiter = config('datatable.csv_delimiter', ',');

        return new ImportOptions(
            delimiter: is_string($delimiter) && strlen($delimiter) === 1 ? $delimiter : ',',
            skipHeader: $this->importSkipHeader,
            maxRows: (int) config('datatable.max_import_rows', 5000),
            maxErrors: max(0, (int) config('datatable.max_import_errors', 25)),
            stopOnError: $this->importStopsOnError(),
        );
    }

    /**
     * Whether the first failing row aborts the run.
     *
     * Defaults to false: the previous all-or-nothing transaction discarded every
     * good row because of one bad one, which for a spreadsheet export with a
     * trailing blank line meant losing the whole file's worth of work.
     */
    protected function importStopsOnError(): bool
    {
        return false;
    }

    /**
     * Map, validate and persist one row. Returns false when the row was skipped.
     *
     * @param array<int, string|null> $row
     * @param array<int, string> $headers
     */
    protected function persistImportRow(array $row, int $lineNumber, array $headers): bool
    {
        $this->importHeaders = $headers;

        $attributes = $this->mapImportRow($row, $lineNumber);

        if ($attributes === null || $attributes === []) {
            return false;
        }

        return $this->saveImportRow($this->validateImportRow($attributes, $lineNumber), $lineNumber);
    }

    /**
     * Override to validate a mapped row before it is persisted. Throwing (or
     * failing validation) rejects just this row.
     *
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    protected function validateImportRow(array $attributes, int $lineNumber): array
    {
        $rules = $this->importRules();

        if ($rules === []) {
            return $attributes;
        }

        /** @var array<string, mixed> $validated */
        $validated = validator($attributes, $rules)->validate();

        return $validated;
    }

    /**
     * Validation rules applied to every mapped row. Empty by default.
     *
     * @return array<string, mixed>
     */
    protected function importRules(): array
    {
        return [];
    }

    /**
     * Persist one mapped row inside its own transaction.
     *
     * A row that carries the model's primary key updates that record, but only
     * after the key has been re-read through the table's `query()`, so an import
     * file cannot be used to edit rows the table would never show. A row without
     * a key is created and then checked to be inside the same scope, so an import
     * cannot create records the table cannot see either.
     *
     * @param array<string, mixed> $attributes
     */
    protected function saveImportRow(array $attributes, int $lineNumber): bool
    {
        $model = $this->getModel();
        $keyName = $model->getKeyName();
        $key = $attributes[$keyName] ?? null;
        $writable = $this->filterImportAttributes($attributes);

        if ($writable === []) {
            return false;
        }

        return (bool) DB::transaction(function () use ($key, $writable, $lineNumber): bool {
            if ($key !== null) {
                $existing = $this->resolveRowInScope($key);

                if ($existing === null) {
                    throw $this->importRowRejected($lineNumber, 'refers to a record this table cannot access');
                }

                $existing->fill($writable)->save();

                return true;
            }

            $class = $this->model();

            /** @var Model $record */
            $record = new $class;
            $record->fill($writable)->save();

            if ($this->importVerifiesRowScope() && $this->resolveRowInScope($record->getKey()) === null) {
                throw $this->importRowRejected($lineNumber, 'would create a record outside this table');
            }

            return true;
        });
    }

    /**
     * Whether a newly created row must be visible through the table's `query()`.
     *
     * Turn off for tables whose scope depends on something an import cannot set
     * (an approval flag written by a later workflow step, say).
     */
    protected function importVerifiesRowScope(): bool
    {
        return true;
    }

    /**
     * Restrict a mapped row to the attributes an import may write.
     *
     * The primary key is never writable: it is used to *locate* a record, never
     * to choose one. Anything outside the allow-list is dropped rather than
     * handed to `fill()`, because `$guarded = []` models fill everything.
     *
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    protected function filterImportAttributes(array $attributes): array
    {
        return Arr::only($attributes, $this->importAttributeAllowList());
    }

    /**
     * Attributes an import is allowed to write. Defaults to the model's
     * `$fillable` minus its primary key.
     *
     * @throws DataTableException when neither the model nor the table declares one
     *
     * @return array<int, string>
     */
    protected function importAttributeAllowList(): array
    {
        $model = $this->getModel();
        $keyName = $model->getKeyName();

        $declared = array_map(
            static fn (mixed $attribute): string => is_scalar($attribute) ? (string) $attribute : '',
            $this->importAllowedAttributes(),
        );

        $allowed = array_values(array_unique(array_filter(
            $declared,
            static fn (string $attribute): bool => $attribute !== '' && $attribute !== $keyName,
        )));

        if ($allowed === []) {
            throw DataTableException::importAttributesNotAllowlisted(static::class, $model::class);
        }

        return $allowed;
    }

    /**
     * Override to declare exactly which attributes an import may write: required
     * for models with an empty `$fillable`.
     *
     * @return array<int, string>
     */
    protected function importAllowedAttributes(): array
    {
        return $this->getModel()->getFillable();
    }

    /**
     * The current file's row keyed by its (normalised) header labels, for mappers
     * that would rather not count columns.
     *
     * @param array<int, string|null> $row
     *
     * @return array<string, string|null>
     */
    protected function importRowByHeader(array $row): array
    {
        /** @var array<string, string|null> $keyed */
        $keyed = [];

        foreach ($this->importHeaders as $index => $header) {
            $keyed[$header] = $row[$index] ?? null;
        }

        return $keyed;
    }

    /**
     * Publish the outcome to the component's state.
     *
     * The modal deliberately stays open on success: it is where the success
     * banner lives, and closing it first meant the message could never be seen.
     */
    protected function applyImportResult(ImportResult $result): void
    {
        $this->importedCount = $result->imported;
        $this->importSkippedCount = $result->skipped;
        $this->importErrors = $result->errors;
        $this->importError = $this->summariseImportResult($result);

        if ($result->imported === 0) {
            return;
        }

        // Both come from DataTableComponent, which this trait already requires
        // unconditionally: saveImportRow() calls getModel() for every row.
        $this->invalidateCache();
        $this->resetPage();

        $this->dispatch('datatable:import-complete', count: $result->imported);
    }

    protected function summariseImportResult(ImportResult $result): string
    {
        if ($result->truncated) {
            return $this->importMessage(
                'import_truncated',
                ['count' => (string) $result->imported],
                'Only the first :count row(s) were imported; the file exceeds the configured limit.',
            );
        }

        if ($result->failed > 0) {
            return $this->importMessage(
                'import_partial',
                ['imported' => (string) $result->imported, 'failed' => (string) $result->failed],
                ':imported row(s) imported, :failed row(s) could not be imported.',
            );
        }

        return '';
    }

    /**
     * Open a readable stream for the upload.
     *
     * `readStream()` rather than `getRealPath()`: the latter returns an object key
     * on an S3/GCS temporary-upload disk, so `fopen()` fails and every import dies
     * with a generic message.
     *
     * @return resource|null
     */
    protected function openImportStream(): mixed
    {
        $file = $this->importFile;

        if ($file instanceof TemporaryUploadedFile) {
            $stream = $file->readStream();

            return is_resource($stream) ? $stream : null;
        }

        if ($file instanceof SplFileInfo) {
            $path = $file->getRealPath();
            $handle = is_string($path) && $path !== '' ? @fopen($path, 'rb') : false;

            return $handle === false ? null : $handle;
        }

        return null;
    }

    protected function deleteImportFile(): void
    {
        $file = $this->importFile;

        if ($file instanceof TemporaryUploadedFile) {
            try {
                $file->delete();
            } catch (Throwable) {
                // Best effort: a missing temp file must not fail the import.
            }
        }

        $this->importFile = null;
    }

    protected function resetImportState(): void
    {
        $this->importedCount = 0;
        $this->importSkippedCount = 0;
        $this->importError = '';
        $this->importErrors = [];
        $this->importHeaders = [];
    }

    /** @throws AuthorizationException */
    protected function assertImportAllowed(): void
    {
        if (! $this->importEnabled()) {
            throw new AuthorizationException('DataTable import is not permitted.');
        }
    }

    /**
     * Reject a single row without leaking anything about the query behind it.
     */
    protected function importRowRejected(int $lineNumber, string $reason): ValidationException
    {
        return ValidationException::withMessages([
            'importFile' => sprintf('Row %d %s.', $lineNumber, $reason),
        ]);
    }

    /**
     * Translate, falling back to English rather than rendering a raw key when the
     * published language file predates these messages.
     *
     * @param array<string, string> $replace
     */
    protected function importMessage(string $key, array $replace, string $fallback): string
    {
        $id = 'datatable::datatable.' . $key;

        if (Lang::has($id)) {
            return (string) __($id, $replace);
        }

        $substitutions = [];

        foreach ($replace as $name => $value) {
            $substitutions[':' . $name] = $value;
        }

        return strtr($fallback, $substitutions);
    }

    /**
     * Whether the component overrides the default {@see mapImportRow()}.
     *
     * An un-overridden mapper lives in this trait's file, so importing would
     * silently insert nothing: we surface that as an explicit exception.
     */
    private function hasCustomImportMapper(): bool
    {
        return (new ReflectionMethod($this, 'mapImportRow'))->getFileName() !== __FILE__;
    }
}
