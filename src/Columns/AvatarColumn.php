<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Closure;

/**
 * Renders an avatar image with an initials fallback.
 *
 * `fallbackTextColor` had a getter but no setter, so it was unreachable public
 * surface; both colours are now validated as hex, because they land in a
 * `style` attribute. Initials were split on a single space, so "Jean-Luc
 * Picard" produced "J" and an enum/Carbon-valued source produced "?".
 */
class AvatarColumn extends Column
{
    use Concerns\RendersImages;

    protected int $size = 36;

    /** Column name to read initials from (e.g. 'name'). */
    protected ?string $initialsFrom = null;

    /** @var (Closure(mixed): string)|null */
    protected ?Closure $initialsUsing = null;

    protected string $fallbackColor = '6366f1';

    protected string $fallbackTextColor = 'ffffff';

    /** @return $this */
    public function size(int $pixels): static
    {
        $this->size = max(1, min(512, $pixels));

        return $this;
    }

    /** @return $this */
    public function initialsFrom(string $column): static
    {
        $this->initialsFrom = $column;

        return $this;
    }

    /**
     * @param Closure(mixed $row): string $callback
     *
     * @return $this
     */
    public function initialsUsing(Closure $callback): static
    {
        $this->initialsUsing = $callback;

        return $this;
    }

    /**
     * Background colour of the initials fallback, as hex.
     *
     * @return $this
     */
    public function fallbackColor(string $hex): static
    {
        $this->fallbackColor = $this->normalizeHex($hex, '6366f1');

        return $this;
    }

    /**
     * Text colour of the initials fallback, as hex.
     *
     * @return $this
     */
    public function fallbackTextColor(string $hex): static
    {
        $this->fallbackTextColor = $this->normalizeHex($hex, 'ffffff');

        return $this;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getFallbackColor(): string
    {
        return $this->normalizeHex($this->fallbackColor, '6366f1');
    }

    public function getFallbackTextColor(): string
    {
        return $this->normalizeHex($this->fallbackTextColor, 'ffffff');
    }

    /** Font size, in pixels, that fits the current avatar size. */
    public function getFallbackFontSize(): int
    {
        return max(10, (int) ($this->size * 0.38));
    }

    /** Up to two initials for the row, or '?' when the source is empty. */
    public function resolveInitials(mixed $row): string
    {
        if ($this->initialsUsing !== null) {
            return $this->toValueString(($this->initialsUsing)($row));
        }

        $name = $this->toValueString(data_get($row, $this->initialsFrom ?? $this->name));

        // Whitespace first, so "Jean-Luc Picard" reads as two names (JP); fall
        // back to the other separators for a single-token name ("jean-luc").
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) < 2) {
            $words = preg_split('/[\s\-_.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    public function getView(): string
    {
        return 'datatable::columns.avatar';
    }
}
