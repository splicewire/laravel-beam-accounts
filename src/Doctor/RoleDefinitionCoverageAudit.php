<?php

namespace Splicewire\Beam\Accounts\Doctor;

use Rushing\Doctor\DoctorAudit;
use Rushing\Doctor\Finding;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;

/** Reports role definitions whose ability/grant configuration does not line up with registered roles. */
class RoleDefinitionCoverageAudit implements DoctorAudit
{
    public const CHECK = 'beam-accounts.role-definition-coverage';

    public function __construct(private readonly RoleDefinitionRegistry $roles) {}

    /** @return list<Finding> */
    public function run(): array
    {
        $known = $this->roles->values();
        $abilities = (array) config('beam.accounts.roles.abilities', []);
        $grants = (array) config('beam.accounts.roles.grants', []);
        $findings = [];

        foreach ($this->roles->all() as $key => $_role) {
            $hasAbilities = array_key_exists($key, $abilities);
            $hasGrants = array_key_exists($key, $grants);

            if (! $hasAbilities && ! $hasGrants) {
                $findings[] = new Finding(\Rushing\Doctor\DoctorStatus::Pass, self::CHECK,
                    "INFO: Registered role [{$key}] has neither an abilities nor a grants entry.");
            } elseif (! $hasAbilities && $hasGrants) {
                $findings[] = new Finding(\Rushing\Doctor\DoctorStatus::Pass, self::CHECK,
                    "INFO: Registered role [{$key}] has grants but no abilities entry.");
            }
        }

        foreach (['abilities' => $abilities, 'grants' => $grants] as $section => $entries) {
            foreach (array_keys($entries) as $key) {
                if (! in_array((string) $key, $known, true)) {
                    $findings[] = Finding::warn(self::CHECK,
                        "The [{$section}] config names unregistered role [{$key}] under [beam.accounts.roles].");
                }
            }
        }

        return $findings === []
            ? [Finding::pass(self::CHECK, 'Every configured role ability and grant key names a registered role.')]
            : $findings;
    }
}
