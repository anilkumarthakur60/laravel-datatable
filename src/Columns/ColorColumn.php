<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as a colour swatch.
 *
 * The value is row data that lands in a `style` attribute, and `e()` escapes
 * neither `;` nor `:` nor `(`/`)`. A stored value of
 * `fff;position:fixed;top:0;left:0;width:100vw;height:100vh;background-image:url(//evil.tld/x)`
 * therefore rendered verbatim: a full-viewport overlay over the app (UI redress
 * over the destructive row actions in the same table) plus an outbound request
 * per row. {@see self::resolveCssColor()} is the fix: the value is either a
 * real colour or it is not rendered at all.
 */
class ColorColumn extends Column
{
    protected int $size = 20;

    protected bool $showHex = true;

    protected bool $circular = false;

    /**
     * Swatch size in pixels, clamped to a sane range.
     *
     * @return $this
     */
    public function size(int $pixels): static
    {
        $this->size = max(1, min(256, $pixels));

        return $this;
    }

    /** @return $this */
    public function showHex(bool $value = true): static
    {
        $this->showHex = $value;

        return $this;
    }

    /** @return $this */
    public function circular(bool $value = true): static
    {
        $this->circular = $value;

        return $this;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function isShowHex(): bool
    {
        return $this->showHex;
    }

    /** Whether the hex code is printed beside the swatch. */
    public function showsHex(): bool
    {
        return $this->showHex;
    }

    public function isCircular(): bool
    {
        return $this->circular;
    }

    /**
     * Normalise the stored value to a CSS colour, or null when it is not one.
     *
     * Accepts #rgb / #rgba / #rrggbb / #rrggbbaa (with or without the leading
     * hash) and bare CSS colour keywords: a keyword can never carry a
     * declaration separator. Everything else is rejected rather than escaped,
     * because the destination is a `style` attribute.
     */
    public function resolveCssColor(mixed $value): ?string
    {
        $raw = trim($this->toValueString($value));

        if ($raw === '') {
            return null;
        }

        $hex = ltrim($raw, '#');

        if (preg_match('/^(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $hex) === 1) {
            return '#' . strtolower($hex);
        }

        return preg_match('/^[a-zA-Z]{3,20}$/', $raw) === 1 ? strtolower($raw) : null;
    }

    public function getView(): string
    {
        return 'datatable::columns.color';
    }
}
