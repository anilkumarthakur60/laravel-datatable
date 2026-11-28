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

// lang/vendor/datatable/en/datatable.php

return [

    // Toolbar
    'search_placeholder'    => 'Search...',
    'filter_toggle'         => 'Filters',
    'columns_toggle'        => 'Columns',
    'export_csv'            => 'Export CSV',
    'export_excel'          => 'Export Excel',
    'export_pdf'            => 'Export PDF',
    'import'                => 'Import',
    'reset_filters'         => 'Reset',
    'clear_search'          => 'Clear search & filters',
    'toggle_columns_title'  => 'Toggle Columns',

    // Table
    'actions_header'        => 'Actions',
    'loading'               => 'Loading...',
    'empty_message'         => 'No records found.',
    'empty_with_filters'    => 'No records match the current filters.',

    // Pagination
    'per_page_suffix'       => '/ page',
    'showing'               => 'Showing :from–:to of :total result(s)',

    // Bulk actions
    'rows_selected'         => ':count row(s) selected',
    'deselect_all'          => 'Clear',
    'select_all_page'       => 'Select all on page',

    // Confirm dialog
    'confirm_title'         => 'Confirm Action',
    'confirm_message'       => 'Are you sure you want to perform this action?',
    'confirm_button'        => 'Yes, proceed',
    'cancel_button'         => 'Cancel',

    // Import
    'import_title'          => 'Import Records',
    'import_label'          => 'CSV File',
    'import_help'           => 'Upload a .csv or .txt file (max 10 MB). First row is treated as a header.',
    'import_submit'         => 'Import',
    'import_close'          => 'Close',
    'import_success'        => ':count record(s) imported successfully.',
    'import_error'          => 'Import error:',

    // Number range filter
    'min'                   => 'Min',
    'max'                   => 'Max',

    // Aggregates
    'aggregate_total'       => 'Total',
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
