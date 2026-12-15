<p align="center">
  <img src="https://raw.githubusercontent.com/anilkumarthakur60/laravel-datatable/main/docs/public/banner.png" alt="DataTable for Laravel" width="100%">
</p>

# DataTable for Laravel

Server-side data tables for Laravel, built on Livewire. Pagination, sorting, filtering,
per-column search, authorized row and bulk actions, inline editing, expandable rows,
aggregates, CSV export and import: defined in PHP, rendered with framework-independent
markup.

<p align="center">
  <img src="https://raw.githubusercontent.com/anilkumarthakur60/laravel-datatable/main/docs/public/screenshot.png" alt="A DataTable for Laravel table with avatars, badges, progress bars, currency, bulk selection, search, filters and row actions" width="100%">
</p>

<p align="center"><sub>Search, sort, filters, column toggle, CSV export, bulk actions and row actions, all from the PHP class below. No build step, no CSS framework.</sub></p>

```php
class UsersTable extends DataTableComponent
{
    public function model(): string
    {
        return User::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('email')->searchable()->copyable(),
            BadgeColumn::make('status')->colors(['active' => 'success', 'banned' => 'danger']),
            DateColumn::make('created_at')->label('Joined')->sortable(),
        ];
    }
}
```

```blade
<livewire:users-table />
```

## Requirements

| | |
|---|---|
| PHP | 8.3+ |
| Laravel | 12.x, 13.x |
| Livewire | 4.x |

## Installation

```bash
composer require anil/datatable
```

That is the whole setup. The component ships its own stylesheet inline, so the table is
styled with no build step. Publish anything you want to customise:

```bash
php artisan vendor:publish --tag=datatable-config    # config/datatable.php
php artisan vendor:publish --tag=datatable-views     # Blade templates
php artisan vendor:publish --tag=datatable-lang      # translations
php artisan vendor:publish --tag=datatable-assets    # the CSS, to bundle yourself
php artisan vendor:publish --tag=datatable-stubs     # the make:datatable stub
```

## Quick start

Generate a table:

```bash
php artisan make:datatable UsersTable --model=User
```

That writes `app/Livewire/DataTables/UsersTable.php`. Two methods are required: the model
and the columns:

```php
<?php

namespace App\Livewire\DataTables;

use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\DateColumn;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UsersTable extends DataTableComponent
{
    public function model(): string
    {
        return User::class;
    }

    /**
     * The base query. This is the authorization boundary: see "Security model".
     */
    public function query(): Builder
    {
        return User::query()
            ->where('team_id', auth()->user()->current_team_id)
            ->with('roles');
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->sortable()->searchable()->editable(),
            TextColumn::make('email')->searchable()->copyable(),
            TextColumn::make('roles.name')->label('Role')->sortable()->columnSearchable(),
            BadgeColumn::make('status')->colors([
                'active' => 'success',
                'banned' => 'danger',
            ]),
            DateColumn::make('created_at')->label('Joined')->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('status')->options([
                'active' => 'Active',
                'banned' => 'Banned',
            ]),
        ];
    }
}
```

Render it anywhere Livewire components work:

```blade
<livewire:data-tables.users-table />
```

## Security model

Read this section before shipping a table. Livewire's request surface belongs to the
client: **every public component property can be written and every public component method
can be called** by anyone who can load the page. The package defends that boundary, and
your table class is part of it.

**`query()` is the authorization boundary.** Put your tenancy and ownership scopes there.
Every row-scoped operation (row actions, bulk actions, inline edits, row expansion)
re-reads its target through `query()`, so an id from the browser can never reach a record
the table would not display.

**Action visibility is not authorization.** `->visible()` decides whether a button renders.
Use `->authorize()` or `->can()` when the answer must also hold at dispatch time:

```php
RowAction::make('force_delete')
    ->action('forceDeleteRow')
    ->can('forceDelete')                          // Gate/policy check, passed the row
    ->authorize(fn ($row) => ! $row->locked)      // or an arbitrary predicate
    ->visible(fn () => auth()->user()->isAdmin()) // rendering only
```

Both are evaluated when the action is rendered *and* when it is dispatched, so hiding a
button is never the only thing standing between a user and the action behind it. A denied
action returns 403 and performs no write.

Two consequences worth knowing:

- An action that fails its check, including one merely `->disabled()`, is not rendered at
  all, rather than rendered greyed out.
- `->can('ability')` passes the row to the gate. Header and bulk actions have no row, so a
  row-scoped ability there fails closed and the action never renders. Use
  `->can('ability', passRow: false)` for those.

**Your handler methods are public component methods, so they are directly callable.**
Authorize inside them too:

```php
public function forceDeleteRow(int $rowId): void
{
    $row = $this->resolveRowInScope($rowId);   // scoped through query()

    if ($row === null) {
        return;
    }

    Gate::authorize('forceDelete', $row);

    $row->forceDelete();
}
```

**Only the columns you declare can be sorted, searched or edited.** Sort columns,
per-column search keys and filter keys arriving from the URL are validated against the
declared column set and its capability flags (`sortable()`, `columnSearchable()`,
`editable()`), so an undeclared column cannot be used as a sorting or `LIKE` oracle against
your table. Mark a column `editable()` only if writing it from the browser is genuinely
acceptable, and keep your model's `$fillable`/`$guarded` as a second layer.

**Inline edits** authorize through an overridable hook:

```php
protected function authorizeInlineEdit(Model $row, string $column): void
{
    Gate::authorize('update', $row);
}
```

**Query caching stores rows in your cache.** The cache key includes the authenticated user
and the SQL plus bindings of `query()`, so a tenancy scope is part of the key, but review
it against your own model before enabling it.

## Columns

Every column starts with `make('attribute')`. Dot notation reaches relations
(`author.name`, `author.company.name`).

| Column | Renders |
|---|---|
| `TextColumn` | plain text, with optional truncation and copy-to-clipboard |
| `BadgeColumn` | a coloured pill, mapped from the value |
| `BooleanColumn` | a yes/no indicator |
| `ToggleColumn` | a switch that calls a component method |
| `DateColumn` | a formatted date, or a relative "3 days ago" |
| `NumberColumn` | a formatted number with prefix/suffix |
| `CurrencyColumn` | money, with symbol placement and minor-unit scaling |
| `ProgressColumn` | a progress bar |
| `RatingColumn` | stars |
| `ColorColumn` | a colour swatch |
| `IconColumn` | an icon, mapped from the value |
| `ImageColumn` | an image from a URL or a disk |
| `AvatarColumn` | a rounded avatar with an initials fallback |
| `LinkColumn` | an anchor |
| `TagsColumn` | a list of pills from an array, JSON or a relation |
| `CountColumn` | a relation count, with threshold colouring |
| `ViewColumn` | your own Blade view |

Common API:

```php
TextColumn::make('title')
    ->label('Post title')          // header text
    ->sortable()                   // ORDER BY this column
    ->sortable('published_at')     // ...or sort by a different column
    ->searchable()                 // include in the global search
    ->columnSearchable()           // add a per-column search input
    ->editable()                   // click-to-edit in place
    ->copyable()                   // copy-to-clipboard button
    ->exportable(false)            // exclude from CSV export
    ->toggleable()                 // let users hide it
    ->hidden()                     // removed from the table and the toggle menu
    ->virtual()                    // accessor with no DB column: never sorted/searched
    ->alignRight()
    ->sticky()
    ->tooltip('Shown on hover')
    ->emptyValue('-')
    ->formatUsing(fn ($value, $row) => Str::headline($value))
    ->cellClass(fn ($row) => $row->is_urgent ? 'text-danger' : '')
    ->rowClass(fn ($row) => $row->trashed() ? 'dt-row--muted' : '')
```

Enums, `Arrayable` values, Collections, `DateTimeInterface` and `null` are all rendered
safely: no cell can be a `could not be converted to string` error.

### Aggregates

A column can summarise its own values in a footer row:

```php
NumberColumn::make('views')->sortable()->summarizeSum(),
CurrencyColumn::make('total')->summarizeAvg(),
CountColumn::make('comments')->summarizeMax(),
```

Aggregates are computed over the *filtered* query, in a single extra query for all columns.

### Per-column inline filters

A column can carry its own filter control in the header:

```php
TextColumn::make('status')->inlineSelectFilter([
    'draft'     => 'Draft',
    'published' => 'Published',
]),
TextColumn::make('author.name')->inlineSelectFilter(
    fn () => Author::orderBy('name')->pluck('name', 'id')->all(),
    'author_id',                       // filter the FK, display the name
),
TextColumn::make('title')->inlineTextFilter(),
TextColumn::make('views')->inlineNumberFilter(),
TextColumn::make('is_published')->inlineCheckboxFilter(),
```

## Filters

Filters render in a collapsible panel above the table.

| Filter | Purpose |
|---|---|
| `TextFilter` | `LIKE` match, optionally case-insensitive |
| `SelectFilter` | one value from a fixed set |
| `MultiSelectFilter` | several values (`WHERE IN`) |
| `BooleanFilter` | true / false / any |
| `NullFilter` | is empty / has value |
| `NumberRangeFilter` | min and max |
| `DateRangeFilter` | from and to, end-date inclusive, timezone aware |
| `RelationshipFilter` | one related record |
| `RelationshipMultiFilter` | several related records |
| `ScopeFilter` | one of your model's query scopes |
| `TrashedFilter` | with / only / without soft-deleted rows |

```php
public function filters(): array
{
    return [
        TextFilter::make('title')->placeholder('Search titles'),

        SelectFilter::make('status')
            ->options(['draft' => 'Draft', 'published' => 'Published'])
            ->default('published'),

        DateRangeFilter::make('created_at')->label('Created'),

        RelationshipFilter::make('author')
            ->relationship('author')
            ->modelClass(Author::class)
            ->labelColumn('name')
            // The option list doubles as the allow-list, so scoping it here
            // also stops another team's id being filtered on.
            ->optionsQueryUsing(fn ($q) => $q->where('team_id', auth()->user()->team_id)),

        ScopeFilter::make('published')->options(['1' => 'Published only']),

        TrashedFilter::make('trashed'),

        // Anything the built-ins don't cover:
        TextFilter::make('anything')->queryUsing(
            fn (Builder $query, mixed $value) => $query->whereFullText('body', $value),
        ),
    ];
}
```

A value outside an option-bearing filter's `options()` matches nothing rather than being
queried. Call `->allowArbitraryValues()` if a filter genuinely accepts free input.

## Actions

```php
public function actions(): array          // per row
{
    return [
        RowAction::make('show')->icon('eye')->route('users.show', 'user'),

        RowAction::make('edit')->icon('pencil')->action('editRow'),

        RowAction::make('delete')
            ->icon('trash')
            ->class('dt-btn dt-btn--sm dt-btn--danger')
            ->can('delete')
            ->confirm('Delete this user? This cannot be undone.')
            ->action('deleteRow'),

        ActionGroup::make('more')->actions([
            RowAction::make('impersonate')->action('impersonate')->can('impersonate'),
            RowAction::make('archive')->action('archive'),
        ]),
    ];
}

public function headerActions(): array    // toolbar
{
    return [
        HeaderAction::make('create')->icon('plus')->url(route('users.create')),
        HeaderAction::make('sync')->action('syncUsers')->confirm('Re-sync all users?'),
    ];
}

public function bulkActions(): array      // for the selected rows
{
    return [
        BulkAction::make('bulk_delete')
            ->label('Delete selected')
            ->can('deleteAny', passRow: false)
            ->confirm('Delete all selected users?')
            ->action('bulkDelete'),
    ];
}
```

Handlers receive the primary key, or the resolved model if you type-hint one:

```php
public function deleteRow(int $rowId): void { /* … */ }
public function editRow(User $row): void    { /* … */ }   // already scoped
public function bulkDelete(array $ids): void { /* … */ }  // only in-scope ids
```

Action URLs are scheme-checked, so a `javascript:` value from your database never reaches
an `href`. Bulk selections are re-resolved through `query()` and capped
(`datatable.max_bulk_rows`).

## Search, sorting and pagination

Global search covers every `searchable()` column, including relation columns.
`columnSearchable()` adds a per-column input. Clicking a `sortable()` header toggles the
direction; shift-clicking stacks up to `datatable.max_sort_columns` columns.

State is persisted in the query string (`?q=`, `?sort=`, `?dir=`, `?per_page=`,
`?filters[…]`), so a filtered table is a shareable URL. Hostile values are dropped rather
than trusted: `?per_page=-1` cannot remove the SQL `LIMIT`, and `?sort=` cannot name an
undeclared column.

## Inline editing

Mark a column `editable()`, click the cell, edit, press Enter. The save path re-checks that
the column is still a declared editable column, re-reads the row through `query()`, calls
`authorizeInlineEdit()`, respects `$fillable`, casts empty input to `null` for numeric and
date columns, and invalidates any cached page.

## Expandable rows

```php
public function getExpandedContent(Model $row): string
{
    return view('users.table-detail', ['row' => $row])->render();
}

/** Relations the panel reads, loaded once for all expanded rows. */
public function expandedRowRelations(): array
{
    return ['orders'];
}
```

Returning an empty string (the default) hides the expand control entirely. Declaring
`expandedRowRelations()` is what keeps an expanded detail view from being an N+1: without
it, `$row->customer->name` in the panel costs one query per expanded row.

## Column visibility

Columns marked `toggleable()` appear in the "Columns" dropdown. The choice is remembered
per user and per table class when `datatable.persist_column_visibility` is on. The last
visible column cannot be hidden, and hiding a column never changes which rows match.

## Export

```php
HeaderAction::make('export')->action('exportCsv'),
```

Exports respect the current search, filters, sort order and column visibility. Cells whose
value begins with `=`, `+`, `-`, `@`, tab or carriage return are neutralised, so a value
stored by one user cannot execute as a formula in the spreadsheet another user opens.

**Know the ceiling.** Livewire cannot stream a download: it buffers the response body and
base64-encodes it into JSON, so peak memory is roughly three times the file size no matter
how the rows are read. `datatable.max_export_rows` defaults to 5000 for that reason. For
larger exports, write the file on a queue: `CsvExporter::writeTo()` is public for exactly
that, and hand the user a link.

Register a different writer to change the format:

```php
$this->app->bind(\Anil\DataTable\Contracts\Exporter::class, MyXlsxExporter::class);
```

## Import

Import is **off by default**. Enable it, then opt each table in:

```php
// config/datatable.php
'import_enabled' => true,
```

```php
use Anil\DataTable\Concerns\HasImporting;

class UsersTable extends DataTableComponent
{
    use HasImporting;

    public function canImport(): bool
    {
        return auth()->user()->can('import', User::class);
    }

    /** Return null to skip a row; the line number is there for error reporting. */
    protected function mapImportRow(array $row, int $lineNumber): ?array
    {
        if (($row['email'] ?? '') === '') {
            return null;
        }

        return ['name' => $row['name'], 'email' => $row['email']];
    }
}
```

Rows are validated and inserted one transaction at a time, so a single bad row is reported
instead of discarding the whole file. Blank lines, BOM-prefixed headers and duplicate or
missing headers are handled. Attribute writes go through an allow-list, and the primary key
is never writable.

## Caching

```php
'cache_enabled' => true,
'cache_ttl'     => 60,
```

The cache key covers the component class, page, page size, sort, search, filters, per-column
search, hidden columns, the authenticated user, and the SQL plus bindings of `query()`,
which is what makes a host tenancy scope part of the key. Writes through the package
(inline edits, bulk actions) invalidate it. Add your own key material if your rows depend on
something the state cannot see:

```php
protected function cacheKeySuffix(): string
{
    return (string) session('active_branch_id');
}
```

## Styling

The markup uses namespaced `dt-*` class names and no utility framework, so it inherits your
application's fonts and colours and works with Tailwind, Bootstrap or hand-written CSS. All
colours and spacing are CSS custom properties on a single scope, so you can retheme without
forking a template.

### Dark mode

The table is light by default and **follows your host page**, with no configuration:
the stylesheet already reacts to whichever signal your framework sets:

| Signal | |
|---|---|
| `<html class="dark">` | Tailwind |
| `<html data-bs-theme="dark">` | Bootstrap 5.3 |
| `<html data-theme="dark">` | generic |

Set `theme` to change that:

| `theme` | |
|---|---|
| `'host'` *(default)* | inherit the page; light if it says nothing |
| `'auto'` | follow the operating system (`prefers-color-scheme`) |
| `'dark'` / `'light'` | force one, whatever the page and OS say |

`'auto'` is deliberately not the default: if your layout is light-only, a visitor whose OS
is in dark mode would get a dark table inside a light page. Only choose it when the
surrounding page follows the OS too.

### Changing the theme at run time

If your application already has a dark-mode switch, **do nothing**: keep `theme` on
`'host'` and toggle the signal you already use. The table re-themes instantly, with no
Livewire round-trip, because the dark rules are ancestor selectors that only reassign CSS
custom properties:

```js
document.documentElement.classList.toggle('dark');           // Tailwind
document.documentElement.dataset.bsTheme = 'dark';           // Bootstrap 5.3
document.documentElement.dataset.theme = 'dark';             // generic
```

Note that `'dark'` and `'light'` put the class on the table's own wrapper, which wins over
the page signal: a forced theme opts the table out of your toggle. Leave it on `'host'` if
you want it to follow.

For a table that owns its own theme, override `theme()`. It is read on every render, so
returning a stored preference or a public property is all a per-user or run-time theme
needs:

```php
public string $mode = 'host';

public function theme(): string
{
    return $this->mode;              // or auth()->user()->table_theme
}

public function toggleTheme(): void
{
    $this->mode = $this->mode === 'dark' ? 'light' : 'dark';
}
```

```blade
<button wire:click="toggleTheme">Toggle theme</button>
```

The stylesheet is injected once per page by the component. To bundle it yourself instead,
publish it with `--tag=datatable-assets` and drop the directive.

Icons are bundled inline SVG by default, so a fresh install makes **no third-party
request**: nothing to allow in a CSP, nothing to break on an air-gapped deployment.
`icon_set` selects the alternatives:

| `icon_set` | |
|---|---|
| `'none'` *(default)* | bundled inline SVG |
| `'material'` | Material Symbols from a woff2 you host at `public/vendor/datatable/fonts/` |
| `'material-cdn'` | Material Symbols from Google Fonts: needs `fonts.googleapis.com` and `fonts.gstatic.com` in your CSP, and has been held to breach the GDPR in the EU |

Under a nonce-based CSP, give the inline `<style>` a nonce:

```php
'style_nonce' => fn () => app('csp-nonce'),
```

## Configuration

`config/datatable.php` is documented inline. The keys most worth knowing:

| Key | Default | |
|---|---|---|
| `per_page_options` | `[10, 25, 50, 100]` | page sizes offered; a URL value outside this set is rejected |
| `default_per_page` | `10` | |
| `max_search_length` | `200` | longer search terms are truncated |
| `max_sort_columns` | `3` | multi-sort depth |
| `max_bulk_rows` | `1000` | ceiling on one bulk action |
| `max_export_rows` | `5000` | see "Export" |
| `max_import_rows` | `5000` | |
| `import_enabled` | `false` | |
| `export_enabled` | `true` | |
| `csv_escape_formulas` | `true` | leave this on |
| `cache_enabled` | `false` | |
| `icon_set` | `'none'` | bundled SVG; see "Styling" for the font options |
| `theme` | `'host'` | inherit the page; see "Dark mode" |
| `persist_column_visibility` | `true` | |

## Translations

Every string is translatable. Publish with `--tag=datatable-lang`, or add your own
`lang/vendor/datatable/{locale}/datatable.php`. Action labels resolve
`datatable::datatable.actions.<action name>` when present, so labels can be translated
without touching each `->label()` call.

## AI assistants (skill, agent, MCP)

Let Claude Code, Cursor, GitHub Copilot, Codex and other agents build tables that follow the
security model instead of guessing at it. One command installs a **skill** (every column, filter,
action, hook and config key, plus the threat model), a **subagent**, an instructions block for
`CLAUDE.md` / `AGENTS.md`, and registers the **MCP server**:

```bash
php artisan datatable:install-ai                 # Claude Code + AGENTS.md (default)
php artisan datatable:install-ai --target=all    # + Cursor + GitHub Copilot
```

The MCP server (`php artisan datatable:mcp`) inspects the tables in *your* application, in a
fresh process per call so it always sees the class on disk:

| Tool | Purpose |
|---|---|
| `list_tables` / `describe_table` | every `DataTableComponent`; columns with capability flags, filters, actions with handler status and authorization predicates, base-query SQL, overridden hooks |
| `audit_table` | security review: unscoped `query()`, editable columns without `authorizeInlineEdit()`, actions dispatchable without `can()`/`authorize()`, missing or non-public handlers, ungated export/import, and more: each with a fix |
| `api_reference` | live reflection of every fluent method with its exact signature |
| `get_config` / `scaffold` | effective config; `make:datatable` |
| `read_reference` / `search_reference` | the bundled reference set |

## Testing

The package is covered by its own suite; to test your tables, use Livewire's test helpers:

```php
Livewire::test(UsersTable::class)
    ->set('search', 'ada')
    ->assertSee('Ada Lovelace')
    ->call('sortBy', 'name')
    ->assertSet('sortDirection', 'asc');
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Please report security issues privately, as
described in [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
