<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra tables the filter suites need on top of tests/TestCase.php's schema:
 * date and datetime columns, soft deletes (including a custom DELETED_AT), a
 * model with no soft deletes at all, and a many-to-many relation.
 */
final class FilterSchema
{
    public static function create(): void
    {
        Schema::create('filter_authors', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('filter_tags', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('filter_post_tag', static function (Blueprint $table): void {
            $table->foreignId('filterable_post_id');
            $table->foreignId('filterable_tag_id');
        });

        Schema::create('filter_posts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('filterable_author_id')->nullable();
            $table->foreignId('editor_id')->nullable();
            $table->string('title');
            $table->string('status')->default('draft');
            $table->string('category')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->float('rating')->default(0);
            $table->boolean('is_published')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plain_posts', static function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('status')->default('draft');
        });
    }
}
