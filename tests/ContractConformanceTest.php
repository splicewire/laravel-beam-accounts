<?php

use Splicewire\Beam\Accounts\Contracts\MembershipContract;
use Splicewire\Beam\Accounts\Contracts\TeamContract;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Fortify\CreateNewUser;
use Splicewire\Beam\Accounts\Models\Membership;
use Splicewire\Beam\Accounts\Models\Team;
use Splicewire\Beam\Accounts\Teams\TeamProvisioner;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;

beforeEach(function () {
    $this->owner = app(CreateNewUser::class)->create([
        'name' => 'Owner',
        'email' => 'owner@example.test',
        'password' => 'password-1234',
        'passwordConfirmation' => 'password-1234',
    ]);
    // A team-of-one, provisioned explicitly: registration provisions no team (purchase-walkthrough M10).
    app(TeamProvisioner::class)->personalTeamFor($this->owner);
    $this->owner = $this->owner->fresh();
    $this->team = $this->owner->personalTeam();
    $this->member = User::create(['name' => 'Member', 'email' => 'member@example.test', 'password' => 'password-1234']);
});

it('makes the concrete Team the reference implementation of TeamContract', function () {
    expect($this->team)->toBeInstanceOf(TeamContract::class);
});

it('makes the concrete Membership implement MembershipContract', function () {
    $membership = Membership::where('team_id', $this->team->getKey())->firstOrFail();

    expect($membership)->toBeInstanceOf(MembershipContract::class)
        ->and($membership->memberUser()->getKey())->toBe($this->owner->getKey())
        ->and($membership->memberRole()?->key)->toBe('owner')
        ->and($membership->isActive())->toBeTrue();
});

it('exposes the team surface through the contract methods', function () {
    /** @var TeamContract $team */
    $team = $this->team;

    expect($team->teamKey())->toBe($this->team->getKey())
        ->and($team->hasMember($this->owner))->toBeTrue()
        ->and($team->hasMember($this->member))->toBeFalse()
        ->and($team->memberRole($this->owner)?->key)->toBe('owner')
        ->and($team->memberRole($this->member))->toBeNull();

    // assignMember is idempotent and updates an existing seat's role.
    $team->assignMember($this->member, app(Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry::class)->require('member'));
    expect($team->hasMember($this->member))->toBeTrue()
        ->and($team->memberRole($this->member)?->key)->toBe('member');

    $team->assignMember($this->member, app(Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry::class)->require('admin'));
    expect($team->memberRole($this->member)?->key)->toBe('admin')
        ->and(Membership::where('team_id', $team->teamKey())->where('user_id', $this->member->getKey())->count())->toBe(1);

    // removeMember detaches the seat.
    $team->removeMember($this->member);
    expect($team->hasMember($this->member))->toBeFalse();
});

it('reads a team\'s members and invitations through the contract', function () {
    /** @var Team&TeamContract $team */
    $team = $this->team;

    expect($team->members()->get())->toHaveCount(1); // owner
    expect($team->invitations()->count())->toBe(0);
});
