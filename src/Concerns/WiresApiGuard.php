<?php

namespace Splicewire\Beam\Accounts\Concerns;

use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Rushing\PermissionCascade\Contracts\CredentialScopeResolver;
use Rushing\Popcorn\Concerns\Chained;
use Splicewire\Beam\Accounts\Authorization\TokenAbilitiesScopeResolver;
use Splicewire\Beam\Accounts\BeamAccountsServiceProvider;

/**
 * One concern of {@see BeamAccountsServiceProvider}, contributed to its `boot` chain by the trait that
 * owns it rather than by a line in the provider's hand-written call block.
 *
 * ⚠️ TWO links in one chain from one trait — the seam and its enforcement are one concern and were
 * two adjacent lines in the deleted block. The `boot{TraitBasename}` convention cannot express this;
 * the attribute can.
 *
 * Order is DECLARED, never positional: `pint`'s Laravel preset sorts a class's `use` statements
 * alphabetically, so a chain resting on `use` position would be resequenced by a formatter.
 */
trait WiresApiGuard
{
    /**
     * Prepare the second door — a token `api` guard alongside Fortify's `web` guard —
     * but only wire it when a real consumer opts in via `api.enabled`. Default-off,
     * so the session/Inertia surface is untouched and no API is exposed.
     */
    #[Chained('boot', order: 60)]
    protected function bootApiGuardSeam(): void
    {
        if (! config('beam.accounts.api.enabled', false)) {
            return;
        }

        $name = config('beam.accounts.api.guard', 'api');

        config([
            "auth.guards.{$name}" => [
                'driver' => config('beam.accounts.api.driver', 'sanctum'),
                'provider' => config('beam.accounts.api.provider')
                    ?? config('auth.guards.'.config('beam.accounts.guard', 'web').'.provider', 'users'),
            ],
        ]);
    }

    /**
     * The scoped-PAT enforcement seam (ADR-0109; fleet ADR 0006). When a host opts in, source the
     * permission-cascade's credential-scope from the acting API token's abilities, so
     * `effective authority = token abilities ∩ user's live permissions` is applied at every Gate
     * decision through the cascade's credential-scope gate, which fails closed.
     *
     * With enforcement OFF a scoped token is REFUSED, never treated as unscoped (fleet ADR 0006 C5):
     * {@see TokenAbilitiesScopeResolver::refuseScopedTokensWhileUnenforced()} makes Sanctum reject a
     * bearer whose abilities are not `*`, so turning enforcement off cannot widen an existing scoped
     * token, a restored or imported row included. A session and a `*` token are unchanged. The default
     * is on (credential-scope 06, after every host's consumer proof); a host that publishes `false` gets this refusal.
     *
     * This binds the *scope source* only; the cascade owns the narrowing rule and takes no
     * Sanctum dependency. Bound in boot (after the cascade's register-time default) so this
     * override wins at request-time resolution.
     */
    #[Chained('boot', order: 70)]
    protected function bootApiGuardEnforcement(): void
    {
        TokenAbilitiesScopeResolver::refuseScopedTokensWhileUnenforced();
        // Again once every provider booted, so a callback a host sets in its own boot is composed under the veto, not
        // installed over it.
        $this->app->booted(fn () => TokenAbilitiesScopeResolver::refuseScopedTokensWhileUnenforced());

        if (! config('beam.accounts.api.scope_enforcement', false)) {
            return;
        }

        $this->app->singleton(CredentialScopeResolver::class, TokenAbilitiesScopeResolver::class);
    }
}
