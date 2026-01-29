<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use InvalidArgumentException;

/**
 * Renders a developer-supplied Blade view for the cell.
 *
 * The view name is rendered with `@include`, so it must never be built from user
 * input, that would be arbitrary template execution. `view()` therefore
 * validates the shape of the name, and forgetting `->view()` entirely no longer
 * produces the opaque `View [] not found.`
 */
class ViewColumn extends Column
{
    protected string $customView = '';

    /**
     * The view to render for each cell. It receives `$column`, `$row`, `$value`.
     *
     * @throws InvalidArgumentException when the name is not a plain view name
     *
     * @return $this
     */
    public function view(string $view): static
    {
        if (preg_match('/^[A-Za-z0-9_\-.:\/]+$/', $view) !== 1 || str_contains($view, '..')) {
            throw new InvalidArgumentException("ViewColumn view name [{$view}] contains illegal characters.");
        }

        $this->customView = $view;

        return $this;
    }

    public function getCustomView(): string
    {
        return $this->customView;
    }

    public function hasCustomView(): bool
    {
        return $this->customView !== '' && view()->exists($this->customView);
    }

    /**
     * The wrapper view.
     *
     * It stays a real, always-resolvable template (rather than returning
     * `$customView` directly) so that a ViewColumn with no view yet cannot make
     * `getView()` throw from inside a table row.
     */
    public function getView(): string
    {
        return 'datatable::columns.view';
    }
}
