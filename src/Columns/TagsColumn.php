<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Renders the value as a row of tag badges.
 *
 * `parseTags()` accepted only `array` and non-empty `string`, so the two most
 * common real shapes were wrong: an `AsCollection`-cast attribute (or
 * `$post->tags()->pluck('name')`) rendered the em dash while the row had five
 * tags, and an un-cast `json` column was split on the comma, yielding `["php"`
 * and `"laravel"]`. A mixed array also reached `resolveColor(string $tag)` as a
 * TypeError. Normalisation now understands Collections, Arrayables, iterables,
 * JSON lists, enums and delimited strings.
 */
class TagsColumn extends Column
{
    use Concerns\HasPill;
    use Concerns\ResolvesColor;
    use Concerns\ResolvesLabel;

    protected string $separator = ',';

    /** Maximum number of tags rendered (0 = unlimited). */
    protected int $limit = 0;

    protected bool $showRemaining = true;

    protected function setUp(): void
    {
        $this->defaultColor = 'secondary';
    }

    /** @return $this */
    public function separator(string $separator): static
    {
        $this->separator = $separator;

        return $this;
    }

    /**
     * Render at most this many tags (0 = unlimited).
     *
     * @return $this
     */
    public function limit(int $max): static
    {
        $this->limit = max(0, $max);

        return $this;
    }

    /**
     * Clearer alias of {@see self::limit()}: the unit is tags, not characters.
     *
     * @return $this
     */
    public function maxItems(int $max): static
    {
        return $this->limit($max);
    }

    /**
     * Show a "+N" badge for the tags hidden by `limit()`.
     *
     * @return $this
     */
    public function showRemaining(bool $value = true): static
    {
        $this->showRemaining = $value;

        return $this;
    }

    public function getSeparator(): string
    {
        return $this->separator;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function isShowRemaining(): bool
    {
        return $this->showRemaining;
    }

    /**
     * The tags to render, after `limit()`.
     *
     * @return list<string>
     */
    public function parseTags(mixed $value): array
    {
        $tags = $this->normalizeTags($value);

        return $this->limit > 0 ? array_slice($tags, 0, $this->limit) : $tags;
    }

    /** How many tags `limit()` is hiding for this value (0 when none). */
    public function countRemaining(mixed $value): int
    {
        return max(0, count($this->normalizeTags($value)) - count($this->parseTags($value)));
    }

    /**
     * Every tag in the value, before `limit()`.
     *
     * @return list<string>
     */
    public function normalizeTags(mixed $value): array
    {
        $items = match (true) {
            $value === null || $value === '' => [],
            is_array($value)                 => $value,
            $value instanceof Arrayable      => $value->toArray(),
            is_iterable($value)              => iterator_to_array($value),
            is_string($value)                => $this->splitString($value),
            default                          => [$value],
        };

        $tags = [];

        foreach ($items as $item) {
            $tag = trim($this->toValueString($item));

            if ($tag !== '') {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    public function getView(): string
    {
        return 'datatable::columns.tags';
    }

    /**
     * Split a string value into tags: a JSON list stays a list, anything else is
     * split on the configured separator.
     *
     * @return list<mixed>
     */
    private function splitString(string $value): array
    {
        $trimmed = ltrim($value);

        if (($trimmed[0] ?? '') === '[' && json_validate($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return array_values($decoded);
            }
        }

        return array_map('trim', explode($this->separator, $value));
    }
}
