<?php

declare(strict_types=1);

/**
 * The VitePress build proves the docs render, not that they are right. Every
 * check here is a mistake the docs actually shipped with: a method that does not
 * exist, a hook documented with the wrong visibility, a locked Livewire property
 * redeclared without its lock, and Bootstrap classes the package never used.
 */
function docsMarkdownFiles(): array
{
    $root = __DIR__ . '/../../docs';
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if ($file->getExtension() === 'md' && ! str_contains($path, '/node_modules/') && ! str_contains($path, '/.vitepress/')) {
            $files[] = $path;
        }
    }

    sort($files);

    return $files;
}

/** @return array<string, list<string>> relative docs path => php code blocks */
function docsPhpBlocks(): array
{
    $blocks = [];

    foreach (docsMarkdownFiles() as $file) {
        preg_match_all('/```php\n(.*?)```/s', (string) file_get_contents($file), $m);
        $blocks[substr($file, (int) strpos($file, '/docs/') + 6)] = $m[1];
    }

    return $blocks;
}

/** @return array<string, list<string>> method name => visibilities declared anywhere in src/ */
function packageMethods(): array
{
    $methods = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../src', FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all('/(public|protected|private)\s+(?:static\s+)?function\s+(\w+)\s*\(/', (string) file_get_contents($file->getPathname()), $m, PREG_SET_ORDER);

        foreach ($m as [, $visibility, $name]) {
            $methods[$name][] = $visibility;
        }
    }

    return $methods;
}

it('only chains fluent methods that exist in the package', function (): void {
    $known = packageMethods();

    // Eloquent, Livewire, Laravel and application-side calls that appear in examples.
    $foreign = array_flip([
        'make', 'with', 'where', 'whereIn', 'whereHas', 'whereKey', 'whereFullText', 'orWhere', 'orderBy', 'orderByDesc',
        'latest', 'query', 'update', 'delete', 'find', 'findOrFail', 'first', 'get', 'pluck', 'count', 'sum', 'avg',
        'min', 'max', 'redirect', 'dispatch', 'route', 'now', 'format', 'authorize', 'validate', 'log', 'on', 'forget',
        'put', 'fill', 'save', 'toArray', 'map', 'filter', 'value', 'each', 'join', 'when', 'id', 'user', 'isAdmin',
        'status', 'popular', 'renderItems', 'resetPage', 'approveOrder', 'can', 'cannot', 'orderByRaw', 'selectRaw',
        'groupBy', 'limit', 'tap', 'tickets', 'bind', 'all', 'toSql', 'locked', 'isOwner', 'archiveProduct', 'toggleIsActive', 'diffForHumans',
    ]);

    $unknown = [];

    foreach (docsPhpBlocks() as $page => $blocks) {
        foreach ($blocks as $block) {
            preg_match_all('/->(\w+)\(/', $block, $calls);

            foreach (array_unique($calls[1]) as $name) {
                if (! isset($known[$name]) && ! isset($foreign[$name])) {
                    $unknown[$name][] = $page;
                }
            }
        }
    }

    expect($unknown)->toBe([], 'docs chain methods the package does not define: ' . json_encode($unknown));
});

it('documents hooks with the visibility they really have', function (): void {
    $known = packageMethods();
    $wrong = [];

    foreach (docsPhpBlocks() as $page => $blocks) {
        foreach ($blocks as $block) {
            preg_match_all('/\b(public|protected)\s+function\s+(\w+)\s*\(/', $block, $m, PREG_SET_ORDER);

            foreach ($m as [, $visibility, $name]) {
                if (isset($known[$name]) && ! in_array($visibility, $known[$name], true)) {
                    $wrong[] = "{$page}: {$name}() documented {$visibility}, package declares " . implode('/', array_unique($known[$name]));
                }
            }
        }
    }

    expect($wrong)->toBe([]);
});

it('no longer documents hooks and helpers that were never in the package', function (string $retired): void {
    $hits = [];

    foreach (docsMarkdownFiles() as $file) {
        if (str_contains((string) file_get_contents($file), $retired) && ! str_ends_with($file, 'changelog.md')) {
            $hits[] = substr($file, (int) strpos($file, '/docs/') + 6);
        }
    }

    expect($hits)->toBe([], "{$retired} is not part of the package API");
})->with([
    'buildExportQuery', 'excludeFromExport', 'exportUsing', 'validateInlineEdit', 'afterInlineEdit', 'afterImport',
    'updatedHiddenColumns', 'additionalStyles',
]);

it('repeats #[Locked] when docs redeclare a locked component property', function (): void {
    $locked = ['cacheEnabled', 'showAggregates', 'exportFilename', 'hiddenColumns', 'expandedRows'];
    $unsafe = [];

    foreach (docsPhpBlocks() as $page => $blocks) {
        foreach ($blocks as $block) {
            foreach ($locked as $property) {
                if (preg_match('/(?<!#\[Locked\]\n)(?<!#\[Locked\]\r\n)\s*public\s+[\w?|]+\s+\$' . $property . '\b/', $block, $m, PREG_OFFSET_CAPTURE) !== 1) {
                    continue;
                }

                $before = substr($block, 0, $m[0][1]);

                if (! preg_match('/#\[Locked\]\s*$/', $before)) {
                    $unsafe[] = "{$page}: \${$property}";
                }
            }
        }
    }

    expect($unsafe)->toBe([], 'a redeclared property loses #[Locked] and becomes writable from the browser');
});

it('does not tell people the package needs Bootstrap classes', function (): void {
    $hits = [];

    foreach (docsMarkdownFiles() as $file) {
        if (str_ends_with($file, 'changelog.md')) {
            continue;
        }

        $text = (string) file_get_contents($file);

        if (preg_match('/btn btn-|bg-(primary|success|danger)|class\([\'"]fs-/', $text) === 1) {
            $hits[] = substr($file, (int) strpos($file, '/docs/') + 6);
        }
    }

    expect($hits)->toBe([]);
});

it('does not run unscoped lookups with a client-supplied id in an action handler', function (): void {
    $risky = [];

    foreach (docsPhpBlocks() as $page => $blocks) {
        foreach ($blocks as $block) {
            if (preg_match('/function\s+\w+\(\s*(int|string|mixed)\s+\$(id|rowId)\b[^{]*\{[^}]*\b(?:[A-Z]\w+)::(?:findOrFail|find)\(\$(?:id|rowId)\)/s', $block) === 1) {
                $risky[] = $page;
            }
        }
    }

    expect($risky)->toBe([], 'handlers must use a type-hinted model or resolveRowInScope()');
});

it('keeps every docs page that the sidebar links to', function (): void {
    $config = (string) file_get_contents(__DIR__ . '/../../docs/.vitepress/config.ts');
    preg_match_all("/link: '(\/[^'#]*)'/", $config, $m);

    $missing = [];

    foreach (array_unique($m[1]) as $link) {
        $path = __DIR__ . '/../../docs' . rtrim($link, '/');

        if (! is_file($path . '.md') && ! is_file($path . '/index.md')) {
            $missing[] = $link;
        }
    }

    expect($missing)->toBe([]);
});

it('has a reference page for every column and filter class', function (): void {
    $missing = [];

    foreach (glob(__DIR__ . '/../../src/Columns/*Column.php') ?: [] as $file) {
        if (basename($file) === 'Column.php') {
            continue; // the abstract base class
        }

        $name = basename($file, 'Column.php');

        if (! is_file(__DIR__ . '/../../docs/columns/' . strtolower($name) . '.md')) {
            $missing[] = "columns/{$name}";
        }
    }

    foreach (glob(__DIR__ . '/../../src/Filters/*Filter.php') ?: [] as $file) {
        if (basename($file) === 'Filter.php') {
            continue; // the abstract base class
        }

        $name = basename($file, 'Filter.php');
        $slug = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));

        if ($name !== '' && ! is_file(__DIR__ . '/../../docs/filters/' . $slug . '.md')) {
            $missing[] = "filters/{$name}";
        }
    }

    expect($missing)->toBe([]);
});

it('documents exactly the translation keys the package ships', function (): void {
    $shipped = array_keys(require __DIR__ . '/../../lang/en/datatable.php');
    $doc = (string) file_get_contents(__DIR__ . '/../../docs/guide/localization.md');

    preg_match_all("/^\s{4}'([\w.]+)'\s*=>/m", $doc, $m);

    expect(array_values(array_diff($shipped, $m[1])))->toBe([], 'shipped keys missing from the localization page')
        ->and(array_values(array_diff(array_unique($m[1]), $shipped)))->toBe([], 'localization page lists keys the package does not ship');
});

it('only ships config options something reads', function (): void {
    $config = array_keys(require __DIR__ . '/../../config/datatable.php');
    $source = '';

    foreach (['src', 'resources/views'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../' . $dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            $source .= (string) file_get_contents($file->getPathname());
        }
    }

    $unused = array_values(array_filter($config, fn (string $key): bool => ! str_contains($source, "'{$key}'") && ! str_contains($source, "datatable.{$key}")));

    expect($unused)->toBe([], 'config keys nothing reads: remove them or wire them up');
});

it('does not describe Bootstrap Icons (bi-*) the package never renders', function (): void {
    $hits = [];

    foreach (docsMarkdownFiles() as $file) {
        if (! str_ends_with($file, 'changelog.md') && preg_match('/`bi-[\w-]+`|class="bi /', (string) file_get_contents($file)) === 1) {
            $hits[] = substr($file, (int) strpos($file, '/docs/') + 6);
        }
    }

    expect($hits)->toBe([]);
});
