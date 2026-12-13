<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * `add_kind_to_personal_access_tokens_table.php.stub` (credential-scope 03), rolled back (F4).
 *
 * up() no-ops on a `kind` the host already has, so down() cannot know whether this migration made the
 * column; it is a no-op, and the column outlives a rollback. The case that made this a defect: a host
 * whose own `kind` carries no `personal_access_tokens_kind_index` — the old down() dropped that index
 * unconditionally and the rollback threw.
 */
function kindMigration(): object
{
    return require __DIR__.'/../database/migrations/add_kind_to_personal_access_tokens_table.php.stub';
}

/** The token table every host held before the kind ALTER: create + provenance + last-four, no `kind`. */
function createPreKindTokensTable(): void
{
    Schema::dropIfExists('personal_access_tokens');

    Schema::create('personal_access_tokens', function (Blueprint $table): void {
        $table->id();
        $table->string('tokenable_type');
        $table->uuid('tokenable_id');
        $table->text('name');
        $table->string('token', 64)->unique();
        $table->string('last_four', 8)->nullable();
        $table->text('abilities')->nullable();
        $table->timestamp('last_used_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->string('provenance')->nullable();
        $table->timestamp('archived_at')->nullable();
        $table->timestamps();
    });
}

function kindIndexed(): bool
{
    return collect(Schema::getIndexes('personal_access_tokens'))
        ->contains(fn (array $index): bool => $index['columns'] === ['kind']);
}

function insertKindRow(string $name, ?string $kind): void
{
    DB::table('personal_access_tokens')->insert(array_filter([
        'tokenable_type' => 'user', 'tokenable_id' => (string) Str::uuid(), 'name' => $name,
        'token' => hash('sha256', $name), 'abilities' => '["*"]', 'kind' => $kind,
    ], fn ($value) => $value !== null));
}

it('adds a nullable, indexed kind, and a rollback leaves it for the guarded re-migrate', function () {
    createPreKindTokensTable();
    insertKindRow('legacy', null);

    kindMigration()->up();

    $column = collect(Schema::getColumns('personal_access_tokens'))->firstWhere('name', 'kind');

    expect($column)->not->toBeNull()
        ->and($column['nullable'])->toBeTrue()
        ->and(kindIndexed())->toBeTrue()
        ->and(DB::table('personal_access_tokens')->where('name', 'legacy')->value('kind'))->toBeNull();

    kindMigration()->down();

    expect(Schema::hasColumn('personal_access_tokens', 'kind'))->toBeTrue()
        ->and(kindIndexed())->toBeTrue();

    kindMigration()->up();

    expect(Schema::hasColumn('personal_access_tokens', 'kind'))->toBeTrue();
});

it('leaves a kind the host added by hand alone, on up() and on down()', function () {
    createPreKindTokensTable();
    Schema::table('personal_access_tokens', function (Blueprint $table): void {
        $table->string('kind', 64)->nullable()->index();
    });
    insertKindRow('hand', 'deploy');

    kindMigration()->up();
    kindMigration()->down();

    expect(Schema::hasColumn('personal_access_tokens', 'kind'))->toBeTrue()
        ->and(DB::table('personal_access_tokens')->where('name', 'hand')->value('kind'))->toBe('deploy');
});

it('rolls back without throwing on a host kind that lacks the expected index', function () {
    createPreKindTokensTable();
    Schema::table('personal_access_tokens', function (Blueprint $table): void {
        $table->string('kind', 64)->nullable();
    });
    insertKindRow('hand', 'deploy');

    kindMigration()->up();

    expect(kindIndexed())->toBeFalse();

    // The old down() ran dropIndex(['kind']) here and threw: the index it named was never made.
    kindMigration()->down();

    expect(Schema::hasColumn('personal_access_tokens', 'kind'))->toBeTrue()
        ->and(DB::table('personal_access_tokens')->where('name', 'hand')->value('kind'))->toBe('deploy');
});

it('does not fatal on a host that has no token table at all', function () {
    Schema::dropIfExists('personal_access_tokens');

    kindMigration()->up();
    kindMigration()->down();

    expect(Schema::hasTable('personal_access_tokens'))->toBeFalse();
});
