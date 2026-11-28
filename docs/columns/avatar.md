# AvatarColumn

Renders a profile photo from Storage, with an automatic initials-based fallback when no photo exists.

## Basic usage

```php
use Anil\DataTable\Columns\AvatarColumn;

AvatarColumn::make('profile_photo_path')
    ->initialsFrom('name'),    // fallback reads this attribute for initials
```

## Options

### Size

```php
AvatarColumn::make('avatar')
    ->size(48),               // pixels (default: 36)
```

### Storage disk

```php
AvatarColumn::make('avatar')
    ->disk('s3'),             // default: 'public'
```

### Custom initials via closure

```php
AvatarColumn::make('profile_photo')
    ->initialsUsing(fn ($row) => strtoupper(substr($row->first_name, 0, 1).substr($row->last_name, 0, 1))),
```

### Fallback circle color

```php
AvatarColumn::make('avatar')
    ->initialsFrom('name')
    ->fallbackColor('6366f1'),  // hex without #
```

## Full example

```php
AvatarColumn::make('profile_photo_path')
    ->label('User')
    ->initialsFrom('name')
    ->disk('public')
    ->size(40)
    ->fallbackColor('0ea5e9'),
```

## How the initials are generated

The fallback circle shows the first letter of each word in the source field, up to 2 letters:

| Source | Initials |
|---|---|
| `Anil Kumar` | `AK` |
| `John` | `J` |
| `María José García` | `MJ` |
| `(empty)` | `?` |
