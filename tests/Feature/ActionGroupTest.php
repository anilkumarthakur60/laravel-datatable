<?php

declare(strict_types=1);

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Tests\Fixtures\GatedActionsTable;
use Anil\DataTable\Tests\Fixtures\GroupedActionsTable;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Anil\DataTable\Tests\Fixtures\UuidPostsTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/**
 * ActionGroup used to fake the Action API by copying five members out of it,
 * which left it without isDisabled(), confirm(), isAuthorized() or
 * isActionable(). Nesting one group inside another was accepted at definition
 * time and then produced two separate 500s: an undefined-method Error at render
 * and a TypeError at dispatch. Everything below pins the replacement.
 */

// ── It is a real Action ───────────────────────────────────────────────────────

it('is an Action', function (): void {
    expect(ActionGroup::make('more'))->toBeInstanceOf(Action::class);
});

it('inherits the whole shared action api', function (string $method): void {
    expect(method_exists(ActionGroup::class, $method))->toBeTrue();
})->with([
    'getName', 'getLabel', 'getIcon', 'getClass', 'getAriaLabel', 'getTooltip',
    'isVisible', 'isDisabled', 'isAuthorized', 'isActionable', 'requiresConfirm',
    'visible', 'disabled', 'authorize', 'can', 'label', 'icon', 'class',
]);

it('keeps the accessors the row template already calls', function (): void {
    $group = ActionGroup::make('more')->icon('dots')->class('dt-custom');

    expect($group->getName())->toBe('more')
        ->and($group->getLabel())->toBe('More')
        ->and($group->getIcon())->toBe('dots')
        ->and($group->getClass())->toBe('dt-custom')
        ->and(ActionGroup::make('more')->getClass())->toBe('dt-btn dt-btn--sm dt-btn--outline');
});

it('rejects an empty group name', function (): void {
    ActionGroup::make(' ');
})->throws(DataTableException::class, 'non-empty name');

// ── Membership ────────────────────────────────────────────────────────────────

it('holds the row actions it was given', function (): void {
    $group = ActionGroup::make('more')->actions([
        RowAction::make('edit')->action('editRow'),
        RowAction::make('archive')->action('archiveRow'),
    ]);

    expect($group->getActions())->toHaveCount(2)
        ->and($group->getActions()[0])->toBeInstanceOf(RowAction::class);
});

it('starts with no members', function (): void {
    expect(ActionGroup::make('more')->getActions())->toBe([]);
});

it('rejects a nested action group', function (): void {
    ActionGroup::make('more')->actions([
        RowAction::make('edit')->action('editRow'),
        ActionGroup::make('danger')->actions([RowAction::make('destroy')->action('destroyRow')]),
    ]);
})->throws(DataTableException::class, 'may not contain another action group');

it('rejects a header or bulk action as a group member', function (string $class): void {
    /** @var class-string<Action> $class */
    ActionGroup::make('more')->actions([$class::make('nope')]);
})->with([HeaderAction::class, BulkAction::class])
    ->throws(DataTableException::class, 'may only contain');

it('rejects a non-action group member', function (): void {
    /** @phpstan-ignore-next-line intentional misuse */
    ActionGroup::make('more')->actions(['edit']);
})->throws(DataTableException::class, 'may only contain');

it('rejects duplicate names inside a group', function (): void {
    ActionGroup::make('more')->actions([
        RowAction::make('archive')->label('Archive')->action('softDelete'),
        RowAction::make('archive')->label('Archive forever')->action('forceDelete'),
    ]);
})->throws(DataTableException::class, 'Duplicate action name [archive]');

it('rejects a member that shares the group name', function (): void {
    ActionGroup::make('more')->actions([RowAction::make('more')->action('moreRow')]);
})->throws(DataTableException::class, "shares the group's own name");

it('keeps a rejected members list from being applied', function (): void {
    $group = ActionGroup::make('more')->actions([RowAction::make('edit')->action('editRow')]);

    try {
        $group->actions([ActionGroup::make('inner')]);
    } catch (DataTableException) {
        // expected
    }

    expect($group->getActions())->toHaveCount(1)
        ->and($group->getActions()[0]->getName())->toBe('edit');
});

// ── A group dispatches nothing of its own ─────────────────────────────────────

it('never requires confirmation', function (): void {
    expect(ActionGroup::make('more')->requiresConfirm())->toBeFalse();
});

it('refuses a confirm() it could never honour', function (): void {
    ActionGroup::make('more')->confirm('Sure?');
})->throws(DataTableException::class, 'cannot be confirmed');

it('refuses an action() it has no handler for', function (): void {
    ActionGroup::make('more')->action('deleteRow');
})->throws(DataTableException::class, 'cannot target a method');

it('reports no livewire target and no url', function (): void {
    $group = ActionGroup::make('more');

    expect($group->isLivewireAction())->toBeFalse()
        ->and($group->getLivewireAction())->toBeNull()
        ->and($group->resolveUrl(null))->toBeNull()
        ->and($group->hasUrl(null))->toBeFalse();
});

// ── Visibility / authorization of the group itself ────────────────────────────

it('hides a group whose visible closure returns false', function (): void {
    $group = ActionGroup::make('more')
        ->visible(fn (): bool => false)
        ->actions([RowAction::make('edit')->action('editRow')]);

    expect($group->isVisible(null))->toBeFalse()
        ->and($group->isActionable(null))->toBeFalse();
});

it('honours disabled() on a group', function (): void {
    $group = ActionGroup::make('more')
        ->disabled(fn (): bool => true)
        ->actions([RowAction::make('edit')->action('editRow')]);

    expect($group->isDisabled(null))->toBeTrue()
        ->and($group->getAriaDisabled(null))->toBe('true')
        ->and($group->isActionable(null))->toBeFalse();
});

it('honours authorize() on a group', function (): void {
    $group = ActionGroup::make('more')
        ->authorize(fn (): bool => false)
        ->actions([RowAction::make('edit')->action('editRow')]);

    expect($group->isAuthorized(null))->toBeFalse()
        ->and($group->isActionable(null))->toBeFalse();
});

// ── A group with nothing usable in it ─────────────────────────────────────────

it('is not actionable when every member is hidden', function (): void {
    // Previously rendered as a trigger button opening an empty dropdown, which
    // reads as a broken table rather than as an absent permission.
    $group = ActionGroup::make('more')->actions([
        RowAction::make('edit')->action('editRow')->visible(fn (): bool => false),
        RowAction::make('archive')->action('archiveRow')->disabled(fn (): bool => true),
    ]);

    expect($group->hasActionableActions(null))->toBeFalse()
        ->and($group->isActionable(null))->toBeFalse()
        ->and($group->getActionableActions(null))->toBe([]);
});

it('is not actionable when it is empty', function (): void {
    expect(ActionGroup::make('more')->isActionable(null))->toBeFalse();
});

it('lists only the members the user may use', function (): void {
    $group = ActionGroup::make('more')->actions([
        RowAction::make('edit')->action('editRow'),
        RowAction::make('archive')->action('archiveRow')->visible(fn (): bool => false),
    ]);

    $actionable = $group->getActionableActions(null);

    expect($actionable)->toHaveCount(1)
        ->and($actionable[0]->getName())->toBe('edit')
        ->and($group->hasActionableActions(null))->toBeTrue()
        ->and($group->isActionable(null))->toBeTrue();
});

it('evaluates member visibility against the row it is given', function (): void {
    $published = Post::forceCreate(['title' => 'Published', 'status' => 'published']);
    $draft = Post::forceCreate(['title' => 'Draft', 'status' => 'draft']);

    $group = ActionGroup::make('more')->actions([
        RowAction::make('publish')
            ->action('publishRow')
            ->visible(fn (mixed $row): bool => $row->getAttribute('status') === 'draft'),
    ]);

    expect($group->isActionable($draft))->toBeTrue()
        ->and($group->isActionable($published))->toBeFalse();
});

// ── End to end through the component ─────────────────────────────────────────

it('dispatches an action nested in a group', function (): void {
    $post = Post::forceCreate(['title' => 'Published', 'status' => 'published']);

    Livewire::test(GroupedActionsTable::class)
        ->call('handleRowAction', 'archive', $post->getKey());

    expect($post->fresh()->getAttribute('status'))->toBe('archived');
});

it('refuses to dispatch a hidden action nested in a group', function (): void {
    $post = Post::forceCreate(['title' => 'Published', 'status' => 'published']);

    Livewire::test(GroupedActionsTable::class)
        ->call('handleRowAction', 'hidden_archive', $post->getKey())
        ->assertForbidden();

    expect($post->fresh()->getAttribute('status'))->toBe('published');
});

it('renders a group trigger for a row', function (): void {
    Post::forceCreate(['title' => 'Published', 'status' => 'published']);

    Livewire::test(GroupedActionsTable::class)->assertSee('More');
});

it('does not 500 while rendering a table whose group is entirely unauthorized', function (): void {
    Post::forceCreate(['title' => 'Published', 'status' => 'published']);

    Livewire::test(GroupedActionsTable::class)
        ->assertOk()
        ->assertDontSee('Nuke');
});

// ── Header and bulk gates ────────────────────────────────────────────────────
//
// These live in this file because it is the action-layer feature file this pass
// owns; they belong to the same finding as the group work (A6-08: inherited
// setters accepted and then discarded).

describe('previously ignored header action setters', function (): void {
    it('dispatches a permitted header action', function (): void {
        $component = Livewire::test(GatedActionsTable::class)->call('handleHeaderAction', 'export_all');

        expect($component->get('ran'))->toBe(['exportAll'])
            ->and(Post::where('title', GatedActionsTable::MARKER)->exists())->toBeTrue();
    });

    it('refuses a header action hidden by visible()', function (): void {
        Livewire::test(GatedActionsTable::class)
            ->call('handleHeaderAction', 'hidden_export')
            ->assertForbidden();

        expect(Post::where('title', GatedActionsTable::MARKER)->exists())->toBeFalse();
    });

    it('refuses a header action turned off by disabled()', function (): void {
        Livewire::test(GatedActionsTable::class)
            ->call('handleHeaderAction', 'disabled_export')
            ->assertForbidden();

        expect(Post::where('title', GatedActionsTable::MARKER)->exists())->toBeFalse();
    });

    it('refuses a header action whose gate denies', function (): void {
        Gate::define('manage-posts', fn (mixed $user = null): bool => false);

        Livewire::test(GatedActionsTable::class)
            ->call('handleHeaderAction', 'gated_export')
            ->assertForbidden();

        expect(Post::where('title', GatedActionsTable::MARKER)->exists())->toBeFalse();
    });

    it('dispatches a header action whose gate allows', function (): void {
        Gate::define('manage-posts', fn (mixed $user = null): bool => true);

        $component = Livewire::test(GatedActionsTable::class)->call('handleHeaderAction', 'gated_export');

        expect($component->get('ran'))->toBe(['exportAll']);
    });

    it('reports a header action confirmation to whoever dispatches it', function (): void {
        // The class stores it faithfully; wiring the branch that honours it on
        // dispatch belongs to the component.
        $action = HeaderAction::make('truncate')->action('truncateTable')->confirm('Everything?');

        expect($action->requiresConfirm())->toBeTrue()
            ->and($action->getConfirmMessage())->toBe('Everything?');
    });
});

describe('previously ignored bulk action setters', function (): void {
    beforeEach(function (): void {
        $this->post = Post::forceCreate(['title' => 'Published', 'status' => 'published']);
    });

    it('runs a permitted bulk action over the in-scope selection', function (): void {
        $component = Livewire::test(GatedActionsTable::class)
            ->set('selectedRows', [(string) $this->post->getKey()])
            ->call('executeBulkAction', 'purge');

        expect($component->get('purged'))->toBe([(string) $this->post->getKey()])
            ->and(Post::whereKey($this->post->getKey())->exists())->toBeFalse();
    });

    it('refuses a bulk action hidden by visible()', function (): void {
        Livewire::test(GatedActionsTable::class)
            ->set('selectedRows', [(string) $this->post->getKey()])
            ->call('executeBulkAction', 'hidden_purge')
            ->assertForbidden();

        expect(Post::whereKey($this->post->getKey())->exists())->toBeTrue();
    });

    it('refuses a bulk action turned off by disabled()', function (): void {
        Livewire::test(GatedActionsTable::class)
            ->set('selectedRows', [(string) $this->post->getKey()])
            ->call('executeBulkAction', 'disabled_purge')
            ->assertForbidden();

        expect(Post::whereKey($this->post->getKey())->exists())->toBeTrue();
    });

    it('runs a closure bulk action', function (): void {
        Livewire::test(GatedActionsTable::class)
            ->set('selectedRows', [(string) $this->post->getKey()])
            ->call('executeBulkAction', 'closure_purge');

        expect(Post::whereKey($this->post->getKey())->exists())->toBeFalse();
    });
});

// ── String / UUID primary keys ───────────────────────────────────────────────

describe('with a uuid primary key', function (): void {
    beforeEach(function (): void {
        Schema::create('uuid_posts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        $this->post = UuidPost::create(['title' => 'Published', 'status' => 'published']);
    });

    it('dispatches a top-level row action', function (): void {
        Livewire::test(UuidPostsTable::class)
            ->call('handleRowAction', 'delete', $this->post->getKey());

        expect(UuidPost::whereKey($this->post->getKey())->exists())->toBeFalse();
    });

    it('dispatches a grouped row action', function (): void {
        Livewire::test(UuidPostsTable::class)
            ->call('handleRowAction', 'archive', $this->post->getKey());

        expect($this->post->fresh()->getAttribute('status'))->toBe('archived');
    });

    it('hands the string key to the handler unchanged', function (): void {
        $component = Livewire::test(UuidPostsTable::class)
            ->call('handleRowAction', 'archive', $this->post->getKey());

        expect($component->get('received'))->toBe([(string) $this->post->getKey()]);
    });

    it('cannot reach a uuid row outside the table scope', function (): void {
        $draft = UuidPost::create(['title' => 'Draft', 'status' => 'draft']);

        Livewire::test(UuidPostsTable::class)
            ->call('handleRowAction', 'delete', $draft->getKey());

        expect(UuidPost::whereKey($draft->getKey())->exists())->toBeTrue();
    });

    it('renders a string-keyed table', function (): void {
        Livewire::test(UuidPostsTable::class)
            ->assertOk()
            ->assertSee('Published');
    });
});
