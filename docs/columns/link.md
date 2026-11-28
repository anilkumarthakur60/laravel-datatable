# LinkColumn

Renders the cell value as a hyperlink.

## Basic usage

```php
use Anil\DataTable\Columns\LinkColumn;

LinkColumn::make('website')
    ->label('Website')
    ->hrefAttribute('website'),   // use the row's 'website' field as the href
```

## Options

### Static URL

```php
LinkColumn::make('documentation')
    ->href('https://example.com/docs'),
```

### URL from a row attribute

```php
LinkColumn::make('repo_url')
    ->hrefAttribute('repo_url'),
```

### Dynamic URL via closure

```php
LinkColumn::make('name')
    ->label('Project')
    ->hrefUsing(fn ($row) => route('projects.show', $row->slug)),
```

### Open in new tab

```php
LinkColumn::make('website')
    ->hrefAttribute('website')
    ->newTab(),
```

### Custom link class

```php
LinkColumn::make('name')
    ->linkClass('fw-bold text-primary text-decoration-none'),
```

### Custom label (different from cell value)

```php
LinkColumn::make('id')
    ->label('Ticket')
    ->labelUsing(fn ($row) => "#{$row->id}: {$row->title}")
    ->hrefUsing(fn ($row) => route('tickets.show', $row->id)),
```

## Full example

```php
LinkColumn::make('name')
    ->label('Repository')
    ->hrefUsing(fn ($row) => "https://github.com/{$row->org}/{$row->repo}")
    ->labelUsing(fn ($row) => "{$row->org}/{$row->repo}")
    ->newTab()
    ->linkClass('font-monospace text-decoration-none'),
```
