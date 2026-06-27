<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Illuminate\Support\Facades\Lang;

/**
 * Renders a numeric score as a row of stars.
 *
 * `resources/views/columns/rating.blade.php` shipped for a while with no class
 * behind it: it called five methods (`getEmptyLabel`, `resolveStars`,
 * `getEmptyColor`, `getFilledColor`, `isShowValue`) that existed nowhere in the
 * package. The view was published into every consuming app by
 * `--tag=datatable-views`, so a user who found it and wrote
 * `RatingColumn::make('score')` got "Class not found", and anyone reaching it
 * through `ViewColumn::view('…rating')` got a BadMethodCallException from inside
 * a table row. This class is that missing API.
 *
 * The scale is set with `stars()`, never `max()`: `Column::max()` already means
 * "aggregate this column with SQL MAX()" and redeclaring it with another
 * signature is what made ProgressColumn unloadable.
 */
class RatingColumn extends Column
{
    /** Number of star positions rendered (the scale maximum). */
    protected int $stars = 5;

    protected bool $allowHalf = true;

    protected bool $showValue = true;

    protected string $filledColor = 'warning';

    protected string $emptyColor = 'secondary';

    protected string $emptyLabel = '-';

    /** Extra icon size class for each star (the bundled sizes are dt-icon--lg / dt-icon--xl). */
    protected string $size = '';

    /**
     * Number of star positions (the scale maximum), at least one.
     *
     * @return $this
     */
    public function stars(int $stars): static
    {
        $this->stars = max(1, $stars);

        return $this;
    }

    /**
     * Render half stars for fractional scores.
     *
     * @return $this
     */
    public function allowHalf(bool $value = true): static
    {
        $this->allowHalf = $value;

        return $this;
    }

    /**
     * Show the numeric score beside the stars.
     *
     * @return $this
     */
    public function showValue(bool $value = true): static
    {
        $this->showValue = $value;

        return $this;
    }

    /** @return $this */
    public function filledColor(string $color): static
    {
        $this->filledColor = $color;

        return $this;
    }

    /** @return $this */
    public function emptyColor(string $color): static
    {
        $this->emptyColor = $color;

        return $this;
    }

    /**
     * Text shown when there is no score (defaults to an em dash).
     *
     * @return $this
     */
    public function emptyLabel(string $label): static
    {
        $this->emptyLabel = $label;

        return $this;
    }

    /**
     * Extra icon size class for each star (e.g. 'dt-icon--lg').
     *
     * @return $this
     */
    public function size(string $sizeClass): static
    {
        $this->size = $sizeClass;

        return $this;
    }

    public function getStars(): int
    {
        return max(1, $this->stars);
    }

    public function allowsHalf(): bool
    {
        return $this->allowHalf;
    }

    public function isShowValue(): bool
    {
        return $this->showValue;
    }

    public function getFilledColor(): string
    {
        return $this->normalizeColorToken($this->filledColor, 'warning');
    }

    public function getEmptyColor(): string
    {
        return $this->normalizeColorToken($this->emptyColor, 'secondary');
    }

    public function getEmptyLabel(): string
    {
        return $this->emptyLabel;
    }

    public function getSize(): string
    {
        return $this->size;
    }

    /** Whether the value is a score worth rendering stars for. */
    public function hasScore(mixed $value): bool
    {
        return is_numeric($value) && (float) $value > 0.0;
    }

    /**
     * The score, clamped to 0..stars.
     *
     * A non-numeric value reads as 0 instead of raising, and an out-of-range
     * value cannot render more stars than the scale has positions.
     */
    public function resolveScore(mixed $value): float
    {
        $score = is_numeric($value) ? (float) $value : 0.0;

        return min((float) $this->getStars(), max(0.0, $score));
    }

    /** The score as a percentage of the scale (0 when the scale is empty). */
    public function getPercentage(mixed $value): float
    {
        $stars = $this->getStars();

        if ($stars <= 0) {
            return 0.0;
        }

        return min(100.0, max(0.0, ($this->resolveScore($value) / $stars) * 100));
    }

    /**
     * One icon name per star position, from left to right.
     *
     * @return list<'star'|'star-half'|'star-fill'>
     */
    public function resolveStars(mixed $value): array
    {
        $score = $this->resolveScore($value);
        $icons = [];

        for ($position = 1; $position <= $this->getStars(); $position++) {
            $icons[] = match (true) {
                $score >= $position                                   => 'star-fill',
                $this->allowHalf && $score >= (float) $position - 0.5 => 'star-half',
                default                                               => 'star',
            };
        }

        return $icons;
    }

    /** The formatted score, e.g. "4.5". */
    public function formatScore(mixed $value): string
    {
        return number_format($this->resolveScore($value), 1);
    }

    /**
     * Accessible name for the whole star row.
     *
     * The stars themselves are decorative, so without this the cell is
     * announced as empty whenever `showValue()` is off.
     */
    public function getAccessibleLabel(mixed $value): string
    {
        $replacements = [
            'value' => $this->formatScore($value),
            'max'   => (string) $this->getStars(),
            'label' => $this->getLabel(),
        ];

        $key = 'datatable::datatable.rating_value';

        if (Lang::has($key)) {
            $line = Lang::get($key, $replacements);

            if (is_string($line)) {
                return $line;
            }
        }

        return $this->getLabel() . ': ' . $replacements['value'] . ' / ' . $replacements['max'];
    }

    public function getView(): string
    {
        return 'datatable::columns.rating';
    }
}
