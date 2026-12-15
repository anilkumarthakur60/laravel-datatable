# Artisan Commands

## make:datatable

Generate a new DataTable component class with a ready-to-use stub:

```bash
php artisan make:datatable {name} [--model=] [--force]
```

### Arguments & options

| Argument/Option | Description |
|---|---|
| `name` | Class name. Appends `DataTable` if not present. e.g. `User` → `UserDataTable` |
| `--model=User` | The Eloquent model. Defaults to the name prefix before `DataTable`. |
| `--force` | Overwrite an existing file. |

### Examples

```bash
# Creates app/Livewire/DataTables/UserDataTable.php
php artisan make:datatable User

# Explicitly set the model
php artisan make:datatable Products --model=Product

# Overwrite an existing file
php artisan make:datatable User --force

# Namespaced name (creates sub-directory)
php artisan make:datatable Admin/Users --model=User
```

### Generated stub

The generated file includes:

- `model()`: pointing to the specified Eloquent model
- `columns()`: ID, name, and created_at columns
- `filters()`: a Text filter on name
- `actions()`: Edit and Delete row actions with confirmation
- `headerActions()`: a Create button
- Placeholder action handler methods

You can immediately extend it by adding more columns, filters, or bulk actions.

### Registering in a view

After generation, add the component to any Blade view:

```blade
<livewire:data-tables.user-data-table />
```

The component tag is derived by converting the class name to `kebab-case` with the `data-tables.` prefix.

| Class | Tag |
|---|---|
| `UserDataTable` | `<livewire:data-tables.user-data-table />` |
| `Admin/UsersDataTable` | `<livewire:data-tables.admin.users-data-table />` |

## datatable:install-ai

Install the `datatable` skill, a subagent, an instructions block and the MCP server config for
Claude Code, Cursor, GitHub Copilot and `AGENTS.md` readers:

```bash
php artisan datatable:install-ai [--target=claude,agents] [--force]
```

## datatable:mcp

Serve a Model Context Protocol server over stdio so an AI agent can inspect and audit your tables:

```bash
php artisan datatable:mcp [--in-process] [--timeout=60]
```

Both are covered in full on the [AI Assistants & MCP](/guide/ai) page.

