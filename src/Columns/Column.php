<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * Base class for every column type.
 *
 * What is left here is what a column *is*: its identity, the factory, the safe
 * primitives every type needs (URL scheme check, colour-token allow-list, row
 * key) and the two extension points. The ten other things a column used to do
 * are concerns under {@see Concerns}: most of them were not "a column" at all:
 * {@see Concerns\HasAggregate} configures a *footer* cell,
 * {@see Concerns\HasInlineFilter} configures a *filter* (140 lines of it), and
 * {@see Concerns\HasRowClass} styles the *row*. Every member they hold is still
 * a public method on every column, so the split is invisible to callers.
 *
 * Extension points for a custom column type: implement {@see self::getView()},
 * optionally override {@see self::setUp()} to seed defaults from config, and
 * optionally override {@see self::applyToQuery()} to contribute to the query.
 */
abstract class Column
{
    use Concerns\HasAggregate;
    use Concerns\HasCellStyling;
    use Concerns\HasInlineEditConfig;
    use Concerns\HasInlineFilter;
    use Concerns\HasLabel;
    use Concerns\HasRowClass;
    use Concerns\HasSearchMetadata;
    use Concerns\HasSortMetadata;
    use Concerns\HasVisibility;
    use Concerns\ResolvesValue;

    /**
     * The colour tokens the bundled stylesheet defines.
     *
     * Any token outside this set is replaced by the column's default: a colour
     * closure is frequently fed straight from row data, and whitespace is not
     * escaped inside an attribute, so `'secondary dt-hidden'` would otherwise
     * inject a real class and let stored data restyle or hide cells.
     *
     * @var list<string>
     */
    public const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];

    /** URL schemes that may appear in a rendered href. */
    private const SAFE_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    protected string $name;

    /**
     * The constructor is final so `make()` is always a reliable factory.
     * Subclasses seed their own defaults in {@see self::setUp()} instead.
     */
    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = Str::of($name)->afterLast('.')->replace('_', ' ')->title()->toString();

        $this->setUp();
    }

    /**
     * Hook for subclasses to seed type-specific defaults (e.g. from config).
     *
     * Called at the end of the final constructor, so `config()` is available and
     * every property already holds its declared default.
     */
    protected function setUp(): void {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Stable, dot-free key for `wire:model` paths and DOM ids.
     *
     * Livewire resolves a dotted `wire:model` path with `data_set` semantics, so
     * binding `columnSearch.author.name` writes a nested array instead of the
     * flat key the query layer reads.
     */
    public function getKey(): string
    {
        return str_replace('.', '__', $this->name);
    }

    /**
     * Return the URL only when it uses a navigational scheme; otherwise null.
     *
     * Blade escapes an href's *characters* but not its *scheme*, so a stored
     * `javascript:` (or `data:`) URL rendered into `href` is live stored XSS:
     * `e()` turns `'` into `&#039;`, which the browser decodes back to `'`
     * inside the attribute value. Control characters are stripped before the
     * scheme is read because browsers strip them too, which makes
     * "java\tscript:" a working `javascript:` URI.
     */
    public function safeUrl(mixed $url): ?string
    {
        $clean = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $this->toValueString($url)));

        if ($clean === '') {
            return null;
        }

        $probe = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $clean);
        $scheme = parse_url($probe, PHP_URL_SCHEME);

        if ($scheme === false) {
            return null;
        }

        if ($scheme === null) {
            // Relative, root-relative, protocol-relative, fragment or query.
            return $clean;
        }

        return in_array(strtolower($scheme), self::SAFE_URL_SCHEMES, true) ? $clean : null;
    }

    /**
     * The row's primary key, for use in a `wire:` expression.
     *
     * Falls back to an `id` attribute so a `stdClass` row from a query-builder
     * result does not raise "call to undefined method getKey()".
     */
    public function resolveRowKey(mixed $row): mixed
    {
        return $row instanceof Model ? $row->getKey() : data_get($row, 'id');
    }

    /**
     * A row key as a quoted JS literal, safe inside a `wire:`/`x-on:` attribute.
     *
     * `wire:click="toggle({{ $key }})"` interpolates the key as a bare JS
     * literal: a UUID/ULID key becomes arithmetic over undefined identifiers
     * (every toggle in the table dies with a ReferenceError), and a
     * user-controlled string key is a breakout.
     */
    public static function jsKey(mixed $key): string
    {
        return Js::from($key)->toHtml();
    }

    /**
     * Contribute to the table's query (eager loads, aggregates, selects).
     *
     * Called once per visible column while the query is built, so a column type
     * can be self-sufficient instead of relying on the developer to remember a
     * matching `with()` or `withCount()` in `query()`.
     *
     * The base implementation eager-loads the relation behind a dotted column
     * name: `data_get($row, 'author.name')` resolves through the model's `__get`,
     * which lazy-loads once per row, so one relation column over 100 rows was
     * 101 queries per render, and per keystroke of the live search.
     *
     * @param Builder<Model> $query
     */
    public function applyToQuery(Builder $query): void
    {
        if (! str_contains($this->name, '.')) {
            return;
        }

        $path = substr($this->name, 0, (int) strrpos($this->name, '.'));

        // Only a single-level path is eager-loaded here: verifying a deeper one
        // would mean invoking each intermediate relation, and an unverified name
        // handed to with() is a runtime error rather than a skipped clause.
        if ($path === '' || str_contains($path, '.') || ! $query->getModel()->isRelation($path)) {
            return;
        }

        $query->with($path);
    }

    /** The datatable::columns.{type} view this column renders with. */
    abstract public function getView(): string;

    /**
     * Constrain a colour token to the bundled palette.
     *
     * @param string|null $fallback defaults to 'secondary'
     */
    protected function normalizeColorToken(mixed $color, ?string $fallback = null): string
    {
        $fallback = $fallback !== null && in_array($fallback, static::COLORS, true) ? $fallback : 'secondary';
        $token = strtolower(trim($this->toValueString($color)));

        return in_array($token, static::COLORS, true) ? $token : $fallback;
    }
}
