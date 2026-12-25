<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /keys` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsKeysConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Enables personal access token key management.'), ConfigKey(env: 'ACCOUNT_KEYS_ENABLED')]
        public bool|string $enabled,
        #[Title('Table'), Description('Database table used for personal access tokens.'), ConfigKey]
        public string $table,
    ) {}
}
