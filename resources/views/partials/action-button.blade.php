{{--
    One action, rendered as a <button wire:click> or an <a href> depending on how
    it was declared. Previously this branch was copy-pasted four times with four
    slightly different sets of attributes (finding B5).

    Gating: `isActionable()` is the ONLY gate, and the caller applies it: it is
    the same predicate the dispatcher uses, so the button and the server can never
    disagree about whether an action is allowed (D1/D20). `isDisabled()` is read
    here for *styling and disabled semantics* only.

    Links: `resolveUrl()` returns null both for an action with no URL configured
    and for one whose URL was rejected as an unsafe scheme, so `hasUrl()` decides
    whether a link is rendered at all. `href=""` resolves to the current page, and
    a disabled link keeps no href at all: `pointer-events: none` is a paint-time
    guard, not a navigation one.

    Params:
      $action   : Anil\DataTable\Actions\Action
      $row      : Model for a row action, null for a header action
      $class    : override the action's own class string (optional)
      $showLabel: render the visible label (default true)
      $labelClass: class on the visible label span (optional, e.g. dt-action-label)
      $ariaLabel: force an accessible name; defaults to the action's own
                   getAriaLabel() when the visible label is hidden or empty
--}}
@php
    $dtRow = $row ?? null;
    $dtShowLabel = $showLabel ?? true;
    $dtLabelClass = $labelClass ?? null;
    $dtLabel = $action->getLabel();
    $dtIsDisabled = $action->isDisabled($dtRow);
    $dtAriaDisabled = $action->getAriaDisabled($dtRow);
    $dtClasses = trim(($class ?? $action->getClass()) . ($dtIsDisabled ? ' dt-disabled' : ''));

    /**
     * An accessible name that does not depend on CSS. `.dt-action-label` is
     * visually hidden below the large breakpoint, and `display`-hidden text is
     * gone from the accessibility tree entirely, so an icon-only action needs a
     * real aria-label or it announces as a bare "button" (finding A19).
     * getAriaLabel() never returns an empty string.
     */
    $dtAriaLabel = $ariaLabel
        ?? (($dtLabel === '' || $dtLabelClass !== null || ! $dtShowLabel) ? $action->getAriaLabel() : null);

    /**
     * wire:target takes the method name only. Parameters would scope the spinner
     * to this one button, but the per-call params hash is fragile enough that a
     * mismatch means *no* feedback at all, so the whole action shares one state.
     */
    $dtCall = $dtRow !== null
        ? 'handleRowAction(' . \Illuminate\Support\Js::from($action->getName()) . ', ' . \Illuminate\Support\Js::from($dtRow->getKey()) . ')'
        : 'handleHeaderAction(' . \Illuminate\Support\Js::from($action->getName()) . ')';
    $dtTarget = $dtRow !== null ? 'handleRowAction' : 'handleHeaderAction';

    $dtHasUrl = ! $action->isLivewireAction() && $action->hasUrl($dtRow);
@endphp
@if($action->isLivewireAction())
    <button
        type="button"
        class="{{ $dtClasses }}"
        wire:click="{{ $dtCall }}"
        wire:target="{{ $dtTarget }}"
        wire:loading.attr="disabled"
        @if($dtAriaLabel !== null) aria-label="{{ $dtAriaLabel }}" @endif
        @if($action->getTooltip() !== $dtLabel) title="{{ $action->getTooltip() }}" @endif
        @if($dtAriaDisabled !== null) aria-disabled="{{ $dtAriaDisabled }}" @endif
        @if($dtIsDisabled) disabled @endif
    >
        @if($action->getIcon())@include('datatable::partials.icon', ['name' => $action->getIcon()])@endif
        @if($dtShowLabel && $dtLabel !== '')<span @if($dtLabelClass !== null) class="{{ $dtLabelClass }}" @endif>{{ $dtLabel }}</span>@endif
    </button>
@elseif($dtHasUrl && ! $dtIsDisabled)
    <a
        href="{{ $action->resolveUrl($dtRow) }}"
        class="{{ $dtClasses }}"
        @if($dtAriaLabel !== null) aria-label="{{ $dtAriaLabel }}" @endif
        @if($action->getTooltip() !== $dtLabel) title="{{ $action->getTooltip() }}" @endif
        @if($action->isNewTab()) target="_blank" rel="noopener noreferrer" @endif
    >
        @if($action->getIcon())@include('datatable::partials.icon', ['name' => $action->getIcon()])@endif
        @if($dtShowLabel && $dtLabel !== '')<span @if($dtLabelClass !== null) class="{{ $dtLabelClass }}" @endif>{{ $dtLabel }}</span>@endif
    </a>
@else
    {{-- No resolvable URL, a rejected one, or a disabled link: render the
         affordance, but never as a link to nowhere. --}}
    <span
        class="{{ $dtClasses }} dt-disabled"
        role="link"
        aria-disabled="true"
        @if($dtAriaLabel !== null) aria-label="{{ $dtAriaLabel }}" @endif
    >
        @if($action->getIcon())@include('datatable::partials.icon', ['name' => $action->getIcon()])@endif
        @if($dtShowLabel && $dtLabel !== '')<span @if($dtLabelClass !== null) class="{{ $dtLabelClass }}" @endif>{{ $dtLabel }}</span>@endif
    </span>
@endif
