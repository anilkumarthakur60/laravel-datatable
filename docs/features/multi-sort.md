# Multi-Column Sort

Sort by multiple columns simultaneously by holding <kbd>Shift</kbd> and clicking column headers.

## How it works

1. Click a column header → single-column sort (clears any multi-sort).
2. **Shift + Click** a sortable column header → adds that column to the sort stack.
3. **Shift + Click** again on the same column → toggles direction (`asc` → `desc`).
4. **Shift + Click** a third time → removes the column from the sort stack.

## Visual indicators

Each column in the multi-sort stack shows:

- A sort direction icon (up for ascending, down for descending)
- A **numbered badge** (1, 2, 3…) showing the sort priority

Example: if you sort by `department.name` then Shift+Click `name`, the header shows:

```
Department ↑ ❶    Name ↑ ❷
```

## Clearing multi-sort

A **yellow "Sort" button** appears in the toolbar when multi-sort is active. Click it to clear the entire stack.

Or call programmatically:

```php
$this->clearSort();
```

## Multi-sort API

```php
$this->multiSort             // [['column'=>'name','direction'=>'asc'], ...]
$this->addMultiSort($col)    // add or toggle a column in the stack
$this->clearSort()           // reset all sorting
$this->getMultiSortIndex($col) // int|null: 1-based position in stack
```

## No extra column configuration needed

Any column marked `->sortable()` participates in both single and multi-sort automatically.

## Relationship columns in multi-sort

Relationship columns (dot notation) work in multi-sort via correlated subqueries, same as single-column sort:

```php
TextColumn::make('department.name')->sortable(),
TextColumn::make('location.city')->sortable(),
// Shift+click both to sort by department then city
```
