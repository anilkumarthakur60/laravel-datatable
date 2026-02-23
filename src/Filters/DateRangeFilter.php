<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DateRangeFilter extends Filter
{
    protected string $fromKey = 'from';

    protected string $toKey = 'to';

    protected ?string $timezone = null;

    /** Column stores a plain date (no time component): skip the UTC shift. */
    protected ?bool $dateOnly = null;

    public function fromKey(string $key): static
    {
        $this->fromKey = $key;

        return $this;
    }

    public function toKey(string $key): static
    {
        $this->toKey = $key;

        return $this;
    }

    public function getFromKey(): string
    {
        return $this->fromKey;
    }

    public function getToKey(): string
    {
        return $this->toKey;
    }

    /**
     * The timezone the submitted dates are expressed in: i.e. the one the grid
     * displays. Defaults to `datatable.timezone`, then the app timezone.
     */
    public function timezone(?string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    /**
     * Treat the column as a plain date. Auto-detected from the model's `date`
     * cast when not set explicitly.
     */
    public function dateOnly(bool $value = true): static
    {
        $this->dateOnly = $value;

        return $this;
    }

    public function getFromLabel(): string
    {
        return $this->translate('filters.from', 'From');
    }

    public function getToLabel(): string
    {
        return $this->translate('filters.to', 'To');
    }

    public function getView(): string
    {
        return 'datatable::filters.date-range';
    }

    /**
     * Half-open range on the bare column: `>= from 00:00:00` and
     * `< to+1day 00:00:00`.
     *
     * That is still end-of-day inclusive (a row at `23:59:59` on the `to` date
     * matches) but, unlike the whereDate() it replaces, it does not wrap the
     * column in a date function, so an index on the column stays usable, and
     * the bounds can carry the timezone offset that whereDate() could not
     * express at all.
     *
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        if (! is_array($value)) {
            return $query;
        }

        $from = $this->parseBoundary($value[$this->fromKey] ?? null);
        $to = $this->parseBoundary($value[$this->toKey] ?? null);

        if ($from !== null && $to !== null && $from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        $column = $this->getColumn();
        $dateOnly = $this->isDateOnly($query->getModel(), $column);

        if ($from !== null) {
            $query->where($column, '>=', $this->formatBoundary($from, $dateOnly));
        }

        if ($to !== null) {
            $query->where($column, '<', $this->formatBoundary($to->addDay(), $dateOnly));
        }

        return $query;
    }

    /**
     * A bound that cannot be parsed is no bound at all, and must not inflate the
     * active-filter badge either.
     */
    protected function valueIsPresent(mixed $value): bool
    {
        if (! is_array($value)) {
            return false;
        }

        return $this->parseBoundary($value[$this->fromKey] ?? null) !== null
            || $this->parseBoundary($value[$this->toKey] ?? null) !== null;
    }

    /**
     * Parse one client-supplied boundary as the start of that day in the display
     * timezone; null when unusable.
     */
    private function parseBoundary(mixed $raw): ?CarbonImmutable
    {
        $timezone = $this->resolveTimezone();

        if ($raw instanceof DateTimeInterface) {
            return CarbonImmutable::instance($raw)->setTimezone($timezone)->startOfDay();
        }

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($raw), $timezone)->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * Render a boundary in the timezone the database stores timestamps in.
     */
    private function formatBoundary(CarbonImmutable $boundary, bool $dateOnly): string
    {
        if ($dateOnly) {
            return $boundary->format('Y-m-d');
        }

        $storage = config('app.timezone');

        return $boundary
            ->setTimezone(is_string($storage) && $storage !== '' ? $storage : 'UTC')
            ->format('Y-m-d H:i:s');
    }

    private function resolveTimezone(): string
    {
        foreach ([$this->timezone, config('datatable.timezone'), config('app.timezone')] as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return 'UTC';
    }

    private function isDateOnly(Model $model, string $column): bool
    {
        if ($this->dateOnly !== null) {
            return $this->dateOnly;
        }

        return $model->hasCast($column, ['date', 'immutable_date']);
    }
}
