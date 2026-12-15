# Actions Overview

The package provides four kinds of actions:

| Type | Where it appears | Receives |
|---|---|---|
| [RowAction](/actions/row-actions) | One button per row in the Actions column | Row ID |
| [BulkAction](/actions/bulk-actions) | Bulk bar (visible when rows are selected) | Array of selected IDs |
| [HeaderAction](/actions/header-actions) | Toolbar: top-left of the card | Nothing |
| [ActionGroup](/actions/action-groups) | Dropdown in the Actions column | Row ID (per item) |

## Common API (all action types)

Every action extends the `Action` base class:

```php
->label('Delete')                  // button text
->icon('trash')                    // icon name, e.g. eye, pencil, trash
->class('dt-btn dt-btn--sm dt-btn--danger')   // button CSS class

// Confirm dialog (uses Alpine.js modal)
->confirm(
    message: 'Delete this record?',
    title:   'Confirm Deletion',
    confirmButton: 'Yes, delete',
    cancelButton:  'Cancel',
)

// Visibility / disabled state via row data
->visible(fn ($row) => $row->can_be_deleted)
->disabled(fn ($row) => $row->is_locked)
```

## Confirm dialog

When a `RowAction` has `->confirm()`, clicking the button opens an **accessible modal powered by Alpine.js** instead of the browser's native `confirm()` dialog.  
This is XSS-safe and styleable.

The confirm title, message, and button labels can all be customised per action.
