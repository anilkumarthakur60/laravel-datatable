# ImageColumn

Renders an image from a Laravel Storage disk.

## Basic usage

```php
use Anil\DataTable\Columns\ImageColumn;

ImageColumn::make('avatar')
    ->label('Photo'),
```

The column value is expected to be a file path relative to the storage disk (e.g., `avatars/user-1.jpg`).

## Options

### Dimensions

```php
ImageColumn::make('avatar')
    ->width(48)
    ->height(48),
```

### Shape

```php
// Slightly rounded corners
ImageColumn::make('avatar')->rounded(),

// Full circle
ImageColumn::make('avatar')->circular(),
```

### Storage disk

```php
ImageColumn::make('banner')
    ->disk('s3'),             // defaults to 'public'
```

### Fallback image

Shown when the stored path is empty:

```php
ImageColumn::make('avatar')
    ->defaultImage(asset('images/placeholder.png')),
```

## Full example

```php
ImageColumn::make('profile_photo_path')
    ->label('Photo')
    ->disk('public')
    ->width(40)
    ->height(40)
    ->circular()
    ->defaultImage(asset('img/default-avatar.svg')),
```

::: tip AvatarColumn
For images with an initials fallback when no photo is set, use [AvatarColumn](/columns/avatar) instead.
:::
