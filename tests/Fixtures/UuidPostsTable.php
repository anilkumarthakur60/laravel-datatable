<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table over a UUID-keyed model, covering the whole action round trip for a
 * non-integer primary key: render, dispatch by name, and dispatch through a
 * group.
 */
class UuidPostsTable extends DataTableComponent
{
    /** @var list<int|string> */
    public array $received = [];

    public function model(): string
    {
        return UuidPost::class;
    }

    public function query(): Builder
    {
        return UuidPost::query()->where('status', 'published');
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->sortable(),
            TextColumn::make('status'),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('delete')->action('deleteRow'),
            ActionGroup::make('more')->actions([
                RowAction::make('archive')->action('archiveRow'),
            ]),
        ];
    }

    public function deleteRow(string $rowId): void
    {
        $this->received[] = $rowId;

        UuidPost::whereKey($rowId)->delete();
    }

    public function archiveRow(string $rowId): void
    {
        $this->received[] = $rowId;

        UuidPost::whereKey($rowId)->update(['status' => 'archived']);
    }
}
