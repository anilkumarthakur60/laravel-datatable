<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Stringable;
use UnitEnum;

/**
 * Getting a value out of a row and turning it into a string.
 *
 * The stringification here is the single most load-bearing piece of the column
 * layer: `(string) $value` in a blade is a hard `Error` for a backed enum, a
 * native enum, an array/JSON cast or any non-Stringable object, and produced
 * the literal string `Array` (plus a warning) for arrays, so one enum-cast
 * attribute in one text column took the whole table down with a 500.
 */
trait ResolvesValue
{
    /** @var (Closure(mixed, mixed): mixed)|null */
    protected ?Closure $formatUsing = null;

    /** Placeholder rendered when the cell has no value. */
    protected string $emptyValue = '-';

    /**
     * Replace the displayed value with the closure's return.
     *
     * The closure receives the raw attribute value and the whole row.
     *
     * @param Closure(mixed $value, mixed $row): mixed $callback
     *
     * @return $this
     */
    public function formatUsing(Closure $callback): static
    {
        $this->formatUsing = $callback;

        return $this;
    }

    /**
     * Placeholder rendered when the cell has no value (default an em dash).
     *
     * @return $this
     */
    public function emptyValue(string $value): static
    {
        $this->emptyValue = $value;

        return $this;
    }

    public function getEmptyValue(): string
    {
        return $this->emptyValue;
    }

    /** The raw attribute value (relation-aware), before any formatting. */
    public function getRawValue(mixed $row): mixed
    {
        return data_get($row, $this->name);
    }

    /** The value handed to this column's view. */
    public function getValue(mixed $row): mixed
    {
        $value = $this->getRawValue($row);

        if ($this->formatUsing !== null) {
            $value = ($this->formatUsing)($value, $row);
        }

        return $value;
    }

    /** Whether the developer supplied their own formatter for this column. */
    public function hasCustomFormatter(): bool
    {
        return $this->formatUsing !== null;
    }

    /** The value written to an export. Override to match on-screen formatting. */
    public function getExportValue(mixed $row): string
    {
        return $this->toValueString($this->getValue($row));
    }

    /**
     * Coerce an arbitrary attribute value to a display string.
     *
     * `(string) $value` is a fatal `Error` for every value shape Eloquent
     * routinely hands back that is not a scalar: an enum cast, an `array`/JSON
     * cast, a Collection, and produced the literal string `Array` (plus a
     * warning) for arrays. Every place a cell value becomes a string goes
     * through here or through {@see self::toValueString()}.
     *
     * Empty values become the column's placeholder, so this is the right method
     * for *rendered* output. For an attribute, JS or edit-field context use
     * {@see self::toValueString()}, which returns '' instead.
     */
    public function toDisplayString(mixed $value): string
    {
        $string = $this->toValueString($value);

        return $string === '' ? $this->emptyValue : $string;
    }

    /**
     * Coerce an arbitrary attribute value to a plain string ('' when absent).
     *
     * Use this wherever the result is not the visible cell text: `wire:click`
     * arguments, `title`/`alt` attributes, clipboard payloads and inline-edit
     * field values.
     */
    public function toValueString(mixed $value): string
    {
        return match (true) {
            $value === null                     => '',
            is_string($value)                   => $value,
            is_bool($value)                     => $value ? $this->trueLabel() : $this->falseLabel(),
            is_int($value) || is_float($value)  => (string) $value,
            $value instanceof BackedEnum        => $this->toValueString($value->value),
            $value instanceof UnitEnum          => $value->name,
            $value instanceof DateTimeInterface => $this->formatDateTime($value),
            // Arrayable before Stringable: a Collection is both, and its
            // __toString() is JSON, which is not a cell value.
            $value instanceof Arrayable                              => $this->joinValues($value->toArray()),
            $value instanceof Stringable                             => (string) $value,
            is_array($value)                                         => $this->joinValues($value),
            is_iterable($value)                                      => $this->joinValues(iterator_to_array($value)),
            is_object($value) && method_exists($value, '__toString') => (string) $value,
            default                                                  => '',
        };
    }

    /**
     * Alias of {@see self::toValueString()}.
     *
     * Kept as the short spelling used across the views and concerns.
     */
    public function stringify(mixed $value): string
    {
        return $this->toValueString($value);
    }

    /**
     * Coerce a value to the key used to look it up in a `colors()`/`labels()` map.
     *
     * Identical to {@see self::toValueString()} except that a boolean keeps its
     * cast form ('1'/'0') rather than its human label, so a map written against
     * a boolean column ( `['1' => 'success']` ) keeps matching.
     */
    public function toKeyString(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $this->toValueString($value);
    }

    /**
     * Join a list of values for display.
     *
     * @param array<array-key, mixed> $values
     */
    private function joinValues(array $values): string
    {
        $parts = [];

        foreach ($values as $value) {
            $part = $this->toValueString($value);

            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    private function formatDateTime(DateTimeInterface $value): string
    {
        $format = config('datatable.datetime_format');

        return $value->format(is_string($format) && $format !== '' ? $format : 'Y-m-d H:i');
    }

    private function trueLabel(): string
    {
        $label = config('datatable.boolean_true_label');

        return is_string($label) && $label !== '' ? $label : 'Yes';
    }

    private function falseLabel(): string
    {
        $label = config('datatable.boolean_false_label');

        return is_string($label) && $label !== '' ? $label : 'No';
    }
}
