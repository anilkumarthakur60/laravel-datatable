<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table whose row actions live inside dropdown groups, including a group whose
 * every member is unauthorized: the case that used to render an empty dropdown.
 */
class GroupedActionsTable extends DataTableComponent
{
    /** @var list<int|string> */
    public array $received = [];

    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query()->where('status', 'published');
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
            ActionGroup::make('more')->icon('dots')->actions([
                RowAction::make('archive')->action('archiveRow'),
                RowAction::make('hidden_archive')->action('archiveRow')->visible(static fn (): bool => false),
            ]),
            ActionGroup::make('danger')->actions([
                RowAction::make('nuke')->action('archiveRow')->visible(static fn (): bool => false),
            ]),
        ];
    }

    public function archiveRow(int $rowId): void
    {
        $this->received[] = $rowId;

        Post::whereKey($rowId)->update(['status' => 'archived']);
    }
}
