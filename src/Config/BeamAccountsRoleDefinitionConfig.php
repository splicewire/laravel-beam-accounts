<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * One declared entry in `beam.accounts.roles.definitions`.
 */
class BeamAccountsRoleDefinitionConfig extends Data
{
    public function __construct(
        #[Title('Label'), Description('The human-readable role label.'), ConfigKey]
        public string $label,
        #[Title('Invitable'), Description('Whether this role may be assigned through an invitation.'), ConfigKey]
        public bool $invitable,
        #[Title('Assignable'), Description('Whether a team administrator may assign this role.'), ConfigKey]
        public bool $assignable,
        #[Title('Grant eligible'), Description('Whether this role may receive permission-cascade grants.'), ConfigKey]
        public bool $grantEligible,
    ) {}
}
