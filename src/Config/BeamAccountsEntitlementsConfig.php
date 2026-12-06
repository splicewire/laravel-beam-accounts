<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\MapValues;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.accounts /entitlements` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsEntitlementsConfig extends Data
{
    public function __construct(
        /** @var array<string, list<string>> */
        #[Title('Bundles'), Description('Named entitlement bundles stored by \Splicewire\Beam\Accounts\Entitlements\BundleRegistry; each value is a list of entitlement names.'), ConfigKey(ceiling: ConfigTier::Host), MapValues('array')]
        public array $bundles,
        #[Title('Realm grantable'), Description('The class that finds the realms a principal belongs to, so a grant on a realm passes down to its members. Left empty, no entitlement is granted that way.'), ConfigKey]
        public mixed $realm_grantable,
        #[Title('Grantees'), Description('The class that picks which records pass their access grants on to a principal. Every record it returns is trusted, so a custom class must leave out seats that already count as members. Set it to null to turn this off; if the key is missing, team grants are used.'), ConfigKey]
        public ?string $grantees,
        #[Title('Plan'), Description('Where a principal\'s plan is read from. A principal is entitled to the realm defaults, the bundle its plan names, and any extra grants.'), ConfigKey]
        public mixed $plan,
        #[Title('Plan default'), Description('The bundle a principal with no plan is given. Leave it empty to give none.'), ConfigKey]
        public mixed $plan_default,
        #[Title('Grants'), Description('Classes that grant entitlements on top of the plan. Each one lists the entitlements it can grant.'), ConfigKey, ArrayItems('string')]
        public array $grants,
    ) {
    }
}
