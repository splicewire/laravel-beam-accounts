<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /api` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsApiConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Enables authentication through the account API.'), ConfigKey]
        public bool $enabled,
        #[Title('Guard'), Description('Authentication guard used by the account API.'), ConfigKey]
        public string $guard,
        #[Title('Driver'), Description('Token driver used to authenticate account API requests.'), ConfigKey]
        public string $driver,
        #[Title('Provider'), Description('The user provider API sign-in checks tokens against. Leave it empty to use the same provider as the web guard.'), ConfigKey]
        public mixed $provider,
        #[Title('Scope enforcement'), Description('When enabled, each API token is limited to the intersection of its granted abilities and the effective permissions of the current user.'), ConfigKey]
        public bool $scope_enforcement,
    ) {
    }
}
