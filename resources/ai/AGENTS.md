## Livewire tables: anil/datatable

Data tables in this project are Livewire components extending
`Anil\DataTable\Livewire\DataTableComponent` (usually `app/Livewire/DataTables/*`), rendered as
`<livewire:data-tables.users-table />`. Generate one with `php artisan make:datatable UsersTable --model=User`.

- Declare, don't render: `model()`, `columns()` (`TextColumn::make('name')->sortable()->searchable()`…),
  `filters()`, `actions()` / `headerActions()` / `bulkActions()`. Column types: Text, Badge, Boolean,
  Toggle, Date, Number, Currency, Progress, Rating, Color, Icon, Image, Avatar, Link, Tags, Count, View.
  Filters: Text, Select, MultiSelect, Boolean, Null, NumberRange, DateRange, Relationship,
  RelationshipMulti, Scope, Trashed. Dot notation (`author.name`) reaches relations.
- **Security model** (Livewire exposes every public property/method to the browser):
  `query()` is the authorization boundary: put tenancy/ownership scopes there; every row action,
  bulk action, inline edit and expansion re-reads its target through it. `->visible()` is rendering
  only: use `->can('ability')` (add `passRow: false` on header/bulk actions) or `->authorize(fn)`;
  both are enforced at render **and** dispatch (403). Handlers are public methods: authorize inside
  them too (`resolveRowInScope($id)` + `Gate::authorize`, or type-hint the Model to receive the
  scoped row). Only declared `sortable()`/`columnSearchable()`/`editable()` columns can be sorted/
  searched/edited; implement `authorizeInlineEdit()` when any column is `editable()`. Import is off
  by default and needs `canImport()`; a filter value outside `options()` matches nothing.
- After any write in a handler call `$this->invalidateCache()` (no-op when caching is off).
- Full guidance: the `datatable` skill (`.claude/skills/datatable/SKILL.md` or
  `.agents/skills/datatable/SKILL.md`). Live inspection: the `datatable` MCP server
  (`php artisan datatable:mcp`): tools `list_tables`, `describe_table`, `audit_table` (security
  review), `api_reference` (exact signatures), `get_config`, `scaffold`, `read_reference`, `search_reference`.
