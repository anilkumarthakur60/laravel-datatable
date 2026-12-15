# Localization

Every string the package displays in the UI is translatable.

## Publishing language files

```bash
php artisan vendor:publish --tag=datatable-lang
```

This creates `lang/vendor/datatable/en/datatable.php`.  
Duplicate the `en/` folder to add another language, e.g. `lang/vendor/datatable/fr/datatable.php`.

## All available keys

```php
<?php

// lang/vendor/datatable/en/datatable.php (the file shipped with the package)

return [
    // ── Toolbar ──────────────────────────────────────────────────────────────

    'search_placeholder'   => 'Search...',
    'filter_toggle'        => 'Filters',
    'columns_toggle'       => 'Columns',
    'export_csv'           => 'Export CSV',
    'import'               => 'Import',
    'reset_filters'        => 'Reset',
    'clear_search'         => 'Clear search & filters',
    'toggle_columns_title' => 'Toggle Columns',

    'toolbar_label'       => 'Table controls',
    'clear_search_input'  => 'Clear search',
    'clear_multi_sort'    => 'Clear multi-column sort',
    'clear_column_search' => 'Clear all column searches',
    'column_search'       => 'Column search',
    'close'               => 'Close',

    // ── Table ─────────────────────────────────────────────────────────────────

    'actions_header'       => 'Actions',
    'table_label'          => ':name',
    'expand_column'        => 'Row details',
    'expand_row'           => 'Show details for :row',
    'collapse_all'         => 'Collapse all rows',
    'sort_by'              => 'Sort by :column',
    'multi_sort_hint'      => 'Hold Shift and press Enter to add this column to the existing sort.',
    'filter_column'        => 'Filter :column',
    'clear_column_filter'  => 'Clear the :column filter',
    'filter_type_contains' => 'Contains',
    'filter_all'           => 'All',
    'search_column'        => 'Search :column…',
    'rows_per_page'        => 'Rows per page',
    'select_row'           => 'Select :row',
    'bulk_actions_label'   => 'Bulk actions',
    'filters_applied'      => ':count filter(s) applied',

    // ── Inline editing / copy ─────────────────────────────────────────────────

    'edit_cell'          => 'Edit :column',
    'edit_value'         => 'Editing :column',
    'save'               => 'Save',
    'saved'              => 'Saved',
    'save_failed'        => 'That change could not be saved.',
    'copy_value'         => 'Copy :column',
    'copied'             => 'Copied to clipboard',
    'loading'            => 'Loading...',
    'empty_message'      => 'No records found.',
    'empty_with_filters' => 'No records match the current filters.',

    // ── Pagination ────────────────────────────────────────────────────────────

    'pagination_label' => 'Pagination',
    'previous_page'    => 'Previous page',
    'next_page'        => 'Next page',
    'go_to_page'       => 'Go to page :page',
    'per_page_suffix'  => '/ page',
    'showing'          => 'Showing :from–:to of :total result(s)',

    // ── Bulk actions ──────────────────────────────────────────────────────────

    'rows_selected'   => ':count row(s) selected',
    'deselect_all'    => 'Clear',
    'select_all_page' => 'Select all on page',

    // ── Confirm dialog ────────────────────────────────────────────────────────

    'confirm_title'   => 'Confirm Action',
    'confirm_message' => 'Are you sure you want to perform this action?',
    'confirm_button'  => 'Yes, proceed',
    'cancel_button'   => 'Cancel',

    // ── Import ────────────────────────────────────────────────────────────────

    'import_title'   => 'Import Records',
    'import_label'   => 'CSV File',
    'import_help'    => 'Upload a .csv or .txt file (max :size MB). First row is treated as a header and will be skipped.',
    'import_submit'  => 'Import',
    'import_close'   => 'Close',
    'import_success' => ':count record(s) imported successfully.',
    'import_error'   => 'Import error:',

    'import_row_invalid'     => 'Invalid row: :error',
    'import_row_duplicate'   => 'This record already exists.',
    'import_row_failed'      => 'This row could not be imported.',
    'import_file_unreadable' => 'The uploaded file could not be read. Please try uploading it again.',
    'import_partial'         => ':imported row(s) imported, :failed row(s) could not be imported.',
    'import_truncated'       => 'Only the first :count row(s) were imported; the file exceeds the configured limit.',
    'import_line'            => 'Row :line:',

    // ── Number range filter ───────────────────────────────────────────────────

    'min' => 'Min',
    'max' => 'Max',

    // ── Aggregates ────────────────────────────────────────────────────────────

    'aggregate_total' => 'Total',

    // ── Columns ───────────────────────────────────────────────────────────────

    'rating_value' => ':label: :value / :max',

    // ── Filter controls ───────────────────────────────────────────────────────

    'filters' => [
        'all'               => 'All',
        'yes'               => 'Yes',
        'no'                => 'No',
        'is_empty'          => 'Is empty',
        'has_value'         => 'Has value',
        'with_trashed'      => 'With trashed',
        'only_trashed'      => 'Only trashed',
        'from'              => 'From',
        'to'                => 'To',
        'multi_select_hint' => 'Hold Ctrl/Cmd to select multiple.',
    ],

    // ── Action labels ─────────────────────────────────────────────────────────

    // Looked up as datatable::datatable.actions.<action name>, so an action's
    // label can be translated without touching every ->label() call. An action
    // whose name is not listed here falls back to its headline-cased name.
    'actions' => [
        'create'  => 'Create',
        'edit'    => 'Edit',
        'show'    => 'View',
        'view'    => 'View',
        'delete'  => 'Delete',
        'restore' => 'Restore',
        'archive' => 'Archive',
        'export'  => 'Export',
        'more'    => 'More',
    ],
];
```

## Arabic (RTL) example

```php
<?php

// lang/vendor/datatable/ar/datatable.php

return [
    'search_placeholder'    => 'بحث...',
    'filter_toggle'         => 'فلاتر',
    'columns_toggle'        => 'الأعمدة',
    'export_csv'            => 'تصدير CSV',
    'reset_filters'         => 'إعادة تعيين',
    'clear_search'          => 'مسح البحث والفلاتر',
    'actions_header'        => 'الإجراءات',
    'loading'               => 'جار التحميل...',
    'empty_message'         => 'لم يتم العثور على سجلات.',
    'empty_with_filters'    => 'لا توجد سجلات تطابق الفلاتر الحالية.',
    'per_page_suffix'       => '/ صفحة',
    'showing'               => 'عرض :from–:to من أصل :total نتيجة',
    'rows_selected'         => 'تم تحديد :count صف',
    'deselect_all'          => 'إلغاء التحديد',
    'confirm_button'        => 'نعم، متابعة',
    'cancel_button'         => 'إلغاء',
    'min'                   => 'الحد الأدنى',
    'max'                   => 'الحد الأقصى',
];
```

## Setting the locale

The package respects Laravel's `App::setLocale()` and the `app.locale` config.  
You can also override the locale per-request in your middleware:

```php
App::setLocale('ar');
```
