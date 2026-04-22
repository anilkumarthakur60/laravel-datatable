<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Anil\DataTable\Tests\Fixtures\UuidViewProbeTable;
use Anil\DataTable\Tests\Fixtures\ViewProbeTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

function dtCss(): string
{
    return (string) file_get_contents(__DIR__ . '/../../resources/css/datatable.css');
}

/** The stylesheet with its comments stripped, so a comment naming an old
 *  selector cannot satisfy (or defeat) an assertion about the rules. */
function dtCssRules(): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', dtCss());
}

function dtView(string $path): string
{
    return (string) file_get_contents(__DIR__ . '/../../resources/views/' . $path);
}

/** The view with its Blade comments stripped, so a comment naming an old
 *  construct cannot satisfy (or defeat) an assertion about the markup. */
function dtViewMarkup(string $path): string
{
    return (string) preg_replace('/\{\{--.*?--\}\}/s', '', dtView($path));
}

beforeEach(function (): void {
    $this->post = Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 7]);
});

// ── S1: the stylesheet must not travel in every component response ───────────

it('keeps the stylesheet out of the component payload', function (): void {
    // @once state lives on the View factory and is flushed between requests, so a
    // Livewire update re-serialised ~39 KB of CSS into the response, where the
    // morph parses it and throws it away, because createElement() keeps only
    // firstElementChild. @assets records the key in the component snapshot instead.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->not->toContain('dt-styles')
        ->not->toContain('.dt-wrapper {')
        ->not->toContain('--dt-color-primary')
        ->not->toContain('.dt-table-responsive {');

    expect(dtViewMarkup('datatable.blade.php'))
        ->toContain('@assets')
        ->not->toContain('@once');
});

it('still exposes the stylesheet through the directive', function (): void {
    expect(Blade::render('@dataTableStyles'))->toContain('<style id="dt-styles"');
});

it('can be told not to inline the stylesheet at all', function (): void {
    config(['datatable.styles' => 'none']);

    expect(Livewire::test(ViewProbeTable::class)->html())->not->toContain('dt-styles');
});

// ── L1-L5: wire:key on every loop ────────────────────────────────────────────

it('keys every header, cell, footer and action loop', function (): void {
    // Without keys, Livewire's morph aligns children positionally: hide a column
    // and each <td> is patched with the *next* column's content, dragging any
    // per-cell state (an open filter popover, a focused edit input, a copy tick)
    // onto the wrong column.
    $html = Livewire::test(ViewProbeTable::class)->html();
    $key = $this->post->getKey();

    expect($html)
        ->toContain('wire:key="th-title"')
        ->toContain('wire:key="th-status"')
        ->toContain('wire:key="cell-' . $key . '-title"')
        ->toContain('wire:key="cell-' . $key . '-status"')
        ->toContain('wire:key="agg-views"')
        ->toContain('wire:key="row-' . $key . '"')
        ->toContain('wire:key="hdr-create"')
        ->toContain('wire:key="act-' . $key . '-view"')
        ->toContain('wire:key="act-' . $key . '-more"')
        ->toContain('wire:key="act-' . $key . '-more-archive"')
        ->toContain('wire:key="opt-');
});

it('keys the toggleable column list and the filter panel entries', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->call('toggleFilters')->html();

    expect($html)
        ->toContain('wire:key="colvis-title"')
        ->toContain('wire:key="filter-status"');
});

it('keys the bulk action buttons', function (): void {
    $html = Livewire::test(ViewProbeTable::class)
        ->set('selectedRows', [(string) $this->post->getKey()])
        ->html();

    expect($html)->toContain('wire:key="bulk-bulk_delete"');
});

it('keys every pagination item', function (): void {
    for ($i = 0; $i < 12; $i++) {
        Post::forceCreate(['title' => 'Post ' . $i, 'status' => 'published']);
    }

    $html = Livewire::test(ViewProbeTable::class)->set('perPage', 10)->html();

    expect($html)
        ->toContain('wire:key="page-1"')
        ->toContain('wire:key="page-next"')
        ->toContain('wire:key="page-prev"');
});

// ── P4: duplicate DOM ids ────────────────────────────────────────────────────

it('scopes every generated id to the component instance', function (): void {
    $first = Livewire::test(ViewProbeTable::class)->call('toggleFilters')->html();
    $second = Livewire::test(ViewProbeTable::class)->call('toggleFilters')->html();

    $ids = static function (string $html): array {
        preg_match_all('/\sid="([^"]+)"/', $html, $matches);

        return $matches[1];
    };

    $firstIds = $ids($first);
    $secondIds = $ids($second);

    // Unique inside one table...
    expect($firstIds)->toHaveCount(count(array_unique($firstIds)));

    // ...and disjoint between two tables on the same page, so label[for] (which
    // resolves document-wide and always picks the first match) cannot cross-wire
    // one table's controls into the other's.
    expect(array_intersect($firstIds, $secondIds))->toBe([]);
    expect($firstIds)->not->toContain('col-title');
});

it('gives two columns that slugify identically distinct filter ids', function (): void {
    // Str::slug() collapsed user_id, user.id and user-id to the same dtcf-user-id
    // *within one table*, so one column's filter drove another's.
    $html = Livewire::test(PostsTable::class)->html();

    preg_match_all('/id="([^"]*-cf-[^"]*)"/', $html, $matches);

    expect($matches[1])->toHaveCount(count(array_unique($matches[1])));
});

// ── P1: icon_set => 'none' ───────────────────────────────────────────────────

it('renders inline SVG and no ligature words when icon_set is none', function (): void {
    config(['datatable.icon_set' => 'none']);

    $html = Livewire::test(ViewProbeTable::class)->html();

    // With no font loaded a Material Symbols span degrades to the ligature *text*:
    // the toolbar reads `search`, `filter_alt`, `view_column`, `download`.
    expect($html)
        ->toContain('<svg class="dt-icon__glyph"')
        ->not->toContain('material-symbols-outlined')
        ->not->toContain('>filter_alt<')
        ->not->toContain('>view_column<')
        ->not->toContain('>swap_vert<')
        ->not->toContain('>content_copy<')
        ->not->toContain('>inbox<');
});

it('renders a distinct glyph per icon key in the font-free mode', function (): void {
    config(['datatable.icon_set' => 'none']);

    $funnel = Blade::render('@include("datatable::partials.icon", ["name" => "funnel"])');
    $search = Blade::render('@include("datatable::partials.icon", ["name" => "search"])');

    expect($funnel)->toContain('<svg')->and($search)->toContain('<svg');
    expect($funnel)->not->toBe($search);
});

it('falls back to a generic glyph for an unmapped icon name', function (): void {
    config(['datatable.icon_set' => 'none']);

    expect(Blade::render('@include("datatable::partials.icon", ["name" => "not-a-real-icon"])'))
        ->toContain('<svg')
        ->not->toContain('not-a-real-icon');
});

it('keeps the Material Symbols mode working', function (): void {
    config(['datatable.icon_set' => 'material']);

    expect(Livewire::test(ViewProbeTable::class)->html())
        ->toContain('material-symbols-outlined')
        ->not->toContain('dt-icon__glyph');
});

// ── L6: multi-sort is reachable ──────────────────────────────────────────────

it('wires the multi-sort trigger without a self-referential gate', function (): void {
    // The shift handler used to be rendered only when count($multiSort) > 0, a
    // condition only that same handler could ever make true, so multi-sort, its
    // badge, its index and its "clear" button were all unreachable dead code.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)->toContain('addMultiSort');

    $component = Livewire::test(ViewProbeTable::class)
        ->call('addMultiSort', 'title')
        ->call('addMultiSort', 'status');

    expect($component->get('multiSort'))->toHaveCount(2);

    // The index badge and the toolbar "clear" control now have something to show.
    expect($component->html())
        ->toContain('dt-sort-index')
        ->toContain('wire:click="clearSort"');
});

// ── Locked properties ────────────────────────────────────────────────────────

it('binds wire:model only to properties the client is allowed to write', function (): void {
    $locked = [
        'pendingActionName', 'pendingActionRowId', 'pendingActionType', 'showConfirmModal',
        'confirmModalTitle', 'confirmModalMessage', 'confirmModalButton', 'confirmModalCancel',
        'exportFilename', 'editingRowId', 'editingColumn', 'cacheEnabled', 'perPageSeeded',
    ];

    $html = Livewire::test(ViewProbeTable::class)->call('toggleFilters')->html();

    preg_match_all('/wire:model[^=]*="([^"]+)"/', $html, $matches);

    $bound = array_map(static fn (string $path): string => explode('.', $path)[0], $matches[1]);

    // A wire:model bound to a #[Locked] property throws at update time, so the
    // binding has to be gone, not merely unused.
    foreach (array_unique($bound) as $property) {
        expect($locked)->not->toContain($property);
    }

    expect(array_unique($bound))->not->toBeEmpty();
});

it('does not entangle the locked confirm flag into Alpine', function (): void {
    expect(dtViewMarkup('datatable.blade.php'))->not->toContain('@entangle');
});

// ── Action gating ────────────────────────────────────────────────────────────

it('renders only actions that pass isActionable', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('handleRowAction(&#039;view&#039;')
        ->not->toContain('hidden_row')
        ->not->toContain('hidden_grouped')
        ->not->toContain('hidden_header');
});

it('drops a group whose every child action is gated out', function (): void {
    // The group's remaining child is visible, so the menu renders; its hidden
    // sibling does not.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('act-' . $this->post->getKey() . '-more-archive')
        ->not->toContain('act-' . $this->post->getKey() . '-more-hidden_grouped');
});

it('renders something for an action type the view does not know', function (): void {
    // The old instanceof chain had no @else, so a user's own Action subclass
    // rendered nothing at all: the worst possible failure mode.
    expect(dtViewMarkup('partials/body-row.blade.php'))
        ->toContain("method_exists(\$item, 'getActions')")
        ->not->toContain('instanceof');
});

// ── C1 / C14 / C9: stylesheet contracts the markup depends on ────────────────

it('declares the row-action label base rule before its media query', function (): void {
    $css = dtCss();

    $base = strpos($css, ".dt-lg-inline,\n.dt-action-label {");
    $media = strpos($css, '@media (min-width: 62rem)');

    // A media query adds no specificity, so a base rule authored *after* it wins
    // at every width, which is why no row action ever showed its label, on any
    // screen size.
    expect($base)->not->toBeFalse()
        ->and($media)->not->toBeFalse()
        ->and($base)->toBeLessThan($media);
});

it('names an icon-only row action independently of any display rule', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    // Both class names, so host CSS that targets the historical .dt-lg-inline
    // keeps matching the same element.
    expect($html)->toContain('class="dt-action-label dt-lg-inline"');

    // And the label is hidden visually, never with `display`, which would take it
    // out of the accessibility tree and leave the button with no name at all.
    expect(dtCss())
        ->toContain(".dt-lg-inline,\n.dt-action-label {")
        ->and(dtCss())->not->toMatch('/\.dt-lg-inline \{\s*display: none;/');
});

it('keeps the two dark-mode palettes in step', function (): void {
    // The class-hook block and the prefers-color-scheme block declare the same
    // tokens twice, verbatim. A token added to one and not the other produces a
    // theme that is correct under a manual toggle and broken under the OS
    // preference (finding C8): this is the drift alarm.
    $css = dtCss();

    $tokens = static function (string $block): array {
        preg_match_all('/(--dt-[a-z-]+):/', $block, $matches);

        return array_values(array_unique($matches[1]));
    };

    $hookStart = strpos($css, '.dt-wrapper.dt-dark,');
    $hookEnd = strpos($css, '/* Explicit light wins');
    $autoStart = strpos($css, '@media (prefers-color-scheme: dark)');
    $autoEnd = strpos($css, '.dt-wrapper [x-cloak]');

    expect($hookStart)->not->toBeFalse()
        ->and($autoStart)->not->toBeFalse();

    $hook = $tokens(substr($css, $hookStart, $hookEnd - $hookStart));
    $auto = $tokens(substr($css, $autoStart, $autoEnd - $autoStart));

    sort($hook);
    sort($auto);

    expect($auto)->toBe($hook);
});

it('uses the data-label attribute it emits on every cell', function (): void {
    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('data-label="Title"');

    // The attribute has exactly one purpose in table CSS and there was no rule for
    // it anywhere: the package paid the bytes and got no mobile layout.
    expect(dtCss())->toContain('td[data-label]::before');
});

it('emits the theme hook the stylesheet has always shipped', function (): void {
    config(['datatable.theme' => 'auto']);
    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('class="dt-wrapper dt-auto"');

    config(['datatable.theme' => 'dark']);
    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('class="dt-wrapper dt-dark"');

    config(['datatable.theme' => 'host']);
    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('class="dt-wrapper"');
});

it('gives the sticky header a scroll container to stick against', function (): void {
    $css = dtCss();

    // overflow-x:auto computes overflow-y:auto, so .dt-table-responsive was already
    // the nearest scroller, but with no height it never scrolled vertically, and a
    // sticky <th> had no offset to stick to.
    expect($css)
        ->toContain('.dt-table-responsive:has(> .dt-table--sticky)')
        ->toContain('max-height: var(--dt-table-height, 70vh)');

    config(['datatable.sticky_header' => true]);

    expect(Livewire::test(ViewProbeTable::class)->html())
        ->toContain('dt-table--sticky')
        ->toContain('--dt-table-height:');
});

it('positions dropdown menus so no overflow ancestor can clip them', function (): void {
    // .dt-card{overflow:hidden} and .dt-table-responsive{overflow-x:auto} both clip
    // an absolutely-positioned menu, and z-index cannot help because clipping
    // happens before stacking. Last-row action menus were cut off.
    expect(dtCss())->toMatch('/\.dt-dropdown__menu \{[^}]*position: fixed;/');
});

it('scopes the x-cloak rule so it cannot override the host application', function (): void {
    $css = dtCss();

    expect($css)
        ->toContain('.dt-wrapper [x-cloak]')
        ->and($css)->not->toMatch('/^\[x-cloak\] \{/m');
});

// ── Expandable rows ──────────────────────────────────────────────────────────

it('renders expandable rows with a stable key and a colspan of at least one', function (): void {
    $key = $this->post->getKey();

    $html = Livewire::test(ViewProbeTable::class)->call('toggleRowExpansion', $key)->html();

    expect($html)
        ->toContain('wire:key="expanded-' . $key . '"')
        ->toContain('Detail for ' . $key)
        ->not->toContain('colspan="0"');
});

it('never emits colspan zero on the empty state', function (): void {
    Post::query()->delete();

    $component = Livewire::test(ViewProbeTable::class);

    foreach (['title', 'status', 'views'] as $column) {
        $component->call('toggleColumn', $column);
    }

    expect($component->html())->not->toContain('colspan="0"');
});

// ── L12: the empty state must be escapable ───────────────────────────────────

it('lets the user clear every kind of filter state from the empty state', function (): void {
    Livewire::test(ViewProbeTable::class)
        ->set('search', 'nothing-matches-this')
        ->assertSee('columnFilters', false)
        ->assertSee('clearAllColumnSearch', false)
        ->assertSee('resetFilters', false);
});

it('renders a UUID table end to end', function (): void {
    Schema::create('uuid_posts', static function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->string('title');
        $table->string('status')->default('draft');
        $table->timestamps();
    });

    UuidPost::forceCreate(['title' => 'Uuid row', 'status' => 'published']);

    Livewire::test(UuidViewProbeTable::class)
        ->assertOk()
        ->assertSee('Uuid row');
});

// ── Follow-ups requested by the other agents ─────────────────────────────────

it('uses the value string, not the display placeholder, for edit and clipboard payloads', function (): void {
    // toDisplayString() substitutes the column's empty placeholder, so an edit
    // field for a null cell would pre-fill with "-" and the clipboard would copy
    // an em dash. toValueString() returns '' for the same input.
    $key = $this->post->getKey();

    $markup = html_entity_decode(Livewire::test(ViewProbeTable::class)->html(), ENT_QUOTES | ENT_HTML5);

    expect($markup)
        ->toContain("startEditing({$key}, 'category', '')")
        ->not->toContain("startEditing({$key}, 'category', '" . chr(0x2014) . "')");

    // The rendered cell still shows the placeholder.
    expect($markup)->toContain('-');
});

it('hides the import control until import_enabled is on', function (): void {
    config(['datatable.import_enabled' => false]);

    // The button used to render and then throw on click, because import_enabled
    // defaults to false and openImportModal() asserts it.
    expect(Livewire::test(ViewProbeTable::class)->html())->not->toContain('openImportModal');

    config(['datatable.import_enabled' => true]);

    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('openImportModal');
});

it('hides the export control when export_enabled is off', function (): void {
    config(['datatable.export_enabled' => false]);
    expect(Livewire::test(ViewProbeTable::class)->html())->not->toContain('exportCsv');

    config(['datatable.export_enabled' => true]);
    expect(Livewire::test(ViewProbeTable::class)->html())->toContain('exportCsv');
});

it('does not render a filter that visible() gates out', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->call('toggleFilters')->html();

    expect($html)
        ->toContain('wire:key="filter-status"')
        ->not->toContain('wire:key="filter-priority"');
});

it('targets the loading state by method name only', function (): void {
    // wire:target matches a call's params by hash; a mismatch means no feedback at
    // all, so the whole action shares one loading state instead.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('wire:target="handleRowAction"')
        ->not->toContain('wire:target="handleRowAction(');

    $selected = Livewire::test(ViewProbeTable::class)
        ->set('selectedRows', [(string) $this->post->getKey()])
        ->html();

    expect($selected)
        ->toContain('wire:target="executeBulkAction"')
        ->not->toContain('wire:target="executeBulkAction(');
});

it('renders a rejected URL as a non-navigating control, never as a link', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    // Action::resolveUrl() returns null for a blocked scheme, and href="" resolves
    // to the current page.
    expect($html)
        ->toContain('role="link"')
        ->toContain('aria-disabled="true"')
        ->not->toContain('href=""')
        ->not->toContain('javascript:');
});

it('disables a control without depending on it also carrying .dt-btn', function (): void {
    // The rule used to be .dt-btn.dt-disabled, so a custom ->class('my-button')
    // dropped .dt-btn and took pointer-events:none with it.
    expect(dtCssRules())
        ->toContain('.dt-wrapper .dt-disabled')
        ->toContain(".dt-wrapper [aria-disabled='true']")
        ->not->toContain('.dt-btn.dt-disabled')
        ->not->toContain('.dt-dropdown__item.dt-disabled');
});
