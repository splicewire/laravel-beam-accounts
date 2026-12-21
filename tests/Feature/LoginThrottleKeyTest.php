<?php

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;

/*
 * Fortify advisory PKSA-z1cq-bhzt-f8td (fixed in 1.45): a login throttle keyed by the typed username is bypassed with
 * characters the database collation ignores. Every spelling gets a fresh bucket while all of them reach one account.
 * The package registers its own `login` limiter (WiresFortify::bootFortify), and the token login route uses it
 * (routes/api-v1-auth.php), so raising Fortify alone does not repair it: the limiter must key by the resolved account,
 * through Fortify's LoginRateLimiter::throttleKeyFor, so that every spelling of one account shares one bucket.
 *
 * The suite's SQLite database compares bytes, so the provider below stands in for such a collation: it gives U+200B
 * (zero width space) no weight, as a Unicode collation does.
 */

class CollationIgnoringUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials)
    {
        return parent::retrieveByCredentials(array_map(
            fn (mixed $value): mixed => is_string($value) ? str_replace("\u{200B}", '', $value) : $value,
            $credentials,
        ));
    }
}

beforeEach(function () {
    Auth::provider('collation-ignoring', fn ($app, array $config) => new CollationIgnoringUserProvider($app['hash'], $config['model']));
    config(['auth.providers.users.driver' => 'collation-ignoring']);
    Auth::forgetGuards();

    User::create(['name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'password-1234']);
});

function throttledLoginRequest(string $email): Request
{
    return Request::create('/api/v1/login', 'POST', ['email' => $email, 'password' => 'wrong-password'], server: ['REMOTE_ADDR' => '203.0.113.7']);
}

it('keys two spellings of one account to one bucket in the registered login limiter', function () {
    $limiter = RateLimiter::limiter('login');

    $plain = $limiter(throttledLoginRequest('ada@example.test'));
    $spelled = $limiter(throttledLoginRequest("ada\u{200B}@example.test"));

    expect($plain->key)->toBe($spelled->key)
        ->and($plain->maxAttempts)->toBe(5);
});

it('keeps unknown addresses in their own buckets', function () {
    $limiter = RateLimiter::limiter('login');

    expect($limiter(throttledLoginRequest('nobody@example.test'))->key)
        ->not->toBe($limiter(throttledLoginRequest('ada@example.test'))->key);
});

it('throttles the token login route by account, whichever spelling arrives', function () {
    Route::prefix('api/v1')->name('api.v1.')->middleware(['api'])->group(fn () => Route::splicewireAccountsAuthV1());
    Route::getRoutes()->refreshNameLookups();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/login', ['email' => 'ada@example.test', 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/v1/login', ['email' => "ada\u{200B}@example.test", 'password' => 'wrong-password'])
        ->assertTooManyRequests();
});
