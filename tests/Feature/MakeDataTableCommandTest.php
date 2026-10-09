<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * The generator used to emit *syntactically invalid PHP* while printing "created
 * successfully" and exiting 0, for `Admin/UsersTable`, `123abc`, `foo-bar` and
 * `class`. Scaffolding is copied verbatim into every adopter's app, so the two
 * things that matter most are pinned here: every generated file compiles, and
 * every failure is reported and non-zero.
 *
 * The generator writes into the test application's own `app/` tree: the app path
 * cannot be redirected, because Laravel derives the root namespace by matching
 * `app_path()` against composer's psr-4 map.
 */
beforeEach(function (): void {
    $this->appPath = $this->app->path();

    File::deleteDirectory($this->appPath . '/Livewire');
});

afterEach(function (): void {
    @chmod($this->appPath . '/Livewire/DataTables', 0777);
    @chmod($this->appPath . '/Livewire', 0777);

    File::deleteDirectory($this->appPath . '/Livewire');
});

function generatedFile(string $relative): string
{
    return test()->appPath . '/Livewire/DataTables/' . $relative;
}

/** `php -l` is how the original bug was proven; nothing else counts. */
function assertCompiles(string $file): void
{
    expect($file)->toBeFile();

    $output = [];
    $status = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);

    expect($status)->toBe(0, implode(PHP_EOL, $output));
}

it('generates a class that compiles', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->assertExitCode(Command::SUCCESS);

    $file = generatedFile('UsersDataTable.php');

    assertCompiles($file);

    $contents = (string) file_get_contents($file);

    expect($contents)->toContain('namespace App\Livewire\DataTables;')
        ->and($contents)->toContain('class UsersDataTable extends DataTableComponent')
        ->and($contents)->toContain('use App\Models\User;')
        ->and($contents)->toContain('return User::class;');
});

it('generates a compilable file for every accepted name', function (string $name, string $relative): void {
    $this->artisan('make:datatable', ['name' => $name])->assertExitCode(Command::SUCCESS);

    assertCompiles(generatedFile($relative));
})->with([
    ['Users', 'UsersDataTable.php'],
    ['UsersDataTable', 'UsersDataTable.php'],
    ['foo-bar', 'FooBarDataTable.php'],
    ['foo_bar', 'FooBarDataTable.php'],
    ['Admin/UsersTable', 'Admin/UsersTableDataTable.php'],
    ['Admin\\Reports\\Orders', 'Admin/Reports/OrdersDataTable.php'],
    ['UsersDataTable.php', 'UsersDataTable.php'],
]);

it('exits non-zero and writes nothing for a name that cannot be a class', function (string $name): void {
    $this->artisan('make:datatable', ['name' => $name])
        ->doesntExpectOutputToContain('created successfully')
        ->assertExitCode(Command::FAILURE);

    expect(is_dir($this->appPath . '/Livewire'))->toBeFalse();
})->with([
    '123abc',
    '',
    '---',
    'Admin/123',
    'class',       // a valid class name, but the guessed model would be `class`
    '9/Users',
]);

it('exits non-zero when the model option is not a valid class name', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'foo-bar'])
        ->assertExitCode(Command::FAILURE);
});

it('resolves a nested name into a namespace and a directory', function (): void {
    $this->artisan('make:datatable', ['name' => 'Admin/UsersTable', '--model' => 'User'])
        ->assertExitCode(Command::SUCCESS);

    $file = generatedFile('Admin/UsersTableDataTable.php');

    assertCompiles($file);

    expect((string) file_get_contents($file))
        ->toContain('namespace App\Livewire\DataTables\Admin;')
        ->toContain('class UsersTableDataTable extends DataTableComponent');
});

it('singularises and studly-cases the guessed model', function (string $name, string $model): void {
    $this->artisan('make:datatable', ['name' => $name])->assertExitCode(Command::SUCCESS);

    $file = (string) File::glob($this->appPath . '/Livewire/DataTables/*.php')[0];

    expect((string) file_get_contents($file))->toContain("use App\\Models\\{$model};");
})->with([
    ['Users', 'User'],
    ['UsersDataTable', 'User'],
    ['UsersTable', 'User'],
    ['posts', 'Post'],
    ['Timetable', 'Timetable'],
]);

it('accepts a fully-qualified model', function (): void {
    $this->artisan('make:datatable', ['name' => 'Orders', '--model' => 'Domain\Sales\Order'])
        ->assertExitCode(Command::SUCCESS);

    $contents = (string) file_get_contents(generatedFile('OrdersDataTable.php'));

    expect($contents)->toContain('use Domain\Sales\Order;')
        ->and($contents)->toContain('return Order::class;');
});

it('falls back to the guessed model when --model is empty', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => ''])
        ->assertExitCode(Command::SUCCESS);

    expect((string) file_get_contents(generatedFile('UsersDataTable.php')))
        ->toContain('use App\Models\User;');
});

it('refuses to overwrite an existing file unless forced', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->assertExitCode(Command::SUCCESS);

    File::put(generatedFile('UsersDataTable.php'), '<?php // hand written');

    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->assertExitCode(Command::FAILURE);

    expect((string) file_get_contents(generatedFile('UsersDataTable.php')))->toBe('<?php // hand written');

    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User', '--force' => true])
        ->assertExitCode(Command::SUCCESS);

    expect((string) file_get_contents(generatedFile('UsersDataTable.php')))->toContain('class UsersDataTable');
});

it('reports a failure instead of claiming success when the file cannot be written', function (): void {
    File::makeDirectory($this->appPath . '/Livewire/DataTables', 0777, true);
    chmod($this->appPath . '/Livewire/DataTables', 0555);

    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->doesntExpectOutputToContain('created successfully')
        ->assertExitCode(Command::FAILURE);

    chmod($this->appPath . '/Livewire/DataTables', 0777);

    expect(is_file(generatedFile('UsersDataTable.php')))->toBeFalse();
});

it('scaffolds row handlers that resolve through the table scope and authorize', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->assertExitCode(Command::SUCCESS);

    $contents = (string) file_get_contents(generatedFile('UsersDataTable.php'));

    expect($contents)
        // Never `User::findOrFail($rowId)->delete()`: that ignores the table's own
        // query() and is a remotely callable destructive endpoint.
        ->not->toContain('findOrFail')
        ->toContain('$record = $this->resolveRowInScope($rowId);')
        ->toContain("Gate::authorize('delete', \$record)")
        ->toContain('use Illuminate\Support\Facades\Gate;')
        ->toContain("->can('delete')");
});

it('scaffolds handlers that accept non-integer primary keys', function (): void {
    $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
        ->assertExitCode(Command::SUCCESS);

    $contents = (string) file_get_contents(generatedFile('UsersDataTable.php'));

    expect($contents)->toContain('public function deleteRow(int|string $rowId): void')
        ->and($contents)->toContain('public function editRow(int|string $rowId): void');
});

it('prints the livewire tag for a nested component', function (): void {
    $this->artisan('make:datatable', ['name' => 'Admin/UsersTable', '--model' => 'User'])
        ->expectsOutputToContain('<livewire:data-tables.admin.users-table-data-table />')
        ->assertExitCode(Command::SUCCESS);
});

it('warns when the model does not exist', function (): void {
    $this->artisan('make:datatable', ['name' => 'Widgets'])
        ->expectsOutputToContain('does not exist yet')
        ->assertExitCode(Command::SUCCESS);
});

it('prefers a published stub over the packaged one', function (): void {
    $published = $this->app->basePath('stubs/datatable.stub');

    File::ensureDirectoryExists(dirname($published));
    File::put($published, "<?php\n\nnamespace {{ namespace }};\n\nclass {{ class }} {}\n");

    try {
        $this->artisan('make:datatable', ['name' => 'Users', '--model' => 'User'])
            ->assertExitCode(Command::SUCCESS);

        $file = generatedFile('UsersDataTable.php');

        assertCompiles($file);

        expect((string) file_get_contents($file))->toContain('class UsersDataTable {}');
    } finally {
        File::delete($published);
    }
});
