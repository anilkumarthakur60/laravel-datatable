<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Anil\DataTable\Tests\Fixtures\UuidViewProbeTable;
use Anil\DataTable\Tests\Fixtures\ViewProbeTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/**
 * `wire:click` is not a Livewire mini-language: Livewire rewrites it to
 * `x-on:click` and Alpine evaluates the attribute as JavaScript. Blade's `{{ }}`
 * escaping is therefore no protection at all, because the browser HTML-decodes
 * the attribute before the JS parser ever sees it. The only correct tool is the
 * JS escaper (`Js::from()` / `@js()`).
 *
 * Every assertion below runs against the *decoded* markup, i.e. exactly the
 * string Alpine's evaluator receives.
 */
function dtDecode(string $html): string
{
    return html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
}

function dtProbeMarkup(): string
{
    return dtDecode(Livewire::test(ViewProbeTable::class)->html());
}

beforeEach(function (): void {
    Schema::create('uuid_posts', static function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('title');
        $table->string('status')->default('draft');
        $table->timestamps();
    });
});

it('escapes a newline in a cell value instead of emitting a raw line break', function (): void {
    $post = Post::forceCreate(['title' => "Senior engineer\nBerlin", 'status' => 'published']);

    $markup = dtProbeMarkup();

    // addslashes() escapes quotes and backslashes but not U+000A, and a JS string
    // literal cannot contain a raw line terminator, so the old markup produced an
    // uncaught SyntaxError that silently killed inline edit *and* copy for the row.
    expect($markup)
        ->toContain("startEditing({$post->getKey()}, 'title', 'Senior engineer\\nBerlin')")
        ->not->toContain("'Senior engineer\nBerlin'");
});

it('escapes a single quote in a cell value so it cannot break out of the JS string', function (): void {
    $post = Post::forceCreate(['title' => "O'Brien", 'status' => 'published']);

    expect(dtProbeMarkup())
        ->toContain("startEditing({$post->getKey()}, 'title', 'O\\u0027Brien')")
        ->not->toContain("startEditing({$post->getKey()}, 'title', 'O'Brien')");
});

it('neutralises a quote-and-call payload in a cell value', function (): void {
    $post = Post::forceCreate(['title' => "x'),alert(1),('", 'status' => 'published']);

    $markup = dtProbeMarkup();
    $key = $post->getKey();

    expect($markup)
        // Every quote is hex-escaped, so the payload stays one argument...
        ->toContain("startEditing({$key}, 'title', 'x\\u0027),alert(1),(\\u0027')")
        // ...and never closes the string to become a second call.
        ->not->toContain("startEditing({$key}, 'title', 'x'),alert(1),('")
        ->not->toContain("writeText('x'),alert(1),('");
});

it('does not hand-escape any value with addslashes', function (): void {
    $views = [
        'datatable.blade.php',
        'partials/body-cell.blade.php',
        'partials/bulk-bar.blade.php',
        'partials/head-cell.blade.php',
        'partials/action-button.blade.php',
        'partials/action-group.blade.php',
        'partials/body-row.blade.php',
        'partials/toolbar/column-visibility.blade.php',
    ];

    foreach ($views as $file) {
        $source = (string) file_get_contents(__DIR__ . '/../../resources/views/' . $file);

        // Blade comments explain *why* the old escaper was wrong, so they name it.
        // Strip them and grep the markup that actually renders.
        $markup = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $source);

        expect($markup)->not->toContain('addslashes');
    }
});

it('quotes a UUID primary key everywhere it reaches a JavaScript attribute', function (): void {
    $post = UuidPost::forceCreate(['title' => 'Uuid row', 'status' => 'published']);
    $key = $post->getKey();

    $markup = dtDecode(Livewire::test(UuidViewProbeTable::class)->html());

    // Unquoted, `handleRowAction('delete', 018e4c1a-9f3d-…)` is parsed by Alpine as
    // arithmetic over undeclared identifiers: ReferenceError, and every row action,
    // the expand toggle and every toggle column are inert on UUID tables.
    expect($markup)
        ->toContain("handleRowAction('delete', '{$key}')")
        ->toContain("handleRowAction('archive', '{$key}')")
        ->toContain("toggleRowExpansion('{$key}')")
        ->toContain("startEditing('{$key}', 'title'")
        ->not->toContain("toggleRowExpansion({$key})")
        ->not->toContain("handleRowAction('delete', {$key})");
});

it('keeps an integer primary key numeric so integer-keyed tables are unaffected', function (): void {
    $post = Post::forceCreate(['title' => 'Int row', 'status' => 'published']);

    expect(dtProbeMarkup())->toContain('toggleRowExpansion(' . $post->getKey() . ')');
});

it('escapes bulk action names once rows are selected', function (): void {
    $post = Post::forceCreate(['title' => 'Plain', 'status' => 'published']);

    $markup = dtDecode(
        Livewire::test(ViewProbeTable::class)
            ->set('selectedRows', [(string) $post->getKey()])
            ->html(),
    );

    expect($markup)
        ->toContain("executeBulkAction('bulk_confirm')")
        ->toContain("executeBulkAction('bulk_delete')")
        ->not->toContain('openConfirmModal(');
});

it('escapes column names passed to server calls', function (): void {
    Post::forceCreate(['title' => 'Plain', 'status' => 'published']);

    expect(dtProbeMarkup())
        ->toContain("toggleColumn('title')")
        ->toContain("\$wire.sortBy('status')")
        ->toContain("\$wire.addMultiSort('status')");
});

it('never renders an empty href for a URL the sanitiser rejected', function (): void {
    $post = Post::forceCreate(['title' => 'Plain', 'status' => 'published']);

    $markup = dtProbeMarkup();

    // href="" resolves to the current page, so a blocked URL must render no link.
    expect($markup)
        ->not->toContain('href=""')
        ->not->toContain('javascript:alert')
        ->toContain('https://example.test/' . $post->getKey());
});
