# Commands, publishing, styling

## `make:datatable`
```
php artisan make:datatable {name} [--model=|-m] [--force|-f]
```
`GeneratorCommand`: `Users` → `App\Livewire\DataTables\UsersDataTable` (suffix appended unless
present; `UsersTable` kept as is), `Admin/Orders` → `Admin\OrdersDataTable`, segments studly-cased;
model guessed from the name (`UsersTable` → `User`) or `--model=User|App\Models\User`. Fails
non-zero on invalid/reserved names, existing file (without `--force`), unwritable directory.
Output: file, model, and the tag `<livewire:data-tables.users-data-table />`. Stub publishable
(`--tag=datatable-stubs` → `stubs/datatable.stub`) and preferred when present. The generated class
demonstrates authorized, scoped handlers (`resolveRowInScope` + `Gate::authorize`).

## `datatable:mcp`
`php artisan datatable:mcp [--in-process] [--timeout=60]`: MCP server over stdio. Each inspection
runs `datatable:inspect` (hidden) in a fresh process so edited table classes are seen immediately;
`--in-process` is faster but stale after edits. Tools: `list_tables`, `describe_table`,
`audit_table`, `api_reference`, `get_config`, `scaffold`, `read_reference`, `search_reference`.

## `datatable:install-ai`
`--target=claude,agents|cursor|copilot|all`, `--force`. Installs skill/agent/instructions block/MCP
config idempotently (marker blocks, merged JSON).

## Publish tags
`datatable-config`, `datatable-views` (→ `resources/views/vendor/datatable`), `datatable-lang`
(→ `lang/vendor/datatable`), `datatable-assets` (CSS → `public/vendor/datatable/datatable.css`),
`datatable-stubs`, `datatable-ai` (skill + agent → `.claude/`), `datatable` (config+views+lang+css).

## Styling & theme
Markup uses `dt-*` classes and CSS custom properties on one scope: no utility framework needed.
Buttons: `dt-btn dt-btn--sm dt-btn--primary|--secondary|--outline|--danger`. Row class hook:
`Column::rowClass()`; muted rows `dt-row--muted`; expanded row `dt-expanded-row`.

Theme (`theme` config or `theme()`): `host` (default) follows `<html class="dark">`,
`data-bs-theme="dark"`, `data-theme="dark"` instantly (CSS only); `auto` follows
`prefers-color-scheme`; `dark`/`light` force (class on the table wrapper wins over the page).
Run-time toggle: keep `host` and flip the page signal, or override `theme()` backed by a public property.

Stylesheet: `styles = inline` emits `<style id="dt-styles">` once per page via `@dataTableStyles`
(directive registered by the provider); `published` = you link the published CSS; `none`.
CSP: `style_nonce` (string or callable). Icons: bundled inline SVG by default (zero requests);
`material` / `material-cdn` switch to Material Symbols (`MaterialIcons::MAP` maps Bootstrap-icon names).

## Translations
`lang/vendor/datatable/{locale}/datatable.php`; every UI string, ARIA labels included. Action labels
resolve `datatable::datatable.actions.{name}` automatically.

## Exceptions
`DataTableException::invalidModel`, `columnNotFillable`, `importMapNotImplemented`,
`filterModelClassMissing`, `exportStreamUnavailable`, `importFileUnreadable`,
`importAttributesNotAllowlisted`.
