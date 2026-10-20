# Testing tables (Pest + Livewire)

```php
use Livewire\Livewire;
use App\Livewire\DataTables\UsersTable;

it('lists scoped rows and searches', function () {
    $me = User::factory()->create();
    User::factory()->create(['team_id' => $me->team_id, 'name' => 'Ada']);
    User::factory()->create(['name' => 'Other team']);

    Livewire::actingAs($me)->test(UsersTable::class)
        ->assertSee('Ada')
        ->assertDontSee('Other team')
        ->set('search', 'ada')
        ->assertSee('Ada');
});

it('sorts only declared columns', function () {
    Livewire::test(UsersTable::class)
        ->call('sortBy', 'name')->assertSet('sortColumn', 'name')->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'password')->assertSet('sortColumn', 'name');   // undeclared: ignored
});

it('applies a filter and fails closed on unknown values', function () {
    Livewire::test(UsersTable::class)
        ->set('activeFilters.status', 'banned')->assertSee('Banned user')
        ->set('activeFilters.status', 'nope')->assertDontSee('Banned user');
});

it('refuses an action the user may not perform', function () {
    $row = User::factory()->create();

    Livewire::actingAs($viewer)->test(UsersTable::class)
        ->call('handleRowAction', 'delete', $row->getKey())
        ->assertForbidden();

    expect($row->fresh())->not->toBeNull();
});

it('cannot act on rows outside query()', function () {
    $foreign = User::factory()->create(['team_id' => 999]);

    Livewire::actingAs($admin)->test(UsersTable::class)
        ->call('handleRowAction', 'delete', $foreign->getKey())
        ->assertOk();                                   // silently ignored

    expect($foreign->fresh())->not->toBeNull();
});

it('runs a confirmed bulk action on scoped ids only', function () {
    Livewire::actingAs($admin)->test(UsersTable::class)
        ->set('selectedRows', [$mine->getKey(), $foreign->getKey()])
        ->call('executeBulkAction', 'bulk_delete', true);

    expect($mine->fresh())->toBeNull()->and($foreign->fresh())->not->toBeNull();
});

it('authorizes inline edits', function () {
    Livewire::actingAs($editor)->test(UsersTable::class)
        ->call('startEditing', $row->getKey(), 'name', 'Old')
        ->set('editingValue', 'New')
        ->call('saveInlineEdit');

    expect($row->fresh()->name)->toBe('New');
});

it('exports the filtered set', function () {
    Livewire::actingAs($admin)->test(UsersTable::class)
        ->set('search', 'ada')
        ->call('exportCsv')
        ->assertFileDownloaded();
});
```

Unit-level: `TextColumn::make('x')->sortable()->isSortable()`, `SelectFilter::make('s')->options([...])->hasValue('nope')`,
`RowAction::make('a')->can('x')->isActionable($row)`. Use `config(['datatable.cache_enabled' => false])`
in tests unless caching is what you test.
