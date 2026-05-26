<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Closure;

/**
 * Renders the value as an icon.
 *
 * Icon and colour resolution go through {@see Column::toKeyString()}, so an
 * enum-cast value maps to its icon instead of silently falling through to
 * `defaultIcon` for every row. Icon names and colour tokens are both
 * constrained, because they are interpolated into a `class` attribute where
 * whitespace is not escaped.
 */
class IconColumn extends Column
{
    use Concerns\ResolvesColor;

    /** @var array<string, string> value => icon name */
    protected array $icons = [];

    protected string $defaultIcon = 'question-circle';

    /** @var (Closure(mixed): string)|null */
    protected ?Closure $iconUsing = null;

    protected string $size = 'dt-icon--lg';

    protected bool $showTooltip = true;

    /**
     * Map values to icon names.
     *
     * @param array<string, string> $icons
     *
     * @return $this
     */
    public function icons(array $icons, string $default = 'question-circle'): static
    {
        $this->icons = $icons;
        $this->defaultIcon = $default;

        return $this;
    }

    /**
     * Derive the icon name from the value.
     *
     * @param Closure(mixed $value): string $callback
     *
     * @return $this
     */
    public function iconUsing(Closure $callback): static
    {
        $this->iconUsing = $callback;

        return $this;
    }

    /**
     * Icon size class, e.g. 'dt-icon--lg'.
     *
     * @return $this
     */
    public function size(string $sizeClass): static
    {
        $this->size = $sizeClass;

        return $this;
    }

    /** @return $this */
    public function showTooltip(bool $value = true): static
    {
        $this->showTooltip = $value;

        return $this;
    }

    public function resolveIcon(mixed $value): string
    {
        $icon = $this->iconUsing !== null
            ? $this->toValueString(($this->iconUsing)($value))
            : ($this->icons[$this->toKeyString($value)] ?? $this->defaultIcon);

        return $this->normalizeIconName($icon);
    }

    public function getDefaultIcon(): string
    {
        return $this->normalizeIconName($this->defaultIcon);
    }

    public function getSize(): string
    {
        return $this->size;
    }

    public function isShowTooltip(): bool
    {
        return $this->showTooltip;
    }

    /** Whether the raw value is shown as a tooltip. */
    public function showsTooltip(): bool
    {
        return $this->showTooltip;
    }

    /**
     * The accessible name for the rendered icon.
     *
     * Falls back to the column's own label so the cell is never announced as
     * empty: an icon with no accessible name is invisible to a screen reader.
     */
    public function resolveTitle(mixed $value): string
    {
        $label = trim($this->toValueString($value));

        return $label !== '' ? $label : $this->getLabel();
    }

    public function getView(): string
    {
        return 'datatable::columns.icon';
    }

    /**
     * Constrain an icon name to the shape an icon ligature can have.
     *
     * The name is interpolated into markup; a value like `x" onload="…` or one
     * carrying a space would otherwise inject an attribute or a CSS class.
     */
    private function normalizeIconName(mixed $icon): string
    {
        $name = strtolower(trim($this->toValueString($icon)));

        return preg_match('/^[a-z0-9_\-]{1,64}$/', $name) === 1 ? $name : 'question-circle';
    }
}
