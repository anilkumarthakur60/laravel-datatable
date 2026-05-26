<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as an image.
 *
 * The `src` is resolved by {@see Concerns\RendersImages}: an absolute URL is
 * passed through instead of being prefixed with the disk root (which turned
 * every CDN/S3/social-login URL into a broken image), a non-string value no
 * longer reaches `Storage::url(string)` as a TypeError, and the column can now
 * carry real alt text.
 */
class ImageColumn extends Column
{
    use Concerns\RendersImages;

    protected int $width = 40;

    protected int $height = 40;

    protected bool $rounded = false;

    protected bool $circular = false;

    protected string $defaultImage = '';

    /** @return $this */
    public function width(int $pixels): static
    {
        $this->width = max(1, $pixels);

        return $this;
    }

    /** @return $this */
    public function height(int $pixels): static
    {
        $this->height = max(1, $pixels);

        return $this;
    }

    /** @return $this */
    public function rounded(bool $value = true): static
    {
        $this->rounded = $value;

        return $this;
    }

    /** @return $this */
    public function circular(bool $value = true): static
    {
        $this->circular = $value;

        return $this;
    }

    /**
     * Image shown when the row has no value of its own.
     *
     * @return $this
     */
    public function defaultImage(string $url): static
    {
        $this->defaultImage = $url;

        return $this;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function isRounded(): bool
    {
        return $this->rounded;
    }

    public function isCircular(): bool
    {
        return $this->circular;
    }

    public function getDefaultImage(): string
    {
        return $this->defaultImage;
    }

    /** The shape class for the current rounded/circular setting. */
    public function getShapeClass(): string
    {
        return trim('dt-img ' . match (true) {
            $this->circular => 'dt-img--circle',
            $this->rounded  => 'dt-img--rounded',
            default         => '',
        });
    }

    public function getView(): string
    {
        return 'datatable::columns.image';
    }
}
