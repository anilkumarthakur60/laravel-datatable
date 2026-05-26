{{--
    Icon renderer.

    Two modes, chosen by config('datatable.icon_set'):

      'material' / 'material-cdn': Google Material Symbols ligatures
          (https://fonts.google.com/icons). Each datatable icon key maps to a
          ligature via Anil\DataTable\Support\MaterialIcons; unknown names pass
          through unchanged, so any Material Symbol name works directly, e.g.
          ->icon('home'). Override individual glyphs via
          config('datatable.material_icons').

      anything else ('none'): bundled inline SVG (partials/icon-svg.blade.php).
          No webfont, no external request. Never renders ligature *text*: with no
          font loaded, a Material Symbols span degrades to the literal words
          `filter_alt` / `search` / `download` all over the UI (finding P1).

    The accessible name never comes from the glyph. Pass $title for a standalone
    icon that carries meaning; otherwise the icon is aria-hidden and the name has
    to come from the control that wraps it.

    Usage:
      @include('datatable::partials.icon', ['name' => 'funnel'])
      @include('datatable::partials.icon', ['name' => 'star-fill', 'class' => 'dt-text--warning', 'title' => 'Rated'])

    Params:
      $name : icon key (or a raw Material Symbol name).
      $class: extra classes on the .dt-icon wrapper (sizing/colour, optional).
      $title: accessible label; when omitted the icon is aria-hidden (optional).
--}}
@php
    $iconName = $name ?? 'fallback';
    $iconClass = trim('dt-icon ' . ($class ?? ''));
    $iconTitle = $title ?? null;
    $iconFont = in_array(config('datatable.icon_set', 'material'), ['material', 'material-cdn'], true);
@endphp
<span
    class="{{ $iconClass }}"
    @if($iconTitle) role="img" aria-label="{{ $iconTitle }}" @else aria-hidden="true" @endif
>@if($iconFont)<span class="material-symbols-outlined" translate="no">{{ \Anil\DataTable\Support\MaterialIcons::name($iconName) }}</span>@else
@include('datatable::partials.icon-svg', ['name' => $iconName])
@endif</span>
