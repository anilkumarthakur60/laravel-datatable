<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;

/**
 * Per-column header filter configuration.
 *
 * ~140 lines of the 582-line Column base class described a *filter*, not a
 * column. Moving it here leaves the base class about its own job and puts every
 * inline-filter concern in one file.
 */
trait HasInlineFilter
{
    /** 'text'|'number'|'select'|'multiselect'|'checkbox'|'radio'|null */
    protected ?string $inlineFilterType = null;

    /** @var array<string|int, string>|(Closure(): array<string|int, string>)|null */
    protected array|Closure|null $inlineFilterOptions = null;

    protected ?string $inlineFilterColumn = null;

    protected string $inlineFilterPlaceholder = 'All';

    /** Label shown beside a checkbox-type inline filter / as its active badge. */
    protected string $inlineFilterLabel = 'Yes';

    /**
     * Configure an inline header filter of the given type.
     *
     * @param 'text'|'number'|'select'|'multiselect'|'checkbox'|'radio' $type
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     * @param string|null $column DB column to filter; defaults to this column's name.
     *
     * @return $this
     */
    public function inlineFilterUsing(string $type, array|Closure $options = [], ?string $column = null): static
    {
        $this->inlineFilterType = $type;
        $this->inlineFilterOptions = $options;
        $this->inlineFilterColumn = $column ?? $this->name;

        return $this;
    }

    /**
     * Select dropdown inline filter (exact match). Kept as the default helper
     * for backwards compatibility.
     *
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     *
     * @return $this
     */
    public function inlineFilter(array|Closure $options, ?string $column = null, string $placeholder = 'All'): static
    {
        $this->inlineFilterPlaceholder = $placeholder;

        return $this->inlineFilterUsing('select', $options, $column);
    }

    /**
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     *
     * @return $this
     */
    public function inlineSelectFilter(array|Closure $options, ?string $column = null, string $placeholder = 'All'): static
    {
        return $this->inlineFilter($options, $column, $placeholder);
    }

    /**
     * Multi-select (checkbox group) inline filter: matches any selected value.
     *
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     *
     * @return $this
     */
    public function inlineMultiSelectFilter(array|Closure $options, ?string $column = null): static
    {
        return $this->inlineFilterUsing('multiselect', $options, $column);
    }

    /**
     * Radio-group inline filter (exact match, single choice).
     *
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     *
     * @return $this
     */
    public function inlineRadioFilter(array|Closure $options, ?string $column = null, string $placeholder = 'All'): static
    {
        $this->inlineFilterPlaceholder = $placeholder;

        return $this->inlineFilterUsing('radio', $options, $column);
    }

    /**
     * Free-text inline filter (LIKE match).
     *
     * @return $this
     */
    public function inlineTextFilter(?string $column = null, string $placeholder = ''): static
    {
        $this->inlineFilterPlaceholder = $placeholder;

        return $this->inlineFilterUsing('text', [], $column);
    }

    /**
     * Numeric inline filter (exact match).
     *
     * @return $this
     */
    public function inlineNumberFilter(?string $column = null, string $placeholder = ''): static
    {
        $this->inlineFilterPlaceholder = $placeholder;

        return $this->inlineFilterUsing('number', [], $column);
    }

    /**
     * Single boolean checkbox inline filter; matches truthy rows when checked.
     *
     * @return $this
     */
    public function inlineCheckboxFilter(?string $column = null, string $label = 'Yes'): static
    {
        $this->inlineFilterLabel = $label;

        return $this->inlineFilterUsing('checkbox', [], $column);
    }

    public function hasInlineFilter(): bool
    {
        return $this->inlineFilterType !== null;
    }

    public function getInlineFilterType(): ?string
    {
        return $this->inlineFilterType;
    }

    public function getInlineFilterColumn(): ?string
    {
        return $this->inlineFilterColumn;
    }

    /** @return array<string|int, string> */
    public function getInlineFilterOptions(): array
    {
        if ($this->inlineFilterOptions instanceof Closure) {
            return ($this->inlineFilterOptions)();
        }

        return $this->inlineFilterOptions ?? [];
    }

    public function getInlineFilterPlaceholder(): string
    {
        return $this->inlineFilterPlaceholder;
    }

    public function getInlineFilterLabel(): string
    {
        return $this->inlineFilterLabel;
    }

    /** Icon name representing this column's inline filter type. */
    public function getInlineFilterIcon(): string
    {
        return match ($this->inlineFilterType) {
            'text'        => 'search',
            'number'      => 'hash',
            'select'      => 'chevron-down',
            'multiselect' => 'ui-checks',
            'checkbox'    => 'toggle-on',
            'radio'       => 'record-circle',
            default       => 'funnel',
        };
    }

    /** Human label for this column's inline filter type (panel caption). */
    public function getInlineFilterTypeLabel(): string
    {
        return match ($this->inlineFilterType) {
            'text'        => 'Contains',
            'number'      => 'Equals',
            'select'      => 'Is',
            'multiselect' => 'Any of',
            'checkbox'    => 'Toggle',
            'radio'       => 'Is',
            default       => 'Filter',
        };
    }

    /** Whether the given filter value should be treated as active for this type. */
    public function inlineFilterHasValue(mixed $value): bool
    {
        return match ($this->inlineFilterType) {
            'multiselect' => is_array($value) && count(array_filter($value, static fn ($v) => $v !== '' && $v !== null)) > 0,
            'checkbox'    => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default       => $value !== '' && $value !== null && $value !== [],
        };
    }

    /** Human-readable summary of the active value, used for the header badge. */
    public function getInlineFilterDisplay(mixed $value): string
    {
        $options = $this->getInlineFilterOptions();

        return match ($this->inlineFilterType) {
            'multiselect' => implode(', ', array_map(
                fn ($v): string => $this->inlineFilterOptionLabel($v, $options),
                array_values(array_filter((array) $value, static fn ($v) => $v !== '' && $v !== null)),
            )),
            'checkbox'        => $this->inlineFilterLabel,
            'select', 'radio' => $this->inlineFilterOptionLabel($value, $options),
            default           => $this->toValueString($value),
        };
    }

    /**
     * Look a submitted filter value up in the option map.
     *
     * Only int/string keys may index an array, so a value of any other shape
     * (an array from a tampered payload) is stringified instead of raising an
     * "illegal offset type" TypeError mid-render.
     *
     * @param array<string|int, string> $options
     */
    private function inlineFilterOptionLabel(mixed $value, array $options): string
    {
        if ((is_int($value) || is_string($value)) && isset($options[$value])) {
            return $this->toValueString($options[$value]);
        }

        $key = $this->toValueString($value);

        return $this->toValueString($options[$key] ?? $value);
    }
}
