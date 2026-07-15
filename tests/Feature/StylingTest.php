<?php

declare(strict_types=1);

use Anil\DataTable\Support\MaterialIcons;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

it('renders framework-independent dt-* markup', function (): void {
    Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 3]);

    Livewire::test(PostsTable::class)
        ->assertSee('dt-wrapper', false)
        ->assertSee('dt-card', false)
        ->assertSee('dt-table', false);
});

it('does not emit Bootstrap classes, icons, or JS hooks', function (): void {
    Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 3]);

    $component = Livewire::test(PostsTable::class)
        ->assertDontSee('class="card"', false)
        ->assertDontSee('class="card ', false)
        ->assertDontSee('btn btn-', false)
        ->assertDontSee('bi bi-', false)
        ->assertDontSee('data-bs-toggle', false)
        ->assertDontSee('form-control', false)
        ->assertDontSee('form-select', false)
        ->assertDontSee('badge bg-', false);

    expect($component->html())->not->toContain('table-striped');
});

it('renders the filter panel with dt-* controls (no Bootstrap form classes)', function (): void {
    Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 3]);

    Livewire::test(PostsTable::class)
        ->call('toggleFilters')
        ->assertSee('dt-filter-grid', false)
        ->assertSee('dt-select', false)
        ->assertDontSee('form-select', false)
        ->assertDontSee('form-label', false);
});

it('exposes the @dataTableStyles directive with scoped CSS', function (): void {
    $html = Blade::render('@dataTableStyles');

    expect($html)
        ->toContain('<style id="dt-styles"')
        ->toContain('.dt-wrapper')
        ->toContain('.dt-table');
});

it('hides the expand-toggle column unless the table provides expandable content', function (): void {
    Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 3]);

    $component = Livewire::test(PostsTable::class)
        ->assertDontSee('collapseAllRows', false)
        ->assertDontSee('toggleRowExpansion', false);

    expect($component->instance()->hasExpandableContent())->toBeFalse();
});

it('ships dark-mode theming hooks in the stylesheet', function (): void {
    $html = Blade::render('@dataTableStyles');

    expect($html)
        ->toContain('.dt-dark')
        ->toContain('[data-bs-theme="dark"]')
        ->toContain('.dark .dt-wrapper')
        ->toContain('prefers-color-scheme: dark');
});

it('renders Material Symbols when icon_set is material', function (): void {
    config(['datatable.icon_set' => 'material']);

    $html = Blade::render('@include("datatable::partials.icon", ["name" => "funnel"])');

    expect($html)
        ->toContain('material-symbols-outlined')
        ->toContain('filter_alt')          // funnel -> filter_alt
        ->not->toContain('<svg');

    // 'material' self-hosts the font: no third-party request, no CSP host to
    // allow, and it still works on an air-gapped deployment.
    expect(Blade::render('@dataTableStyles'))
        ->toContain('@font-face')
        ->toContain('material-symbols-subset.woff2')
        ->not->toContain('fonts.googleapis.com');
});

it('contacts Google Fonts only when explicitly opted in', function (): void {
    config(['datatable.icon_set' => 'material-cdn']);

    expect(Blade::render('@dataTableStyles'))->toContain('fonts.googleapis.com');
});

it('makes no third-party font request by default', function (): void {
    expect(config('datatable.icon_set'))->toBe('none');

    expect(Blade::render('@dataTableStyles'))
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('@font-face')
        ->not->toContain('@import');
});

it('carries a CSP nonce on the inline style tag when one is configured', function (): void {
    config(['datatable.style_nonce' => 'abc123']);

    expect(Blade::render('@dataTableStyles'))->toContain('<style id="dt-styles" nonce="abc123">');
});

it('accepts a callable style nonce', function (): void {
    config(['datatable.style_nonce' => fn (): string => 'from-callable']);

    expect(Blade::render('@dataTableStyles'))->toContain('nonce="from-callable"');
});

it('passes unknown icon names straight through as Material Symbol names', function (): void {
    expect(MaterialIcons::name('home'))->toBe('home');
    expect(MaterialIcons::name('funnel'))->toBe('filter_alt');
});

it('resolves sort icons to framework-independent names', function (): void {
    $icon = Livewire::test(PostsTable::class)->instance()->getSortIcon('title');

    expect($icon)
        ->toBeIn(['sort', 'sort-up', 'sort-down'])
        ->not->toStartWith('bi-');
});

it('renders the .dt-icon wrapper around a Material Symbol glyph', function (): void {
    // Opt in explicitly: the shipped default is now 'none' (bundled inline SVG),
    // so no application contacts Google Fonts unless it asks to.
    config()->set('datatable.icon_set', 'material');

    $html = Blade::render('@include("datatable::partials.icon", ["name" => "funnel", "class" => "dt-text--primary"])');

    expect($html)
        ->toContain('dt-icon')
        ->toContain('dt-text--primary')
        ->toContain('material-symbols-outlined');
});

it('inherits the host page theme by default rather than the OS preference', function (): void {
    // The default must not emit dt-auto: an embedded table that follows the OS
    // shows a dark table inside a light host layout for any dark-mode visitor.
    expect(config('datatable.theme'))->toBe('host');

    $html = Livewire::test(PostsTable::class)->html();

    expect($html)
        ->not->toContain('dt-auto')
        ->not->toContain('dt-dark')
        ->not->toContain('dt-light');
});

it('follows the OS preference only when explicitly opted in', function (): void {
    config()->set('datatable.theme', 'auto');

    expect(Livewire::test(PostsTable::class)->html())->toContain('dt-auto');
});

it('forces a single theme when asked', function (string $theme, string $class): void {
    config()->set('datatable.theme', $theme);

    expect(Livewire::test(PostsTable::class)->html())->toContain($class);
})->with([
    ['dark', 'dt-dark'],
    ['light', 'dt-light'],
]);

it('reacts to a host framework dark signal with no configuration at all', function (): void {
    // These selectors are the whole reason 'host' is a safe default.
    $css = file_get_contents(__DIR__.'/../../resources/css/datatable.css');

    expect($css)
        ->toContain('.dark .dt-wrapper')                 // Tailwind
        ->toContain('[data-bs-theme="dark"] .dt-wrapper') // Bootstrap 5.3
        ->toContain('[data-theme="dark"] .dt-wrapper');   // generic
});

it('tells the browser to paint its own chrome dark in every dark path', function (): void {
    // Native controls (the page-size select, the date-range picker, scrollbars)
    // are painted by the browser, not by this stylesheet. Without color-scheme
    // they stay light inside a dark table.
    $css = file_get_contents(__DIR__.'/../../resources/css/datatable.css');

    $darkBlock = substr($css, (int) strpos($css, '.dt-wrapper.dt-dark'), 900);
    $autoBlock = substr($css, (int) strpos($css, '@media (prefers-color-scheme: dark)'), 900);

    expect($darkBlock)->toContain('color-scheme: dark')
        ->and($autoBlock)->toContain('color-scheme: dark')
        ->and($css)->toContain('color-scheme: light');
});

it('lets a table change its theme at run time through the theme() hook', function (): void {
    $component = Livewire::test(\Anil\DataTable\Tests\Fixtures\TogglableThemeTable::class);

    // 'host' emits nothing, so the page's own dark signal governs.
    expect($component->html())->not->toContain('dt-dark')->not->toContain('dt-light');

    $component->call('toggleTheme');
    expect($component->html())->toContain('dt-dark');

    $component->call('toggleTheme');
    expect($component->html())->toContain('dt-light')->not->toContain('dt-dark');
});

it('falls back to host for an unrecognised configured theme', function (): void {
    config()->set('datatable.theme', 'neon');

    expect(Livewire::test(PostsTable::class)->instance()->theme())->toBe('host');
});

it('reads the theme on every render, so a mid-session change applies', function (): void {
    $component = Livewire::test(PostsTable::class);
    expect($component->html())->not->toContain('dt-dark');

    config()->set('datatable.theme', 'dark');
    $component->call('$refresh');

    expect($component->html())->toContain('dt-dark');
});
