<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * The column's heading and its optional description.
 */
trait HasLabel
{
    protected string $label = '';

    protected ?string $description = null;

    /** @return $this */
    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @return $this */
    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }
}
