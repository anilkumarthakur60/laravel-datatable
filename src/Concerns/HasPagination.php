<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Livewire\Attributes\Locked;

trait HasPagination
{
    public int $perPage = 10;

    /**
     * Whether the configured default has already been applied.
     *
     * Livewire calls initialize* hooks on hydration as well as on mount
     * (SupportLifecycleHooks::hydrate()), so seeding unconditionally overwrote
     * the user's chosen page size on their very next interaction. This flag
     * travels in the snapshot, so it is only false during the real mount.
     */
    #[Locked]
    public bool $perPageSeeded = false;

    /** Livewire trait hook: seed the page size from config on first mount only. */
    public function initializeHasPagination(): void
    {
        if (! $this->perPageSeeded) {
            // An explicit ?per_page= in the URL is the user's choice and outranks
            // the configured default.
            if (! request()->has('per_page')) {
                $this->perPage = $this->defaultPerPage();
            }

            $this->perPageSeeded = true;
        }

        $this->perPage = $this->sanitisePerPage($this->perPage);
    }

    /** @return list<int> */
    public function getPerPageOptions(): array
    {
        $options = config('datatable.per_page_options', [10, 25, 50, 100]);

        if (! is_array($options)) {
            return [10, 25, 50, 100];
        }

        $options = array_values(array_filter(
            array_map(static fn (mixed $item): int => is_numeric($item) ? (int) $item : 0, $options),
            static fn (int $item): bool => $item > 0,
        ));

        return $options === [] ? [10, 25, 50, 100] : $options;
    }

    public function updatedPerPage(): void
    {
        $this->perPage = $this->sanitisePerPage($this->perPage);
        $this->resetPage();
    }

    /**
     * Reduce a client-supplied page size to one this table actually offers.
     *
     * `perPage` is URL-bound, so it arrives from the browser. The values that
     * matter are not the silly ones but the plausible ones: `?per_page=0` divides
     * by zero while paginating, `?per_page=-1` makes Eloquent drop the LIMIT
     * clause altogether and select the whole table, and `?per_page=1000000`
     * simply exhausts memory.
     */
    protected function sanitisePerPage(int $perPage): int
    {
        if (in_array($perPage, $this->allowedPerPageValues(), true)) {
            return $perPage;
        }

        return $this->defaultPerPage();
    }

    /**
     * Page sizes this table accepts.
     *
     * The configured default counts as allowed even when it is not one of the
     * offered options, that is a deliberate server-side choice, unlike the
     * value arriving in the query string.
     *
     * @return list<int>
     */
    protected function allowedPerPageValues(): array
    {
        $options = $this->getPerPageOptions();
        $default = $this->defaultPerPage();

        return in_array($default, $options, true) ? $options : [...$options, $default];
    }

    protected function defaultPerPage(): int
    {
        $default = (int) config('datatable.default_per_page', 10);

        return $default > 0 ? $default : 10;
    }
}
