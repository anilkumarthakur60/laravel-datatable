<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Throwable;

/**
 * Renders a date/datetime value.
 *
 * Three defects are fixed here, all of them in the resolution step that used to
 * live in the blade as a bare `Carbon::parse($value)`:
 *
 * - an empty-string date rendered **today** (`Carbon::parse('')` is "now"), so a
 *   legacy non-nullable column made "never published" indistinguishable from
 *   "published today";
 * - any unparseable value (`'N/A'`, a MySQL zero-date) threw
 *   InvalidFormatException, and one bad row took the whole table down with a
 *   500: there is no per-cell isolation in a table render;
 * - `CarbonImmutable` failed the `instanceof Carbon` check and was re-parsed.
 *
 * The four shipped config keys (`date_format`, `datetime_format`, `timezone`,
 * `locale`) were also dead, because the final constructor left no hook for a
 * subclass to read config. {@see Column::setUp()} is that hook.
 */
class DateColumn extends Column
{
    protected string $format = 'd M Y';

    protected bool $showTime = false;

    protected string $timeFormat = 'H:i';

    /** Format used when showTime() is on and neither format was overridden. */
    protected string $dateTimeFormat = 'd M Y H:i';

    protected ?string $timezone = null;

    protected ?string $locale = null;

    protected bool $diffForHumans = false;

    private bool $formatOverridden = false;

    protected function setUp(): void
    {
        $date = config('datatable.date_format');
        $dateTime = config('datatable.datetime_format');
        $timezone = config('datatable.timezone');
        $locale = config('datatable.locale');

        if (is_string($date) && $date !== '') {
            $this->format = $date;
        }

        $this->dateTimeFormat = is_string($dateTime) && $dateTime !== ''
            ? $dateTime
            : $this->format . ' ' . $this->timeFormat;

        if (is_string($timezone) && $timezone !== '') {
            $this->timezone = $timezone;
        }

        if (is_string($locale) && $locale !== '') {
            $this->locale = $locale;
        }
    }

    /** @return $this */
    public function format(string $format): static
    {
        $this->format = $format;
        $this->formatOverridden = true;

        return $this;
    }

    /** @return $this */
    public function showTime(bool $value = true): static
    {
        $this->showTime = $value;

        return $this;
    }

    /** @return $this */
    public function timeFormat(string $format): static
    {
        $this->timeFormat = $format;
        $this->formatOverridden = true;

        return $this;
    }

    /** @return $this */
    public function timezone(string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    /**
     * Format month and day names in this locale (defaults to the app locale).
     *
     * @return $this
     */
    public function locale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /** @return $this */
    public function diffForHumans(bool $value = true): static
    {
        $this->diffForHumans = $value;

        return $this;
    }

    public function getFormat(): string
    {
        if (! $this->showTime) {
            return $this->format;
        }

        return $this->formatOverridden
            ? $this->format . ' ' . $this->timeFormat
            : $this->dateTimeFormat;
    }

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function isDiffForHumans(): bool
    {
        return $this->diffForHumans;
    }

    public function isShowTime(): bool
    {
        return $this->showTime;
    }

    /**
     * Resolve the value to a Carbon instance, or null when it is absent or is
     * not a date at all.
     *
     * Never throws: one unparseable legacy row must not 500 the table.
     */
    public function resolveDate(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        if (is_string($value) && in_array(trim($value), ['0000-00-00', '0000-00-00 00:00:00'], true)) {
            return null;
        }

        try {
            $date = match (true) {
                $value instanceof CarbonInterface       => $value,
                $value instanceof DateTimeInterface     => Carbon::instance($value),
                is_string($value) || is_numeric($value) => Carbon::parse($value),
                default                                 => null,
            };
        } catch (Throwable) {
            return null;
        }

        if ($date === null) {
            return null;
        }

        if ($this->timezone !== null) {
            try {
                $date = $date->setTimezone($this->timezone);
            } catch (Throwable) {
                // An invalid timezone must not break the render.
            }
        }

        return $this->locale !== null ? $date->locale($this->locale) : $date;
    }

    /** The formatted display string for a resolved date. */
    public function formatDate(CarbonInterface $date): string
    {
        return $this->diffForHumans ? $date->diffForHumans() : $this->formatAbsolute($date);
    }

    /**
     * The absolute rendering, used for the tooltip under diffForHumans().
     *
     * `translatedFormat()` accepts the same tokens as `format()` but localises
     * month and day names, so `config('datatable.locale')` and
     * `App::setLocale()` finally have an effect on the displayed date.
     */
    public function formatAbsolute(CarbonInterface $date): string
    {
        try {
            return $date->translatedFormat($this->getFormat());
        } catch (Throwable) {
            return $date->format($this->getFormat());
        }
    }

    /** The formatted date for a raw value, or the placeholder when there is none. */
    public function getFormatted(mixed $value): string
    {
        $date = $this->resolveDate($value);

        return $date === null ? $this->emptyValue : $this->formatDate($date);
    }

    /** Exports carry the same formatting the table shows. */
    public function getExportValue(mixed $row): string
    {
        $date = $this->resolveDate($this->getValue($row));

        return $date === null ? '' : $this->formatAbsolute($date);
    }

    public function getView(): string
    {
        return 'datatable::columns.date';
    }
}
