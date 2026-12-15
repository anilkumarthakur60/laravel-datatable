# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html) from 1.0.0 onward.

## [Unreleased]

## [1.0.0] - 2026-12-15

First stable release. It closes several vulnerabilities,
fixes two column types that could not be loaded at all, and adds the documentation and test
coverage the package was missing.

### Security

- **Arbitrary model methods could be invoked from the URL.** A dotted identifier in
  `?sort=` or in a per-column search key was resolved with `method_exists()` and then
  called, so `?sort=save.x` ran `Model::save()` from a plain GET and a `columnSearch` key of
  `truncate.x` emptied the table. Relations are now resolved only through real `Relation`
  instances, and client identifiers are validated against the declared column set first.
- **Any database column could be read one `LIKE` at a time.** Per-column search iterated
  client-supplied array keys with no allow-list, making every column: password hashes, API
  tokens: a boolean oracle. Keys are now checked against columns declared
  `columnSearchable()`. Sorting is likewise restricted to columns declared `sortable()`,
  which also removes the ordering oracle.
- **Actions were authorized only while rendering.** `handleRowAction`, `handleHeaderAction`
  and `executeBulkAction` resolved an action by name and dispatched it, so an action hidden
  from a user was still callable by that user. Every dispatch path now evaluates the same
  predicate the template does, and a denied action returns 403 without writing.
- **Actions could reach rows outside the table.** A client-supplied id went straight to the
  consumer's handler, which typically loaded it with `Model::findOrFail()`: ignoring the
  tenancy scope in `query()`. Rows are now re-read through `query()` before dispatch, so an
  action cannot touch a record the table would not display.
- **Bulk actions trusted the selection.** `selectedRows` is `wire:model`-bound, so a single
  `$wire.$set` of a hundred thousand ids turned "delete selected" into a whole-table delete
  across every tenant. The selection is re-resolved through `query()` and capped by
  `datatable.max_bulk_rows`.
- **Inline editing could write any attribute of any row.** The editable-column check was
  bypassable through unlocked state, and the row was loaded outside `query()`. The column is
  re-checked against the declared editable set on save, the row is re-read in scope, and an
  `authorizeInlineEdit()` hook was added.
- **Cached rows leaked between users.** The query cache key omitted the actor and the
  scoping applied inside `query()`, so two tenants produced identical keys. The key now
  covers the authenticated user and the base query's SQL and bindings, and it is hashed
  rather than concatenated (the old key had provable collisions).
- **CSV exports were a formula-injection vector.** Cell values beginning with `=`, `+`, `-`,
  `@`, tab or carriage return are now neutralised, so a value stored by a low-privilege user
  cannot execute in the spreadsheet an administrator opens.
- **Imports had no authorization at all**, and `datatable.import_enabled` was never read.
  Import is now gated on the config key and an overridable `canImport()`.
- **Client-writable state is locked.** Thirty-two public properties were writable from the
  browser; those that are not user input (the pending-action slot, confirm-dialog copy,
  cache flags, editing identifiers, hidden columns) now carry `#[Locked]`.
- **Stored `javascript:` URLs reached `href`.** Action and column URLs are scheme-checked.
- **Hostile URL state no longer degrades into a 500 or an unbounded query.**
  `?per_page=-1` removed the SQL `LIMIT` entirely and `?per_page=0` divided by zero; page
  sizes are now clamped to the offered set. `?dir=bogus` threw; directions are normalised.

### Fixed

- `ProgressColumn` could not be loaded: its `max()` clashed with `Column::max()` (the SQL
  aggregate), so `ProgressColumn::make()` was a fatal error and the type was unusable. The
  progress denominator is now `maxValue()`.
- `RatingColumn` did not exist, though its Blade view shipped and was published to users.
- `HeaderAction` could not be loaded after an internal refactor (a redeclared property
  type), and `RowAction::resolveUrl()` had an incompatible signature.
- Enums, array casts and Collections raised "could not be converted to string" when
  rendered, edited inline, or copied. All value shapes now render through one helper.
- A confirmable bulk action could never execute, and a dismissed row-action dialog left its
  target armed, so the next "Yes, proceed" could apply a destructive action to the wrong
  record.
- `visible()`, `disabled()` and `confirm()` were silently ignored on several action types.
- An ungrouped `orWhere()` in `query()` let rows escape every filter, because AND binds
  tighter; the base query's constraints are now grouped before any are appended.
- Aggregates raised a 500 for relation columns, returned only the first group under
  `groupBy`, and cost one query per column instead of one in total.
- Hiding a column silently dropped its filter, changing which rows matched.
- A chosen page size reverted to the configured default on the next interaction, because
  Livewire runs `initialize*` hooks on hydration as well as on mount.
- `CountColumn` thresholds were sorted by colour name, so a count of 10 could pick the
  threshold for 5. `DateColumn` rendered *today* for an empty value and threw for an
  unparseable one. `TagsColumn` mishandled Collections and split JSON strings.
- `invalidateCache()` did nothing, so an inline edit stayed invisible for the whole TTL.
- The `make:datatable` generator emitted syntactically invalid PHP for namespaced and
  malformed names while reporting success and exiting 0, and guessed the model from the raw
  argument. Its scaffold also demonstrated an unauthorized, unscoped delete.
- A blank line anywhere in a CSV aborted and rolled back the entire import.
- `fgetcsv`/`fputcsv` relied on the implicit `$escape` argument, deprecated in PHP 8.4,
  and the deprecation notice was written into the exported file.
- `mapImportRow()` was public, and therefore remotely callable with no file and no
  validation.
- Row keys were interpolated unquoted into JavaScript, so every action, toggle and row
  expansion was inert for models with UUID or ULID keys.
- Four documented date and locale config keys had no effect.

### Added

- **AI assistant integration.** `php artisan datatable:install-ai` installs a `datatable` skill
  (overview plus source-derived references for the component, every column, filter and action
  method, the security model, all features, every config key, commands/styling, and testing), a
  Claude Code subagent, a managed instructions block (`CLAUDE.md`, `AGENTS.md`, `.cursor/rules`,
  `.github/copilot-instructions.md`) and MCP registration (`.mcp.json`, `.cursor/mcp.json`,
  `.vscode/mcp.json`). Targets `claude`, `agents` (default both), `cursor`, `copilot`, `all`;
  idempotent. Also `vendor:publish --tag=datatable-ai`.
- **MCP server.** `php artisan datatable:mcp` serves a Model Context Protocol server over stdio;
  each inspection runs `datatable:inspect` (hidden) in a fresh process so edited tables are seen
  immediately (`--in-process` to opt out). Tools: `list_tables`, `describe_table`, `audit_table`
  (a security review against the threat model, with a fix per finding), `api_reference` (live
  reflection of the fluent API), `get_config`, `scaffold`, `read_reference`, `search_reference`;
  resources for every reference topic, the config and the table list; prompts `build-table`,
  `harden-table`, `debug-table`.
- `Anil\DataTable\Mcp\Inspector`: reusable, read-only introspection of tables.
- `->authorize(Closure)` and `->can(string $ability, bool $passRow = true)` on actions,
  enforced at render *and* dispatch.
- `resolveRowInScope()`, `resolveSelectedIdsInScope()` and `authorizeInlineEdit()` for
  scoping and authorizing anything that writes.
- `Exporter` and `Importer` contracts, container-bound to CSV implementations, so another
  format can be registered without touching the component.
- `Column::toDisplayString()` / `toValueString()`, `virtual()`, `sortable('other_column')`
  and `sortable(Closure)`.
- Accessibility: `aria-sort` on sortable headers, a real dialog for confirmations, live
  regions for loading and result counts, accessible names for icon-only controls, and a
  palette that meets 4.5:1 contrast in both light and dark themes.
- README, `CONTRIBUTING.md`, `SECURITY.md`, `LICENSE`, a package CI workflow, a PHPStan
  configuration, and `.editorconfig`.
- Config: `export_enabled`, `csv_escape_formulas`, `csv_date_format`, `max_import_rows`,
  `max_import_errors`, `max_bulk_rows`, `max_search_length`, `max_sort_columns`,
  `max_expanded_rows`, `persist_column_visibility`, `filter_max_values`,
  `filter_options_limit`, `currency_symbol`, `boolean_true_label`, `boolean_false_label`.
- Test suite grown from 46 tests to over 1,000, including attack-shaped regression tests
  for each vulnerability above and a load check that no shipped class can fatal again.

### Changed

- Laravel 12 is now supported alongside Laravel 13.
- **`max_export_rows` now defaults to 5000, down from 100000.** Livewire buffers a download
  and base64-encodes it into its JSON response, so peak memory is roughly three times the
  file size regardless of how rows are read; 100000 rows was not a survivable default. Use a
  queued export for more.
- **A filter value outside its `options()` now matches nothing** instead of being queried.
  Dropping the clause would *widen* the result set, which is the wrong direction when the
  option list encodes visibility. `->allowArbitraryValues()` restores the old behaviour.
- Duplicate action names now raise an exception instead of one action silently shadowing
  another, since the name is all the dispatcher has to go on.
- Nesting an `ActionGroup` inside an `ActionGroup` is rejected at definition time; it
  previously produced two fatal errors at render.
- `resetPage()` is no longer overridden as `protected`, which had made
  `wire:click="resetPage"` throw.
- The stylesheet is emitted with Livewire's `@assets` instead of `@once`, which had shipped
  ~39 KB of CSS in every AJAX response.
- Icons default to bundled inline SVG (`icon_set` = `'none'`); `'material'` (self-hosted font) and
  `'material-cdn'` are opt-in, so a fresh install makes no third-party request.
- The `export_excel` and `export_pdf` translation keys were removed; they promised features
  that did not exist. Register a custom `Exporter` instead.
- `ProgressColumn::getMax()` became `getMaxValue()`. The class could never be instantiated
  before this release, so no working code can depend on the old name.

[1.0.0]: https://github.com/anilkumarthakur60/datatable/releases/tag/v1.0.0
[Unreleased]: https://github.com/anilkumarthakur60/datatable/compare/v1.0.0...HEAD
