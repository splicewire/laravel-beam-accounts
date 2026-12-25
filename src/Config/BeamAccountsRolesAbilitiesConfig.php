<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /roles/abilities` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsRolesAbilitiesConfig extends Data
{
    public function __construct(
        #[Title('Owner'), Description('Permission-cascade abilities granted to the owner role.'), ConfigKey, ArrayItems('string')]
        public array $owner,
        #[Title('Admin'), Description('Permission-cascade abilities granted to the admin role.'), ConfigKey, ArrayItems('string')]
        public array $admin,
        #[Title('Member'), Description('Permission-cascade abilities granted to the member role.'), ConfigKey, ArrayItems('string')]
        public array $member,
    ) {}
}
