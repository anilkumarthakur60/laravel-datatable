<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;

/**
 * Anchor-target resolution shared by the columns that can render their cell as
 * a link.
 *
 * Every target is passed through {@see \Anil\DataTable\Columns\Column::safeUrl()}
 * before it is returned, so a stored `javascript:` URL can never reach an `href`
 * attribute: Blade escapes the value but not the scheme, which made
 * `->urlAttribute('website')` a stored-XSS sink.
 */
trait HasLink
{
    protected ?string $url = null;

    /** @var (Closure(mixed): ?string)|null */
    protected ?Closure $urlUsing = null;

    /** Row attribute holding the target (e.g. 'website'). */
    protected string $urlAttribute = '';

    protected bool $openInNewTab = false;

    protected string $linkClass = 'dt-link';

    /**
     * Static link target for every row.
     *
     * @return $this
     */
    public function url(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Resolve the link target from the row.
     *
     * @param Closure(mixed $row): ?string $callback
     *
     * @return $this
     */
    public function urlUsing(Closure $callback): static
    {
        $this->urlUsing = $callback;

        return $this;
    }

    /**
     * Read the link target from a row attribute.
     *
     * The value is row data, so it is scheme-checked before rendering.
     *
     * @return $this
     */
    public function urlAttribute(string $attribute): static
    {
        $this->urlAttribute = $attribute;

        return $this;
    }

    /** @return $this */
    public function openInNewTab(bool $value = true): static
    {
        $this->openInNewTab = $value;

        return $this;
    }

    /** @return $this */
    public function linkClass(string $class): static
    {
        $this->linkClass = $class;

        return $this;
    }

    public function isNewTab(): bool
    {
        return $this->openInNewTab;
    }

    /** Whether the cell should open its target in a new tab. */
    public function opensInNewTab(): bool
    {
        return $this->openInNewTab;
    }

    public function getLinkClass(): string
    {
        return $this->linkClass;
    }

    /**
     * The link target for this row, or null when the cell is plain text.
     *
     * Returns null for any URL whose scheme is not navigational.
     */
    public function resolveUrl(mixed $row): ?string
    {
        if ($this->urlUsing !== null) {
            return $this->safeUrl(($this->urlUsing)($row));
        }

        if ($this->urlAttribute !== '') {
            return $this->safeUrl(data_get($row, $this->urlAttribute));
        }

        return $this->safeUrl($this->url);
    }
}
