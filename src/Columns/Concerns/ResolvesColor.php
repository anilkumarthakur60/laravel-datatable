<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;

/**
 * Value → semantic colour-token resolution, shared by every column type that
 * renders a `dt-*--{color}` class.
 *
 * Five columns carried a near-identical copy of this logic, each of which
 * stringified the value with `is_scalar($value) ? (string) $value : ''`, so an
 * enum-cast attribute (the single most common real-world case) collapsed to the
 * empty string and every row fell through to the default colour. Resolution now
 * goes through {@see \Anil\DataTable\Columns\Column::toValueString()} once, and
 * every returned token is constrained to the bundled palette so a closure fed
 * from row data cannot inject arbitrary CSS classes.
 */
trait ResolvesColor
{
    /** @var array<string, string> value => colour token, e.g. ['active' => 'success'] */
    protected array $colors = [];

    protected string $defaultColor = 'secondary';

    /** @var (Closure(mixed): string)|null */
    protected ?Closure $colorUsing = null;

    /**
     * Map values to colour tokens.
     *
     * @param array<string, string> $colors e.g. ['active' => 'success', 'inactive' => 'danger']
     *
     * @return $this
     */
    public function colors(array $colors, string $default = 'secondary'): static
    {
        $this->colors = $colors;
        $this->defaultColor = $default;

        return $this;
    }

    /**
     * Use a single colour token for every value.
     *
     * @return $this
     */
    public function color(string $color): static
    {
        $this->defaultColor = $color;

        return $this;
    }

    /**
     * Derive the colour token from the value.
     *
     * @param Closure(mixed $value): string $callback
     *
     * @return $this
     */
    public function colorUsing(Closure $callback): static
    {
        $this->colorUsing = $callback;

        return $this;
    }

    public function getDefaultColor(): string
    {
        return $this->defaultColor;
    }

    /** @return array<string, string> */
    public function getColors(): array
    {
        return $this->colors;
    }

    /** The palette token for this value, always one of {@see Column::COLORS}. */
    public function resolveColor(mixed $value): string
    {
        if ($this->colorUsing !== null) {
            return $this->normalizeColorToken(($this->colorUsing)($value), $this->defaultColor);
        }

        return $this->normalizeColorToken(
            $this->colors[$this->toKeyString($value)] ?? $this->defaultColor,
            $this->defaultColor,
        );
    }
}
