<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table with a real `mapImportRow()`, which is what the import happy path was
 * never tested against.
 *
 * The mapper deliberately returns attributes the model does not declare fillable
 * (`status`) plus whatever `$extraAttributes` holds, so the allow-list can be
 * proven to drop them instead of mass-assigning them.
 */
class ImportablePostsTable extends DataTableComponent
{
    use HasImporting;

    /** Line numbers the mapper was handed, in order. */
    public array $mappedLines = [];

    public bool $allowImport = true;

    /** When true, query() only shows published posts: the tenancy scope stand-in. */
    public bool $scoped = false;

    /** Merged into every mapped row, to exercise the attribute allow-list. */
    public array $extraAttributes = [];

    /** Per-row validation rules, to exercise the validateImportRow() hook. */
    public array $rules = [];

    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return $this->scoped
            ? Post::query()->where('status', 'published')
            : Post::query();
    }

    public function canImport(): bool
    {
        return $this->allowImport;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->searchable()->sortable(),
            TextColumn::make('status')->sortable(),
            TextColumn::make('views')->sortable(),
        ];
    }

    /**
     * @param array<int, string|null> $row
     *
     * @return array<string, mixed>|null
     */
    protected function mapImportRow(array $row, int $lineNumber): ?array
    {
        $this->mappedLines[] = $lineNumber;

        $keyed = $this->importRowByHeader($row);

        $title = $keyed['title'] ?? $row[0] ?? null;

        if ($title === null || trim((string) $title) === '') {
            return null;
        }

        // Escape hatch for tests that need a genuine database-level failure on
        // one row only: posts.title is NOT NULL.
        if ($title === 'NULL') {
            return ['title' => null, 'status' => 'draft', 'views' => 0];
        }

        $attributes = [
            'title'  => trim((string) $title),
            'status' => (string) ($keyed['status'] ?? $row[1] ?? 'draft'),
            'views'  => (int) ($keyed['views'] ?? $row[2] ?? 0),
        ];

        if (array_key_exists('id', $keyed)) {
            $attributes['id'] = $keyed['id'];
        }

        return array_merge($attributes, $this->extraAttributes);
    }

    /** @return array<string, mixed> */
    protected function importRules(): array
    {
        return $this->rules;
    }
}
