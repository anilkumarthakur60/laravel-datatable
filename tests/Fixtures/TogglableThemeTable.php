<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/**
 * The shape a run-time theme toggle takes in a consumer's own table: a public
 * property the UI writes, returned from theme().
 */
class TogglableThemeTable extends DataTableComponent
{
    public string $mode = 'host';

    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [TextColumn::make('title')];
    }

    public function theme(): string
    {
        return $this->mode;
    }

    public function toggleTheme(): void
    {
        $this->mode = $this->mode === 'dark' ? 'light' : 'dark';
    }
}
