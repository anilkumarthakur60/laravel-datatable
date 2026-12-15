# Introduction

**DataTable for Laravel** is a feature-rich Livewire 4 DataTable package for Laravel 12 and 13.  
It gives you a server-side table with a clean, fluent PHP API: no JavaScript configuration required.

![DataTable for Laravel: avatars, badges, progress bars, bulk selection, search, filters and row actions](/screenshot.png)

## What it provides

| Concern | What's included |
|---|---|
| **Columns** | 17 types: Text, Badge, Boolean, Toggle, Date, Number, Currency, Progress, Rating, Color, Icon, Image, Avatar, Link, Tags, Count, View |
| **Filters** | 11 types: Text, Select, Boolean, Date Range, Multi-Select, Number Range, Relationship, Relationship Multi, Trashed, Null, Scope |
| **Actions** | Row, Bulk, Header, and ActionGroup (dropdown) |
| **Sorting** | Single-column and multi-column (Shift+click) |
| **Search** | Global search and per-column inline search |
| **Pagination** | Length-aware with configurable per-page |
| **Aggregates** | SUM, AVG, COUNT, MIN, MAX footer row |
| **Inline Editing** | Click-to-edit any `->editable()` column |
| **Expandable rows** | Custom detail panels below each row |
| **Export** | Streaming CSV with BOM and chunking |
| **Import** | CSV file upload with `mapImportRow()` hook |
| **Caching** | Optional Cache-backed query results |
| **Localization** | All strings translatable |
| **Artisan** | `php artisan make:datatable` generator |

## Philosophy

- **Zero JavaScript**: state lives in Livewire PHP.
- **Fluent builder API**: chain methods, no arrays of config.
- **Opt-in features**: only the concerns you `use` are active.
- **Override anything**: every behaviour has a well-named hook.

## Requirements

| Dependency | Version |
|---|---|
| PHP | `^8.3` |
| Laravel | `^12.0 \|\| ^13.0` |
| Livewire | `^4.0` |

No CSS framework is required. The package ships its own stylesheet (`dt-*` classes) and bundled inline SVG icons.

::: tip Alpine.js
Livewire 4 ships Alpine.js automatically. You do **not** need to include it separately.
:::

## Next step

→ [Installation](/guide/installation)
