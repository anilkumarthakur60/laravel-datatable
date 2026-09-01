<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Anil\DataTable\Exceptions\DataTableException;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * Click-to-edit support for columns marked ->editable().
 *
 * Everything here is reachable from the browser, so the trait treats its own
 * state as untrusted: the row is always re-read through the table's query()
 * scope, and the target column is re-checked against the declared editable set
 * on save rather than trusted from the state that startEditing() left behind.
 */
trait HasInlineEditing
{
    /**
     * Casts for which an empty submission means null rather than "".
     *
     * @var list<string>
     */
    private const EMPTY_MEANS_NULL_CASTS = [
        'int', 'integer', 'real', 'float', 'double', 'decimal',
        'date', 'datetime', 'immutable_date', 'immutable_datetime',
        'timestamp', 'bool', 'boolean',
    ];

    /**
     * The primary key of the row currently being edited.
     *
     * Locked: only startEditing() may set this. Left writable, a client could
     * point an in-progress edit at any row it liked and skip the editable-column
     * check entirely.
     */
    #[Locked]
    public mixed $editingRowId = null;

    /** The column name currently being edited. Locked for the same reason. */
    #[Locked]
    public string $editingColumn = '';

    /** The live value in the inline edit input: bound by wire:model, so writable. */
    public string $editingValue = '';

    public function startEditing(mixed $rowId, string $column, string $currentValue): void
    {
        if (! $this->isInlineEditableColumn($column)) {
            return;
        }

        if ($this->resolveRowInScope($rowId) === null) {
            return;
        }

        $this->editingRowId = $rowId;
        $this->editingColumn = $column;
        $this->editingValue = $currentValue;
    }

    public function saveInlineEdit(): void
    {
        if ($this->editingRowId === null || $this->editingColumn === '') {
            return;
        }

        // Re-check on save, never trust the stored state: the column must still be
        // a declared editable column of this table.
        if (! $this->isInlineEditableColumn($this->editingColumn)) {
            $this->cancelInlineEdit();

            return;
        }

        // Re-read through query(), the host app's tenancy/ownership boundary, so an
        // edit can never reach a row this table would not display.
        $model = $this->resolveRowInScope($this->editingRowId);

        if ($model === null) {
            $this->cancelInlineEdit();

            return;
        }

        $this->authorizeInlineEdit($model, $this->editingColumn);

        // Second layer, kept deliberately: the model's own mass-assignment rules.
        if (! $model->isFillable($this->editingColumn)) {
            throw DataTableException::columnNotFillable($this->editingColumn, $model::class);
        }

        $model->update([$this->editingColumn => $this->castInlineEditValue($model, $this->editingColumn, $this->editingValue)]);

        // Capture the edited identity before clearing state, so the dispatched
        // event carries the saved values rather than the reset (null/empty) ones.
        $savedRowId = $this->editingRowId;
        $savedColumn = $this->editingColumn;
        $savedValue = $this->editingValue;

        $this->cancelInlineEdit();

        // The row just changed: a cached page would keep serving the old value
        // for the rest of the TTL.
        $this->invalidateCache();

        $this->dispatch('datatable:inline-edit-saved', [
            'rowId'  => $savedRowId,
            'column' => $savedColumn,
            'value'  => $savedValue,
        ]);
    }

    public function cancelInlineEdit(): void
    {
        $this->editingRowId = null;
        $this->editingColumn = '';
        $this->editingValue = '';
    }

    public function isEditing(mixed $rowId, string $column): bool
    {
        if ($this->editingColumn !== $column || $this->editingRowId === null) {
            return false;
        }

        return (string) $this->editingRowId === (string) $rowId;
    }

    /**
     * Authorization hook for inline edits. Override to authorize per row and
     * column, e.g. `$this->authorize('update', $row);`.
     *
     * No-op by default so enabling this package's fixes cannot silently break an
     * existing table, but if a column is editable, do implement it.
     */
    protected function authorizeInlineEdit(Model $row, string $column): void
    {
        // Intentionally empty: see the docblock.
    }

    /**
     * Whether $column is a column THIS table declared as inline-editable.
     *
     * Checks the declared set rather than the currently visible set: hiding a
     * column must not be what decides whether it can be written.
     */
    protected function isInlineEditableColumn(string $column): bool
    {
        if ($column === '') {
            return false;
        }

        foreach ($this->columns() as $col) {
            if ($col instanceof Column && $col->getName() === $column && $col->isEditable()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Coerce the submitted string to something the attribute can actually store.
     *
     * Livewire hands us a string from a text input. For a string column "" is a
     * legitimate value and is kept as-is; for a numeric or date cast it is not a
     * value at all, and passing it through raises a database error rather than
     * reporting a user mistake, so it becomes null.
     */
    protected function castInlineEditValue(Model $model, string $column, string $value): mixed
    {
        if ($value !== '') {
            return $value;
        }

        $cast = $model->getCasts()[$column] ?? null;

        if (! is_string($cast)) {
            return $value;
        }

        $cast = strtolower(explode(':', $cast, 2)[0]);

        return in_array($cast, self::EMPTY_MEANS_NULL_CASTS, true) ? null : $value;
    }
}
