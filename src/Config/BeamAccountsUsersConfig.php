<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /users` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsUsersConfig extends Data
{
    public function __construct(
        #[Title('Scope'), Description('A PHP callable (Builder, ?Authenticatable): Builder that limits both the user list and per-record reads.'), ConfigKey]
        public mixed $scope,
    ) {}
}
