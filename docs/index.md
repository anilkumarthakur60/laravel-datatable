---
layout: home

hero:
  name: "DataTable for Laravel"
  text: "Advanced Livewire 4 tables, defined in PHP"
  image:
    src: /logo.svg
    alt: DataTable for Laravel
  tagline: "Server-side pagination, multi-sort, filtering, inline editing, exports, and more: all in a fluent PHP API."
  actions:
    - theme: brand
      text: Get Started
      link: /guide/
    - theme: alt
      text: Quick Start
      link: /guide/quick-start
    - theme: alt
      text: GitHub
      link: https://github.com/anilkumarthakur60/laravel-datatable

features:
  - icon: ⚡
    title: Livewire 4 Native
    details: Built for Livewire 4. No separate JavaScript setup, since Alpine ships with Livewire. State, queries and actions run server-side in PHP.

  - icon: 🔍
    title: Global & Column Search
    details: Global search (a `LIKE` match) across searchable columns, plus per-column inline search inputs in the table header.

  - icon: ↕️
    title: Multi-Column Sort
    details: Click to sort by one column. Shift+click to add more columns to the sort stack, each with directional indicators.

  - icon: 🎯
    title: 11 Filter Types
    details: Text, Select, Boolean, Date Range, Multi-Select, Number Range, Relationship, Trashed, Null, Scope, and fully custom via queryUsing().

  - icon: 📋
    title: 17 Column Types
    details: Text, Badge, Boolean, Toggle, Date, Number, Currency, Progress, Rating, Color, Icon, Image, Avatar, Link, Tags, Count, View.

  - icon: ✏️
    title: Inline Editing
    details: Mark any column as editable. Click-to-edit reveals an input inline with Enter to save and Escape to cancel.

  - icon: ➡️
    title: Expandable Rows
    details: Expand any row to show a custom detail panel. Override getExpandedContent() to return any HTML.

  - icon: 📊
    title: Aggregates & Totals
    details: Add SUM, AVG, COUNT, MIN, or MAX footers to any column with a single fluent method call.

  - icon: 💾
    title: CSV Export & Import
    details: CSV export read in chunks and capped by `max_export_rows` (Livewire buffers the download). File upload–based CSV import with a mapImportRow() hook.

  - icon: 🚀
    title: Query Caching
    details: Enable result caching with a single flag. Configurable TTL and cache store. Invalidate programmatically.

  - icon: 🎭
    title: Action Groups
    details: Group multiple row actions into a dropdown to keep the actions column clean.

  - icon: 🌍
    title: Fully Localizable
    details: Every UI string is translatable via lang/en/datatable.php. Publish and override any key.
---
