# Upgrade Guide

## Upgrading to v1.x

This is the initial public release. No breaking changes from the pre-release local package.

### New features added in v1.0

- `HasColumnSearch`: per-column inline search
- `HasAggregates`: tfoot totals row
- `HasInlineEditing`: click-to-edit cells
- `HasExpandableRows`: collapsible detail panels
- `HasQueryCaching`: Cache-backed pagination
- `HasImporting`: CSV file upload import
- `ActionGroup`: dropdown row action groups
- `ColorColumn`, `ProgressColumn`, `TagsColumn`, `AvatarColumn`, `IconColumn`
- `TrashedFilter`, `NullFilter`, `ScopeFilter`
- Multi-column sort (`addMultiSort`)
- `DataTableException` with descriptive messages
- `make:datatable` Artisan command
- Full localization via `lang/en/datatable.php`
- Alpine.js confirm modal (replaces native `window.confirm()`)
- Missing views fixed: `currency`, `number`, `link`, `number-range`

### Breaking changes from the pre-release local package

| Old | New |
|---|---|
| `HasFiltering` defined `resetPage()` | Removed, only `DataTableComponent` defines it |
| `HasPagination` defined `resetPage()` | Removed, only `DataTableComponent` defines it |
| Native `confirm()` in blade | Replaced by Alpine.js confirm modal |
| `dispatch('datatable:confirm', [...])` | `openConfirmModal(...)` + `$showConfirmModal` state |

### Migrating confirm dialogs

Old (pre-release) confirm dispatched a custom JS event:

```php
// Old: no longer used
$this->dispatch('datatable:confirm', [...]);
```

New: the component opens a built-in Alpine modal:

```php
// New: handled automatically by handleRowAction()
RowAction::make('delete')->confirm('Delete?')
```

No changes needed in your DataTable classes: the internal handling changed, the public API is identical.
