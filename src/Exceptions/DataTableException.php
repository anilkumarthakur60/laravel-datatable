<?php

declare(strict_types=1);

namespace Anil\DataTable\Exceptions;

use RuntimeException;

/**
 * Every misconfiguration this package can detect throws this type, so a host app
 * can trap all of them with one `catch`.
 *
 * The messages are deliberately developer-facing: they name the offending class,
 * column or setting and state the remedy. None of them interpolate data, SQL or
 * credentials, because several are surfaced near the UI.
 */
class DataTableException extends RuntimeException
{
    public static function invalidModel(string $class): self
    {
        return new self(
            "DataTable model [{$class}] must extend Illuminate\\Database\\Eloquent\\Model.",
        );
    }

    public static function columnNotFillable(string $column, string $model): self
    {
        return new self(
            "Cannot inline-edit column [{$column}] on [{$model}]: the attribute is not fillable. Add it to \$fillable.",
        );
    }

    public static function importMapNotImplemented(string $component): self
    {
        return new self(
            "Import is enabled but [{$component}] does not implement mapImportRow(). Override this method to map CSV rows to model attributes.",
        );
    }

    public static function filterModelClassMissing(string $filterClass, string $filterName): self
    {
        return new self(
            "{$filterClass} [{$filterName}]: modelClass must be set. Call ->modelClass(MyModel::class).",
        );
    }

    public static function exportStreamUnavailable(): self
    {
        return new self(
            'Could not open php://output to write the export. Check that output buffering and the stream wrapper are available.',
        );
    }

    public static function importFileUnreadable(string $component): self
    {
        return new self(
            "The uploaded import file could not be read by [{$component}]. Check the livewire.temporary_file_upload disk.",
        );
    }

    /**
     * Thrown when an import would mass-assign into a model that declares no
     * `$fillable` and no allow-list on the table. Failing closed is deliberate:
     * an unguarded model plus a header-driven mapper is how a CSV column named
     * `is_admin` becomes a privilege escalation.
     */
    public static function importAttributesNotAllowlisted(string $component, string $model): self
    {
        return new self(
            "Import on [{$component}] has no attribute allow-list: [{$model}] declares an empty \$fillable. "
            . 'Add $fillable to the model, or override importAllowedAttributes() on the table to list the '
            . 'attributes an import may write.',
        );
    }
}
