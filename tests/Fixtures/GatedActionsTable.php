<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * Header and bulk actions carrying the predicates that used to be accepted and
 * then discarded: visible(), disabled() and confirm() were all inherited from
 * Action but read nowhere on either path, so a developer's defence in depth was
 * silently deleted by the framework.
 */
class GatedActionsTable extends DataTableComponent
{
    public const MARKER = '__exported__';

    /** @var list<string> */
    public array $ran = [];

    /** @var list<int|string> */
    public array $purged = [];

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
        return [TextColumn::make('title'), TextColumn::make('status')];
    }

    public function headerActions(): array
    {
        return [
            HeaderAction::make('export_all')->action('exportAll'),
            HeaderAction::make('hidden_export')->action('exportAll')->visible(static fn (): bool => false),
            HeaderAction::make('disabled_export')->action('exportAll')->disabled(static fn (): bool => true),
            HeaderAction::make('gated_export')->action('exportAll')->can('manage-posts', passRow: false),
            HeaderAction::make('create')->url('/posts/create'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::make('purge')->action('purgeRows'),
            BulkAction::make('hidden_purge')->action('purgeRows')->visible(static fn (): bool => false),
            BulkAction::make('disabled_purge')->action('purgeRows')->disabled(static fn (): bool => true),
            BulkAction::make('closure_purge')->actionUsing(static function (array $ids): void {
                Post::whereKey($ids)->delete();
            }),
        ];
    }

    /**
     * Writes a marker row as well as the in-memory flag: a 403 response drops
     * the component state, so a test needs an observable outside it to prove the
     * handler never ran.
     */
    public function exportAll(): void
    {
        $this->ran[] = 'exportAll';

        Post::forceCreate(['title' => self::MARKER, 'status' => 'archived']);
    }

    /** @param array<int, int|string> $ids */
    public function purgeRows(array $ids): void
    {
        $this->purged = array_values($ids);

        Post::whereKey($ids)->delete();
    }
}
