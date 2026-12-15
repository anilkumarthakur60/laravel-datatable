<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\ViewProbeTable;
use Livewire\Livewire;

/**
 * A data table *is* its accessibility: the sort state, the result count and the
 * row identity are the product. These tests pin the parts a screen-reader or
 * keyboard user has no other way to reach.
 */
function dtA11yCss(): string
{
    return (string) file_get_contents(__DIR__ . '/../../resources/css/datatable.css');
}

/**
 * WCAG 2.x relative luminance / contrast ratio, so the shipped palette cannot
 * silently regress below 4.5:1 again.
 */
function dtContrast(string $foreground, string $background): float
{
    $luminance = static function (string $hex): float {
        $hex = ltrim($hex, '#');
        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels,
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    };

    $a = $luminance($foreground);
    $b = $luminance($background);

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

/** Read a custom property out of the stylesheet's first (light) declaration. */
function dtToken(string $name): string
{
    preg_match('/' . preg_quote($name, '/') . ':\s*(#[0-9a-fA-F]{6})/', dtA11yCss(), $matches);

    return $matches[1] ?? '';
}

beforeEach(function (): void {
    $this->post = Post::forceCreate(['title' => 'Hello world', 'status' => 'published', 'views' => 7]);
});

// ── A1: sort state ───────────────────────────────────────────────────────────

it('exposes the sort state through aria-sort', function (): void {
    // The sort state used to exist solely as an aria-hidden icon glyph, so a
    // screen-reader user heard "Title, button" and had no way to learn which
    // column the table was sorted by, or in which direction.
    $component = Livewire::test(ViewProbeTable::class);

    expect($component->html())->toContain('aria-sort="none"');

    $component->call('sortBy', 'title');
    expect($component->html())->toContain('aria-sort="ascending"');

    $component->call('sortBy', 'title');
    expect($component->html())->toContain('aria-sort="descending"');
});

it('reports aria-sort per column while multi-sorting', function (): void {
    $html = Livewire::test(ViewProbeTable::class)
        ->call('addMultiSort', 'title')
        ->call('addMultiSort', 'status')
        ->call('addMultiSort', 'status')
        ->html();

    expect($html)
        ->toContain('aria-sort="ascending"')
        ->toContain('aria-sort="descending"');
});

it('gives every sortable header a real button with a stated action', function (): void {
    expect(Livewire::test(ViewProbeTable::class)->html())
        ->toContain('class="dt-sort-btn"')
        ->toContain('aria-label="Sort by ')
        ->toContain('aria-describedby="dt-');
});

it('publishes a keyboard route to multi-sort', function (): void {
    // .shift on a click handler needs a pointer event; a button's native keyboard
    // activation carries the modifier state, so Shift+Enter works too.
    $markup = (string) preg_replace(
        '/\{\{--.*?--\}\}/s',
        '',
        (string) file_get_contents(__DIR__ . '/../../resources/views/partials/head-cell.blade.php'),
    );

    expect($markup)
        ->toContain('$event.shiftKey')
        ->toContain('addMultiSort');

    expect(Livewire::test(ViewProbeTable::class)->html())
        ->toContain('id="dt-')
        ->toContain('sort-hint');
});

// ── A13 / A12: table semantics ───────────────────────────────────────────────

it('names the table and gives every header cell a scope', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)->toContain('<caption class="dt-caption dt-sr-only">');

    // Every <th>, including the expand, select and actions columns, which used to
    // have neither text nor scope: declares scope="col".
    preg_match_all('/<th\b[^>]*>/s', $html, $matches);

    expect($matches[0])->not->toBeEmpty();

    foreach ($matches[0] as $th) {
        expect($th)->toContain('scope="col"');
    }
});

it('gives the icon-only utility columns an accessible name', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    // The expand and select columns used to contain only an icon button and a bare
    // checkbox: in table-navigation mode a screen reader announced nothing at all
    // before each cell in them.
    expect($html)
        ->toContain('Row details')
        ->toContain('Collapse all rows')
        ->toContain('aria-label="Select all on page"')
        ->toContain('aria-label="Select ');
});

it('drops the redundant role on a real table element', function (): void {
    expect(Livewire::test(ViewProbeTable::class)->html())->not->toContain('role="table"');
});

// ── A4 / A21: row selection ──────────────────────────────────────────────────

it('names a row checkbox by the row content, not by its primary key', function (): void {
    // "Select row 018e4c1a-9f3d-7c2e-b8a1-2f6d3c4e5b7a", read out character by
    // character, tells the user nothing about the record they are bulk-deleting.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('aria-label="Select ')
        ->not->toContain('aria-label="Select row ' . $this->post->getKey() . '"');
});

it('reports a partial selection as mixed', function (): void {
    Post::forceCreate(['title' => 'Second', 'status' => 'draft']);

    $html = Livewire::test(ViewProbeTable::class)
        ->set('selectedRows', [(string) $this->post->getKey()])
        ->html();

    expect($html)
        ->toContain('$el.indeterminate = true')
        ->toContain(':aria-checked=');
});

it('announces the bulk bar when it appears', function (): void {
    $html = Livewire::test(ViewProbeTable::class)
        ->set('selectedRows', [(string) $this->post->getKey()])
        ->html();

    expect($html)
        ->toContain('role="group" aria-label="Bulk actions"')
        ->toContain('role="status" aria-live="polite" aria-atomic="true"');
});

// ── A14: live regions ────────────────────────────────────────────────────────

it('announces the result count through a live region whose text changes', function (): void {
    Post::forceCreate(['title' => 'Another', 'status' => 'draft']);

    $component = Livewire::test(ViewProbeTable::class);

    expect($component->html())
        ->toContain('wire:key="dt-status"')
        ->toContain('role="status"')
        ->toContain('aria-live="polite"');

    $before = $component->html();
    $after = $component->set('search', 'Hello')->html();

    // The point of the region: the *string* has to differ, because a live region
    // announces content changes and not visibility changes.
    $extract = static function (string $html): string {
        preg_match('/wire:key="dt-status">(.*?)<\/div>/s', $html, $m);

        return trim($m[1] ?? '');
    };

    expect($extract($before))->not->toBe($extract($after));
});

it('marks the table busy instead of relying on a static role=status', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    // The old overlay wrapped unchanging text in role="status" and only flipped an
    // ancestor's display, which announces nothing at all.
    expect($html)
        ->toContain('wire:loading.attr="aria-busy"')
        ->toContain('class="dt-loading-overlay dt-hidden"')
        ->toContain('aria-hidden="true"');

    expect($html)->not->toContain('<span class="dt-spinner dt-spinner--lg" role="status">');
});

it('announces the inline-edit target when an edit opens', function (): void {
    $component = Livewire::test(ViewProbeTable::class)
        ->call('startEditing', $this->post->getKey(), 'title', 'Hello world');

    expect($component->html())
        ->toContain('wire:key="dt-edit-status"')
        ->toContain('Editing ');
});

// ── A5 / A8: inline editing ──────────────────────────────────────────────────

it('makes the edit trigger a real button rather than a div with a role', function (): void {
    // A div[role=button][tabindex=0] has no implicit activation behaviour, so
    // Enter and Space did nothing at all: every editable cell was a focus stop
    // that could not be operated.
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('class="dt-edit-icon dt-btn dt-btn--ghost dt-btn--icon dt-btn--sm"')
        ->toContain('Edit ')
        ->not->toContain('role="button"')
        ->not->toContain('tabindex="0"');
});

it('labels the inline edit input and does not sync it per keystroke', function (): void {
    $html = Livewire::test(ViewProbeTable::class)
        ->call('startEditing', $this->post->getKey(), 'title', 'Hello world')
        ->html();

    expect($html)
        ->toContain('class="dt-sr-only" for="dt-')
        ->toContain('wire:model.blur="editingValue"')
        ->toContain('x-init="$el.focus(); $el.select()"')
        ->not->toContain('wire:model.live="editingValue"')
        ->not->toContain(' autofocus');
});

it('names and announces the copy control', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('Copy ')
        ->toContain('x-text="copied ?')
        ->not->toContain('title="Copy to clipboard"');
});

// ── A2 / A26: dialogs ────────────────────────────────────────────────────────

it('renders the confirm dialog with full dialog semantics', function (): void {
    $component = Livewire::test(ViewProbeTable::class)
        ->call('openConfirmModal', 'Delete?', 'This cannot be undone.', 'Yes', 'No');

    $html = $component->html();

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-labelledby="dt-')
        ->toContain('aria-describedby="dt-')
        ->toContain('x-data="dtModal()"')
        ->toContain('dtTrap($event)')
        ->toContain('keydown.escape.prevent.stop="$wire.cancelAction()"')
        ->toContain('click.self="$wire.cancelAction()"')
        ->toContain('data-dt-autofocus')
        ->toContain('<h2 class="dt-modal__title"');

    // Heading level: <h5> with no h1-h4 anywhere broke the outline.
    expect($html)->not->toContain('<h5');
});

it('does not render the confirm dialog while it is closed', function (): void {
    expect(Livewire::test(ViewProbeTable::class)->html())->not->toContain('role="dialog" aria-modal="true"');
});

it('renders the import dialog with a labelled file input', function (): void {
    config(['datatable.import_enabled' => true]);

    $html = Livewire::test(ViewProbeTable::class)->call('openImportModal')->html();

    expect($html)
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-labelledby="dt-')
        ->toContain('-import-title')
        ->toContain('-import-file"')
        ->toContain('aria-describedby="dt-')
        ->toContain('x-data="dtModal()"');

    // The <label> must actually point at the input.
    preg_match('/<label class="dt-label" for="([^"]+)">/', $html, $forMatch);
    expect($forMatch[1] ?? null)->not->toBeNull();
    expect($html)->toContain('id="' . $forMatch[1] . '"');
});

it('announces the import outcome', function (): void {
    config(['datatable.import_enabled' => true]);

    // A silently recoloured box tells a screen-reader user nothing, so both
    // outcomes are live regions: the failure an alert, the success a status.
    $markup = (string) preg_replace(
        '/\{\{--.*?--\}\}/s',
        '',
        (string) file_get_contents(__DIR__ . '/../../resources/views/modals/import.blade.php'),
    );

    expect($markup)
        ->toContain('role="alert"')
        ->toContain('role="status" aria-live="polite"');

    // And the dialog really does render that branch when the server reports one.
    $component = Livewire::test(ViewProbeTable::class)->call('openImportModal');

    try {
        $component->call('processImport');
    } catch (Throwable) {
        // Validation failure is the expected outcome with no file attached.
    }

    expect($component->html())->toContain('dt-modal__title');
});

// ── A3: dropdowns ────────────────────────────────────────────────────────────

it('wires every dropdown for assistive technology and the keyboard', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('aria-haspopup="true"')
        ->toContain('x-data="dtDropdown(\'end\')"')
        ->toContain('x-ref="dtTrigger"')
        ->toContain('x-ref="dtMenu"')
        ->toContain('dtKeydown($event)')
        ->toContain('x-on:resize.window="open && dtPlace()"')
        ->toContain('x-on:scroll.window.capture.passive="open && dtPlace()"')
        ->toContain('keydown.escape.prevent.stop="dtClose()"')
        ->toContain(':aria-expanded="open ? \'true\' : \'false\'"')
        ->toContain('aria-controls="dt-');
});

it('re-places an open dropdown when a re-render wipes its inline position', function (): void {
    $scripts = (string) file_get_contents(__DIR__ . '/../../resources/views/partials/scripts.blade.php');

    // Ticking a checkbox in the column-visibility menu re-renders the component;
    // the morph drops the inline top/left and the menu used to jump to the page edge.
    expect($scripts)
        ->toContain('MutationObserver')
        ->toContain("attributeFilter: ['style']")
        ->toContain('! menu.style.top');
});

it('gives the column-filter popover an expanded state and a dialog role', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    // The trigger had no aria-expanded at all: pressing it announced no state
    // change and gave no hint that a panel had opened below.
    expect($html)
        ->toContain('aria-haspopup="dialog"')
        ->toContain('class="dt-popover"')
        ->toContain('role="dialog"')
        ->toContain('x-data="dtPopover()"');
});

it('keeps the popover anchored to the table scroller rather than the window', function (): void {
    $scripts = (string) file_get_contents(__DIR__ . '/../../resources/views/partials/scripts.blade.php');

    expect($scripts)->toContain(".closest('.dt-table-responsive')");
});

// ── A15: pagination ──────────────────────────────────────────────────────────

it('renders pagination as a named nav with a current-page marker', function (): void {
    for ($i = 0; $i < 12; $i++) {
        Post::forceCreate(['title' => 'Post ' . $i, 'status' => 'published']);
    }

    $html = Livewire::test(ViewProbeTable::class)->set('perPage', 10)->html();

    expect($html)
        ->toContain('<nav aria-label=')
        ->toContain('role="list"')
        ->toContain('<span class="dt-page dt-page--active" aria-current="page">')
        ->toContain('Go to page ')
        ->toContain('Next page')
        // `rel` is only valid on <a>/<area>/<link>; on a button it fails validation.
        ->not->toContain('rel="next"')
        ->not->toContain('rel="prev"')
        ->not->toContain('aria-label="Previous"');

    // aria-current belongs on the element representing the page, not the <li>.
    expect($html)->not->toContain('<li aria-current="page">');
});

// ── A20: the aggregate footer ────────────────────────────────────────────────

it('associates aggregate cells and hides the spacers', function (): void {
    $html = Livewire::test(ViewProbeTable::class)->html();

    expect($html)
        ->toContain('<td aria-hidden="true"></td>')
        ->toContain('<span class="dt-sr-only">Views:</span>');
});

// ── A10 / C7: measured contrast ──────────────────────────────────────────────

it('ships a light palette that meets 4.5:1 for white text', function (): void {
    foreach (['success', 'warning', 'info', 'danger', 'secondary'] as $hue) {
        $token = dtToken('--dt-color-' . $hue);

        expect($token)->not->toBe('', "missing --dt-color-{$hue}");
        expect(dtContrast('#ffffff', $token))
            ->toBeGreaterThanOrEqual(4.5, "white on --dt-color-{$hue} ({$token})");
    }
});

it('ships text tokens that meet 4.5:1 on their own subtle backgrounds', function (): void {
    $pairs = [
        ['--dt-color-success-text', '--dt-color-success-subtle'],
        ['--dt-color-danger-text', '--dt-color-danger-subtle'],
        ['--dt-color-warning-text', '--dt-color-warning-subtle'],
        ['--dt-color-info-text', '--dt-color-info-subtle'],
    ];

    foreach ($pairs as [$fg, $bg]) {
        expect(dtContrast(dtToken($fg), dtToken($bg)))
            ->toBeGreaterThanOrEqual(4.5, "{$fg} on {$bg}");
    }

    // And as plain text on the surface.
    foreach (['success', 'warning', 'info', 'danger'] as $hue) {
        expect(dtContrast(dtToken('--dt-color-' . $hue . '-text'), '#ffffff'))
            ->toBeGreaterThanOrEqual(4.5, "--dt-color-{$hue}-text on the surface");
    }
});

it('stops hardcoding the select arrow and the switch knob', function (): void {
    $css = dtA11yCss();

    // #6b7280 baked into a data URI measured 3.03:1 on the dark surface; #fff on
    // the dark theme's light checked track measured 1.23:1: invisible.
    expect($css)
        ->not->toContain('%236b7280')
        ->toContain('--dt-select-arrow: var(--dt-text-muted)')
        ->toContain('background: var(--dt-switch-knob)')
        ->toContain('--dt-switch-knob-checked');
});

// ── A6 / A9: focus and motion ────────────────────────────────────────────────

it('gives every control type a visible focus indicator', function (): void {
    $css = dtA11yCss();

    foreach (['.dt-sort-btn', '.dt-filter-btn', '.dt-page', '.dt-dropdown__item', '.dt-modal__close', '.dt-option', '.dt-checkbox'] as $selector) {
        expect($css)->toContain($selector);
    }

    expect($css)
        ->toContain(':focus-visible')
        ->toContain('@media (forced-colors: active)')
        // box-shadow is not rendered under forced-colors, so it can never be the
        // only focus indicator.
        ->toContain('outline: 2px solid Highlight');
});

it('respects prefers-reduced-motion', function (): void {
    expect(dtA11yCss())
        ->toContain('@media (prefers-reduced-motion: reduce)')
        ->toContain('animation-iteration-count: 1 !important')
        ->toContain('@keyframes dt-pulse');
});

it('meets the minimum hit-target size for the small controls', function (): void {
    expect(dtA11yCss())
        ->toContain('min-width: 24px')
        ->toContain('@media (pointer: coarse)');
});

it('ships a print stylesheet that does not clip columns', function (): void {
    expect(dtA11yCss())
        ->toContain('@media print')
        ->toContain('overflow: visible !important')
        ->toContain('display: table-header-group');
});

it('surfaces an upload validation failure in the import dialog', function (): void {
    config(['datatable.import_enabled' => true]);

    $component = Livewire::test(ViewProbeTable::class)->call('openImportModal');

    // The upload rules (extension, sniffed mimetype, size) rejected the file
    // silently before this: the dialog just sat there with no explanation.
    try {
        $component->call('processImport');
    } catch (Throwable) {
        // Validation failure is the expected outcome with no file attached.
    }

    expect($component->html())
        ->toContain('role="alert"')
        ->toContain('-import-file-error')
        ->toContain('aria-invalid="true"');
});

it('reports per-row import failures with their line numbers', function (): void {
    config(['datatable.import_enabled' => true]);

    $markup = (string) preg_replace(
        '/\{\{--.*?--\}\}/s',
        '',
        (string) file_get_contents(__DIR__ . '/../../resources/views/modals/import.blade.php'),
    );

    // "3 rows could not be imported" is useless without the line numbers.
    expect($markup)
        ->toContain('$this->importErrors')
        ->toContain('datatable::datatable.import_line')
        ->toContain('$this->importSkippedCount')
        ->toContain("@error('importFile')");
});

it('fills in the size placeholder in the import help text', function (): void {
    config(['datatable.import_enabled' => true, 'datatable.import_max_size' => 5120]);

    expect(Livewire::test(ViewProbeTable::class)->call('openImportModal')->html())
        ->toContain('max 5 MB')
        ->not->toContain(':size');
});

it('does not show the search-box spinner when the filters panel is opened', function (): void {
    $view = (string) file_get_contents(__DIR__ . '/../../resources/views/datatable.blade.php');

    preg_match("/\\\$dtSearchTargets = '([^']+)'/", $view, $m);

    expect(explode(',', $m[1]))->not->toContain('toggleFilters')->toContain('search');
});

it('opens the filters panel without flashing the table loading overlay', function (): void {
    $button = (string) file_get_contents(__DIR__ . '/../../resources/views/partials/toolbar/filters-toggle.blade.php');
    $css = (string) file_get_contents(__DIR__ . '/../../resources/css/datatable.css');

    expect($button)->toContain('dtQuiet')->toContain('$wire.toggleFilters()')
        ->and($css)->toContain('.dt-wrapper[data-dt-quiet] .dt-loading-overlay');
});
