{{--
    Font-free inline-SVG glyphs: used when config('datatable.icon_set') is not a
    Material Symbols mode (i.e. 'none'). No webfont, no network request, no
    ligature text: the "off" switch has to produce a usable UI, not the words
    `filter_alt` and `search` where icons belong (finding P1).

    Every glyph is line art on a 16×16 grid. Stroke/fill come from
    `.dt-icon > .dt-icon__glyph` in datatable.css, so the glyph inherits
    `currentColor` exactly like the font does.

    Params:
      $name: the datatable icon key (same keys as partials/icon.blade.php).
--}}
@php
    $dtGlyph = $name ?? 'fallback';

    /** `-fill` variants share their outline geometry; only these two read better solid. */
    $dtSolid = in_array($dtGlyph, ['funnel-fill', 'star-fill'], true);

    $dtGlyph = match ($dtGlyph) {
        'x-lg'                 => 'x',
        'check-lg'             => 'check',
        'plus-lg'              => 'plus',
        'funnel-fill'          => 'funnel',
        'star-fill', 'star-half' => 'star',
        'check-circle-fill'    => 'check-circle',
        'x-circle-fill'        => 'x-circle',
        'pencil-fill'          => 'pencil',
        'eye-fill'             => 'eye',
        'layout-three-columns' => 'columns',
        default                => $dtGlyph,
    };

    /**
     * Path data per glyph. Kept as data (not markup) so the only thing echoed is
     * a `d` attribute from this file: never anything user-supplied.
     *
     * @var array<string, list<string>>
     */
    $dtGlyphPaths = [
        'search'               => ['M2.5 7a4.5 4.5 0 1 0 9 0 4.5 4.5 0 1 0-9 0', 'M10.4 10.4 13.8 13.8'],
        'funnel'               => ['M2 3.5h12L9.4 9.1v4l-2.8 1.4V9.1z'],
        'x'                    => ['M4 4l8 8', 'M12 4l-8 8'],
        'x-circle'             => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M5.9 5.9l4.2 4.2', 'M10.1 5.9l-4.2 4.2'],
        'check'                => ['M3 8.5l3.5 3.5L13 4.5'],
        'check-circle'         => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M5.3 8.2l2.1 2.1 3.5-4.2'],
        'chevron-left'         => ['M10 3.5 5.5 8l4.5 4.5'],
        'chevron-right'        => ['M6 3.5 10.5 8 6 12.5'],
        'chevron-up'           => ['M3.5 10 8 5.5l4.5 4.5'],
        'chevron-down'         => ['M3.5 6 8 10.5 12.5 6'],
        'chevron-bar-contract' => ['M4.5 3.5 8 7l3.5-3.5', 'M4.5 12.5 8 9l3.5 3.5'],
        'download'             => ['M8 2.5v7.5', 'M4.5 6.5 8 10l3.5-3.5', 'M2.5 13.5h11'],
        'upload'               => ['M8 13.5V6', 'M4.5 9.5 8 6l3.5 3.5', 'M2.5 2.5h11'],
        'clipboard'            => ['M6 6h7.5v8H6z', 'M10 6V2.5H2.5V10H6'],
        'filetype-csv'         => ['M4 2h5l3 3v9H4z', 'M9 2v3h3'],
        'pencil'              => ['M11.5 2.5 13.5 4.5 5.5 12.5 2.5 13.5 3.5 10.5z'],
        'trash'                => ['M2.5 4.5h11', 'M6 4.5V2.8h4v1.7', 'M4 4.5l.8 9.7h6.4l.8-9.7'],
        'plus'                 => ['M8 3v10', 'M3 8h10'],
        'plus-circle'          => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M8 5v6', 'M5 8h6'],
        'info-circle'          => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M8 7.4v3.6', 'M8 5.1v.1'],
        'exclamation-triangle' => ['M8 2.2 14.6 13.6H1.4z', 'M8 6.2v3.2', 'M8 11.4v.1'],
        'question-circle'      => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M6.4 6.3a1.7 1.7 0 1 1 2.4 1.6c-.5.3-.8.7-.8 1.3v.3', 'M8 11.4v.1'],
        'inbox'                => ['M2 9.2 4.1 3h7.8L14 9.2v4.3H2z', 'M2 9.2h3.4l.8 1.6h3.6l.8-1.6H14'],
        'columns'              => ['M2.5 3h11v10h-11z', 'M6.2 3v10', 'M9.8 3v10'],
        'sort'                 => ['M4.5 3v9.5', 'M2.2 10.2 4.5 12.5l2.3-2.3', 'M11.5 13V3.5', 'M9.2 5.8 11.5 3.5l2.3 2.3'],
        'sort-up'              => ['M8 13V3.5', 'M4.2 7.3 8 3.5l3.8 3.8'],
        'sort-down'            => ['M8 3v9.5', 'M4.2 8.7 8 12.5l3.8-3.8'],
        'star'                 => ['M8 2.2l1.8 3.7 4.1.6-3 2.9.7 4L8 11.5l-3.6 1.9.7-4-3-2.9 4.1-.6z'],
        'record-circle'        => ['M2 8a6 6 0 1 0 12 0 6 6 0 1 0-12 0', 'M5.5 8a2.5 2.5 0 1 0 5 0 2.5 2.5 0 1 0-5 0'],
        'toggle-on'            => ['M5 4.5h6a3.5 3.5 0 0 1 0 7H5a3.5 3.5 0 0 1 0-7z', 'M9.2 8a1.8 1.8 0 1 0 3.6 0 1.8 1.8 0 1 0-3.6 0'],
        'ui-checks'            => ['M2 4.2 3.4 5.6 6 3', 'M2 11.2 3.4 12.6 6 10', 'M8 4.4h6', 'M8 11.4h6'],
        'hash'                 => ['M6.3 2.5 4.6 13.5', 'M11.4 2.5 9.7 13.5', 'M3 6.2h10.3', 'M2.7 9.8H13'],
        'eye'                  => ['M1.6 8S4.2 4 8 4s6.4 4 6.4 4-2.6 4-6.4 4S1.6 8 1.6 8z', 'M6.1 8a1.9 1.9 0 1 0 3.8 0 1.9 1.9 0 1 0-3.8 0'],
        'people'               => ['M3.5 5a2.5 2.5 0 1 0 5 0 2.5 2.5 0 1 0-5 0', 'M1.8 13.5c0-2.3 1.9-4.2 4.2-4.2s4.2 1.9 4.2 4.2', 'M11 3.2a2.2 2.2 0 0 1 0 4.3', 'M11.6 9.5c1.5.4 2.6 1.8 2.6 3.4'],
        'fingerprint'          => ['M4.2 12.4A5.5 5.5 0 0 1 8 2.6a5.5 5.5 0 0 1 3.8 9.8', 'M5.9 13.2A3.6 3.6 0 0 1 8 4.9a3.6 3.6 0 0 1 2.1 8.3', 'M8 7.2a1.6 1.6 0 0 1 1.6 1.6v.9'],
        'fallback'             => ['M2.5 8a5.5 5.5 0 1 0 11 0 5.5 5.5 0 1 0-11 0'],
    ];

    $dtPaths = $dtGlyphPaths[$dtGlyph] ?? $dtGlyphPaths['fallback'];
@endphp
<svg class="dt-icon__glyph" viewBox="0 0 16 16" focusable="false" aria-hidden="true" @if($dtSolid) data-dt-fill @endif>@foreach($dtPaths as $dtPath)<path d="{{ $dtPath }}"/>@endforeach</svg>
