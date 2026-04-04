<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A table that exercises every branch of the main view at once: two sortable
 * columns (so multi-sort is reachable), a column-searchable column, one inline
 * filter of each shape, copyable and editable cells, expandable rows, bulk
 * actions, header actions of both kinds, and row actions covering visible,
 * hidden, disabled, grouped, URL-bearing and blocked-URL cases.
 *
 * Rendering assertions live in ViewRenderingTest / AccessibilityTest /
 * ViewEscapingTest; this fixture exists so those tests exercise real markup
 * rather than a stub.
 */
class ViewProbeTable extends DataTableComponent
{
    use HasImporting;

    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query();
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->sortable()->searchable()->columnSearchable()->editable()->copyable(),
            TextColumn::make('status')->sortable()->inlineFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            TextColumn::make('category')->editable()->copyable(),
            TextColumn::make('views')->sortable()->description('How many times this post was read')->sum(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
            SelectFilter::make('priority')->options(['low' => 'Low'])->visible(false),
        ];
    }

    public function headerActions(): array
    {
        return [
            HeaderAction::make('create')->label('Create')->action('createRow'),
            HeaderAction::make('docs')->label('Docs')->url('https://example.test/docs')->newTab(),
            HeaderAction::make('hidden_header')->label('Nope')->visible(static fn (): bool => false),
        ];
    }

    public function actions(): array
    {
        return [
            RowAction::make('view')->label('View')->icon('eye')->action('noop'),
            RowAction::make('hidden_row')->label('Hidden')->visible(static fn (): bool => false)->action('noop'),
            RowAction::make('disabled_row')->label('Disabled')->disabled(static fn (): bool => true)->action('noop'),
            RowAction::make('blocked_link')->label('Blocked')->url(static fn (): string => 'javascript:alert(1)'),
            RowAction::make('safe_link')->label('Safe')->url(static fn (Model $row): string => 'https://example.test/' . $row->getKey()),
            ActionGroup::make('more')->label('More')->actions([
                RowAction::make('archive')->label('Archive')->action('noop'),
                RowAction::make('hidden_grouped')->label('Hidden')->visible(static fn (): bool => false)->action('noop'),
            ]),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('bulk_delete')->label('Delete selected')->action('bulkNoop'),
            BulkAction::make('bulk_confirm')->label('Archive selected')->confirm('Sure?')->action('bulkNoop'),
        ];
    }

    public function hasExpandableContent(): bool
    {
        return true;
    }

    public function getExpandedContent(Model $row): string
    {
        return 'Detail for ' . $row->getKey();
    }

    public function createRow(): void {}

    public function noop(int $rowId): void {}

    /** @param array<int, int|string> $ids */
    public function bulkNoop(array $ids): void {}

    /** @param array<string, mixed> $row */
    public function mapImportRow(array $row, int $lineNumber): ?array
    {
        return ['title' => $row[0] ?? 'x'];
    }
}
