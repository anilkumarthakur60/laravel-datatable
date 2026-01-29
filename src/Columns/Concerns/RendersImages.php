<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Image source resolution shared by
 * {@see \Anil\DataTable\Columns\ImageColumn} and
 * {@see \Anil\DataTable\Columns\AvatarColumn}.
 *
 * Both blades used to call `Storage::disk(...)->url($value)` directly, which
 * prefixes the disk root unconditionally: a stored absolute URL
 * ('https://cdn.example/u/1.png': a Gravatar or social-login avatar) rendered
 * as `/storage/https://cdn.example/u/1.png` and every such image was broken.
 * One blade also passed the raw value to a `string` parameter, so a JSON-cast
 * column raised a TypeError.
 */
trait RendersImages
{
    protected string $disk = 'public';

    /** @var (Closure(mixed, mixed): ?string)|null */
    protected ?Closure $srcUsing = null;

    /** Row attribute the alt text is read from (e.g. 'name'). */
    protected ?string $altFrom = null;

    /** @return $this */
    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function getDisk(): string
    {
        return $this->disk;
    }

    /**
     * Resolve the `src` yourself (signed URLs, a CDN, an image proxy, …).
     *
     * @param Closure(mixed $value, mixed $row): ?string $callback
     *
     * @return $this
     */
    public function srcUsing(Closure $callback): static
    {
        $this->srcUsing = $callback;

        return $this;
    }

    /**
     * Read the image's alt text from another column (e.g. 'name').
     *
     * @return $this
     */
    public function altFrom(string $column): static
    {
        $this->altFrom = $column;

        return $this;
    }

    public function getAltFrom(): ?string
    {
        return $this->altFrom;
    }

    /** Alt text for this row; empty when the column is decorative. */
    public function resolveAlt(mixed $row): string
    {
        return $this->altFrom !== null
            ? $this->toValueString(data_get($row, $this->altFrom))
            : '';
    }

    /**
     * Resolve the image `src`.
     *
     * Absolute, protocol-relative and root-relative values pass through
     * untouched; anything else is treated as a path on the configured disk.
     * Returns null when there is nothing safe to render.
     */
    public function resolveSrc(mixed $value, mixed $row = null): ?string
    {
        if ($this->srcUsing !== null) {
            return $this->safeUrl(($this->srcUsing)($value, $row));
        }

        $path = trim($this->toValueString($value));

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        // Anything carrying a scheme is already a URL: pass it through safeUrl
        // (which drops javascript:/data:) instead of prefixing the disk root.
        if (str_starts_with($path, '/') || preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*:#', $path) === 1) {
            return $this->safeUrl($path);
        }

        try {
            return $this->safeUrl(Storage::disk($this->disk)->url($path));
        } catch (Throwable) {
            // A misconfigured or unknown disk must not take the whole table down.
            return null;
        }
    }

    /**
     * Normalise a developer-supplied hex colour for use in a `style` attribute.
     *
     * Anything that is not 3- or 6-digit hex is replaced by $fallback, so a
     * value like 'red;position:fixed;top:0' cannot inject CSS declarations.
     */
    protected function normalizeHex(string $hex, string $fallback): string
    {
        $hex = ltrim(trim($hex), '#');

        return preg_match('/^(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) === 1
            ? strtolower($hex)
            : $fallback;
    }
}
