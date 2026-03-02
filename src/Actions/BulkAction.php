<?php

declare(strict_types=1);

namespace Anil\DataTable\Actions;

use Closure;

/**
 * An action applied to the current selection.
 *
 * `action()` / `getLivewireAction()` / `isLivewireAction()` are inherited from
 * {@see Action} rather than redeclared. The copy that used to live here omitted
 * `isLivewireAction()`, which is why the bulk dispatcher open-codes a
 * `getLivewireAction() !== null` comparison instead of asking the action.
 *
 * A bulk action has no row, so its `visible()`, `disabled()`, `authorize()` and
 * `can()` predicates are all evaluated with a null row: `can()` with
 * `$passRow` left at its default therefore fails closed, which is intended:
 * use `->can('ability', passRow: false)` for a table-wide gate.
 */
class BulkAction extends Action
{
    /**
     * Inline PHP closure: receives the in-scope selected ids, returns void.
     *
     * @var (Closure(array<int, string>): void)|null
     */
    protected ?Closure $actionUsing = null;

    protected bool $deselectAfter = true;

    /**
     * @param Closure(array<int, string>): void $callback
     */
    public function actionUsing(Closure $callback): static
    {
        $this->actionUsing = $callback;

        return $this;
    }

    public function deselectAfter(bool $value = true): static
    {
        $this->deselectAfter = $value;

        return $this;
    }

    /**
     * @return (Closure(array<int, string>): void)|null
     */
    public function getActionUsing(): ?Closure
    {
        return $this->actionUsing;
    }

    public function shouldDeselectAfter(): bool
    {
        return $this->deselectAfter;
    }
}
