<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Author;

/**
 * A table on a model with `$guarded = []`: i.e. one where `fill()` writes
 * anything the mapper hands it, including `id` or `is_admin`. The import must
 * refuse to run rather than mass-assign, unless the table declares an allow-list.
 */
class ImportableAuthorsTable extends DataTableComponent
{
    use HasImporting;

    /** @var array<int, string> */
    public array $allowedAttributes = [];

    public function model(): string
    {
        return Author::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email'),
        ];
    }

    /**
     * @param array<int, string|null> $row
     *
     * @return array<string, mixed>|null
     */
    protected function mapImportRow(array $row, int $lineNumber): ?array
    {
        $keyed = $this->importRowByHeader($row);

        if (($keyed['name'] ?? null) === null) {
            return null;
        }

        return [
            'id'    => $keyed['id'] ?? null,
            'name'  => (string) $keyed['name'],
            'email' => $keyed['email'] ?? null,
        ];
    }

    /** @return array<int, string> */
    protected function importAllowedAttributes(): array
    {
        return $this->allowedAttributes;
    }
}
