<?php

namespace Splicewire\Beam\Accounts\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Splicewire\Beam\Accounts\Models\Membership;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;

/**
 * The minimal membership surface: a single user's seat on a team — who they are, the
 * role they hold, and whether the seat is currently active.
 *
 * The reference implementation is {@see Membership}
 * (a row on beam's `memberships` table). The app's `TenantUser` aligns to these
 * semantics over its own `tenant_users` pivot (an `accepted_at`/`removed_at` seat).
 */
interface MembershipContract
{
    /**
     * The user this membership belongs to.
     */
    public function memberUser(): Authenticatable;

    /**
     * The registered role held on the team, or `null` when the stored key is no longer registered.
     *
     * ⚠️ **Null means "unparseable", and it means ONLY that.** Unlike {@see TeamContract::memberRole()},
     * which is asked about a user who may not be on the team at all and whose null is documented as
     * "not a member", this method is asked OF a seat that already exists — you are holding the row. So
     * a null here is never a statement about membership; {@see self::isActive()} remains the only
     * answer to "is this seat live", and it is unaffected.
     *
     * Stored strings are resolved through the open role registry, so a removed definition cannot
     * continue authorizing a membership and a newly registered definition can be returned here.
     */
    public function memberRole(): ?RoleDefinition;

    /**
     * True when the seat is currently active (accepted and not removed). Beam's simple
     * `memberships` row is always active; a host that models an invite/removed lifecycle
     * (the app's `tenant_users`) reports the real state.
     */
    public function isActive(): bool;
}
