<?php

declare(strict_types=1);

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\Models\UuidPost;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;

/**
 * The action base class had no test coverage at all, which is exactly how a
 * fluent API ends up accepting setters it silently discards. Everything here is
 * a contract the view and the dispatcher both depend on.
 */

// ── Names ─────────────────────────────────────────────────────────────────────

it('rejects an empty action name', function (): void {
    RowAction::make('');
})->throws(DataTableException::class, 'non-empty name');

it('rejects a whitespace-only action name', function (): void {
    RowAction::make("  \t ");
})->throws(DataTableException::class, 'non-empty name');

it('refuses to build the abstract base class', function (): void {
    Action::make('delete');
})->throws(DataTableException::class, 'is abstract');

it('keeps the name it was given', function (): void {
    expect(RowAction::make('force_delete')->getName())->toBe('force_delete');
});

// ── Labels ────────────────────────────────────────────────────────────────────

it('derives a readable label from the action name', function (string $name, string $expected): void {
    expect(RowAction::make($name)->getLabel())->toBe($expected);
})->with([
    ['delete', 'Delete'],
    ['force_delete', 'Force Delete'],
    ['soft-delete', 'Soft Delete'],
    ['posts.publish', 'Posts Publish'],
]);

it('keeps a deliberately empty label empty for icon-only buttons', function (): void {
    // The host app relies on this: ->label('')->icon('eye') is an icon button.
    expect(RowAction::make('show')->label('')->getLabel())->toBe('');
});

it('resolves the label lazily so a translation can win', function (): void {
    // Warm the group before adding lines, otherwise addLines() short-circuits
    // the loader and the shipped file never loads.
    Lang::get('datatable::datatable.confirm_title');
    Lang::addLines(['datatable.actions.publish_now' => 'Publish now'], 'en', 'datatable');

    $action = RowAction::make('publish_now');

    expect($action->getLabel())->toBe('Publish now');
});

it('falls back to the derived label when no translation exists', function (): void {
    expect(RowAction::make('zzz_unlikely_key')->getLabel())->toBe('Zzz Unlikely Key');
});

it('gives an icon-only action an accessible name', function (): void {
    $action = RowAction::make('force_delete')->label('')->icon('trash');

    expect($action->getAriaLabel())->toBe('Force Delete')
        ->and($action->getTooltip())->toBe('Force Delete');
});

it('prefers an explicit aria label and tooltip', function (): void {
    $action = RowAction::make('show')->label('')->ariaLabel('View post')->tooltip('Open the post');

    expect($action->getAriaLabel())->toBe('View post')
        ->and($action->getTooltip())->toBe('Open the post');
});

// ── Confirmation copy ─────────────────────────────────────────────────────────

it('does not require confirmation by default', function (): void {
    expect(RowAction::make('delete')->requiresConfirm())->toBeFalse();
});

it('uses the package translations for confirm copy it was not given', function (): void {
    $action = RowAction::make('delete')->confirm();

    expect($action->requiresConfirm())->toBeTrue()
        ->and($action->getConfirmTitle())->toBe(__('datatable::datatable.confirm_title'))
        ->and($action->getConfirmMessage())->toBe(__('datatable::datatable.confirm_message'))
        ->and($action->getConfirmButton())->toBe(__('datatable::datatable.confirm_button'))
        ->and($action->getCancelButton())->toBe(__('datatable::datatable.cancel_button'));
});

it('keeps explicit confirm copy', function (): void {
    $action = RowAction::make('delete')->confirm('Really?', 'Delete post', 'Do it', 'Back');

    expect($action->getConfirmMessage())->toBe('Really?')
        ->and($action->getConfirmTitle())->toBe('Delete post')
        ->and($action->getConfirmButton())->toBe('Do it')
        ->and($action->getCancelButton())->toBe('Back');
});

it('resolves confirm copy in the active locale', function (): void {
    Lang::get('datatable::datatable.confirm_title');
    Lang::addLines(['datatable.confirm_button' => 'Oui, continuer'], 'fr', 'datatable');
    app()->setLocale('fr');

    expect(RowAction::make('delete')->confirm()->getConfirmButton())->toBe('Oui, continuer');
});

it('accepts a multi-line confirm message', function (): void {
    $message = "Line one.\nLine two.";

    expect(RowAction::make('delete')->confirm($message)->getConfirmMessage())->toBe($message);
});

// ── isActionable() truth table ────────────────────────────────────────────────

it('is actionable by default', function (): void {
    $action = RowAction::make('delete');

    expect($action->isAuthorized(null))->toBeTrue()
        ->and($action->isVisible(null))->toBeTrue()
        ->and($action->isDisabled(null))->toBeFalse()
        ->and($action->isActionable(null))->toBeTrue();
});

it('walks the isActionable truth table', function (bool $authorize, bool $visible, bool $disabled, bool $expected): void {
    $action = RowAction::make('delete')
        ->authorize(fn (): bool => $authorize)
        ->visible(fn (): bool => $visible)
        ->disabled(fn (): bool => $disabled);

    expect($action->isActionable(new Post))->toBe($expected);
})->with([
    'all clear'       => [true, true, false, true],
    'unauthorized'    => [false, true, false, false],
    'hidden'          => [true, false, false, false],
    'disabled'        => [true, true, true, false],
    'hidden+denied'   => [false, false, false, false],
    'disabled+denied' => [false, true, true, false],
]);

it('passes the row to every predicate', function (): void {
    $post = Post::forceCreate(['title' => 'Locked', 'status' => 'published']);
    $seen = [];

    $action = RowAction::make('delete')
        ->authorize(function (mixed $row) use (&$seen): bool {
            $seen['authorize'] = $row;

            return true;
        })
        ->visible(function (mixed $row) use (&$seen): bool {
            $seen['visible'] = $row;

            return true;
        })
        ->disabled(function (mixed $row) use (&$seen): bool {
            $seen['disabled'] = $row;

            return false;
        });

    $action->isActionable($post);

    expect($seen['authorize'])->toBe($post)
        ->and($seen['visible'])->toBe($post)
        ->and($seen['disabled'])->toBe($post);
});

it('consults a gate ability with the row', function (): void {
    $post = Post::forceCreate(['title' => 'Gated', 'status' => 'published']);

    Gate::define('destroy-post', fn (mixed $user, mixed $row = null): bool => $row instanceof Post);

    expect(RowAction::make('delete')->can('destroy-post')->isAuthorized($post))->toBeTrue();
});

it('denies when the gate denies', function (): void {
    $post = Post::forceCreate(['title' => 'Gated', 'status' => 'published']);

    Gate::define('destroy-post', fn (mixed $user, mixed $row = null): bool => false);

    $action = RowAction::make('delete')->can('destroy-post');

    expect($action->isAuthorized($post))->toBeFalse()
        ->and($action->isActionable($post))->toBeFalse();
});

it('fails closed when a row-scoped ability gets no row', function (): void {
    // The gate would allow, but with no resolved row there is nothing to
    // authorize against, so the only safe answer is no.
    Gate::define('destroy-post', fn (mixed $user, mixed $row = null): bool => true);

    $action = RowAction::make('delete')->can('destroy-post');

    expect($action->isAuthorized(null))->toBeFalse()
        ->and($action->isActionable(null))->toBeFalse();
});

it('allows a table-wide gate with no row when passRow is off', function (): void {
    Gate::define('manage-posts', fn (mixed $user = null): bool => true);

    expect(BulkAction::make('purge')->can('manage-posts', passRow: false)->isAuthorized(null))->toBeTrue();
});

it('does not consult the gate once an authorize closure has denied', function (): void {
    $gateCalls = 0;

    Gate::define('destroy-post', function (mixed $user, mixed $row = null) use (&$gateCalls): bool {
        $gateCalls++;

        return true;
    });

    $action = RowAction::make('delete')->authorize(fn (): bool => false)->can('destroy-post');

    expect($action->isAuthorized(new Post))->toBeFalse()
        ->and($gateCalls)->toBe(0);
});

it('exposes aria-disabled only while the action is disabled', function (): void {
    expect(RowAction::make('delete')->getAriaDisabled(null))->toBeNull()
        ->and(RowAction::make('delete')->disabled(fn (): bool => true)->getAriaDisabled(null))->toBe('true');
});

// ── URLs ──────────────────────────────────────────────────────────────────────

it('has no url until one is configured', function (): void {
    $action = RowAction::make('show');

    expect($action->resolveUrl(new Post))->toBeNull()
        ->and($action->hasUrl(new Post))->toBeFalse();
});

it('accepts both a string and a closure url on every linkable action', function (string $class): void {
    /** @var class-string<RowAction|HeaderAction> $class */
    expect($class::make('show')->url('/posts/1')->resolveUrl(null))->toBe('/posts/1')
        ->and($class::make('show')->url(fn (): string => '/posts/2')->resolveUrl(null))->toBe('/posts/2');
})->with([RowAction::class, HeaderAction::class]);

it('keeps urlUsing() working as an alias', function (): void {
    expect(HeaderAction::make('create')->urlUsing(fn (): string => '/create')->resolveUrl())->toBe('/create');
});

it('rejects an unsafe url scheme', function (string $url): void {
    $action = RowAction::make('open')->url(fn (): string => $url);

    expect($action->resolveUrl(new Post))->toBeNull()
        ->and($action->hasUrl(new Post))->toBeFalse();
})->with([
    'javascript'         => ['javascript:alert(document.cookie)'],
    'mixed case'         => ['JaVaScRiPt:alert(1)'],
    'leading whitespace' => ['  javascript:alert(1)'],
    'embedded tab'       => ["java\tscript:alert(1)"],
    'embedded newline'   => ["java\nscript:alert(1)"],
    'null byte'          => ["javascript\0:alert(1)"],
    'data uri'           => ['data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg=='],
    'vbscript'           => ['vbscript:msgbox(1)'],
    'file'               => ['file:///etc/passwd'],
]);

it('allows the navigational url schemes', function (string $url): void {
    expect(RowAction::make('open')->url($url)->resolveUrl(new Post))->toBe($url);
})->with([
    ['https://example.test/posts/1'],
    ['http://example.test/posts/1'],
    ['mailto:someone@example.test'],
    ['tel:+15550100'],
    ['/relative/path?x=1#frag'],
    ['?only=query'],
    ['#fragment'],
]);

it('rejects a url closure that returns something unusable', function (mixed $returned): void {
    expect(RowAction::make('open')->url(fn (): mixed => $returned)->resolveUrl(new Post))->toBeNull();
})->with([
    'null'         => [null],
    'array'        => [['/a', '/b']],
    'empty string' => [''],
    'whitespace'   => ['   '],
]);

it('opens in a new tab only when asked', function (): void {
    expect(RowAction::make('show')->isNewTab())->toBeFalse()
        ->and(RowAction::make('show')->newTab()->isNewTab())->toBeTrue()
        ->and(RowAction::make('show')->newTab(false)->isNewTab())->toBeFalse()
        ->and(HeaderAction::make('create')->newTab()->isNewTab())->toBeTrue();
});

it('never reports a new tab for an action that cannot link', function (): void {
    // No public newTab() on these: a setter with no meaning is worse than none.
    expect(BulkAction::make('purge')->isNewTab())->toBeFalse()
        ->and(ActionGroup::make('more')->isNewTab())->toBeFalse()
        ->and(method_exists(BulkAction::class, 'newTab'))->toBeFalse()
        ->and(method_exists(ActionGroup::class, 'newTab'))->toBeFalse();
});

// ── Routes (including non-integer keys) ───────────────────────────────────────

it('builds a route url from the row', function (): void {
    Route::get('/posts/{post}', fn (): string => 'ok')->name('posts.show');

    $post = Post::forceCreate(['title' => 'Routed', 'status' => 'published']);

    expect(RowAction::make('show')->route('posts.show', 'post')->resolveUrl($post))
        ->toBe(route('posts.show', ['post' => $post->getKey()]));
});

it('builds a route url from a string primary key', function (): void {
    Route::get('/uuid-posts/{post}', fn (): string => 'ok')->name('uuid.show');

    $post = new UuidPost(['title' => 'Uuid']);
    $post->setAttribute('id', '9f1c0d2e-6b3a-4f5c-8d7e-0a1b2c3d4e5f');

    expect(RowAction::make('show')->route('uuid.show', 'post')->resolveUrl($post))
        ->toContain('9f1c0d2e-6b3a-4f5c-8d7e-0a1b2c3d4e5f');
});

it('reads the model primary key when no model key was named', function (): void {
    Route::get('/keyed/{record}', fn (): string => 'ok')->name('keyed.show');

    $model = new class extends Illuminate\Database\Eloquent\Model
    {
        public $incrementing = false;

        protected $table = 'posts';

        protected $primaryKey = 'reference';

        protected $keyType = 'string';

        protected $guarded = [];
    };

    $model->setAttribute('reference', 'REF-42');

    expect(RowAction::make('show')->route('keyed.show', 'record')->resolveUrl($model))
        ->toContain('REF-42');
});

it('reads a named model key in preference to the primary key', function (): void {
    Route::get('/slugged/{post}', fn (): string => 'ok')->name('slug.show');

    $post = Post::forceCreate(['title' => 'Slugged', 'status' => 'published', 'category' => 'news']);

    expect(RowAction::make('show')->route('slug.show', 'post', 'category')->resolveUrl($post))
        ->toContain('news');
});

it('renders no link when the row has no key to route to', function (): void {
    Route::get('/posts/{post}', fn (): string => 'ok')->name('posts.show');

    $action = RowAction::make('show')->route('posts.show', 'post');

    // A missing route parameter is an exception thrown while rendering a row.
    expect($action->resolveUrl(null))->toBeNull()
        ->and($action->hasUrl(null))->toBeFalse()
        ->and($action->resolveUrl(new Post))->toBeNull();
});

it('merges extra route parameters', function (): void {
    Route::get('/posts/{post}/edit', fn (): string => 'ok')->name('posts.edit');

    $post = Post::forceCreate(['title' => 'Routed', 'status' => 'published']);

    $url = RowAction::make('edit')
        ->route('posts.edit', 'post')
        ->routeParameters(['from' => 'table'])
        ->resolveUrl($post);

    expect($url)->toContain('from=table');
});

// ── Livewire target plumbing ──────────────────────────────────────────────────

it('shares one livewire target implementation across every dispatchable action', function (string $class): void {
    /** @var class-string<Action> $class */
    $action = $class::make('run')->action('handleIt');

    expect($action->getLivewireAction())->toBe('handleIt')
        ->and($action->isLivewireAction())->toBeTrue();
})->with([RowAction::class, HeaderAction::class, BulkAction::class]);

it('reports no livewire target when none was set', function (): void {
    expect(RowAction::make('show')->isLivewireAction())->toBeFalse()
        ->and(RowAction::make('show')->getLivewireAction())->toBeNull();
});

it('keeps the bulk-action specific api', function (): void {
    $action = BulkAction::make('purge')->deselectAfter(false)->actionUsing(fn (array $ids): null => null);

    expect($action->shouldDeselectAfter())->toBeFalse()
        ->and($action->getActionUsing())->toBeInstanceOf(Closure::class)
        ->and(BulkAction::make('purge')->shouldDeselectAfter())->toBeTrue();
});

// ── Name indexing / duplicate rejection ───────────────────────────────────────

it('indexes an action list by name', function (): void {
    $index = Action::indexByName([
        RowAction::make('edit')->action('editRow'),
        RowAction::make('delete')->action('deleteRow'),
    ]);

    expect(array_keys($index))->toBe(['edit', 'delete'])
        ->and($index['edit'])->toBeInstanceOf(RowAction::class);
});

it('descends into a group when indexing', function (): void {
    $index = Action::indexByName([
        RowAction::make('edit')->action('editRow'),
        ActionGroup::make('more')->actions([RowAction::make('archive')->action('archiveRow')]),
    ]);

    // The group itself dispatches nothing, so it is not indexed, but its name
    // still takes part in the uniqueness check.
    expect(array_keys($index))->toBe(['edit', 'archive']);
});

it('rejects two actions sharing a name', function (): void {
    Action::indexByName([
        RowAction::make('delete')->label('Archive')->action('softDelete'),
        RowAction::make('delete')->label('Delete permanently')->action('forceDelete'),
    ]);
})->throws(DataTableException::class, 'Duplicate action name [delete]');

it('rejects a grouped action that shadows a top-level one', function (): void {
    // Two buttons, distinct labels, one handler: whichever the dispatcher finds
    // first wins, so the button the user clicked is not what runs.
    Action::indexByName([
        RowAction::make('delete')->label('Archive')->action('softDelete'),
        ActionGroup::make('more')->actions([
            RowAction::make('delete')->label('Delete permanently')->action('forceDelete'),
        ]),
    ]);
})->throws(DataTableException::class, 'Duplicate action name [delete]');

it('rejects an action whose name collides with a group name', function (): void {
    Action::indexByName([
        RowAction::make('more')->action('moreRow'),
        ActionGroup::make('more')->actions([RowAction::make('archive')->action('archiveRow')]),
    ]);
})->throws(DataTableException::class, 'Duplicate action name [more]');

it('rejects a non-action member of an action list', function (): void {
    /** @phpstan-ignore-next-line intentional misuse */
    Action::indexByName(['delete']);
})->throws(DataTableException::class, 'may only contain');

// ── Backward compatibility ────────────────────────────────────────────────────

it('keeps the host application fluent chains working verbatim', function (): void {
    Route::get('/users/{user}', fn (): string => 'ok')->name('users.show');
    Route::get('/users/create', fn (): string => 'ok')->name('users.create');

    $row = RowAction::make('show')
        ->label('')
        ->icon('eye')
        ->class('dt-btn dt-btn--sm dt-btn--info')
        ->route('users.show', 'user')
        ->confirm('Sure?')
        ->action('deleteRow');

    $header = HeaderAction::make('create')
        ->label('Add User')
        ->icon('plus-circle')
        ->url(route('users.create'));

    $bulk = BulkAction::make('bulkDelete')->confirm('Sure?')->action('bulkDelete');

    $group = ActionGroup::make('more')->actions([RowAction::make('archive')->action('archiveRow')]);

    expect($row->getLabel())->toBe('')
        ->and($row->getIcon())->toBe('eye')
        ->and($row->getClass())->toBe('dt-btn dt-btn--sm dt-btn--info')
        ->and($row->getLivewireAction())->toBe('deleteRow')
        ->and($row->requiresConfirm())->toBeTrue()
        ->and($header->getLabel())->toBe('Add User')
        ->and($header->resolveUrl())->toBe(route('users.create'))
        ->and($bulk->getLivewireAction())->toBe('bulkDelete')
        ->and($bulk->requiresConfirm())->toBeTrue()
        ->and($group->getActions())->toHaveCount(1);
});
