<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as text, optionally as a link.
 *
 * Link handling moved to {@see Concerns\HasLink}, which scheme-checks the
 * target: `->urlUsing()` returning a stored value put an unvalidated URL in
 * `href`, exactly like LinkColumn's `hrefAttribute()`.
 */
class TextColumn extends Column
{
    use Concerns\HasLink;

    protected ?string $prefix = null;

    protected ?string $suffix = null;

    protected bool $wrap = false;

    protected int $limit = 0;

    /** @return $this */
    public function prefix(string $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    /** @return $this */
    public function suffix(string $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    /** @return $this */
    public function wrap(bool $value = true): static
    {
        $this->wrap = $value;

        return $this;
    }

    /**
     * Truncate the rendered text to this many characters (0 = no limit).
     *
     * @return $this
     */
    public function limit(int $characters): static
    {
        $this->limit = max(0, $characters);

        return $this;
    }

    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    public function getSuffix(): ?string
    {
        return $this->suffix;
    }

    public function isWrap(): bool
    {
        return $this->wrap;
    }

    /** Whether long text wraps rather than being kept on one line. */
    public function wraps(): bool
    {
        return $this->wrap;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    /**
     * The display text for a value: stringified, then truncated to `limit()`.
     *
     * Multibyte safe, and never a fatal for an enum, an array cast or a
     * Collection: `(string) $value` in the blade was.
     */
    public function getFormatted(mixed $value): string
    {
        $text = $this->toValueString($value);

        if ($this->limit > 0 && mb_strlen($text) > $this->limit) {
            return mb_substr($text, 0, $this->limit) . '…';
        }

        return $text;
    }

    public function getView(): string
    {
        return 'datatable::columns.text';
    }
}
