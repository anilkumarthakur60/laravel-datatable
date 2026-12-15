# Quick Start

This guide walks you from a fresh install to a fully functional user table in about 5 minutes.

## 1. Generate the component

```bash
php artisan make:datatable User --model=User
```

This creates `app/Livewire/DataTables/UserDataTable.php`.

## 2. Define columns, filters & actions

```php
<?php

namespace App\Livewire\DataTables;

use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\BooleanColumn;
use Anil\DataTable\Columns\DateColumn;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Filters\TextFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class UserDataTable extends DataTableComponent
{
    public function model(): string
    {
        return User::class;
    }

    /**
     * The authorization boundary. Put your tenancy and ownership scopes here:
     * every row action, bulk action and inline edit re-reads its target through
     * this query, so an id from the browser can never reach a row the table
     * would not show.
     */
    public function query(): Builder
    {
        return User::query()->with('roles');
        // e.g. ->where('team_id', auth()->user()->team_id)
    }

    public function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('ID')
                ->sortable()
                ->alignRight(),

            TextColumn::make('name')
                ->label('Name')
                ->searchable()
                ->sortable()
                ->copyable()
                ->columnSearchable(),

            TextColumn::make('email')
                ->label('Email')
                ->searchable()
                ->sortable()
                ->copyable(),

            BadgeColumn::make('role')
                ->label('Role')
                ->colors(['admin' => 'danger', 'editor' => 'warning', 'user' => 'secondary'])
                ->sortable(),

            BooleanColumn::make('is_active')
                ->label('Active')
                ->sortable(),

            DateColumn::make('created_at')
                ->label('Joined')
                ->sortable()
                ->diffForHumans(),
        ];
    }

    public function filters(): array
    {
        return [
            TextFilter::make('name')->label('Name'),

            SelectFilter::make('role')
                ->label('Role')
                ->options(['admin' => 'Admin', 'editor' => 'Editor', 'user' => 'User']),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('edit')
                ->label('Edit')
                ->icon('pencil')
                ->class('dt-btn dt-btn--sm dt-btn--outline')
                ->can('update')                       // UserPolicy::update(), checked at render AND dispatch
                ->action('editUser'),

            RowAction::make('delete')
                ->label('Delete')
                ->icon('trash')
                ->class('dt-btn dt-btn--sm dt-btn--danger')
                ->can('delete')
                ->action('deleteUser')
                ->confirm('Delete this user?', 'This cannot be undone.'),
        ];
    }

    public function headerActions(): array
    {
        return [
            HeaderAction::make('create')
                ->label('New User')
                ->icon('plus-lg')
                ->class('dt-btn dt-btn--sm dt-btn--primary')
                ->authorize(fn () => auth()->user()?->can('create', User::class) ?? false)
                ->action('createUser'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('delete_selected')
                ->label('Delete Selected')
                ->icon('trash')
                ->class('dt-btn dt-btn--sm dt-btn--danger')
                ->can('deleteAny', passRow: false)    // a bulk action has no single row to pass
                ->action('bulkDelete')
                ->confirm('Delete all selected users?'),
        ];
    }

    // ── Action handlers ───────────────────────────────────────────────────────
    //
    // Handlers are public Livewire methods, so the browser can call them
    // directly, skipping the button and its ->can() check. Authorize inside them.

    public function createUser(): void
    {
        Gate::authorize('create', User::class);

        $this->redirect(route('users.create'));
    }

    // Type-hinting the model opts in to receiving the row that was already
    // re-read through query(), instead of a raw id.
    public function editUser(User $user): void
    {
        Gate::authorize('update', $user);

        $this->redirect(route('users.edit', $user));
    }

    public function deleteUser(User $user): void
    {
        Gate::authorize('delete', $user);

        $user->delete();
        $this->dispatch('notify', message: 'User deleted.');
    }

    public function bulkDelete(): void
    {
        // Never trust the argument: re-read the selection through query().
        $users = $this->query()->whereKey($this->resolveSelectedIdsInScope())->get();

        $users->each(fn (User $user) => Gate::authorize('delete', $user));

        $users->each->delete();
    }
}
```

## 3. Use it in Blade

```blade
{{-- resources/views/users/index.blade.php --}}
<x-layout>
    <livewire:data-tables.user-data-table />
</x-layout>
```

## 4. Add to routes (if needed)

```php
Route::get('/users', UserIndex::class)->name('users.index');
```

## What you get

![A table built from the code above](/screenshot.png)

Running this gives you a table with:

- ✅ Global search across name + email
- ✅ Per-column inline search on the Name column  
- ✅ Sortable columns  
- ✅ Role and Name filters in a collapsible panel  
- ✅ Active boolean indicator with icon  
- ✅ Relative date display with full date tooltip  
- ✅ Copy-to-clipboard on name and email  
- ✅ Edit + Delete row actions with confirmation modal  
- ✅ Bulk delete with confirmation  
- ✅ CSV export  
- ✅ Column visibility toggle  
- ✅ Pagination with per-page selector  

## Next steps

- Add [aggregates](/features/aggregates): `->sum()` on a column for a totals footer
- Add [inline editing](/features/inline-editing): `->editable()` on a column
- Add [expandable rows](/features/expandable-rows): override `getExpandedContent()`
- Add [query caching](/features/query-caching) with `cache_enabled` in the config
