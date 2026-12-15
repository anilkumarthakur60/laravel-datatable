import { defineConfig } from 'vitepress'

export default defineConfig({
  base: '/laravel-datatable/',
  title: 'DataTable for Laravel',
  description: 'Advanced Livewire DataTable package for Laravel: server-side pagination, multi-sort, filtering, bulk actions, inline editing, exports, and more.',
  lang: 'en-US',

  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/laravel-datatable/logo.svg' }],
    ['meta', { name: 'theme-color', content: '#3b82f6' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { property: 'og:title', content: 'DataTable for Laravel' }],
    ['meta', { property: 'og:description', content: 'Advanced Livewire DataTable for Laravel' }],
    ['meta', { property: 'og:image', content: 'https://anilkumarthakur60.github.io/laravel-datatable/banner.png' }],
    ['meta', { name: 'twitter:card', content: 'summary_large_image' }],
  ],

  themeConfig: {
    logo: '/logo.svg',
    siteTitle: 'DataTable',

    nav: [
      { text: 'Guide', link: '/guide/', activeMatch: '/guide/' },
      { text: 'Columns', link: '/columns/', activeMatch: '/columns/' },
      { text: 'Filters', link: '/filters/', activeMatch: '/filters/' },
      { text: 'Actions', link: '/actions/', activeMatch: '/actions/' },
      { text: 'Features', link: '/features/sorting', activeMatch: '/features/' },
      {
        text: 'Resources',
        items: [
          { text: 'Changelog', link: '/changelog' },
          { text: 'GitHub', link: 'https://github.com/anilkumarthakur60/laravel-datatable' },
          { text: 'Packagist', link: 'https://packagist.org/packages/anil/datatable' },
        ],
      },
    ],

    sidebar: {
      '/guide/': [
        {
          text: 'Getting Started',
          items: [
            { text: 'Introduction', link: '/guide/' },
            { text: 'Installation', link: '/guide/installation' },
            { text: 'Quick Start', link: '/guide/quick-start' },
            { text: 'Configuration', link: '/guide/configuration' },
            { text: 'Artisan Commands', link: '/guide/artisan' },
            { text: 'AI Assistants & MCP', link: '/guide/ai' },
            { text: 'Localization', link: '/guide/localization' },
            { text: 'Upgrade Guide', link: '/guide/upgrade' },
          ],
        },
      ],

      '/columns/': [
        {
          text: 'Columns',
          items: [
            { text: 'Overview', link: '/columns/' },
            { text: 'Text', link: '/columns/text' },
            { text: 'Badge', link: '/columns/badge' },
            { text: 'Boolean', link: '/columns/boolean' },
            { text: 'Date', link: '/columns/date' },
            { text: 'Image', link: '/columns/image' },
            { text: 'Link', link: '/columns/link' },
            { text: 'Currency', link: '/columns/currency' },
            { text: 'Number', link: '/columns/number' },
            { text: 'Color', link: '/columns/color' },
            { text: 'Progress', link: '/columns/progress' },
            { text: 'Rating', link: '/columns/rating' },
            { text: 'Count', link: '/columns/count' },
            { text: 'Toggle', link: '/columns/toggle' },
            { text: 'Tags', link: '/columns/tags' },
            { text: 'Avatar', link: '/columns/avatar' },
            { text: 'Icon', link: '/columns/icon' },
            { text: 'View (Custom)', link: '/columns/view' },
          ],
        },
      ],

      '/filters/': [
        {
          text: 'Filters',
          items: [
            { text: 'Overview', link: '/filters/' },
            { text: 'Text', link: '/filters/text' },
            { text: 'Select', link: '/filters/select' },
            { text: 'Boolean', link: '/filters/boolean' },
            { text: 'Date Range', link: '/filters/date-range' },
            { text: 'Multi-Select', link: '/filters/multi-select' },
            { text: 'Number Range', link: '/filters/number-range' },
            { text: 'Relationship', link: '/filters/relationship' },
            { text: 'Relationship (Multi)', link: '/filters/relationship-multi' },
            { text: 'Trashed', link: '/filters/trashed' },
            { text: 'Null', link: '/filters/null' },
            { text: 'Scope', link: '/filters/scope' },
          ],
        },
      ],

      '/actions/': [
        {
          text: 'Actions',
          items: [
            { text: 'Overview', link: '/actions/' },
            { text: 'Row Actions', link: '/actions/row-actions' },
            { text: 'Bulk Actions', link: '/actions/bulk-actions' },
            { text: 'Header Actions', link: '/actions/header-actions' },
            { text: 'Action Groups', link: '/actions/action-groups' },
          ],
        },
      ],

      '/features/': [
        {
          text: 'Features',
          items: [
            { text: 'Sorting', link: '/features/sorting' },
            { text: 'Multi-Column Sort', link: '/features/multi-sort' },
            { text: 'Global Search', link: '/features/search' },
            { text: 'Column Search', link: '/features/column-search' },
            { text: 'Inline Column Filters', link: '/features/inline-filters' },
            { text: 'Pagination', link: '/features/pagination' },
            { text: 'Column Visibility', link: '/features/column-visibility' },
            { text: 'Aggregates & Totals', link: '/features/aggregates' },
            { text: 'Inline Editing', link: '/features/inline-editing' },
            { text: 'Expandable Rows', link: '/features/expandable-rows' },
            { text: 'Exporting (CSV)', link: '/features/exporting' },
            { text: 'Importing (CSV)', link: '/features/importing' },
            { text: 'Query Caching', link: '/features/query-caching' },
          ],
        },
      ],
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/anilkumarthakur60/laravel-datatable' },
    ],

    footer: {
      message: 'Released under the MIT License.',
      copyright: 'Copyright © 2026 Anil Kumar Thakur',
    },

    search: {
      provider: 'local',
    },

    editLink: {
      pattern: 'https://github.com/anilkumarthakur60/laravel-datatable/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },

    lastUpdated: {
      text: 'Last updated',
    },
  },

  markdown: {
    theme: {
      light: 'github-light',
      dark: 'github-dark',
    },
    lineNumbers: true,
  },
})
