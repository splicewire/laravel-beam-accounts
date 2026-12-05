<?php

use Illuminate\Validation\ValidationException;
use Splicewire\Beam\Accounts\Data\CreateInvitationData;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;

// attention-surfaces 36: the invite role validates against Role's invitable cases, not a literal list.

it('still accepts every role the literal list accepted', function (array $input, string $role) {
    expect(CreateInvitationData::validateAndCreate(['email' => 'new@example.test', ...$input])->role)->toBe($role);
})->with([
    'admin' => [['role' => 'admin'], 'admin'],
    'member' => [['role' => 'member'], 'member'],
    'omitted (default)' => [[], 'member'],
]);

it('refuses the excluded owner case and a value outside the registry', function (string $role) {
    expect(fn () => CreateInvitationData::validateAndCreate(['email' => 'new@example.test', 'role' => $role]))
        ->toThrow(ValidationException::class);
})->with(['owner (excluded case)' => 'owner', 'outside the enum' => 'service']);

it('keeps Role as the built-in snapshot while invitation filters use registered definitions', function () {
    app(RoleDefinitionRegistry::class)->register(new RoleDefinition('support', 'Support', invitable: true, assignable: true, grantEligible: true));

    expect(Role::invitable())->toBe(Role::INVITABLE)
        ->and(Role::invitableValues())->toBe(['admin', 'member'])
        ->and(CreateInvitationData::invitableRoles())->toBe(['admin', 'member', 'support'])
        ->and(CreateInvitationData::validateAndCreate(['email' => 'new@example.test', 'role' => 'support'])->role)->toBe('support');
});

it('uses a named error when a role config omits a required gate', function () {
    expect(fn () => app(RoleDefinitionRegistry::class)->register('support', [
        'label' => 'Support', 'assignable' => true, 'grantEligible' => true,
    ]))->toThrow(InvalidArgumentException::class, 'Config [beam.accounts.roles.definitions.support] omits required gate [invitable].');
});
