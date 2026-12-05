<?php

namespace Splicewire\Beam\Accounts\Teams;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\Permission\PermissionRegistrar;
use Splicewire\Beam\Accounts\Authorization\TeamMemberDecisions;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Localization\AccountError;
use Splicewire\Beam\Accounts\Models\Invitation;
use Splicewire\Beam\Accounts\Models\Membership;
use Splicewire\Beam\Accounts\Models\Team;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;

/**
 * The multi-member lifecycle over a single-DB team: invite → accept → change role
 * → remove → list. Everything is owner-gated and scoped by team_id (spatie's
 * configurable team key handles the role scoping). No physical tenancy — that stays
 * an opt-in isolation layer above this model.
 */
class TeamMembers
{
    public function __construct(protected TeamProvisioner $provisioner) {}

    public function invite(Team $team, Authenticatable $actor, string $email, Role|RoleDefinition|string $role = 'member'): Invitation
    {
        $this->assertOwner($team, $actor);

        $role = $this->definition($role);

        if (! $role->invitable) {
            throw new \Splicewire\Beam\Accounts\Localization\AccountAuthorizationException(AccountError::RoleNotInvitable, ['role' => $role->key]);
        }

        return Invitation::updateOrCreate(
            ['team_id' => $team->getKey(), 'email' => $email],
            ['role' => $role->key, 'token' => (string) Str::uuid()],
        );
    }

    /**
     * Redeem an invitation for a user, turning it into a real membership.
     */
    public function accept(Invitation $invitation, Authenticatable $user): Membership
    {
        $role = app(RoleDefinitionRegistry::class)->get((string) $invitation->role);
        if ($role === null) {
            throw new InvalidArgumentException("Invitation role [{$invitation->role}] is not registered in [beam.accounts.roles.definitions].");
        }

        $membership = $this->provisioner->addMember($user, $invitation->team, $role);

        $invitation->delete();

        return $membership;
    }

    public function changeRole(Team $team, Authenticatable $actor, Authenticatable $member, Role|RoleDefinition|string $role): Membership
    {
        $this->assertOwner($team, $actor);

        $role = $this->definition($role);
        if (! $role->assignable) {
            throw new \Splicewire\Beam\Accounts\Localization\AccountAuthorizationException(AccountError::RoleNotAssignable, ['role' => $role->key]);
        }

        $membership = Membership::where('team_id', $team->getKey())
            ->where('user_id', $member->getKey())
            ->firstOrFail();

        $membership->update(['role' => $role->key]);
        $this->provisioner->syncSpatieRole($member, $team, $role);

        return $membership;
    }

    public function remove(Team $team, Authenticatable $actor, Authenticatable $member): void
    {
        $this->assertOwner($team, $actor);

        if ($team->user_id == $member->getKey()) {
            throw new \Splicewire\Beam\Accounts\Localization\AccountAuthorizationException(AccountError::RemoveOwner);
        }

        Membership::where('team_id', $team->getKey())
            ->where('user_id', $member->getKey())
            ->delete();

        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($team->getKey());
        $member->syncRoles([]);
        $registrar->setPermissionsTeamId($previous);
    }

    /**
     * @return Collection<int, Membership>
     */
    public function members(Team $team): Collection
    {
        return $team->memberships()->with('user')->get();
    }

    protected function assertOwner(Team $team, Authenticatable $actor): void
    {
        $isOwner = $team->user_id == $actor->getKey()
            || Membership::where('team_id', $team->getKey())
                ->where('user_id', $actor->getKey())
                ->where('role', 'owner')
                ->exists();

        if (! $isOwner) {
            throw new \Splicewire\Beam\Accounts\Localization\AccountAuthorizationException(AccountError::TeamManageRequired);
        }

        // An owner check outside the Gate: a scoped credential also carries `manageMembers`' names (credential-scope 07).
        TeamMemberDecisions::authorize($actor, TeamMemberDecisions::MANAGE, $team);
    }

    private function definition(Role|RoleDefinition|string $role): RoleDefinition
    {
        if ($role instanceof RoleDefinition) {
            return $role;
        }

        return app(RoleDefinitionRegistry::class)->require($role instanceof Role ? $role->value : $role);
    }
}
