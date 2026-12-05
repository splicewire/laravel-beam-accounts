<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\MapValues;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /roles` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsRolesConfig extends Data
{
    public function __construct(
        /** @var array<string, array{label: string, invitable: bool, assignable: bool, grantEligible: bool}> */
        #[Title('Definitions'), Description('Open team-role definitions. Every definition must name the invitation, assignment, and grant-eligibility gates.'), ConfigKey, MapValues(BeamAccountsRoleDefinitionConfig::class)]
        public array $definitions,
        #[Title('Abilities'), Description('Ability lists assigned to the built-in team roles.'), ConfigKey]
        public BeamAccountsRolesAbilitiesConfig $abilities,
        /** @var array<string, array<string, list<string>>> */
        #[Title('Grants'), Description('Explicit permissions for roles on models whose policies require grants by name; map role names to model classes and their ability lists. Each ability list may be empty.'), ConfigKey, MapValues]
        public array $grants,
    ) {
    }
}
