<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Actions\BulkAction;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Row selection and bulk action dispatch.
 *
 * $selectedRows is bound with wire:model, which makes the browser the source of
 * truth for its contents. It is therefore re-resolved through the table's own
 * query() before any bulk action sees it: without that, one $wire.$set of a
 * hundred thousand ids turns "delete selected" into "delete everything, in every
 * tenant".
 */
trait HasBulkSelection
{
    /** @var array<int|string> IDs of selected rows. Client-supplied: always re-scoped before use. */
    public array $selectedRows = [];

    public bool $selectAll = false;

    public function updatedSelectAll(bool $value): void
    {
        if (! $value) {
            $this->selectedRows = [];

            return;
        }

        // Bounded on purpose: the selection travels in the component snapshot on
        // every subsequent request, so an unbounded pluck() of a large filtered
        // set is both a memory and a payload problem.
        $this->selectedRows = $this->buildQuery()
            ->limit($this->maxSelectableRows())
            ->pluck($this->getModel()->getQualifiedKeyName())
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();
    }

    public function updatedSelectedRows(): void
    {
        $this->selectAll = false;
        $this->selectedRows = $this->normaliseRowIds($this->selectedRows);
    }

    public function deselectAll(): void
    {
        $this->selectedRows = [];
        $this->selectAll = false;
    }

    public function getSelectedCount(): int
    {
        return count($this->selectedRows);
    }

    public function hasSelectedRows(): bool
    {
        return $this->selectedRows !== [];
    }

    /**
     * Dispatch a BulkAction by its registered name.
     *
     * @param bool $confirmed Set by the confirm dialog when the user accepts;
     *                        a confirmable action opens the dialog instead of
     *                        running when this is false.
     *
     * @throws AuthorizationException when the action is not permitted
     */
    public function executeBulkAction(string $actionName, bool $confirmed = false): void
    {
        $action = $this->findBulkAction($actionName);

        if ($action === null) {
            return;
        }

        if (! $action->isActionable()) {
            throw new AuthorizationException;
        }

        if (! $confirmed && $action->requiresConfirm()) {
            $this->stagePendingBulkAction($actionName);
            $this->openConfirmModal(
                $action->getConfirmTitle(),
                $action->getConfirmMessage(),
                $action->getConfirmButton(),
                $action->getCancelButton(),
            );

            return;
        }

        // Never hand the client's array to the handler: only ids the table's own
        // query() would return survive this.
        $ids = $this->resolveSelectedIdsInScope();

        if ($ids === []) {
            return;
        }

        if ($action->getLivewireAction() !== null) {
            $this->{$this->assertCallableAction($action->getLivewireAction())}($ids);
        } elseif ($action->getActionUsing() !== null) {
            ($action->getActionUsing())($ids);
        }

        // Bulk actions almost always write, and a cached page would keep serving
        // rows that no longer exist.
        $this->invalidateCache();

        if ($action->shouldDeselectAfter()) {
            $this->deselectAll();
        }
    }

    /**
     * Clear a selection that no longer matches what the table is showing.
     *
     * Called when the result set changes: a selection made before a filter was
     * applied is invisible to the user but still armed for the next bulk action.
     */
    public function clearSelectionOnResultChange(): void
    {
        if ($this->selectedRows !== [] || $this->selectAll) {
            $this->deselectAll();
        }
    }

    private function findBulkAction(string $name): ?BulkAction
    {
        foreach ($this->bulkActions() as $action) {
            if ($action->getName() === $name) {
                return $action;
            }
        }

        return null;
    }
}
