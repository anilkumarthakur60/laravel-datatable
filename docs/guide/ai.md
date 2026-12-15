# AI Assistants & MCP

Let Claude Code, Cursor, GitHub Copilot, Codex and other agents build tables that follow the
[security model](https://github.com/anilkumarthakur60/laravel-datatable#security-model) instead of guessing at it. One command installs everything
they need:

```bash
php artisan datatable:install-ai
```

It installs:

- a **skill**: every column, filter, action, hook and config key, plus the threat model and test recipes
- a **subagent** (Claude Code) that builds, secures and debugs tables
- an **instructions block** in `CLAUDE.md` / `AGENTS.md` that tells the agent how tables work in your project
- the **MCP server** registration, so the agent can inspect your real tables

Nothing is installed unless you run the command, and the MCP server runs locally over stdio.

## `datatable:install-ai`

```bash
php artisan datatable:install-ai [--target=claude,agents] [--force]
```

| Option | Description |
|---|---|
| `--target=` | Comma-separated: `claude`, `agents`, `cursor`, `copilot`, or `all`. Default `claude,agents`. |
| `--force` | Overwrite skill and agent files that you changed locally. |

```bash
php artisan datatable:install-ai                    # Claude Code + AGENTS.md readers (default)
php artisan datatable:install-ai --target=all       # + Cursor + GitHub Copilot
php artisan datatable:install-ai --target=cursor    # only Cursor
```

### What each target writes

| Target | Files |
|---|---|
| `claude` | `.claude/skills/datatable/`, `.claude/agents/datatable.md`, `.mcp.json`, `CLAUDE.md` |
| `agents` | `.agents/skills/datatable/`, `AGENTS.md` (read by Codex and other agents) |
| `cursor` | `.cursor/rules/datatable.mdc`, `.cursor/skills/datatable/`, `.cursor/mcp.json` |
| `copilot` | `.github/copilot-instructions.md`, `.vscode/mcp.json` |

### Safe to re-run

The command is idempotent, so run it again after upgrading the package to refresh the guidance.

- **Instructions** live between `<!-- datatable:start -->` and `<!-- datatable:end -->`. Only that
  block is replaced; everything else in `CLAUDE.md`, `AGENTS.md` or `copilot-instructions.md` is kept.
- **MCP config** files are merged: your other servers are left alone, and a file that isn't valid
  JSON is skipped with a warning instead of being overwritten.
- **Skill and agent files** you edited are skipped with a warning unless you pass `--force`.

Restart your editor or agent afterwards so it picks up the new configuration.

::: tip Publish instead
Prefer to copy the files yourself? `php artisan vendor:publish --tag=datatable-ai` publishes the
skill and the Claude Code agent only (no MCP config or instruction blocks).
:::

## The MCP server

```bash
php artisan datatable:mcp [--in-process] [--timeout=60]
```

`datatable:mcp` serves a [Model Context Protocol](https://modelcontextprotocol.io) server over
stdio. You normally don't run it by hand: `install-ai` registers it, and your editor starts it.
Each call inspects your tables in a fresh process, so it always sees the class as it is on disk.

| Option | Description |
|---|---|
| `--in-process` | Inspect in the server's own process. Faster, but edits to a table aren't seen until you restart it. |
| `--timeout=` | Seconds one inspection may take. Default `60`. |

### Registering it manually

If you skip `install-ai`, add the server to your client's config. For Claude Code that's `.mcp.json`:

```json
{
  "mcpServers": {
    "datatable": {
      "command": "php",
      "args": ["artisan", "datatable:mcp"]
    }
  }
}
```

Cursor uses the same shape in `.cursor/mcp.json`. VS Code and Copilot use a `servers` key with an
explicit transport in `.vscode/mcp.json`:

```json
{
  "servers": {
    "datatable": {
      "type": "stdio",
      "command": "php",
      "args": ["artisan", "datatable:mcp"]
    }
  }
}
```

### Tools

| Tool | Purpose |
|---|---|
| `list_tables` / `describe_table` | Every `DataTableComponent` in your app: columns with capability flags, filters, actions with handler status and authorization predicates, the base-query SQL and overridden hooks. |
| `audit_table` | A security review of one table: unscoped `query()`, editable columns without `authorizeInlineEdit()`, actions dispatchable without `can()` / `authorize()`, missing or non-public handlers, ungated export or import, and more. Each finding comes with a fix. |
| `api_reference` | Live reflection of every fluent method with its exact signature, so the agent doesn't invent method names. |
| `get_config` | The effective `datatable` config for your app. |
| `scaffold` | Runs `make:datatable` for a new table. |
| `read_reference` / `search_reference` | The bundled reference set (components, columns, filters, actions, security, features, config, testing). |

The server also exposes every reference topic, the config (`datatable://config`) and the table list
(`datatable://tables`) as resources, and three prompts: `build-table`, `harden-table` and
`debug-table`.

### Try it

Once installed, ask your agent things like:

- "Build a secure table for the `Order` model with status and date filters."
- "Run the datatable audit on `UsersTable` and fix every finding."
- "The status filter on `InvoicesTable` is ignored. Why?"

::: info Hidden helper
`datatable:inspect` is an internal command the MCP server runs for each inspection. It's hidden from
`artisan list` and isn't meant to be called directly.
:::
