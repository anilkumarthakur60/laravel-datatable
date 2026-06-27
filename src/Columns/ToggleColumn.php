<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Renders a switch that calls a Livewire method on the component.
 *
 * The default method name is derived from the *last* segment of the column name:
 * `Str::studly('author.active')` produced `Author.active`, so a relation column
 * emitted `wire:click="toggleAuthor.active(1)"`, which Alpine parses as a
 * property access, killing every switch in that column.
 *
 * SECURITY CONTRACT: the resolved method is a PUBLIC, client-callable Livewire
 * method. It MUST authorize the row and validate the transition itself; the
 * switch being rendered (or hidden) is not a gate. Use
 * {@see self::disabledUsing()} for per-row UI state.
 */
class ToggleColumn extends Column
{
    protected string $method = '';

    protected string $onColor = 'success';

    protected string $offColor = 'secondary';

    protected string $onLabel = 'Active';

    protected string $offLabel = 'Inactive';

    /** @var (Closure(mixed): bool)|null */
    protected ?Closure $disabledUsing = null;

    /**
     * The component method invoked on toggle.
     *
     * @throws InvalidArgumentException when the name is not a valid PHP method name
     *
     * @return $this
     */
    public function method(string $method): static
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $method) !== 1) {
            throw new InvalidArgumentException("ToggleColumn method [{$method}] is not a valid method name.");
        }

        $this->method = $method;

        return $this;
    }

    /** @return $this */
    public function onColor(string $color): static
    {
        $this->onColor = $color;

        return $this;
    }

    /** @return $this */
    public function offColor(string $color): static
    {
        $this->offColor = $color;

        return $this;
    }

    /** @return $this */
    public function onLabel(string $label): static
    {
        $this->onLabel = $label;

        return $this;
    }

    /** @return $this */
    public function offLabel(string $label): static
    {
        $this->offLabel = $label;

        return $this;
    }

    /**
     * Disable the switch for rows this closure returns true for.
     *
     * @param Closure(mixed $row): bool $callback
     *
     * @return $this
     */
    public function disabledUsing(Closure $callback): static
    {
        $this->disabledUsing = $callback;

        return $this;
    }

    /**
     * The Livewire method invoked on toggle.
     *
     * Defaults to "toggle" + StudlyCase of the final name segment, so
     * "author.active" resolves to toggleActive() rather than an invalid
     * "toggleAuthor.active".
     */
    public function getMethod(): string
    {
        if ($this->method !== '') {
            return $this->method;
        }

        return 'toggle' . Str::studly(Str::afterLast($this->name, '.'));
    }

    public function getOnColor(): string
    {
        return $this->normalizeColorToken($this->onColor, 'success');
    }

    public function getOffColor(): string
    {
        return $this->normalizeColorToken($this->offColor, 'secondary');
    }

    public function getOnLabel(): string
    {
        return $this->onLabel;
    }

    public function getOffLabel(): string
    {
        return $this->offLabel;
    }

    /** Whether the switch is rendered disabled for this row. */
    public function isDisabled(mixed $row): bool
    {
        return $this->disabledUsing !== null && (bool) ($this->disabledUsing)($row);
    }

    /** Interpret the stored value as a switch position. */
    public function resolveState(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null || $value === '') {
            return false;
        }

        if (is_scalar($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        return (bool) $value;
    }

    /** The label describing the current switch position. */
    public function resolveLabel(mixed $value): string
    {
        return $this->resolveState($value) ? $this->onLabel : $this->offLabel;
    }

    /** A DOM-id-safe suffix for a row key of any shape. */
    public function inputId(mixed $key): string
    {
        return 'toggle-' . $this->getKey() . '-' . substr(hash('xxh128', $this->toValueString($key)), 0, 12);
    }

    public function getView(): string
    {
        return 'datatable::columns.toggle';
    }
}
