<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /impersonation` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsImpersonationConfig extends Data
{
    public function __construct(
        #[Title('Table'), Description('The database table each impersonation is recorded in. Leave it empty to use beam_impersonation_events, with the host\'s table prefix applied.'), ConfigKey]
        public mixed $table,
        #[Title('Ability'), Description('The ability gating the ACTOR on impersonate: may this principal impersonate anyone? The SUBJECT-side rule (not yourself, never another staff account) is UserPolicy and is not configurable. audiostud gates on its own bypass-marquee; the estate default is the operator entitlement.'), ConfigKey]
        public string $ability,
    ) {
    }
}
