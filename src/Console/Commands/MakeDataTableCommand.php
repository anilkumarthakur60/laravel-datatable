<?php

declare(strict_types=1);

namespace Anil\DataTable\Console\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\InputOption;
use Throwable;

/**
 * Scaffold a DataTable component.
 *
 * Built on `GeneratorCommand` rather than hand-rolled string concatenation, and
 * for concrete reasons: the previous version produced *syntactically invalid PHP*
 * for `Admin/UsersTable`, `123abc`, `foo-bar` and `class` while printing "created
 * successfully" and exiting 0. `GeneratorCommand` supplies the pieces that were
 * missing: `qualifyClass()` (nested namespaces resolved against the host app's
 * real root namespace), `isReservedName()`, `makeDirectory()`, `alreadyExists()`,
 * and prompting for a missing name, and moving the template into a `.stub` file
 * means it can be syntax-checked, reviewed as PHP, and published for host apps to
 * customise.
 *
 * `handle()` is still overridden, because `GeneratorCommand::handle()` reports
 * failure by returning `false`, which `Command::execute()` casts to exit code
 * **0**. Failures are raised with `fail()` instead: it is the framework's own
 * "stop here and exit non-zero" signal, `Command::execute()` prints the message
 * through the same `components->error()` renderer, and the exit code is 1. That
 * also keeps the `bool|null` contract `GeneratorCommand::handle()` documents.
 */
class MakeDataTableCommand extends GeneratorCommand
{
    /** @var string */
    protected $name = 'make:datatable';

    /** @var string */
    protected $description = 'Create a new Livewire DataTable component in app/Livewire/DataTables';

    /** @var string */
    protected $type = 'DataTable';

    /** Fully-qualified model class the generated table binds to. */
    protected string $modelClass = '';

    /**
     * @throws \Illuminate\Console\ManuallyFailedException on any failure
     */
    public function handle(): ?bool
    {
        $name = $this->getNameInput();

        if ($name === '' || ! $this->isValidClassPath($name)) {
            $this->fail(sprintf(
                'Cannot generate a DataTable named [%s]: it does not resolve to a valid PHP class name.',
                trim((string) $this->argument('name')),
            ));
        }

        foreach (explode('\\', $name) as $segment) {
            if ($this->isReservedName($segment)) {
                $this->fail("The name \"{$segment}\" is reserved by PHP.");
            }
        }

        $this->modelClass = $this->resolveModelClass($name);

        $qualified = $this->qualifyClass($name);
        $path = $this->getPath($qualified);

        if (is_dir($path)) {
            $this->fail("A directory already exists at [{$path}].");
        }

        if (! $this->option('force') && $this->files->exists($path)) {
            $this->fail("{$this->type} [{$qualified}] already exists at {$path}. Use --force to overwrite it.");
        }

        $directory = dirname($path);

        // makeDirectory() is an `@mkdir()`: it reports failure by returning
        // false rather than raising. is_dir() has the last word because mkdir()
        // also returns false when something else created the directory first.
        if (! $this->files->isDirectory($directory)
            && ! $this->files->makeDirectory($directory, 0777, true, true)
            && ! is_dir($directory)) {
            $this->fail("Unable to create directory [{$directory}].");
        }

        if (! is_writable($directory)) {
            $this->fail("Directory [{$directory}] is not writable.");
        }

        // Both filesystem calls used to be unchecked, so a missing sub-directory
        // or a read-only volume still printed success and exited 0.
        try {
            $written = $this->files->put($path, $this->sortImports($this->buildClass($qualified)));
        } catch (Throwable) {
            $written = false;
        }

        if ($written === false) {
            $this->fail("Unable to write [{$path}].");
        }

        $this->components->info("{$this->type} [{$qualified}] created successfully.");
        $this->components->twoColumnDetail('File', $path);
        $this->components->twoColumnDetail('Model', $this->modelClass);

        if (! class_exists($this->modelClass)) {
            $this->components->warn("Model [{$this->modelClass}] does not exist yet. Create it, or re-run with --model=.");
        }

        $this->newLine();
        $this->components->bulletList(['Render it with:  <livewire:' . $this->livewireTag($qualified) . ' />']);

        return null;
    }

    protected function getStub(): string
    {
        return $this->resolveStubPath('/stubs/datatable.stub');
    }

    /**
     * Prefer a host app's published stub, so the scaffold can be customised
     * without forking the package.
     */
    protected function resolveStubPath(string $stub): string
    {
        $published = $this->laravel->basePath('stubs/datatable.stub');

        return file_exists($published) ? $published : dirname(__DIR__) . $stub;
    }

    /** @param string $rootNamespace */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace . '\Livewire\DataTables';
    }

    /**
     * Normalise the CLI argument into a class path.
     *
     * `Admin/UsersTable` becomes `Admin\UsersTableDataTable`: each segment is
     * studly-cased (so `foo-bar` is a legal identifier rather than a parse error)
     * and the `DataTable` suffix is appended to the class name only.
     */
    protected function getNameInput(): string
    {
        $raw = trim((string) $this->argument('name'));

        if (Str::endsWith($raw, '.php')) {
            $raw = Str::substr($raw, 0, -4);
        }

        $segments = array_values(array_filter(
            explode('\\', str_replace('/', '\\', $raw)),
            static fn (string $segment): bool => trim($segment) !== '',
        ));

        if ($segments === []) {
            return '';
        }

        $class = Str::studly((string) array_pop($segments));

        if ($class !== '' && ! Str::endsWith($class, 'DataTable')) {
            $class .= 'DataTable';
        }

        $segments = array_map(static fn (string $segment): string => Str::studly($segment), $segments);
        $segments[] = $class;

        return implode('\\', $segments);
    }

    /**
     * @param string $name
     *
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    protected function buildClass($name): string
    {
        $stub = parent::buildClass($name);

        return str_replace(
            ['{{ namespacedModel }}', '{{namespacedModel}}', '{{ model }}', '{{model}}'],
            [ltrim($this->modelClass, '\\'), ltrim($this->modelClass, '\\'), class_basename($this->modelClass), class_basename($this->modelClass)],
            $stub,
        );
    }

    /**
     * Resolve the model the table binds to, failing the command when the name
     * cannot produce valid PHP (which is exactly how `use App\Models\class;`
     * used to ship).
     *
     * @throws \Illuminate\Console\ManuallyFailedException when no valid model
     *                                                     name can be derived
     */
    protected function resolveModelClass(string $name): string
    {
        $option = trim((string) $this->option('model'));

        if ($option !== '') {
            $model = ltrim(str_replace('/', '\\', $option), '\\');

            if (! $this->isValidClassPath($model) || $this->hasReservedSegment($model)) {
                $this->fail("[{$option}] is not a valid model class name.");
            }

            // A namespaced option is taken as already fully qualified: the
            // documented (if undocumented) behaviour of --model=App\Models\User.
            return str_contains($model, '\\') ? $model : $this->qualifyModel($model);
        }

        $guess = $this->guessModelName($name);

        if ($guess === '' || ! $this->isValidClassPath($guess) || $this->hasReservedSegment($guess)) {
            $this->fail(sprintf(
                'Could not derive a model name from [%s]. Pass --model=YourModel.',
                trim((string) $this->argument('name')),
            ));
        }

        return $this->qualifyModel($guess);
    }

    /**
     * `UsersDataTable` → `User`.
     *
     * The guess runs on the resolved class name, never on the raw argument: the
     * old version wrote `use App\Models\Users;` (never singularised) and
     * `use App\Models\foo-bar;` (never studly-cased) straight into the file.
     */
    protected function guessModelName(string $name): string
    {
        $base = Str::of(class_basename(str_replace('\\', '/', $name)))->before('DataTable');

        // A "UsersTable" table is about a User, not a UsersTable. Case-sensitive
        // on purpose, so "Timetable" is left alone.
        if ($base->endsWith('Table') && $base->chopEnd('Table')->isNotEmpty()) {
            $base = $base->chopEnd('Table');
        }

        return $base->studly()->singular()->toString();
    }

    /** The `<livewire:...>` tag Livewire resolves the generated class from. */
    protected function livewireTag(string $qualified): string
    {
        $relative = Str::after($qualified, $this->rootNamespace() . 'Livewire\\');

        return implode('.', array_map(
            static fn (string $segment): string => Str::kebab($segment),
            explode('\\', $relative),
        ));
    }

    /** Every backslash-separated segment must be a legal PHP identifier. */
    protected function isValidClassPath(string $name): bool
    {
        $segments = explode('\\', trim($name, '\\'));

        foreach ($segments as $segment) {
            if (preg_match('/^[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*$/', $segment) !== 1) {
                return false;
            }
        }

        return $segments !== [];
    }

    protected function hasReservedSegment(string $name): bool
    {
        foreach (explode('\\', trim($name, '\\')) as $segment) {
            if ($this->isReservedName($segment)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, array<int, mixed>> */
    protected function getOptions(): array
    {
        return [
            ['model', 'm', InputOption::VALUE_OPTIONAL, 'The Eloquent model class, short or fully-qualified (e.g. User or App\Models\User)'],
            ['force', 'f', InputOption::VALUE_NONE, 'Overwrite the DataTable if it already exists'],
        ];
    }

    /** @return array<string, array<int, string>|string> */
    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'name' => ['What should the DataTable be named?', 'E.g. UsersDataTable or Admin/OrdersTable'],
        ];
    }
}
