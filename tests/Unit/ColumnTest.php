<?php

declare(strict_types=1);

use Anil\DataTable\Columns\AvatarColumn;
use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Tests\Fixtures\Enums\Priority;
use Anil\DataTable\Tests\Fixtures\Enums\PostStatus;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;

/**
 * The Column base class: value stringification (D17), URL and colour-token
 * sanitisation, and the sort/search metadata the query layer trusts.
 */

// ── toDisplayString / toValueString (A4-03, A4-13, A4-14, D17) ───────────────

it('stringifies every value shape Eloquent hands back without a fatal', function (mixed $value, string $expected): void {
    expect(TextColumn::make('x')->toValueString($value))->toBe($expected);
})->with([
    'null'            => [null, ''],
    'string'          => ['hello', 'hello'],
    'int'             => [42, '42'],
    'float'           => [1.5, '1.5'],
    'zero'            => [0, '0'],
    'string zero'     => ['0', '0'],
    'backed enum'     => [PostStatus::Published, 'published'],
    'pure enum'       => [Priority::High, 'High'],
    'array'           => [['a', 'b'], 'a, b'],
    'empty array'     => [[], ''],
    'nested array'    => [[['a', 'b'], 'c'], 'a, b, c'],
    'collection'      => [new Collection(['x', 'y']), 'x, y'],
    'stringable'      => [new Stringable('str'), 'str'],
]);

it('renders a boolean with its configured labels', function (): void {
    $column = TextColumn::make('x');

    expect($column->toValueString(true))->toBe('Yes')
        ->and($column->toValueString(false))->toBe('No');

    config(['datatable.boolean_true_label' => 'Oui', 'datatable.boolean_false_label' => 'Non']);

    expect(TextColumn::make('x')->toValueString(true))->toBe('Oui')
        ->and(TextColumn::make('x')->toValueString(false))->toBe('Non');
});

it('keeps a boolean in its cast form when used as a colors()/labels() map key', function (): void {
    $column = BadgeColumn::make('is_published')->colors(['1' => 'success', '0' => 'danger']);

    expect($column->resolveColor(true))->toBe('success')
        ->and($column->resolveColor(false))->toBe('danger')
        ->and($column->resolveLabel(true))->toBe('1');
});

it('formats a date value with the configured datetime format', function (): void {
    config(['datatable.datetime_format' => 'Y-m-d H:i']);

    expect(TextColumn::make('x')->toValueString(Carbon::parse('2026-08-20 14:03:00')))
        ->toBe('2026-08-20 14:03')
        ->and(TextColumn::make('x')->toValueString(CarbonImmutable::parse('2026-08-20 14:03:00')))
        ->toBe('2026-08-20 14:03');
});

it('falls back to the column placeholder for an absent display value', function (): void {
    $column = TextColumn::make('x');

    expect($column->toDisplayString(null))->toBe('-')
        ->and($column->toDisplayString(''))->toBe('-')
        ->and($column->toDisplayString([]))->toBe('-')
        ->and($column->toDisplayString('kept'))->toBe('kept')
        ->and(TextColumn::make('x')->emptyValue('n/a')->toDisplayString(null))->toBe('n/a');
});

it('returns an empty string, never the placeholder, for a value context', function (): void {
    // startEditing()/clipboard payloads must not be seeded with an em dash.
    expect(TextColumn::make('x')->toValueString(null))->toBe('')
        ->and(TextColumn::make('x')->stringify(null))->toBe('');
});

// ── safeUrl (A4-05, A8-09) ───────────────────────────────────────────────────

it('rejects every non-navigational URL scheme', function (string $url): void {
    expect(TextColumn::make('x')->safeUrl($url))->toBeNull();
})->with([
    'javascript'          => ['javascript:alert(1)'],
    'javascript mixed'    => ['JaVaScRiPt:alert(1)'],
    'javascript padded'   => ["  javascript:alert(1)"],
    'javascript tabbed'   => ["java\tscript:alert(1)"],
    'javascript newline'  => ["java\nscript:alert(1)"],
    'data html'           => ['data:text/html;base64,PHNjcmlwdD4='],
    'vbscript'            => ['vbscript:msgbox(1)'],
    'file'                => ['file:///etc/passwd'],
    'empty'               => [''],
    'whitespace'          => ['   '],
]);

it('keeps navigational and relative URLs', function (string $url): void {
    expect(TextColumn::make('x')->safeUrl($url))->toBe($url);
})->with([
    'https'            => ['https://example.test/a?b=c#d'],
    'http'             => ['http://example.test'],
    'mailto'           => ['mailto:a@example.test'],
    'tel'              => ['tel:+123456'],
    'root relative'    => ['/posts/1'],
    'relative'         => ['posts/1'],
    'protocol'         => ['//cdn.example.test/x.png'],
    'fragment'         => ['#top'],
    'query'            => ['?page=2'],
]);

// ── colour tokens (A4-09) ────────────────────────────────────────────────────

it('constrains a colour token to the bundled palette', function (): void {
    $column = BadgeColumn::make('status');

    expect($column->colorUsing(fn (): string => 'secondary dt-hidden')->resolveColor('x'))->toBe('secondary')
        ->and(BadgeColumn::make('s')->colorUsing(fn (): string => 'succes')->resolveColor('x'))->toBe('secondary')
        ->and(BadgeColumn::make('s')->colorUsing(fn (): string => 'SUCCESS')->resolveColor('x'))->toBe('success')
        ->and(BadgeColumn::make('s')->colors(['a' => 'danger'])->resolveColor('a'))->toBe('danger');

    expect(Column::COLORS)->toContain('primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark');
});

// ── sort / search metadata (A4-33) ───────────────────────────────────────────

it('reports a plain column as sortable and searchable by its own name', function (): void {
    $column = TextColumn::make('title')->sortable()->searchable()->columnSearchable();

    expect($column->isSortable())->toBeTrue()
        ->and($column->isSearchable())->toBeTrue()
        ->and($column->isColumnSearchable())->toBeTrue()
        ->and($column->getSortColumn())->toBe('title')
        ->and($column->getSortUsing())->toBeNull()
        ->and($column->hasDatabaseBacking())->toBeTrue();
});

it('refuses to advertise a virtual column as sortable or searchable', function (): void {
    // ->sortable() on an accessor is an unvalidated SQLSTATE[42S22]; the column
    // must tell the query layer it has nothing to sort on.
    $column = TextColumn::make('full_name')->virtual()->sortable()->searchable()->columnSearchable();

    expect($column->isVirtual())->toBeTrue()
        ->and($column->hasDatabaseBacking())->toBeFalse()
        ->and($column->isSortable())->toBeFalse()
        ->and($column->isSearchable())->toBeFalse()
        ->and($column->isColumnSearchable())->toBeFalse();
});

it('lets a virtual column declare an explicit sort strategy', function (): void {
    $byColumn = TextColumn::make('full_name')->virtual()->sortable('last_name');

    expect($byColumn->isSortable())->toBeTrue()
        ->and($byColumn->getSortColumn())->toBe('last_name');

    $byClosure = TextColumn::make('full_name')->virtual()
        ->sortable(fn (Builder $query, string $direction) => $query->orderBy('last_name', $direction));

    expect($byClosure->isSortable())->toBeTrue()
        ->and($byClosure->getSortUsing())->toBeInstanceOf(Closure::class);
});

it('turns sorting off again when passed false', function (): void {
    expect(TextColumn::make('title')->sortable()->sortable(false)->isSortable())->toBeFalse();
});

// ── misc base behaviour ──────────────────────────────────────────────────────

it('exposes a dot-free key for wire:model paths and DOM ids', function (): void {
    expect(TextColumn::make('author.name')->getKey())->toBe('author__name')
        ->and(TextColumn::make('title')->getKey())->toBe('title');
});

it('follows visibility for exports unless told otherwise', function (): void {
    expect(TextColumn::make('a')->isExportable(true))->toBeTrue()
        ->and(TextColumn::make('a')->isExportable(false))->toBeFalse()
        ->and(TextColumn::make('a')->exportable(false)->isExportable(true))->toBeFalse()
        ->and(TextColumn::make('a')->exportable()->isExportable(false))->toBeTrue();
});

it('quotes a row key as a JS literal', function (): void {
    expect(Column::jsKey(1))->toBe('1')
        ->and(Column::jsKey('550e8400-e29b-41d4'))->toBe("'550e8400-e29b-41d4'")
        ->and(Column::jsKey("x');alert(1);//"))->not->toContain("');alert(1)");
});

it('resolves a row key from a model or a plain object', function (): void {
    $model = new Anil\DataTable\Tests\Fixtures\Models\CastPost;
    $model->forceFill(['id' => 7]);

    expect(TextColumn::make('x')->resolveRowKey($model))->toBe(7)
        ->and(TextColumn::make('x')->resolveRowKey((object) ['id' => 9]))->toBe(9)
        ->and(TextColumn::make('x')->resolveRowKey(['id' => 11]))->toBe(11);
});

it('keeps the raw value separate from the formatted one', function (): void {
    $column = TextColumn::make('title')->formatUsing(fn (mixed $value): string => strtoupper((string) $value));
    $row = ['title' => 'hello'];

    expect($column->getRawValue($row))->toBe('hello')
        ->and($column->getValue($row))->toBe('HELLO')
        ->and($column->hasCustomFormatter())->toBeTrue()
        ->and(TextColumn::make('title')->hasCustomFormatter())->toBeFalse();
});

it('keeps every fluent setter chainable on the subclass type', function (): void {
    $column = AvatarColumn::make('name')
        ->label('Name')
        ->description('d')
        ->sortable()
        ->searchable()
        ->columnSearchable()
        ->hidden(false)
        ->toggleable()
        ->exportable()
        ->virtual(false)
        ->cellClass('c')
        ->headerClass('h')
        ->cellStyle('color:red')
        ->tooltip('t')
        ->copyable()
        ->editable()
        ->emptyValue('-')
        ->sticky()
        ->alignRight()
        ->size(48)
        ->initialsFrom('name');

    expect($column)->toBeInstanceOf(AvatarColumn::class)
        ->and($column->getLabel())->toBe('Name')
        ->and($column->getSize())->toBe(48);
});

it('keeps the aggregate setters and their summarize aliases equivalent', function (): void {
    foreach (['sum' => 'summarizeSum', 'avg' => 'summarizeAvg', 'min' => 'summarizeMin', 'max' => 'summarizeMax'] as $short => $long) {
        expect(TextColumn::make('views')->{$short}('views', 'L')->getAggregateFunction())->toBe($short)
            ->and(TextColumn::make('views')->{$long}('views', 'L')->getAggregateFunction())->toBe($short)
            ->and(TextColumn::make('views')->{$long}('views', 'L')->getAggregateLabel())->toBe('L');
    }

    expect(TextColumn::make('views')->count('N')->getAggregateFunction())->toBe('count')
        ->and(TextColumn::make('views')->summarizeCount('N')->getAggregateFunction())->toBe('count')
        ->and(TextColumn::make('views')->hasAggregate())->toBeFalse();
});
