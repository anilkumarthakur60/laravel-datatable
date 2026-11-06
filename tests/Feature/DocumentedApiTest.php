<?php

declare(strict_types=1);

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Concerns\HasExpandableRows;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Filters\RelationshipFilter;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Support\CsvExporter;

/**
 * The README is the package's public contract. These tests fail if it starts
 * describing an API that does not exist, which is how the previous docs-free
 * state let two whole column types ship broken.
 */
it('exposes every column method the README documents', function (string $method): void {
    expect(method_exists(TextColumn::class, $method))->toBeTrue("Column::{$method}() is documented but missing");
})->with([
    'label', 'sortable', 'searchable', 'columnSearchable', 'editable', 'copyable',
    'exportable', 'toggleable', 'hidden', 'virtual', 'alignRight', 'sticky', 'tooltip',
    'emptyValue', 'formatUsing', 'cellClass', 'rowClass',
    'summarizeSum', 'summarizeAvg', 'summarizeMax',
    'inlineSelectFilter', 'inlineTextFilter', 'inlineNumberFilter', 'inlineCheckboxFilter',
]);

it('exposes every filter method the README documents', function (string $method): void {
    expect(method_exists(SelectFilter::class, $method))->toBeTrue("Filter::{$method}() is documented but missing");
})->with([
    'options', 'default', 'placeholder', 'label', 'queryUsing', 'visible', 'allowArbitraryValues',
]);

it('exposes every relationship-filter method the README documents', function (string $method): void {
    expect(method_exists(RelationshipFilter::class, $method))->toBeTrue("RelationshipFilter::{$method}() is documented but missing");
})->with(['relationship', 'modelClass', 'labelColumn', 'optionsQueryUsing', 'allowArbitraryValues']);

it('exposes every action method the README documents', function (string $class, string $method): void {
    expect(method_exists($class, $method))->toBeTrue("{$class}::{$method}() is documented but missing");
})->with([
    [RowAction::class, 'make'], [RowAction::class, 'icon'], [RowAction::class, 'route'],
    [RowAction::class, 'action'], [RowAction::class, 'can'], [RowAction::class, 'authorize'],
    [RowAction::class, 'visible'], [RowAction::class, 'confirm'], [RowAction::class, 'class'],
    [RowAction::class, 'isActionable'],
    [HeaderAction::class, 'url'], [HeaderAction::class, 'action'], [HeaderAction::class, 'confirm'],
    [BulkAction::class, 'action'], [BulkAction::class, 'confirm'], [BulkAction::class, 'label'],
    [ActionGroup::class, 'actions'],
]);

it('exposes the documented component extension points', function (string $method): void {
    expect(method_exists(DataTableComponent::class, $method))->toBeTrue("DataTableComponent::{$method}() is documented but missing");
})->with([
    'model', 'columns', 'filters', 'actions', 'headerActions', 'bulkActions',
    'query', 'buildQuery', 'getModel', 'sortBy',
    'resolveRowInScope', 'authorizeInlineEdit', 'cacheKeySuffix', 'exportCsv',
]);

it('exposes the documented expandable-row and import hooks', function (): void {
    expect(method_exists(HasExpandableRows::class, 'getExpandedContent'))->toBeTrue()
        ->and(method_exists(HasExpandableRows::class, 'expandedRowRelations'))->toBeTrue()
        ->and(method_exists(HasImporting::class, 'canImport'))->toBeTrue()
        ->and(method_exists(HasImporting::class, 'mapImportRow'))->toBeTrue()
        ->and(method_exists(CsvExporter::class, 'writeTo'))->toBeTrue();
});

it('documents the config keys it actually ships', function (string $key): void {
    $config = require __DIR__.'/../../config/datatable.php';

    expect($config)->toHaveKey($key);
})->with([
    'per_page_options', 'default_per_page', 'max_search_length', 'max_sort_columns',
    'max_bulk_rows', 'max_export_rows', 'max_import_rows', 'import_enabled',
    'export_enabled', 'csv_escape_formulas', 'cache_enabled', 'icon_set',
    'persist_column_visibility',
]);

it('keeps the README in step with the shipped column and filter types', function (): void {
    $readme = file_get_contents(__DIR__.'/../../README.md');

    foreach (glob(__DIR__.'/../../src/Columns/*.php') ?: [] as $file) {
        $name = basename($file, '.php');

        if ($name === 'Column') {
            continue;
        }

        expect($readme)->toContain($name);
    }

    foreach (glob(__DIR__.'/../../src/Filters/*.php') ?: [] as $file) {
        $name = basename($file, '.php');

        if ($name === 'Filter') {
            continue;
        }

        expect($readme)->toContain($name);
    }
});
