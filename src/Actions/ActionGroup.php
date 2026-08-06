<?php

declare(strict_types=1);

namespace Anil\DataTable\Actions;

use Anil\DataTable\Exceptions\DataTableException;

/**
 * A dropdown that collects several row actions behind one trigger.
 *
 * A group *is* an {@see Action}. It used to fake the base API by copy-pasting
 * five members out of it, which cost it `isDisabled()`, `confirm()`,
 * `isAuthorized()`, `isActionable()` and `resolveUrl()`, so the row template's
 * `instanceof` branches were mandatory, and a group placed where a RowAction was
 * expected fataled on the first missing method. Extending the base removes the
 * duplication and makes the union in `actions()` genuinely polymorphic.
 *
 * ## Nesting is rejected, deliberately
 *
 * A group inside a group is refused at definition time rather than supported.
 * Three reasons, in order of weight:
 *
 * 1. `DataTableComponent::findRowAction(): ?RowAction` walks a group's children
 *    and returns one. A nested group reached that `return` and produced a
 *    `TypeError`: a hard 500 on click. Rejecting nesting is what makes that
 *    declared return type honest, instead of a lie waiting for a consumer.
 * 2. The row template renders a group only at the top level; a nested one would
 *    render as a broken button inside the parent dropdown, not as a submenu.
 *    A real submenu needs recursive partials plus `aria-haspopup` menu
 *    semantics, which is a much bigger change than the feature is worth.
 * 3. Nested dropdowns in a table cell are poor UX regardless.
 *
 * The failure is therefore loud, immediate, and at definition time, where the
 * developer can see it, rather than on an end user's click.
 */
class ActionGroup extends Action
{
    protected string $class = 'dt-btn dt-btn--sm dt-btn--outline';

    /** @var array<int, RowAction> */
    protected array $actions = [];

    /**
     * The actions shown inside the dropdown.
     *
     * @param array<array-key, RowAction> $actions
     *
     * @throws DataTableException on a nested group, a non-RowAction member, or a
     *                            duplicate name inside the group
     */
    public function actions(array $actions): static
    {
        $members = [];

        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($actions as $action) {
            if ($action instanceof self) {
                throw new DataTableException(sprintf(
                    'Action group [%s] may not contain another action group ([%s]). Nested groups are not supported: the row-action dispatcher resolves a group member to a RowAction, so a nested group would fail at runtime on the user\'s click. Flatten the group, or use a second top-level group instead.',
                    $this->name,
                    $action->getName(),
                ));
            }

            if (! $action instanceof RowAction) {
                throw new DataTableException(sprintf(
                    'Action group [%s] may only contain %s instances, [%s] given. Header and bulk actions are dispatched through different entry points and cannot be placed in a row-action group.',
                    $this->name,
                    RowAction::class,
                    get_debug_type($action),
                ));
            }

            $name = $action->getName();

            if ($name === $this->name) {
                throw new DataTableException(sprintf(
                    'Action [%s] inside group [%s] shares the group\'s own name. Names must be unique across a table, because the name is the only thing the dispatcher looks up.',
                    $name,
                    $this->name,
                ));
            }

            if (isset($seen[$name])) {
                throw new DataTableException(sprintf(
                    'Duplicate action name [%s] inside group [%s]. Two buttons sharing one name means the dispatcher runs whichever it finds first, so the button the user clicked is not the action that runs.',
                    $name,
                    $this->name,
                ));
            }

            $seen[$name] = true;
            $members[] = $action;
        }

        $this->actions = $members;

        return $this;
    }

    /** @return array<int, RowAction> */
    public function getActions(): array
    {
        return $this->actions;
    }

    /**
     * The members this user may actually use, for the given row.
     *
     * @return array<int, RowAction>
     */
    public function getActionableActions(mixed $row = null): array
    {
        return array_values(array_filter(
            $this->actions,
            static fn (RowAction $action): bool => $action->isActionable($row),
        ));
    }

    public function hasActionableActions(mixed $row = null): bool
    {
        foreach ($this->actions as $action) {
            if ($action->isActionable($row)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A group is actionable only while it has something in it the user may run.
     *
     * Without the extra clause a group whose every member is hidden or
     * unauthorized still renders: a trigger button that opens an empty dropdown,
     * which reads as a broken table rather than as an absent permission.
     */
    public function isActionable(mixed $row = null): bool
    {
        return parent::isActionable($row) && $this->hasActionableActions($row);
    }

    /**
     * A group dispatches nothing of its own, so it can never require
     * confirmation. Its members carry their own `confirm()` state.
     */
    public function requiresConfirm(): bool
    {
        return false;
    }

    /**
     * @throws DataTableException always: see {@see requiresConfirm()}
     */
    public function confirm(
        ?string $message = null,
        ?string $title = null,
        ?string $confirmButton = null,
        ?string $cancelButton = null,
    ): static {
        throw new DataTableException(sprintf(
            'Action group [%s] cannot be confirmed: opening a dropdown is not a mutation. Put confirm() on the action inside the group that actually runs.',
            $this->name,
        ));
    }

    /**
     * @throws DataTableException always: a group has no handler of its own
     */
    public function action(string $livewireMethod): static
    {
        throw new DataTableException(sprintf(
            'Action group [%s] cannot target a method ([%s]): a group only opens a dropdown. Put action() on the RowAction inside it.',
            $this->name,
            $livewireMethod,
        ));
    }
}
