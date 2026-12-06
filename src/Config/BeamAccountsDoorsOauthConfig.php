<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\ArrayItems;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /doors/oauth` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsDoorsOauthConfig extends Data
{
    public function __construct(
        #[Title('Providers'), Description('OAuth provider names enabled for account sign-in.'), ConfigKey, ArrayItems('string')]
        public array $providers,
        #[Title('Create'), Description('Policy that decides whether OAuth sign-in can create an account.'), ConfigKey]
        public string $create,
        #[Title('Domains'), Description('Email domains allowed to create accounts through OAuth.'), ConfigKey, ArrayItems('string')]
        public array $domains,
        #[Title('Sign in'), Description('The page a refused or failed OAuth sign-in sends the visitor back to, with the error in the link. Leave it empty to use the login page.'), ConfigKey]
        public mixed $sign_in,
    ) {
    }
}
