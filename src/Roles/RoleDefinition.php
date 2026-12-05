<?php

namespace Splicewire\Beam\Accounts\Roles;

/**
 * One registered team role and the gates every consumer must apply to it.
 *
 * The three gates are required so silence in a host or package declaration cannot be mistaken for a
 * deliberate denial. `key` is the role value stored on memberships; `label` is the human-facing name.
 */
class RoleDefinition
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly bool $invitable,
        public readonly bool $assignable,
        public readonly bool $grantEligible,
    ) {}
}
