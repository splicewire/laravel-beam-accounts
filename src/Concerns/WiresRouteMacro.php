<?php

namespace Splicewire\Beam\Accounts\Concerns;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Rushing\Popcorn\Concerns\Chained;
use Splicewire\Beam\Accounts\BeamAccountsServiceProvider;
use Splicewire\Beam\Accounts\Routing\AccountsRoutes;

/**
 * One concern of {@see BeamAccountsServiceProvider}, contributed to its `boot` chain by the trait that
 * owns it rather than by a line in the provider's hand-written call block.
 *
 * Order is DECLARED, never positional: `pint`'s Laravel preset sorts a class's `use` statements
 * alphabetically, so a chain resting on `use` position would be resequenced by a formatter.
 */
trait WiresRouteMacro
{
    /**
     * Register the settings surface under a macro so a host can mount it wherever
     * it likes; the default boot mounts it for you unless `register_routes` is off.
     */
    #[Chained('boot', order: 30)]
    protected function bootRouteMacro(): void
    {
        Route::macro('splicewireAccountRoutes', function () {
            $config = config('beam.accounts.routes');

            Route::prefix($config['prefix'] ?? 'settings')
                ->middleware($config['middleware'] ?? ['web', 'auth'])
                // ⚠️ `dirname(__DIR__, 2)`, not `__DIR__.'/..'`: this lives in src/Concerns/, one level deeper
                // than the provider it was extracted from, so a `__DIR__`-relative path silently resolves
                // one directory short. php -l passes and only a runtime read fails.
                ->group(dirname(__DIR__, 2).'/routes/account.php');
        });

        /**
         * Getting onto a team — the `teams.create` page + `CreateTeam` op, the emailed
         * `invitations.accept` page + `RedeemInvitation` op (`routes/teams.php`).
         *
         * Auto-mounted alongside the settings surface when `register_routes` and `teams.pages` are on; a host that turns
         * that off calls it from its own route file, OUTSIDE any `auth` group, because the accept page
         * must open for a guest. `$middleware` guards the three signed-in routes (default: the settings
         * middleware, `web` + `auth`), `$guestMiddleware` the accept page (default: `web`).
         */
        Route::macro('splicewireTeamRoutes', function (?array $middleware = null, ?array $guestMiddleware = null) {
            $authMiddleware = $middleware ?? (array) config('beam.accounts.routes.middleware', ['web', 'auth']);
            $guestMiddleware ??= ['web'];

            require dirname(__DIR__, 2).'/routes/teams.php';
        });

        /**
         * The account-tier REST survivors — tokens (reveal-once mint + lifecycle), members
         * (role change + remove) and invitations (send/resend/revoke).
         *
         * A MACRO ONLY — unlike `splicewireAccountRoutes()` above, nothing in this package calls it.
         * `routes/account-api.php`'s header carries the two reasons; the short one is that
         * `~/Herd/splicewire-app` already mounts this family under the same route NAMES from its own
         * route file, and a package that registered them unconditionally would decide by provider
         * order which one that host serves.
         *
         * The host supplies the prefix and the middleware, because both are facts about an exposure
         * that mints bearer credentials. Defaults reproduce the flagship's own mount
         * (`beam/accounts`, session `web` + `auth`), so a starter can call it bare.
         */
        Route::macro('splicewireAccountApiRoutes', function (?string $prefix = null, ?array $middleware = null) {
            $middleware ??= (array) config('beam.accounts.routes.middleware', ['web', 'auth']);

            Route::middleware($middleware)->group(function () use ($prefix): void {
                if ($prefix === null) {
                    // Legacy names (beam.accounts.*) at the package root; the new export is AccountsRoutes::mount() (13c amend).
                    AccountsRoutes::mountLegacy();

                    return;
                }
                // Explicit legacy exposure remains until the owner-authorized contract stage.
                Route::prefix($prefix)->name('beam.accounts.')->group(dirname(__DIR__, 2).'/routes/account-api.php');
            });
        });

        /*
         * The accounts api/v1 surface (tower-is-splicewire D5′), as three per-capability INERT macros: no prefix, no name
         * prefix and no guard of their own, because each half lives in a different host group. At the flagship that is the
         * guest central group, the signed-in central group (`auth:sanctum`) and the tenant group. The package mounts none of
         * them. Each one loads its route file through the one loader below.
         */
        // Every capability passes through this one loader (a plain closure: a macro closure is bound to the Router, so
        // `static::` inside one would resolve against the Router, not this trait).
        $requireApiV1Routes = function (string $file): void {
            require dirname(__DIR__, 2).'/routes/'.$file;
        };

        // The fallback login limiter's account bucket, keyed as Fortify's LoginRateLimiter keys it (advisory
        // PKSA-z1cq-bhzt-f8td): by the account the token login's Auth::attempt would reach (default guard, `email`), so
        // spellings the database collation folds together share one bucket. An unknown address keeps email|ip.
        $loginAccountKey = function (Request $request): string {
            $email = $request->input('email');
            $guard = Auth::guard();
            $provider = method_exists($guard, 'getProvider') ? $guard->getProvider() : null;
            $user = null;
            if (is_string($email) && $email !== '' && $provider !== null) {
                try {
                    $user = $provider->retrieveByCredentials(['email' => $email]);
                } catch (QueryException) {
                    $user = null;
                }
            }

            return $user !== null
                ? 'user:'.$user->getAuthIdentifier().'|'.$request->ip()
                : 'email:'.Str::transliterate(Str::lower(is_string($email) ? $email : '')).'|'.$request->ip();
        };

        Route::macro('splicewireAccountsAuthV1', function () use ($requireApiV1Routes, $loginAccountKey) {
            // The guest routes carry their own per-route throttles (each verb's brute-force ceiling is part of its
            // contract). A host defines those limiters; a host that has not gets these defaults, never overriding its own.
            $defaults = [
                'login' => fn (Request $request) => [
                    Limit::perMinute((int) config('auth.login_throttle.email_ip', 5))->by($loginAccountKey($request)),
                    Limit::perMinute((int) config('auth.login_throttle.ip', 20))->by('login-ip:'.$request->ip()),
                ],
                'password-reset' => fn (Request $request) => Limit::perMinute((int) config('auth.password_reset_throttle', 6))
                    ->by('pwreset:'.$request->ip()),
                'passkey' => fn (Request $request) => Limit::perMinute((int) config('auth.passkey_throttle', 30))
                    ->by('passkey:'.$request->ip()),
            ];
            foreach ($defaults as $name => $limit) {
                if (RateLimiter::limiter($name) === null) {
                    RateLimiter::for($name, $limit);
                }
            }

            $requireApiV1Routes('api-v1-auth.php');
        });

        Route::macro('splicewireAccountsSessionV1', fn () => $requireApiV1Routes('api-v1-session.php'));

        // Interim bridge for a host whose existing entry door is Fortify/session-authenticated. Kept separate from
        // the bearer-authenticated session surface so the host must deliberately place it behind `web` + `auth`.
        Route::macro('splicewireAccountsSessionTokenV1', fn () => $requireApiV1Routes('api-v1-session-token.php'));

        Route::macro('splicewireAccountsMeV1', fn () => $requireApiV1Routes('api-v1-me.php'));

        // OAuth sign-in through the account doors (purchase-walkthrough M10): mounted only for the providers
        // `beam.accounts.doors.oauth.providers` declares. None declared, nothing mounts: a closed door registers no route.
        Route::macro('splicewireAccountsOAuth', function () {
            $providers = array_values(array_filter((array) config('beam.accounts.doors.oauth.providers', []), 'is_string'));

            if ($providers === []) {
                return;
            }

            $pattern = implode('|', array_map(fn (string $p) => preg_quote($p, '/'), $providers));

            Route::get('auth/{provider}/redirect', [\Splicewire\Beam\Accounts\Http\Controllers\OAuthController::class, 'handleRedirect'])
                ->where('provider', $pattern)->name('oauth.redirect');
            Route::get('auth/{provider}/callback', [\Splicewire\Beam\Accounts\Http\Controllers\OAuthController::class, 'handleCallback'])
                ->where('provider', $pattern)->name('oauth.callback');
        });
    }
}
