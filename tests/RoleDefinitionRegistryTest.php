<?php

use Rushing\Popcorn\Registries\Registrars\ConfigRegistrar;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;

it('reads the built-in vocabulary and all role filters from the registry', function () {
    expect(class_exists(RoleDefinitionRegistry::class))->toBeTrue();

    $roles = app(RoleDefinitionRegistry::class);

    expect($roles->values())->toBe(['owner', 'admin', 'member'])
        ->and($roles->invitableValues())->toBe(['admin', 'member'])
        ->and($roles->assignable())->toHaveCount(3)
        ->and($roles->resolve(Role::Owner->value)->assignable)->toBeTrue()
        ->and($roles->resolve(Role::Member->value)->grantEligible)->toBeFalse();
});

it('requires every role gate to be declared', function () {
    $constructor = new ReflectionMethod(RoleDefinition::class, '__construct');
    $parameters = collect($constructor->getParameters())->keyBy(fn (ReflectionParameter $parameter) => $parameter->getName());

    foreach (['key', 'label', 'invitable', 'assignable', 'grantEligible'] as $name) {
        expect($parameters[$name]->isDefaultValueAvailable())->toBeFalse();
    }
});

it('filters package-registered role definitions by their declared gates', function () {
    $roles = app(RoleDefinitionRegistry::class);
    $roles->register(new RoleDefinition('support', 'Support', invitable: true, assignable: true, grantEligible: true));
    $roles->register(new RoleDefinition('auditor', 'Auditor', invitable: false, assignable: false, grantEligible: true));

    expect($roles->values())->toContain('support', 'auditor')
        ->and($roles->invitableValues())->toContain('support')->not->toContain('auditor')
        ->and($roles->assignableValues())->toContain('support')->not->toContain('auditor')
        ->and($roles->grantEligibleValues())->toContain('auditor');
});

it('lets host config supersede package and built-in definitions after registration', function () {
    $roles = app(RoleDefinitionRegistry::class);
    $roles->register(new RoleDefinition('support', 'Package Support', invitable: false, assignable: false, grantEligible: false));
    $roles->attach(new ConfigRegistrar([
        'support' => ['label' => 'Merchant compliance', 'invitable' => true, 'assignable' => true, 'grantEligible' => true],
        'member' => ['label' => 'Collaborator', 'invitable' => true, 'assignable' => true, 'grantEligible' => false],
    ], 'beam.accounts.roles.definitions'));

    expect($roles->get('support')?->label)->toBe('Merchant compliance')
        ->and($roles->get('member')?->label)->toBe('Collaborator');
});

it('refuses a missing or non-assignable owner definition', function () {
    expect(fn () => (new RoleDefinitionRegistry)->assertOwnerAssignable())
        ->toThrow(LogicException::class, 'Required role [owner] is missing');

    $roles = new RoleDefinitionRegistry;
    $roles->register(new RoleDefinition('owner', 'Owner', invitable: false, assignable: false, grantEligible: true));

    expect(fn () => $roles->assertOwnerAssignable())
        ->toThrow(LogicException::class, 'must be assignable');
});

it('treats an unregistered stored role as data rather than a strict miss', function () {
    expect(app(RoleDefinitionRegistry::class)->get('removed-role'))->toBeNull();
});
