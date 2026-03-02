<?php

declare(strict_types=1);

namespace Anil\DataTable\Actions;

use Closure;
use Stringable;

/**
 * A toolbar action: either a link, or a Livewire method taking no arguments.
 *
 * URL storage, scheme sanitisation, new-tab handling and the Livewire target all
 * live on {@see Action}; redeclaring them here is what previously made this
 * class unloadable.
 */
class HeaderAction extends Action
{
    /**
     * Link target: a ready-made URL (`->url(route('users.create'))`) or a
     * closure resolved at render time.
     *
     * Widened from `string` to accept both shapes, so a definition can move
     * between `actions()` and `headerActions()` without a TypeError. Existing
     * string calls are unaffected.
     *
     * @param string|(Closure(mixed): (string|Stringable|null)) $url
     */
    public function url(string|Closure $url): static
    {
        return $this->setUrl($url);
    }

    /**
     * Link to a URL resolved lazily at render time.
     *
     * @deprecated Pass the closure straight to {@see url()}; kept as an alias.
     *
     * @param Closure(mixed): (string|Stringable|null) $callback
     */
    public function urlUsing(Closure $callback): static
    {
        return $this->setUrl($callback);
    }

    /** Open the resolved link in a new browser tab. */
    public function newTab(bool $value = true): static
    {
        return $this->setNewTab($value);
    }
}
