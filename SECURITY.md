# Security Policy

## Supported versions

The latest minor release receives security fixes.

## Reporting a vulnerability

Please report security issues privately to **anilkumarthakur60@gmail.com** rather than opening a
public issue. Include:

- a description of the vulnerability and its impact,
- the affected version(s),
- a reproduction, for this package that usually means the Livewire payload, the URL query
  string, or the stored value that triggers it.

You'll get an acknowledgement, and a fix or a plan once the report is assessed. Please give
a reasonable window to ship a fix before public disclosure.

## Threat model you should know about as a user

This is a Livewire package, so **the client controls the request surface**: every public
component property can be written and every public component method can be called by anyone
who can load the page. The package defends this boundary, but your own table classes are part
of it:

- `query()` is the authorization boundary. Put your tenancy/ownership scopes there: the
  package resolves every row-scoped operation (row actions, bulk actions, inline edits)
  through it.
- Action visibility is not authorization on its own. Use `->authorize(...)` or `->can(...)`
  on actions so the check is enforced when the action is dispatched, not just when the
  button is rendered.
- Your action handler methods are public component methods, and therefore callable
  directly. Authorize inside them too.
- Only mark a column `editable()` if writing it from the browser is genuinely acceptable,
  and rely on your model's `$fillable`/`$guarded` as a second layer, not the first.
- Enabling query caching means rows are stored in your cache. The cache key includes the
  authenticated user and the base query, but review it against your own multi-tenancy model
  before turning it on.
