<?php

namespace Splicewire\Beam\Accounts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One `{value,label}` role option projected from a registered role definition for the team UI.
 * Lives here (not in the tenancy package serving the endpoint) as the typed wire shape.
 */
#[TypeScript]
class RoleOptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
