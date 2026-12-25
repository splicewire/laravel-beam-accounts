<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /invitations` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsInvitationsConfig extends Data
{
    public function __construct(
        #[Title('Connection'), Description('Database connection used for invitation records; null uses the application default.'), ConfigKey]
        public mixed $connection,
    ) {}
}
