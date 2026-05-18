<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A table whose query() is scoped, standing in for the tenancy/ownership scope a
 * host application applies. Anything outside `status = published` must be
 * unreachable from every action, no matter what id the client sends.
 */
class ScopedPostsTable extends DataTableComponent
{
    /** @var list<int|string> */
    public array $receivedRowIds = [];

    /** @var list<int|string> */
    public array $receivedBulkIds = [];

    /** @var list<string> */
    public array $receivedModelTitles = [];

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
            TextColumn::make('title')->sortable()->searchable()->columnSearchable()->editable(),
            TextColumn::make('status'),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('delete')->action('deleteRow'),
            RowAction::make('hidden_delete')->action('deleteRow')->visible(fn (): bool => false),
            RowAction::make('gated_delete')->action('deleteRow')->can('destroy-post'),
            RowAction::make('takes_model')->action('handleModel'),
            RowAction::make('confirmed_delete')->action('deleteRow')->confirm('Sure?'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('bulk_delete')->action('bulkDelete'),
            BulkAction::make('confirmed_bulk_delete')->action('bulkDelete')->confirm('Sure?'),
            BulkAction::make('hidden_bulk')->action('bulkDelete')->visible(fn (): bool => false),
        ];
    }

    /** Backward-compatible handler shape: receives the primary key. */
    public function deleteRow(int $rowId): void
    {
        $this->receivedRowIds[] = $rowId;

        Post::whereKey($rowId)->delete();
    }

    /** Opt-in handler shape: a Model-typed parameter receives the resolved row. */
    public function handleModel(Model $row): void
    {
        $this->receivedModelTitles[] = (string) $row->getAttribute('title');
    }

    /** @param array<int, int|string> $ids */
    public function bulkDelete(array $ids): void
    {
        $this->receivedBulkIds = array_values($ids);

        Post::whereKey($ids)->delete();
    }
}
