<?php

declare(strict_types=1);

use Anil\DataTable\Columns\AvatarColumn;
use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\BooleanColumn;
use Anil\DataTable\Columns\ColorColumn;
use Anil\DataTable\Columns\CountColumn;
use Anil\DataTable\Columns\CurrencyColumn;
use Anil\DataTable\Columns\DateColumn;
use Anil\DataTable\Columns\IconColumn;
use Anil\DataTable\Columns\ImageColumn;
use Anil\DataTable\Columns\LinkColumn;
use Anil\DataTable\Columns\NumberColumn;
use Anil\DataTable\Columns\ProgressColumn;
use Anil\DataTable\Columns\RatingColumn;
use Anil\DataTable\Columns\TagsColumn;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Columns\ToggleColumn;
use Anil\DataTable\Columns\ViewColumn;
use Anil\DataTable\Tests\Fixtures\Enums\Priority;
use Anil\DataTable\Tests\Fixtures\Enums\PostStatus;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Anil\DataTable\Tests\Fixtures\CastPostsTable;
use Anil\DataTable\Tests\Fixtures\Models\CastPost;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** Per-type behaviour of the shipped column classes. */

// ── RatingColumn (A4-02 / D16) ───────────────────────────────────────────────

it('resolves one star icon per scale position', function (): void {
    $column = RatingColumn::make('score');

    expect($column->getStars())->toBe(5)
        ->and($column->resolveStars(3))->toBe(['star-fill', 'star-fill', 'star-fill', 'star', 'star'])
        ->and($column->resolveStars(3.5))->toBe(['star-fill', 'star-fill', 'star-fill', 'star-half', 'star'])
        ->and($column->resolveStars(0))->toBe(['star', 'star', 'star', 'star', 'star']);
});

it('clamps an out-of-range rating instead of rendering extra stars', function (): void {
    $column = RatingColumn::make('score')->stars(3);

    expect($column->resolveScore(99))->toBe(3.0)
        ->and($column->resolveStars(99))->toBe(['star-fill', 'star-fill', 'star-fill'])
        ->and($column->resolveScore(-5))->toBe(0.0)
        ->and($column->resolveStars(-5))->toBe(['star', 'star', 'star'])
        ->and($column->resolveScore('not a number'))->toBe(0.0);
});

it('never divides by zero when the rating scale is empty', function (): void {
    $column = RatingColumn::make('score')->stars(0);

    expect($column->getStars())->toBe(1)
        ->and($column->getPercentage(5))->toBe(100.0)
        ->and($column->getPercentage(0))->toBe(0.0)
        ->and($column->resolveStars(0))->toHaveCount(1);
});

it('treats an absent rating as no score at all', function (): void {
    $column = RatingColumn::make('score');

    expect($column->hasScore(null))->toBeFalse()
        ->and($column->hasScore(''))->toBeFalse()
        ->and($column->hasScore(0))->toBeFalse()
        ->and($column->hasScore('abc'))->toBeFalse()
        ->and($column->hasScore(0.5))->toBeTrue()
        ->and($column->getEmptyLabel())->toBe('-')
        ->and($column->emptyLabel('Not rated')->getEmptyLabel())->toBe('Not rated');
});

it('exposes only palette colours and a half-star opt-out for ratings', function (): void {
    $column = RatingColumn::make('score')->filledColor('nonsense')->emptyColor('nonsense');

    expect($column->getFilledColor())->toBe('warning')
        ->and($column->getEmptyColor())->toBe('secondary')
        ->and(RatingColumn::make('s')->filledColor('info')->getFilledColor())->toBe('info');

    expect(RatingColumn::make('s')->allowHalf(false)->resolveStars(3.5))
        ->toBe(['star-fill', 'star-fill', 'star-fill', 'star', 'star']);
});

it('gives the star row an accessible name', function (): void {
    $column = RatingColumn::make('score')->label('Score')->stars(5);

    expect($column->getAccessibleLabel(4.25))->toBe('Score: 4.3 / 5');
});

// ── CountColumn (A4-26, A4-27) ───────────────────────────────────────────────

it('picks the count colour by threshold, not by colour name', function (): void {
    // arsort() sorted this map by its *values*, so 10 answered 'warning'.
    $column = CountColumn::make('posts_count')->thresholds([10 => 'success', 5 => 'warning', 1 => 'info']);

    expect($column->resolveColor(10))->toBe('success')
        ->and($column->resolveColor(12))->toBe('success')
        ->and($column->resolveColor(5))->toBe('warning')
        ->and($column->resolveColor(1))->toBe('info')
        ->and($column->resolveColor(0))->toBe('secondary');
});

it('replaces the threshold map instead of appending to it', function (): void {
    $column = CountColumn::make('posts_count')
        ->thresholds([5 => 'warning'])
        ->thresholds([1 => 'info']);

    expect($column->resolveColor(5))->toBe('info');
});

it('reads the count defensively', function (): void {
    $column = CountColumn::make('posts_count');

    expect($column->resolveCount(null))->toBe(0)
        ->and($column->resolveCount('7'))->toBe(7)
        ->and($column->resolveCount([1, 2]))->toBe(0)
        ->and($column->getEmptyValue())->toBe('0');
});

it('adds its own withCount so the count is not silently zero', function (): void {
    $author = Author::create(['name' => 'Ada']);
    Post::forceCreate(['author_id' => $author->getKey(), 'title' => 'a']);
    Post::forceCreate(['author_id' => $author->getKey(), 'title' => 'b']);

    $column = CountColumn::make('posts_count');
    $query = Author::query();
    $column->applyToQuery($query);

    expect($query->toSql())->toContain('posts_count')
        ->and($query->first()->posts_count)->toBe(2);
});

it('does not duplicate a withCount the developer already applied', function (): void {
    $query = Author::query()->withCount('posts');
    CountColumn::make('posts_count')->applyToQuery($query);

    expect(substr_count($query->toSql(), 'posts_count'))->toBe(1);
});

it('leaves the query alone when the relation does not exist', function (): void {
    $query = Author::query();
    CountColumn::make('widgets_count')->applyToQuery($query);

    expect($query->toSql())->not->toContain('widgets_count');
});

it('constrains the counted relation when asked', function (): void {
    $author = Author::create(['name' => 'Ada']);
    Post::forceCreate(['author_id' => $author->getKey(), 'title' => 'a', 'status' => 'published']);
    Post::forceCreate(['author_id' => $author->getKey(), 'title' => 'b', 'status' => 'draft']);

    $query = Author::query();
    CountColumn::make('posts_count')
        ->relation('posts')
        ->counts(fn ($q) => $q->where('status', 'published'))
        ->applyToQuery($query);

    expect($query->first()->posts_count)->toBe(1);
});

// ── DateColumn (A4-19, A4-20, A4-21, A4-22) ──────────────────────────────────

it('renders the placeholder for an empty date instead of today', function (): void {
    // Carbon::parse('') is *now*, so a legacy '' rendered today's date.
    $column = DateColumn::make('published_at');

    expect($column->resolveDate(''))->toBeNull()
        ->and($column->resolveDate(null))->toBeNull()
        ->and($column->resolveDate('0000-00-00'))->toBeNull()
        ->and($column->resolveDate('0000-00-00 00:00:00'))->toBeNull()
        ->and($column->getFormatted(''))->toBe('-')
        ->and($column->getFormatted(null))->toBe('-');
});

it('does not throw on an unparseable date', function (mixed $value): void {
    $column = DateColumn::make('published_at');

    expect($column->resolveDate($value))->toBeNull()
        ->and($column->getFormatted($value))->toBe('-');
})->with([
    'not a date' => ['N/A'],
    'words'      => ['not a date'],
    'array'      => [['2020-01-01']],
    'object'     => [new stdClass],
    'false'      => [false],
]);

it('formats a real date the same way whatever type it arrives as', function (): void {
    $column = DateColumn::make('published_at')->format('d M Y');

    expect($column->getFormatted('2026-08-20'))->toBe('20 Aug 2026')
        ->and($column->getFormatted(Carbon::parse('2026-08-20')))->toBe('20 Aug 2026')
        ->and($column->getFormatted(CarbonImmutable::parse('2026-08-20')))->toBe('20 Aug 2026')
        ->and($column->getFormatted(new DateTimeImmutable('2026-08-20')))->toBe('20 Aug 2026');
});

it('honours the shipped date config keys', function (): void {
    config([
        'datatable.date_format'     => 'Y-m-d',
        'datatable.datetime_format' => 'Y-m-d H:i',
        'datatable.timezone'        => 'Asia/Kathmandu',
    ]);

    $column = DateColumn::make('published_at');

    expect($column->getFormat())->toBe('Y-m-d')
        ->and($column->getTimezone())->toBe('Asia/Kathmandu')
        ->and($column->getFormatted('2026-08-20 00:00:00'))->toBe('2026-08-20')
        ->and(DateColumn::make('p')->showTime()->getFormat())->toBe('Y-m-d H:i');
});

it('keeps an explicit format winning over the datetime config key', function (): void {
    config(['datatable.datetime_format' => 'Y-m-d H:i']);

    expect(DateColumn::make('p')->format('d/m/Y')->showTime()->getFormat())->toBe('d/m/Y H:i');
});

it('localises month names', function (): void {
    $column = DateColumn::make('published_at')->format('d F Y')->locale('fr');

    expect($column->getFormatted('2026-08-20'))->toContain('août');
});

it('shifts the displayed time into the configured timezone and survives a bad one', function (): void {
    $utc = '2026-08-20 20:00:00';

    expect(DateColumn::make('p')->format('H:i')->timezone('Asia/Kathmandu')->getFormatted($utc))->toBe('01:45')
        ->and(DateColumn::make('p')->format('H:i')->timezone('Not/AZone')->getFormatted($utc))->toBe('20:00');
});

// ── TagsColumn (A4-28) ───────────────────────────────────────────────────────

it('parses tags from every shape a tags attribute really has', function (mixed $value, array $expected): void {
    expect(TagsColumn::make('tags')->parseTags($value))->toBe($expected);
})->with([
    'array'            => [['php', 'laravel'], ['php', 'laravel']],
    'delimited string' => ['php, laravel', ['php', 'laravel']],
    'collection'       => [new Collection(['php', 'laravel']), ['php', 'laravel']],
    'json list'        => ['["php","laravel"]', ['php', 'laravel']],
    'ints'             => [[1, 2], ['1', '2']],
    'backed enums'     => [[PostStatus::Draft, PostStatus::Published], ['draft', 'published']],
    'pure enums'       => [[Priority::Low, Priority::High], ['Low', 'High']],
    'null'             => [null, []],
    'empty string'     => ['', []],
    'empty array'      => [[], []],
    'blank items'      => [['php', '', '  '], ['php']],
]);

it('does not split a JSON array on the separator', function (): void {
    expect(TagsColumn::make('tags')->parseTags('["php","laravel"]'))
        ->not->toContain('["php"')
        ->toBe(['php', 'laravel']);
});

it('counts the tags hidden by the limit', function (): void {
    $column = TagsColumn::make('tags')->limit(2);
    $tags = ['a', 'b', 'c', 'd', 'e'];

    expect($column->parseTags($tags))->toBe(['a', 'b'])
        ->and($column->countRemaining($tags))->toBe(3)
        ->and($column->countRemaining(['a']))->toBe(0)
        ->and(TagsColumn::make('tags')->countRemaining($tags))->toBe(0)
        ->and(TagsColumn::make('tags')->maxItems(1)->parseTags($tags))->toBe(['a']);
});

it('colours and labels a tag of any type without a TypeError', function (): void {
    $column = TagsColumn::make('tags')
        ->colorUsing(fn (mixed $tag): string => $tag === 'php' ? 'info' : 'secondary')
        ->labelUsing(fn (mixed $tag): string => strtoupper((string) $tag));

    expect($column->resolveColor('php'))->toBe('info')
        ->and($column->resolveColor(PostStatus::Draft))->toBe('secondary')
        ->and($column->resolveLabel('php'))->toBe('PHP')
        ->and(TagsColumn::make('t')->color('success')->resolveColor('x'))->toBe('success');
});

// ── BooleanColumn (A4-17) ────────────────────────────────────────────────────

it('resolves a boolean-ish value as a tri-state', function (mixed $value, ?bool $expected): void {
    expect(BooleanColumn::make('is_published')->resolveState($value))->toBe($expected);
})->with([
    'true'        => [true, true],
    'one'         => [1, true],
    'string one'  => ['1', true],
    'string true' => ['true', true],
    'on'          => ['on', true],
    'yes'         => ['yes', true],
    'false'       => [false, false],
    'zero'        => [0, false],
    'string zero' => ['0', false],
    'string false' => ['false', false],
    'off'         => ['off', false],
    'no'          => ['no', false],
    'null'        => [null, null],
    'empty'       => ['', null],
]);

it('can distinguish a null boolean from false', function (): void {
    $column = BooleanColumn::make('is_published')->nullLabel('Unknown');

    expect($column->resolveLabel(null))->toBe('Unknown')
        ->and($column->resolveLabel(false))->toBe('No')
        ->and($column->resolveLabel(true))->toBe('Yes')
        ->and(BooleanColumn::make('x')->resolveLabel(null))->toBe('No')
        ->and(BooleanColumn::make('x')->getNullLabel())->toBeNull();
});

it('keeps boolean colours inside the palette', function (): void {
    expect(BooleanColumn::make('x')->trueColor('nonsense')->getTrueColor())->toBe('success')
        ->and(BooleanColumn::make('x')->falseColor('nonsense')->getFalseColor())->toBe('danger')
        ->and(BooleanColumn::make('x')->trueColor('info')->resolveColor(true))->toBe('info');
});

// ── NumberColumn / CurrencyColumn (A4-23, A4-24) ─────────────────────────────

it('renders the placeholder rather than zero for a non-numeric number', function (): void {
    $column = NumberColumn::make('views');

    expect($column->getFormatted('abc'))->toBe('-')
        ->and($column->getFormatted(null))->toBe('-')
        ->and($column->getFormatted(''))->toBe('-')
        ->and($column->getFormatted([]))->toBe('-')
        ->and($column->getFormatted(0))->toBe('0')
        ->and($column->emptyValue('n/a')->getFormatted(null))->toBe('n/a');
});

it('never raises from a negative decimals setting', function (): void {
    expect(NumberColumn::make('v')->decimals(-1)->getDecimals())->toBe(0)
        ->and(NumberColumn::make('v')->decimals(-1)->getFormatted(1.5))->toBe('2')
        ->and(NumberColumn::make('v')->decimals(99)->getDecimals())->toBe(20);
});

it('formats numbers with separators, prefix and suffix', function (): void {
    expect(NumberColumn::make('v')->decimals(2)->getFormatted(1234.5))->toBe('1,234.50')
        ->and(NumberColumn::make('v')->thousandsSeparator('.')->decimalSeparator(',')->decimals(2)->getFormatted(1234.5))->toBe('1.234,50')
        ->and(NumberColumn::make('v')->prefix('~')->suffix(' kg')->getFormatted(5))->toBe('~5 kg');
});

it('puts the minus sign before the currency symbol', function (): void {
    expect(CurrencyColumn::make('total')->getFormatted(-1234.5))->toBe('-Rs 1,234.50')
        ->and(CurrencyColumn::make('total')->symbolAfter()->getFormatted(-1234.5))->toBe('-1,234.50 Rs')
        ->and(CurrencyColumn::make('total')->getFormatted(1234.5))->toBe('Rs 1,234.50');
});

it('scales an amount stored in minor units', function (): void {
    expect(CurrencyColumn::make('total')->minorUnits()->getFormatted(123456))->toBe('Rs 1,234.56')
        ->and(CurrencyColumn::make('total')->minorUnits(1000)->getFormatted(123456))->toBe('Rs 123.46')
        ->and(CurrencyColumn::make('total')->minorUnits(0)->getDivideBy())->toBe(1);
});

it('takes the currency symbol from config', function (): void {
    config(['datatable.currency_symbol' => '€']);

    expect(CurrencyColumn::make('total')->getFormatted(10))->toBe('€ 10.00')
        ->and(CurrencyColumn::make('total')->symbol('$')->getFormatted(10))->toBe('$ 10.00')
        ->and(CurrencyColumn::make('total')->getFormatted('abc'))->toBe('-');
});

// ── ProgressColumn (A4-25, D15) ──────────────────────────────────────────────

it('clamps a progress percentage and never divides by zero', function (): void {
    expect(ProgressColumn::make('p')->getPercentage(150))->toBe(100.0)
        ->and(ProgressColumn::make('p')->getPercentage(-5))->toBe(0.0)
        ->and(ProgressColumn::make('p')->getPercentage('abc'))->toBe(0.0)
        ->and(ProgressColumn::make('p')->maxValue(0)->getPercentage(5))->toBe(0.0)
        ->and(ProgressColumn::make('p')->maxValue(50)->getPercentage(25))->toBe(50.0)
        ->and(ProgressColumn::make('p')->maxValue(1)->getPercentage(0.996))->toBe(99.6);
});

it('keeps max() an aggregate setter on a progress column', function (): void {
    // ProgressColumn::max(int) was signature-incompatible with Column::max()
    // and the class could not even be autoloaded.
    $column = ProgressColumn::make('p')->max('other', 'Peak');

    expect($column->getAggregateFunction())->toBe('max')
        ->and($column->getAggregateColumn())->toBe('other')
        ->and($column->getMaxValue())->toBe(100.0)
        ->and($column->maxValue(7)->getMaxValue())->toBe(7.0);
});

it('picks an automatic progress colour from the percentage', function (): void {
    $column = ProgressColumn::make('p')->autoColor();

    expect($column->isAutoColor())->toBeTrue()
        ->and($column->resolveColor(90))->toBe('success')
        ->and($column->resolveColor(60))->toBe('info')
        ->and($column->resolveColor(30))->toBe('warning')
        ->and($column->resolveColor(10))->toBe('danger')
        ->and(ProgressColumn::make('p')->maxValue(1)->autoColor()->resolveColor(0.996))->toBe('success')
        ->and(ProgressColumn::make('p')->color('auto')->isAutoColor())->toBeTrue()
        ->and(ProgressColumn::make('p')->resolveColor(90))->toBe('primary');
});

// ── ColorColumn (A4-06) ──────────────────────────────────────────────────────

it('accepts real colours and rejects everything else', function (mixed $value, ?string $expected): void {
    expect(ColorColumn::make('c')->resolveCssColor($value))->toBe($expected);
})->with([
    'rgb'          => ['#abc', '#abc'],
    'bare rgb'     => ['abc', '#abc'],
    'rrggbb'       => ['#AABBCC', '#aabbcc'],
    'rrggbbaa'     => ['#aabbccdd', '#aabbccdd'],
    'named'        => ['rebeccapurple', 'rebeccapurple'],
    'declaration'  => ['fff;position:fixed', null],
    'url'          => ['url(//evil.tld/x)', null],
    'var'          => ['var(--x)', null],
    'null'         => [null, null],
    'empty'        => ['', null],
    'array'        => [[], null],
]);

it('clamps the swatch size', function (): void {
    expect(ColorColumn::make('c')->size(-5)->getSize())->toBe(1)
        ->and(ColorColumn::make('c')->size(9999)->getSize())->toBe(256)
        ->and(ColorColumn::make('c')->getSize())->toBe(20);
});

// ── IconColumn (A4-13, A4-55d) ───────────────────────────────────────────────

it('maps an icon from a value of any type', function (): void {
    $column = IconColumn::make('status')->icons(['draft' => 'pencil', 'published' => 'check'], 'question-circle');

    expect($column->resolveIcon('draft'))->toBe('pencil')
        ->and($column->resolveIcon(PostStatus::Published))->toBe('check')
        ->and($column->resolveIcon('unknown'))->toBe('question-circle')
        ->and($column->resolveIcon(null))->toBe('question-circle')
        ->and(IconColumn::make('s')->iconUsing(fn (): string => 'star')->resolveIcon('x'))->toBe('star');
});

it('refuses an icon name that could inject markup or a class', function (): void {
    expect(IconColumn::make('s')->iconUsing(fn (): string => 'star dt-hidden')->resolveIcon('x'))->toBe('question-circle')
        ->and(IconColumn::make('s')->iconUsing(fn (): string => '" onload="x')->resolveIcon('x'))->toBe('question-circle');
});

it('always has an accessible name for an icon cell', function (): void {
    $column = IconColumn::make('status')->label('Status');

    expect($column->resolveTitle('draft'))->toBe('draft')
        ->and($column->resolveTitle(true))->toBe('Yes')
        ->and($column->resolveTitle(null))->toBe('Status')
        ->and($column->resolveTitle([]))->toBe('Status');
});

// ── ImageColumn / AvatarColumn (A4-30, A4-31) ────────────────────────────────

it('passes an absolute image URL through instead of prefixing the disk root', function (): void {
    Storage::fake('public');
    $column = ImageColumn::make('photo');

    expect($column->resolveSrc('https://cdn.example.test/u/1.png'))->toBe('https://cdn.example.test/u/1.png')
        ->and($column->resolveSrc('//cdn.example.test/u/1.png'))->toBe('//cdn.example.test/u/1.png')
        ->and($column->resolveSrc('/img/1.png'))->toBe('/img/1.png')
        ->and($column->resolveSrc('avatars/1.png'))->toContain('avatars/1.png');
});

it('resolves no image src from a value it cannot use', function (mixed $value): void {
    Storage::fake('public');

    expect(ImageColumn::make('photo')->resolveSrc($value))->toBeNull();
})->with([
    'null'      => [null],
    'empty'     => [''],
    'array'     => [[]],
    'traversal' => ['../../.env'],
    'javascript' => ['javascript:alert(1)'],
]);

it('lets an image column carry real alt text', function (): void {
    $column = ImageColumn::make('photo')->altFrom('title');

    expect($column->resolveAlt(['title' => 'A photo of Ada']))->toBe('A photo of Ada')
        ->and(ImageColumn::make('photo')->resolveAlt(['title' => 'x']))->toBe('')
        ->and($column->getAltFrom())->toBe('title');
});

it('builds initials from a name of any shape', function (mixed $name, string $expected): void {
    expect(AvatarColumn::make('name')->resolveInitials(['name' => $name]))->toBe($expected);
})->with([
    'two words'  => ['Ada Lovelace', 'AL'],
    'one word'   => ['Ada', 'A'],
    'hyphenated' => ['Jean-Luc Picard', 'JP'],
    'three'      => ['Ada B Lovelace', 'AB'],
    'tabbed'     => ["Ada\tLovelace", 'AL'],
    'empty'      => ['', '?'],
    'null'       => [null, '?'],
    'enum'       => [PostStatus::Published, 'P'],
    'unicode'    => ['Ünal Öz', 'ÜÖ'],
]);

it('validates the avatar fallback colours it puts in a style attribute', function (): void {
    expect(AvatarColumn::make('name')->fallbackColor('#ABC')->getFallbackColor())->toBe('abc')
        ->and(AvatarColumn::make('name')->fallbackColor('red;position:fixed;top:0')->getFallbackColor())->toBe('6366f1')
        ->and(AvatarColumn::make('name')->fallbackTextColor('#000000')->getFallbackTextColor())->toBe('000000')
        ->and(AvatarColumn::make('name')->fallbackTextColor('x;y')->getFallbackTextColor())->toBe('ffffff')
        ->and(AvatarColumn::make('name')->size(64)->getFallbackFontSize())->toBe(24);
});

// ── ToggleColumn (A4-29) ─────────────────────────────────────────────────────

it('derives the toggle handler from the last name segment', function (): void {
    expect(ToggleColumn::make('is_active')->getMethod())->toBe('toggleIsActive')
        ->and(ToggleColumn::make('published-at')->getMethod())->toBe('togglePublishedAt')
        ->and(ToggleColumn::make('author.active')->getMethod())->toBe('toggleActive')
        ->and(ToggleColumn::make('x')->method('flip')->getMethod())->toBe('flip');
});

it('refuses a toggle handler that is not a method name', function (): void {
    expect(fn () => ToggleColumn::make('x')->method('a.b'))->toThrow(InvalidArgumentException::class);
    expect(fn () => ToggleColumn::make('x')->method('1); alert(1'))->toThrow(InvalidArgumentException::class);
});

it('can disable a toggle per row', function (): void {
    $column = ToggleColumn::make('is_active')->disabledUsing(fn (mixed $row): bool => (bool) data_get($row, 'locked'));

    expect($column->isDisabled(['locked' => true]))->toBeTrue()
        ->and($column->isDisabled(['locked' => false]))->toBeFalse()
        ->and(ToggleColumn::make('is_active')->isDisabled([]))->toBeFalse();
});

it('gives a toggle input a stable id for a key of any shape', function (): void {
    $column = ToggleColumn::make('author.active');

    expect($column->inputId(1))->toBe($column->inputId(1))
        ->and($column->inputId(1))->not->toBe($column->inputId(2))
        ->and($column->inputId('550e8400-e29b'))->toStartWith('toggle-author__active-')
        ->and($column->inputId('a b'))->not->toContain(' ');
});

// ── ViewColumn (A4-32) ───────────────────────────────────────────────────────

it('refuses a view name that is not a plain view name', function (): void {
    expect(fn () => ViewColumn::make('x')->view('../../../etc/passwd'))->toThrow(InvalidArgumentException::class);
    expect(fn () => ViewColumn::make('x')->view('a b'))->toThrow(InvalidArgumentException::class);
    expect(ViewColumn::make('x')->view('datatable::columns.text')->getCustomView())->toBe('datatable::columns.text');
});

it('reports whether a view column can render at all', function (): void {
    expect(ViewColumn::make('x')->hasCustomView())->toBeFalse()
        ->and(ViewColumn::make('x')->view('datatable::columns.does-not-exist')->hasCustomView())->toBeFalse()
        ->and(ViewColumn::make('x')->view('datatable::columns.text')->hasCustomView())->toBeTrue()
        ->and(ViewColumn::make('x')->getView())->toBe('datatable::columns.view');
});

// ── TextColumn / LinkColumn / BadgeColumn ────────────────────────────────────

it('truncates text on a character boundary, multibyte safe', function (): void {
    expect(TextColumn::make('t')->limit(5)->getFormatted('abcdefgh'))->toBe('abcde…')
        ->and(TextColumn::make('t')->limit(8)->getFormatted('abcdefgh'))->toBe('abcdefgh')
        ->and(TextColumn::make('t')->limit(3)->getFormatted('日本語です'))->toBe('日本語…')
        ->and(TextColumn::make('t')->limit(0)->getFormatted('abcdefgh'))->toBe('abcdefgh')
        ->and(TextColumn::make('t')->limit(-3)->getLimit())->toBe(0);
});

it('speaks one link vocabulary across the text and link columns', function (): void {
    $row = ['website' => 'https://example.test', 'title' => 'Acme'];

    expect(LinkColumn::make('title')->hrefAttribute('website')->resolveHref($row))->toBe('https://example.test')
        ->and(LinkColumn::make('title')->urlAttribute('website')->resolveHref($row))->toBe('https://example.test')
        ->and(LinkColumn::make('title')->href('/a')->resolveHref($row))->toBe('/a')
        ->and(LinkColumn::make('title')->url('/a')->resolveHref($row))->toBe('/a')
        ->and(LinkColumn::make('title')->hrefUsing(fn (): string => '/b')->resolveHref($row))->toBe('/b')
        ->and(LinkColumn::make('title')->newTab()->isNewTab())->toBeTrue()
        ->and(LinkColumn::make('title')->openInNewTab()->opensInNewTab())->toBeTrue()
        ->and(LinkColumn::make('title')->resolveLabel($row))->toBe('Acme')
        ->and(LinkColumn::make('title')->labelUsing(fn (): string => 'L')->resolveLabel($row))->toBe('L')
        ->and(TextColumn::make('title')->url('/a')->resolveUrl($row))->toBe('/a');
});

it('renders a badge for an enum-cast value', function (): void {
    $column = BadgeColumn::make('status')
        ->colors(['draft' => 'secondary', 'published' => 'success'])
        ->labels(['published' => 'Live']);

    expect($column->resolveColor(PostStatus::Published))->toBe('success')
        ->and($column->resolveLabel(PostStatus::Published))->toBe('Live')
        ->and($column->resolveLabel(PostStatus::Draft))->toBe('draft')
        ->and($column->resolveColor(Priority::High))->toBe('secondary')
        ->and($column->resolveLabel(Priority::High))->toBe('High')
        ->and($column->pill()->getPillClass())->toBe('dt-badge--pill');
});

// ── metadata the query layer trusts (A4-33) ──────────────────────────────────

it('does not emit SQL for a virtual column the client asks to sort by', function (): void {
    CastPost::forceCreate(['title' => 'x', 'status' => PostStatus::Draft, 'priority' => 'high']);

    $component = Livewire::test(CastPostsTable::class)
        ->call('sortBy', 'priority_level')
        ->assertOk();

    expect($component->get('sortColumn'))->toBe('');
});

it('does not search a virtual column', function (): void {
    CastPost::forceCreate(['title' => 'Match me', 'status' => PostStatus::Draft, 'priority' => 'high']);

    Livewire::test(CastPostsTable::class)
        ->set('search', 'High')
        ->assertOk()
        ->assertDontSee('Match me');
});

it('eager-loads the relation behind a dotted column name', function (): void {
    $author = Author::create(['name' => 'Ada']);
    Post::forceCreate(['author_id' => $author->getKey(), 'title' => 'a']);

    $query = Post::query();
    TextColumn::make('author.name')->applyToQuery($query);

    expect($query->getEagerLoads())->toHaveKey('author');

    $plain = Post::query();
    TextColumn::make('title')->applyToQuery($plain);

    expect($plain->getEagerLoads())->toBe([]);

    $unknown = Post::query();
    TextColumn::make('nope.name')->applyToQuery($unknown);

    expect($unknown->getEagerLoads())->toBe([]);
});

it('exports the value the table shows', function (): void {
    $row = ['n' => 1234.5, 'd' => '2026-08-20', 't' => 'plain', 's' => PostStatus::Published];

    expect(NumberColumn::make('n')->decimals(2)->getExportValue($row))->toBe('1,234.50')
        ->and(CurrencyColumn::make('n')->getExportValue($row))->toBe('Rs 1,234.50')
        ->and(DateColumn::make('d')->format('Y-m-d')->getExportValue($row))->toBe('2026-08-20')
        ->and(DateColumn::make('missing')->getExportValue($row))->toBe('')
        ->and(TextColumn::make('t')->getExportValue($row))->toBe('plain')
        ->and(TextColumn::make('s')->getExportValue($row))->toBe('published');
});
