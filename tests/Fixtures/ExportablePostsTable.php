<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use DateTimeImmutable;
use Illuminate\Support\Collection;

/**
 * A table whose columns emit every value shape the exporter has to survive.
 *
 * `false`, a `Collection`, a nested array and a value object all used to export
 * as an empty cell, causing silent data loss without warning. Nested arrays also
 * raised "Array to string conversion" *into the CSV byte stream*.
 */
class ExportablePostsTable extends DataTableComponent
{
    public bool $allowExport = true;

    /** Label for the first column, so a hostile header can be exercised. */
    public string $titleLabel = '';

    /** Overrides the export filename, so sanitisation can be exercised. */
    public string $baseFilename = '';

    public function model(): string
    {
        return Post::class;
    }

    public function canExport(): bool
    {
        return $this->allowExport;
    }

    public function columns(): array
    {
        return [
            $this->titleLabel === ''
                ? TextColumn::make('title')
                : TextColumn::make('title')->label($this->titleLabel),
            TextColumn::make('is_published')->label('Published')
                ->formatUsing(static fn (mixed $value): bool => (bool) $value),
            TextColumn::make('tags')
                ->formatUsing(static fn (): Collection => new Collection(['red', 'green'])),
            TextColumn::make('meta')
                ->formatUsing(static fn (): array => [['a', 'b'], ['c']]),
            TextColumn::make('options')
                ->formatUsing(static fn (): array => ['first' => 'A', 'last' => 'B']),
            TextColumn::make('published_at')
                ->formatUsing(static fn (): DateTimeImmutable => new DateTimeImmutable('2026-08-20 13:45:00')),
            TextColumn::make('nothing')
                ->formatUsing(static fn (): null => null),
        ];
    }

    protected function exportBaseFilename(): string
    {
        return $this->baseFilename !== '' ? $this->baseFilename : parent::exportBaseFilename();
    }
}
