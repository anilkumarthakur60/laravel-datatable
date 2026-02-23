<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters\Concerns;

use Closure;
use Stringable;

/**
 * Shared option handling for the option-bearing filters.
 *
 * Options are resolved at most once per filter instance (a `Closure` source is
 * frequently a database query, and the views ask for the list more than once per
 * render), and submitted values are validated against the declared set so that a
 * crafted `?filters[...]=` value cannot reach the builder.
 */
trait InteractsWithOptions
{
    /** @var array<string|int, string>|(Closure(): array<string|int, string>) */
    protected array|Closure $options = [];

    protected bool $restrictToOptions = true;

    /** @var array<string|int, string>|null */
    private ?array $resolvedOptions = null;

    /**
     * @param array<string|int, string>|Closure(): array<string|int, string> $options
     */
    public function options(array|Closure $options): static
    {
        $this->options = $options;
        $this->resolvedOptions = null;

        return $this;
    }

    /**
     * Accept values outside the declared option set (e.g. the options are only a
     * convenience list and the real allow-list lives in the base query).
     */
    public function allowArbitraryValues(bool $value = true): static
    {
        $this->restrictToOptions = ! $value;

        return $this;
    }

    /** Whether submitted values are checked against the declared option set. */
    public function restrictsToOptions(): bool
    {
        return $this->restrictToOptions;
    }

    /**
     * The declared options, resolved (and cached) at most once per instance.
     *
     * @return array<string|int, string>
     */
    public function getOptions(): array
    {
        return $this->resolvedOptions ??= $this->resolveOptions();
    }

    /**
     * Produce the option set. Override to source options from somewhere other
     * than the `options()` array/closure; the result is memoised by getOptions().
     *
     * @return array<string|int, string>
     */
    protected function resolveOptions(): array
    {
        return $this->options instanceof Closure
            ? ($this->options)()
            : $this->options;
    }

    /**
     * Whether a submitted value is one of the declared options.
     *
     * Returns true when there is nothing to validate against (no options
     * declared, or validation explicitly opted out of).
     */
    protected function isAllowedOption(mixed $value): bool
    {
        if (! $this->restrictToOptions) {
            return true;
        }

        $options = $this->getOptions();

        if ($options === []) {
            return true;
        }

        if (! is_scalar($value) && ! $value instanceof Stringable) {
            return false;
        }

        foreach (array_keys($options) as $key) {
            if ((string) $key === (string) $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep only the submitted values this filter actually offers.
     *
     * @param list<string|int|float|bool> $values
     *
     * @return list<string|int|float|bool>
     */
    protected function allowedOptions(array $values): array
    {
        if (! $this->restrictToOptions) {
            return $values;
        }

        return array_values(array_filter(
            $values,
            fn (mixed $value): bool => $this->isAllowedOption($value),
        ));
    }
}
