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

class UserDataTable extends DataTableComponent
{
    public function model(): string
    {
        return User::class;
    }

    public function query(): Builder
    {
        return User::query()->with('roles');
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
                ->class('btn btn-sm btn-outline-primary')
                ->action('editUser'),

            RowAction::make('delete')
                ->label('Delete')
                ->icon('trash')
                ->class('btn btn-sm btn-outline-danger')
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
                ->class('btn btn-primary btn-sm')
                ->action('createUser'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('delete_selected')
                ->label('Delete Selected')
                ->icon('trash')
                ->class('btn btn-sm btn-danger')
                ->action('bulkDelete')
                ->confirm('Delete all selected users?'),
        ];
    }

    // ── Action handlers ───────────────────────────────────────────────────────

    public function createUser(): void
    {
        $this->redirect(route('users.create'));
    }

    public function editUser(int $id): void
    {
        $this->redirect(route('users.edit', $id));
    }

    public function deleteUser(int $id): void
    {
        User::findOrFail($id)->delete();
        $this->dispatch('notify', message: 'User deleted.');
    }

    public function bulkDelete(array $ids): void
    {
        User::whereIn('id', $ids)->delete();
        $this->deselectAll();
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
- Add [query caching](/features/query-caching): set `$cacheEnabled = true`
