<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;

/**
 * Value → display-label resolution for the columns that key a label map off the
 * cell value (badges, tags).
 *
 * Not used by {@see \Anil\DataTable\Columns\LinkColumn}, whose `resolveLabel()`
 * receives the whole row rather than the value.
 */
trait ResolvesLabel
{
    /** @var array<string, string> value => label override */
    protected array $labels = [];

    /** @var (Closure(mixed): string)|null */
    protected ?Closure $labelUsing = null;

    /**
     * Override the displayed label per value.
     *
     * @param array<string, string> $labels
     *
     * @return $this
     */
    public function labels(array $labels): static
    {
        $this->labels = $labels;

        return $this;
    }

    /**
     * Derive the displayed label from the value.
     *
     * @param Closure(mixed $value): string $callback
     *
     * @return $this
     */
    public function labelUsing(Closure $callback): static
    {
        $this->labelUsing = $callback;

        return $this;
    }

    /** @return array<string, string> */
    public function getLabels(): array
    {
        return $this->labels;
    }

    /** The label for this value: closure, then map, then the value itself. */
    public function resolveLabel(mixed $value): string
    {
        if ($this->labelUsing !== null) {
            return $this->toValueString(($this->labelUsing)($value));
        }

        $key = $this->toKeyString($value);

        return $this->labels[$key] ?? $key;
    }
}
