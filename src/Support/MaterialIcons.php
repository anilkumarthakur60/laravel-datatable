<?php

declare(strict_types=1);

namespace Anil\DataTable\Support;

/**
 * Maps the datatable's internal icon keys to Material Symbols ligature names
 * (https://fonts.google.com/icons). Used when config('datatable.icon_set') is
 * 'material'. Unknown keys pass through unchanged, so any valid Material Symbol
 * name supplied via ->icon('home') just works.
 */
class MaterialIcons
{
    /** @var array<string, string> */
    public const MAP = [
        'search'               => 'search',
        'funnel'               => 'filter_alt',
        'funnel-fill'          => 'filter_alt',
        'x'                    => 'close',
        'x-lg'                 => 'close',
        'x-circle'             => 'cancel',
        'x-circle-fill'        => 'cancel',
        'check'                => 'check',
        'check-lg'             => 'check',
        'check-circle'         => 'check_circle',
        'check-circle-fill'    => 'check_circle',
        'chevron-left'         => 'chevron_left',
        'chevron-right'        => 'chevron_right',
        'chevron-up'           => 'expand_less',
        'chevron-down'         => 'expand_more',
        'chevron-bar-contract' => 'unfold_less',
        'download'             => 'download',
        'upload'               => 'upload',
        'clipboard'            => 'content_copy',
        'filetype-csv'         => 'csv',
        'pencil'               => 'edit',
        'pencil-fill'          => 'edit',
        'trash'                => 'delete',
        'plus'                 => 'add',
        'plus-lg'              => 'add',
        'plus-circle'          => 'add_circle',
        'info-circle'          => 'info',
        'exclamation-triangle' => 'warning',
        'question-circle'      => 'help',
        'inbox'                => 'inbox',
        'columns'              => 'view_column',
        'layout-three-columns' => 'view_column',
        'sort'                 => 'swap_vert',
        'sort-up'              => 'arrow_upward',
        'sort-down'            => 'arrow_downward',
        'star'                 => 'star',
        'star-fill'            => 'star',
        'star-half'            => 'star_half',
        'record-circle'        => 'radio_button_checked',
        'toggle-on'            => 'toggle_on',
        'ui-checks'            => 'checklist',
        'hash'                 => 'tag',
        'eye'                  => 'visibility',
        'eye-fill'             => 'visibility',
        'people'               => 'group',
        'fingerprint'          => 'fingerprint',
        'fallback'             => 'circle',
    ];

    /**
     * Resolve a datatable icon key to a Material Symbol ligature name.
     * Falls back to the key itself (so raw Material Symbol names pass through),
     * and allows host apps to override/extend via config('datatable.material_icons').
     *
     * A non-string override (`['trash' => ['delete']]`, an easy config typo) is
     * ignored rather than returned: this is called from inside a Blade template,
     * where a TypeError takes the whole table down and points at the view.
     */
    public static function name(string $key): string
    {
        /** @var array<string, mixed> $overrides */
        $overrides = (array) config('datatable.material_icons', []);

        $name = $overrides[$key] ?? self::MAP[$key] ?? $key;

        return is_string($name) && $name !== '' ? $name : $key;
    }
}
