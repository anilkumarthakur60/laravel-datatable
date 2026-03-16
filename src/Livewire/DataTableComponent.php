<?php

declare(strict_types=1);

namespace Anil\DataTable\Livewire;

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Concerns\HasAggregates;
use Anil\DataTable\Concerns\HasBulkSelection;
use Anil\DataTable\Concerns\HasColumnSearch;
use Anil\DataTable\Concerns\HasColumnVisibility;
use Anil\DataTable\Concerns\HasExpandableRows;
use Anil\DataTable\Concerns\HasExporting;
use Anil\DataTable\Concerns\HasFiltering;
use Anil\DataTable\Concerns\HasInlineEditing;
use Anil\DataTable\Concerns\HasInlineFilters;
use Anil\DataTable\Concerns\HasPagination;
use Anil\DataTable\Concerns\HasQueryCaching;
use Anil\DataTable\Concerns\HasSearch;
use Anil\DataTable\Concerns\HasSorting;
use Anil\DataTable\Concerns\ResolvesRows;
use Anil\DataTable\Contracts\DataTableContract;
use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Filters\Filter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read LengthAwarePaginator<int, Model> $rows
 * @property-read array<string, mixed>              $aggregates
 */
abstract class DataTableComponent extends Component implements DataTableContract
{
    use HasAggregates;
    use HasBulkSelection;
    use HasColumnSearch;
    use HasColumnVisibility;
    use HasExpandableRows;
    use HasExporting;
    use HasFiltering;
    use HasInlineEditing;
    use HasInlineFilters;
    use HasPagination;
    use HasQueryCaching;
    use HasSearch;
    use HasSorting;
    use ResolvesRows;
    use WithPagination;

    /** @var list<string> Accepted values for theme(). */
    public const THEMES = ['host', 'auto', 'dark', 'light'];

    /**
     * The package view this component renders.
     *
     * A `view-string`, not a bare string: `datatable::` is a namespace the
     * package's own service provider registers at boot, so the name is only
     * resolvable once the package is installed in an application.
     *
     * @var view-string
     */
    private const VIEW = 'datatable::datatable';

    // ── URL-persisted state ───────────────────────────────────────────────────

    #[Url(as: 'q', history: false, keep: false)]
    public string $search = '';

    #[Url(as: 'sort', history: false, keep: false)]
    public string $sortColumn = '';

    /** @var 'asc'|'desc' */
    #[Url(as: 'dir', history: false, keep: false)]
    public string $sortDirection = 'asc';

    #[Url(as: 'per_page', history: false, keep: false)]
    public int $perPage = 10;

    /** @var array<string, mixed> */
    #[Url(as: 'filters', history: false, keep: false)]
    public array $activeFilters = [];

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Optional: set a custom filename for CSV exports.
     *
     * Locked, along with everything below it: none of this is user input. These
     * are server-set properties, and a Livewire client can write any public
     * property it likes: an unlocked pendingActionName plus a confirmAction()
     * call is a complete bypass of the confirmation gate.
     */
    #[Locked]
    public string $exportFilename = 'export';

    /** Track whether the Alpine confirm modal is open. */
    #[Locked]
    public bool $showConfirmModal = false;

    #[Locked]
    public string $confirmModalTitle = '';

    #[Locked]
    public string $confirmModalMessage = '';

    #[Locked]
    public string $confirmModalButton = '';

    #[Locked]
    public string $confirmModalCancel = '';

    #[Locked]
    public ?string $pendingActionName = null;

    #[Locked]
    public mixed $pendingActionRowId = null;

    /**
     * Which kind of action the open confirm dialog belongs to: 'row' or 'bulk'.
     *
     * Without this, confirmAction() looked up row actions only, so a confirmable
     * bulk action could never run, and a stale pendingActionName left over from
     * a dismissed row dialog would be executed by the next "Yes, proceed",
     * applying a destructive action to the wrong target.
     */
    #[Locked]
    public ?string $pendingActionType = null;

    /** @var array<string, RowAction>|null Per-request memo; never a public property. */
    private ?array $rowActionIndex = null;

    /** Per-request memo of the model instance. Never static: Octane reuses workers. */
    private ?Model $modelInstance = null;

    // ── Abstract: subclasses must implement ───────────────────────────────────

    abstract public function model(): string;

    abstract public function columns(): array;

    // ── Optional overrides ────────────────────────────────────────────────────

    /** @return Filter[] */
    public function filters(): array
    {
        return [];
    }

    /** @return array<RowAction|ActionGroup> */
    public function actions(): array
    {
        return [];
    }

    /** @return HeaderAction[] */
    public function headerActions(): array
    {
        return [];
    }

    /** @return BulkAction[] */
    public function bulkActions(): array
    {
        return [];
    }

    /**
     * Override to customise the base Eloquent query (scopes, eager loads, etc.).
     */
    public function query(): Builder
    {
        return $this->getModel()->newQuery();
    }

    // ── Core query pipeline ───────────────────────────────────────────────────

    /**
     * @return Builder<Model>
     */
    public function buildQuery(): Builder
    {
        // Group the developer's own constraints once, before ours are appended:
        // an ungrouped orWhere() in query() makes every filter below bind to only
        // one branch of the disjunction, so rows escape the filter. Returns a
        // clone too, so a memoising query() cannot accumulate our clauses across
        // the several calls made per request.
        $query = $this->wrapBaseQueryConstraints($this->query());

        $this->applySearch($query);
        $this->applyFilters($query);
        $this->applyColumnSearch($query);
        $this->applyColumnFilters($query);
        $this->applySorting($query);

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    #[Computed]
    public function rows(): LengthAwarePaginator
    {
        if ($this->cacheEnabled) {
            return Cache::store($this->cacheStore)
                ->remember(
                    $this->getCacheKey(),
                    $this->cacheTtl,
                    fn () => $this->buildQuery()->paginate($this->perPage, ['*'], 'page'),
                );
        }

        return $this->buildQuery()->paginate($this->perPage, ['*'], 'page');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function getModel(): Model
    {
        if ($this->modelInstance !== null) {
            return $this->modelInstance;
        }

        $class = $this->model();
        $instance = new $class;

        if (! $instance instanceof Model) {
            throw DataTableException::invalidModel($class);
        }

        // Memoised per request, never statically: under Octane a static cache
        // would outlive the request and leak between them.
        return $this->modelInstance = $instance;
    }

    /**
     * Which theme signal this table follows: 'host', 'auto', 'dark' or 'light'.
     *
     * Read on every render, so overriding it is all a per-user or run-time theme
     * needs: back it with a stored preference, or with a public property your
     * own toggle writes:
     *
     *   public string $mode = 'host';
     *   public function theme(): string { return $this->mode; }
     *
     * Leave it as 'host' if the surrounding page already toggles a dark class:
     * the stylesheet follows that on its own, with no server round-trip.
     */
    public function theme(): string
    {
        $theme = config('datatable.theme', 'host');

        return in_array($theme, self::THEMES, true) ? $theme : 'host';
    }

    /** Collect CSS row classes from all columns' rowClass callbacks. */
    public function getRowClass(mixed $row): string
    {
        $classes = [];

        foreach ($this->columns() as $column) {
            $class = $column->getRowClass($row);

            if ($class !== '') {
                $classes[] = $class;
            }
        }

        return implode(' ', $classes);
    }

    /** Whether any column has columnSearchable() set. */
    public function hasColumnSearchableColumns(): bool
    {
        foreach ($this->getVisibleColumns() as $col) {
            if ($col->isColumnSearchable()) {
                return true;
            }
        }

        return false;
    }

    // ── Row action dispatching ────────────────────────────────────────────────

    /**
     * Entry point for a row action click.
     *
     * Both arguments come from the browser, so neither is trusted: the action is
     * looked up among the ones this table declared, the row is re-read through
     * query(), and the action's own authorization is re-evaluated here: hiding a
     * button in the template is not a permission check.
     *
     * @throws AuthorizationException when the action is not permitted for this row
     */
    public function handleRowAction(string $actionName, mixed $rowId): void
    {
        $action = $this->findRowAction($actionName);

        if ($action === null) {
            return;
        }

        $row = $this->resolveRowInScope($rowId);

        if ($row === null) {
            // Stale id: the row was deleted, or was never in this table's scope.
            // Indistinguishable from the outside, and neither deserves a 500.
            return;
        }

        if (! $action->isActionable($row)) {
            throw new AuthorizationException;
        }

        if ($action->requiresConfirm()) {
            $this->pendingActionType = 'row';
            $this->pendingActionName = $actionName;
            $this->pendingActionRowId = $row->getKey();
            $this->openConfirmModal(
                $action->getConfirmTitle(),
                $action->getConfirmMessage(),
                $action->getConfirmButton(),
                $action->getCancelButton(),
            );

            return;
        }

        $this->dispatchRowAction($action, $row);
    }

    public function openConfirmModal(
        string $title,
        string $message,
        string $confirmButton,
        string $cancelButton,
    ): void {
        $this->confirmModalTitle = $title;
        $this->confirmModalMessage = $message;
        $this->confirmModalButton = $confirmButton;
        $this->confirmModalCancel = $cancelButton;
        $this->showConfirmModal = true;
    }

    /**
     * Called by the confirm modal when the user accepts.
     *
     * The staged action is re-resolved and re-authorized rather than replayed
     * from state, and the pending slot is cleared unconditionally so a dismissed
     * dialog can never leave something armed for the next confirmation.
     *
     * @throws AuthorizationException when the staged action is no longer permitted
     */
    public function confirmAction(): void
    {
        $type = $this->pendingActionType;
        $name = $this->pendingActionName;
        $rowId = $this->pendingActionRowId;

        $this->clearPendingAction();

        if ($name === null) {
            return;
        }

        if ($type === 'bulk') {
            $this->executeBulkAction($name, confirmed: true);

            return;
        }

        if ($type === 'header') {
            $this->dispatchConfirmedHeaderAction($name);

            return;
        }

        $action = $this->findRowAction($name);

        if ($action === null) {
            return;
        }

        $row = $this->resolveRowInScope($rowId);

        if ($row === null) {
            return;
        }

        if (! $action->isActionable($row)) {
            throw new AuthorizationException;
        }

        $this->dispatchRowAction($action, $row);
    }

    public function cancelAction(): void
    {
        $this->clearPendingAction();
    }

    /** Stage a confirmable bulk action, so confirmAction() knows what to run. */
    public function stagePendingBulkAction(string $actionName): void
    {
        $this->pendingActionType = 'bulk';
        $this->pendingActionName = $actionName;
        $this->pendingActionRowId = null;
    }

    public function clearPendingAction(): void
    {
        $this->showConfirmModal = false;
        $this->pendingActionType = null;
        $this->pendingActionName = null;
        $this->pendingActionRowId = null;
    }

    // ── Header action dispatching ─────────────────────────────────────────────

    /**
     * @throws AuthorizationException when the header action is not permitted
     */
    public function handleHeaderAction(string $actionName): void
    {
        foreach ($this->headerActions() as $action) {
            if ($action->getName() !== $actionName || ! $action->isLivewireAction()) {
                continue;
            }

            // Header actions were previously dispatched on a name match alone.
            // The render-time visibility check did not apply to them.
            if (! $action->isActionable()) {
                throw new AuthorizationException;
            }

            if ($action->requiresConfirm()) {
                $this->pendingActionType = 'header';
                $this->pendingActionName = $actionName;
                $this->pendingActionRowId = null;
                $this->openConfirmModal(
                    $action->getConfirmTitle(),
                    $action->getConfirmMessage(),
                    $action->getConfirmButton(),
                    $action->getCancelButton(),
                );

                return;
            }

            $this->{$this->assertCallableAction($action->getLivewireAction())}();

            return;
        }
    }

    // ── Rendering ─────────────────────────────────────────────────────────────

    public function render(): View
    {
        return view(self::VIEW, [
            'rows'           => $this->rows,
            'columns'        => $this->getVisibleColumns(),
            'allColumns'     => $this->columns(),
            'filters'        => $this->filters(),
            'rowActions'     => $this->actions(),
            'bulkActions'    => $this->bulkActions(),
            'headerActions'  => $this->headerActions(),
            'perPageOptions' => $this->getPerPageOptions(),
        ]);
    }

    /**
     * Run a staged header action after confirmation, re-resolving and
     * re-authorizing rather than replaying whatever the state still held.
     *
     * @throws AuthorizationException when the action is no longer permitted
     */
    private function dispatchConfirmedHeaderAction(string $actionName): void
    {
        foreach ($this->headerActions() as $action) {
            if ($action->getName() !== $actionName || ! $action->isLivewireAction()) {
                continue;
            }

            if (! $action->isActionable()) {
                throw new AuthorizationException;
            }

            $this->{$this->assertCallableAction($action->getLivewireAction())}();

            return;
        }
    }

    /**
     * Hand a verified, in-scope row to the action's handler.
     *
     * The handler still receives the primary key by default, so existing
     * `deleteRow(int $rowId)` handlers keep working; type-hint a Model on the
     * first parameter to receive the resolved record instead.
     */
    private function dispatchRowAction(RowAction $action, Model $row): void
    {
        if (! $action->isLivewireAction()) {
            return;
        }

        $this->callRowHandler((string) $action->getLivewireAction(), $row);
    }

    /**
     * Look up a row action by the name the client sent.
     *
     * Indexed rather than rescanned so a duplicate name is caught instead of
     * silently shadowing: the name is the only thing the dispatcher has, so two
     * actions sharing one means the wrong handler runs. Memoised per request.
     */
    private function findRowAction(string $name): ?RowAction
    {
        if ($this->rowActionIndex === null) {
            /** @var array<string, RowAction> $index */
            $index = Action::indexByName($this->actions());
            $this->rowActionIndex = $index;
        }

        return $this->rowActionIndex[$name] ?? null;
    }
}
