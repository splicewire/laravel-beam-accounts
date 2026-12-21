<?php

namespace Splicewire\Beam\Accounts\Tests\Feature;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Splicewire\Beam\Accounts\Tests\Fixtures\CollationIgnoringUserProvider;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;
use Splicewire\Beam\Accounts\Tests\TestCase;

/*
 * The macro's fallback `login` limiter (WiresRouteMacro, splicewireAccountsAuthV1) is the one a host gets when it keeps
 * `bootstrap_fortify` off and defines no `login` limiter of its own. Like the Fortify one (LoginThrottleKeyTest), its
 * account bucket must key by the account the request resolves to (advisory PKSA-z1cq-bhzt-f8td), while keeping its
 * configured ceilings, its separate per-IP bucket, and any limiter the host defined.
 *
 * This environment selects the fallback: Fortify bootstrapping is off before boot, so bootFortify registers nothing.
 * The ceilings are set away from their defaults so the test sees that the configured ones are kept.
 */
class FallbackLoginThrottleKeyTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('beam.accounts.bootstrap_fortify', false);
        $app['config']->set('auth.login_throttle.email_ip', 3);
        $app['config']->set('auth.login_throttle.ip', 7);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Auth::provider('collation-ignoring', fn ($app, array $config) => new CollationIgnoringUserProvider($app['hash'], $config['model']));
        config(['auth.providers.users.driver' => 'collation-ignoring']);
        Auth::forgetGuards();

        User::create(['name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'password-1234']);
    }

    private function mountAuthV1(): void
    {
        Route::prefix('api/v1')->name('api.v1.')->middleware(['api'])->group(fn () => Route::splicewireAccountsAuthV1());
        Route::getRoutes()->refreshNameLookups();
    }

    /** @return list<Limit> */
    private function loginLimits(string $email): array
    {
        $produced = (RateLimiter::limiter('login'))(Request::create('/api/v1/login', 'POST',
            ['email' => $email, 'password' => 'wrong-password'], server: ['REMOTE_ADDR' => '203.0.113.7']));

        return $produced instanceof Limit ? [$produced] : $produced;
    }

    public function test_the_fallback_is_the_registered_login_limiter_and_keys_its_account_bucket_by_account(): void
    {
        $this->assertNull(RateLimiter::limiter('login'), 'Fortify bootstrapping is off, so nothing registered a login limiter before the mount');

        $this->mountAuthV1();

        [$account, $ip] = $this->loginLimits('ada@example.test');
        [$spelledAccount, $spelledIp] = $this->loginLimits("ada\u{200B}@example.test");
        [$unknownAccount, $unknownIp] = $this->loginLimits('nobody@example.test');

        $this->assertSame([3, 7], [$account->maxAttempts, $ip->maxAttempts], 'the configured ceilings are kept');
        $this->assertSame($account->key, $spelledAccount->key, 'two spellings of one account share one account bucket');
        $this->assertNotSame($account->key, $unknownAccount->key, 'an unknown address keeps its own account bucket');
        $this->assertSame($ip->key, $spelledIp->key);
        $this->assertSame($ip->key, $unknownIp->key, 'the per-IP bucket is separate, shared by every address from one IP');
        $this->assertNotSame($account->key, $ip->key);
    }

    public function test_the_token_login_route_enforces_the_account_bucket_before_the_controller_runs(): void
    {
        $this->mountAuthV1();

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/v1/login', ['email' => 'ada@example.test', 'password' => 'wrong-password'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/login', ['email' => "ada\u{200B}@example.test", 'password' => 'wrong-password'])
            ->assertTooManyRequests();
    }

    public function test_the_token_login_route_keeps_the_separate_per_ip_bucket(): void
    {
        $this->mountAuthV1();

        foreach (range(1, 7) as $attempt) {
            $this->postJson('/api/v1/login', ['email' => "nobody{$attempt}@example.test", 'password' => 'wrong-password'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/login', ['email' => 'nobody8@example.test', 'password' => 'wrong-password'])
            ->assertTooManyRequests();
    }

    public function test_a_host_defined_login_limiter_is_still_kept(): void
    {
        RateLimiter::for('login', fn () => Limit::perMinute(1)->by('host'));

        $this->mountAuthV1();

        $this->assertSame([1], array_map(fn (Limit $limit) => $limit->maxAttempts, $this->loginLimits('ada@example.test')));
        $this->assertSame('host', $this->loginLimits('ada@example.test')[0]->key);
    }
}
