<?php

declare(strict_types=1);

namespace Anil\DataTable\Actions;

use Anil\DataTable\Exceptions\DataTableException;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Stringable;

/**
 * Base class for every table action.
 *
 * Two rules govern this hierarchy:
 *
 * 1. Every fluent setter must have a reader, and that reader must be consulted
 *    by both the view and the dispatcher. A setter that is accepted and then
 *    discarded is worse than a missing feature, so a setter that is meaningless
 *    for a subclass is not inherited by it (or throws) rather than lying.
 * 2. `isActionable()` is the single gate for rendering AND dispatching, so the
 *    two can never drift apart and a hidden button can never be invoked by name.
 *
 * Action objects are rebuilt on every request (they are never serialised into
 * the Livewire snapshot), so `actions()` implementations must be pure: the
 * object that is authorized at dispatch time is a different instance from the
 * one that was rendered.
 */
abstract class Action
{
    /**
     * URL schemes that may be rendered into an `href`.
     *
     * Blade escapes a URL for HTML but does not restrict its scheme, so a
     * `javascript:`, `data:` or `vbscript:` URI built from row data would
     * otherwise execute in the clicking user's session.
     *
     * @var list<string>
     */
    public const SAFE_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    protected string $name;

    /** Null means "derive from the name"; '' is a deliberately empty label. */
    protected ?string $label = null;

    protected ?string $ariaLabel = null;

    protected ?string $tooltip = null;

    protected ?string $icon = null;

    protected string $class = 'dt-btn dt-btn--sm dt-btn--secondary';

    protected bool $confirm = false;

    /** Null means "use the translated package default". */
    protected ?string $confirmMessage = null;

    protected ?string $confirmTitle = null;

    protected ?string $confirmButton = null;

    protected ?string $cancelButton = null;

    /** @var (Closure(mixed): bool)|null */
    protected ?Closure $visible = null;

    /** @var (Closure(mixed): bool)|null */
    protected ?Closure $disabled = null;

    /** @var (Closure(mixed): bool)|null Server-enforced authorization predicate. */
    protected ?Closure $authorize = null;

    /** @var array{0: string, 1: bool}|null Gate ability as [ability, passRow]. */
    protected ?array $ability = null;

    /** Public method on the DataTable component to invoke. */
    protected ?string $livewireAction = null;

    /**
     * Target URL, or a closure resolving one from the row.
     *
     * @var string|(Closure(mixed): (string|Stringable|null))|null
     */
    protected string|Closure|null $url = null;

    protected bool $newTab = false;

    /**
     * @throws DataTableException on an empty or whitespace-only name
     */
    final public function __construct(string $name)
    {
        if (trim($name) === '') {
            throw new DataTableException(sprintf(
                'A %s needs a non-empty name: the name is how the action is dispatched, so an empty one matches every empty dispatch.',
                static::class,
            ));
        }

        $this->name = $name;
    }

    /**
     * @throws DataTableException when called on the abstract base class
     */
    public static function make(string $name): static
    {
        if (static::class === self::class) {
            throw new DataTableException(sprintf(
                '[%s] is abstract and cannot be instantiated. Use RowAction::make(), HeaderAction::make(), BulkAction::make() or ActionGroup::make().',
                self::class,
            ));
        }

        return new static($name);
    }

    /**
     * Flatten a definition-time action list and index it by name.
     *
     * Groups are descended into, so a grouped action can never be shadowed by a
     * top-level one of the same name. Duplicate names are rejected loudly: a
     * silent collapse means two buttons sharing one handler, and the button the
     * user clicked is not the action that runs. A group's own name takes part in
     * the uniqueness check, but the group itself is not indexed because a group
     * dispatches nothing of its own.
     *
     * @template TAction of self
     *
     * @param iterable<array-key, TAction> $actions
     *
     * @throws DataTableException on a duplicate name or a non-action member
     *
     * @return array<string, TAction|RowAction> Group children are RowActions,
     *                                          whatever the outer list holds.
     */
    public static function indexByName(iterable $actions): array
    {
        /** @var array<string, TAction> $index */
        $index = [];

        /** @var array<string, string> $seen name => declaring class */
        $seen = [];

        foreach ($actions as $action) {
            if (! $action instanceof self) {
                throw new DataTableException(sprintf(
                    'An action list may only contain %s instances, [%s] given.',
                    self::class,
                    get_debug_type($action),
                ));
            }

            $claim = static function (string $name, string $class) use (&$seen): void {
                if (isset($seen[$name])) {
                    throw new DataTableException(sprintf(
                        'Duplicate action name [%s] declared by both [%s] and [%s]. Action names must be unique across a table (groups included), because the name is what the dispatcher looks up.',
                        $name,
                        $seen[$name],
                        $class,
                    ));
                }

                $seen[$name] = $class;
            };

            $claim($action->getName(), $action::class);

            if ($action instanceof ActionGroup) {
                foreach ($action->getActions() as $child) {
                    $claim($child->getName(), $child::class);

                    $index[$child->getName()] = $child;
                }

                continue;
            }

            $index[$action->getName()] = $action;
        }

        return $index;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Accessible name for an icon-only control, when the visible label is empty
     * or too terse to stand on its own.
     */
    public function ariaLabel(string $ariaLabel): static
    {
        $this->ariaLabel = $ariaLabel;

        return $this;
    }

    public function tooltip(string $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function class(string $class): static
    {
        $this->class = $class;

        return $this;
    }

    /**
     * Require a confirmation step before the action runs.
     *
     * Every argument is optional: omitted copy falls back to the package
     * translations, resolved at read time so the app's locale applies.
     */
    public function confirm(
        ?string $message = null,
        ?string $title = null,
        ?string $confirmButton = null,
        ?string $cancelButton = null,
    ): static {
        $this->confirm = true;
        $this->confirmMessage = $message;
        $this->confirmTitle = $title;
        $this->confirmButton = $confirmButton;
        $this->cancelButton = $cancelButton;

        return $this;
    }

    /**
     * Render-time visibility. Never the only gate: see isActionable().
     *
     * @param Closure(mixed): bool $callback
     */
    public function visible(Closure $callback): static
    {
        $this->visible = $callback;

        return $this;
    }

    /**
     * Render the action inert. Enforced server-side through isActionable().
     *
     * @param Closure(mixed): bool $callback
     */
    public function disabled(Closure $callback): static
    {
        $this->disabled = $callback;

        return $this;
    }

    /**
     * Server-enforced authorization predicate. Unlike visible(), this is
     * re-evaluated when the action is dispatched, not only when it is rendered,
     * so hiding a button is never the only thing standing between a user and
     * the action behind it.
     *
     * @param Closure(mixed): bool $callback Receives the row model, or null for
     *                                       header and bulk actions.
     */
    public function authorize(Closure $callback): static
    {
        $this->authorize = $callback;

        return $this;
    }

    /**
     * Server-enforced Gate/policy check, evaluated at render and at dispatch.
     *
     * @param bool $passRow Pass the row model as the ability argument (policy
     *                      check). Set false for an argument-less gate.
     */
    public function can(string $ability, bool $passRow = true): static
    {
        $this->ability = [$ability, $passRow];

        return $this;
    }

    /**
     * Public method on the DataTable component to invoke.
     */
    public function action(string $livewireMethod): static
    {
        $this->livewireAction = $livewireMethod;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * The visible label. Resolved lazily so `__()` and the app locale apply, and
     * so an explicit `->label('')` stays empty for icon-only buttons.
     */
    public function getLabel(): string
    {
        if ($this->label !== null) {
            return $this->label;
        }

        return $this->translate('actions.' . $this->name) ?? $this->derivedLabel();
    }

    /**
     * Accessible name for the control. Falls back to the label and then to the
     * name, so an icon-only action is never announced as a bare "button".
     */
    public function getAriaLabel(): string
    {
        if ($this->ariaLabel !== null && trim($this->ariaLabel) !== '') {
            return $this->ariaLabel;
        }

        $label = $this->getLabel();

        return trim($label) === '' ? $this->derivedLabel() : $label;
    }

    /** Explicit tooltip copy, or the accessible name when none was set. */
    public function getTooltip(): string
    {
        return $this->tooltip ?? $this->getAriaLabel();
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function requiresConfirm(): bool
    {
        return $this->confirm;
    }

    public function getConfirmMessage(): string
    {
        return $this->confirmMessage
            ?? $this->translate('confirm_message')
            ?? 'Are you sure you want to perform this action?';
    }

    public function getConfirmTitle(): string
    {
        return $this->confirmTitle
            ?? $this->translate('confirm_title')
            ?? 'Confirm Action';
    }

    public function getConfirmButton(): string
    {
        return $this->confirmButton
            ?? $this->translate('confirm_button')
            ?? 'Yes, proceed';
    }

    public function getCancelButton(): string
    {
        return $this->cancelButton
            ?? $this->translate('cancel_button')
            ?? 'Cancel';
    }

    public function getLivewireAction(): ?string
    {
        return $this->livewireAction;
    }

    public function isLivewireAction(): bool
    {
        return $this->livewireAction !== null;
    }

    /** Whether the resolved URL should open in a new browser tab. */
    public function isNewTab(): bool
    {
        return $this->newTab;
    }

    /**
     * The target URL, or null when the action has none (or the configured one
     * was rejected as unsafe). Null must never be rendered as `href=""`, which
     * browsers resolve to the current URL.
     */
    public function resolveUrl(mixed $row = null): ?string
    {
        return $this->evaluateUrl($row);
    }

    /**
     * Whether this action resolves to a usable link for the given row.
     *
     * The view must consult this before emitting an anchor: `resolveUrl()`
     * returns null both for an unconfigured action and for one whose URL was
     * rejected as unsafe, and `href=""` resolves to the current page, so a
     * misconfigured or hostile action would silently reload the table and drop
     * every `#[Url]`-persisted piece of state.
     */
    public function hasUrl(mixed $row = null): bool
    {
        return $this->resolveUrl($row) !== null;
    }

    public function isVisible(mixed $row = null): bool
    {
        if ($this->visible === null) {
            return true;
        }

        return (bool) ($this->visible)($row);
    }

    public function isDisabled(mixed $row = null): bool
    {
        if ($this->disabled === null) {
            return false;
        }

        return (bool) ($this->disabled)($row);
    }

    /**
     * The `aria-disabled` attribute value, or null when the attribute should be
     * omitted entirely.
     *
     * `<a>` never honours the HTML `disabled` attribute and the package's
     * `pointer-events: none` rule is scoped to `.dt-btn`/`.dt-dropdown__item`,
     * so a custom `->class()` leaves a "disabled" link fully clickable and
     * assistive technology is told nothing at all. The server-side gate in
     * {@see isActionable()} is what actually stops the action; this is what
     * stops the control from lying to the user.
     */
    public function getAriaDisabled(mixed $row = null): ?string
    {
        return $this->isDisabled($row) ? 'true' : null;
    }

    /**
     * Whether the current user may run this action. Fails closed: a row-scoped
     * ability with no resolved row is denied rather than waved through.
     */
    public function isAuthorized(mixed $row = null): bool
    {
        if ($this->authorize !== null && ! (bool) ($this->authorize)($row)) {
            return false;
        }

        if ($this->ability === null) {
            return true;
        }

        [$ability, $passRow] = $this->ability;

        if ($passRow && $row === null) {
            return false;
        }

        return Gate::allows($ability, $passRow ? [$row] : []);
    }

    /**
     * The single gate consulted by BOTH the view and the dispatcher, so the two
     * can never drift apart. Never render an action without it, and never
     * dispatch one without it either.
     */
    public function isActionable(mixed $row = null): bool
    {
        return $this->isAuthorized($row)
            && $this->isVisible($row)
            && ! $this->isDisabled($row);
    }

    /**
     * Store a URL or a URL-resolving closure. Kept protected so subclasses that
     * have no URL concept (bulk actions, groups) do not inherit a setter that
     * would be silently ignored.
     *
     * @param string|(Closure(mixed): (string|Stringable|null)) $url
     */
    protected function setUrl(string|Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Store the new-tab preference. Protected for the same reason as
     * {@see setUrl()}: only an action that can resolve a URL has a tab to open,
     * so bulk actions and groups must not inherit a public `newTab()` that does
     * nothing. The `isNewTab()` reader stays on the base and truthfully reports
     * false for them.
     */
    protected function setNewTab(bool $value): static
    {
        $this->newTab = $value;

        return $this;
    }

    /** Resolve the configured URL and validate its scheme. */
    protected function evaluateUrl(mixed $row = null): ?string
    {
        if ($this->url === null) {
            return null;
        }

        $resolved = $this->url instanceof Closure ? ($this->url)($row) : $this->url;

        if (! is_scalar($resolved) && ! $resolved instanceof Stringable) {
            return null;
        }

        return $this->sanitizeUrl((string) $resolved);
    }

    /**
     * Reject any URL whose scheme is not navigational.
     *
     * Relative paths, fragments and query strings carry no scheme and are
     * always safe. Everything else must present one of SAFE_URL_SCHEMES.
     * Control characters are stripped before the scheme is read because
     * browsers strip them too, which makes "java\tscript:" a live
     * `javascript:` URI.
     */
    protected function sanitizeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $clean = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $url));

        if ($clean === '') {
            return null;
        }

        $probe = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $url);
        $scheme = parse_url($probe, PHP_URL_SCHEME);

        if ($scheme === false) {
            return null;
        }

        if ($scheme === null) {
            return $clean;
        }

        return in_array(strtolower($scheme), self::SAFE_URL_SCHEMES, true) ? $clean : null;
    }

    /**
     * Resolve a package translation, or null when the key is not defined.
     */
    protected function translate(string $key): ?string
    {
        $key = 'datatable::datatable.' . $key;

        if (! Lang::has($key)) {
            return null;
        }

        $line = Lang::get($key);

        return is_string($line) ? $line : null;
    }

    /** Human-readable label derived from the action name. */
    protected function derivedLabel(): string
    {
        return Str::of($this->name)->replace(['.', '-', '_'], ' ')->headline()->toString();
    }
}
