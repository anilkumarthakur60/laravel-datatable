<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A UUID-keyed table with every key-bearing control on it, so the rendered
 * attributes can be checked for the unquoted-primary-key bug (finding V4):
 * row actions, grouped row actions, the expand toggle, the row checkbox and the
 * inline-edit trigger all embed a key into a JavaScript-evaluated attribute.
 */
class UuidViewProbeTable extends DataTableComponent
{
    public function model(): string
    {
        return UuidPost::class;
    }

    public function query(): Builder
    {
        return UuidPost::query();
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->sortable()->editable()->copyable(),
            TextColumn::make('status')->sortable(),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('delete')->label('Delete')->icon('trash')->action('noop'),
            ActionGroup::make('more')->label('More')->actions([
                RowAction::make('archive')->label('Archive')->action('noop'),
            ]),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('bulk_delete')->label('Delete selected')->action('bulkNoop'),
        ];
    }

    public function hasExpandableContent(): bool
    {
        return true;
    }

    public function getExpandedContent(Model $row): string
    {
        return 'Detail';
    }

    public function noop(string $rowId): void {}

    /** @param array<int, int|string> $ids */
    public function bulkNoop(array $ids): void {}
}
