<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /permissions` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsPermissionsConfig extends Data
{
    public function __construct(
        #[Title('Key type'), Description('Permission key type used by the account authorization schema.'), ConfigKey(env: 'ACCOUNT_PERMISSION_KEY_TYPE')]
        public ?string $key_type,
    ) {}
}
