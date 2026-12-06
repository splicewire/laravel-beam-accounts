<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\ArrayItems;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /doors` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsDoorsConfig extends Data
{
    public function __construct(
        #[Title('Registration'), Description('Whether anyone may sign up: open or closed, which also turns the sign-up page on or off. Leave it unset to keep the host\'s own Fortify settings; the package then lets nobody register through it.'), ConfigKey(env: 'ACCOUNT_REGISTRATION')]
        public ?string $registration,
        #[Title('OAuth'), Description('Controls OAuth account sign-in and account creation.'), ConfigKey]
        public BeamAccountsDoorsOauthConfig $oauth,
        #[Title('Operator'), Description('Allows an operator to create accounts through the operator door.'), ConfigKey]
        public bool $operator,
        #[Title('Service addresses'), Description('Email addresses kept for the machine accounts this host creates. No person can register, sign up or be invited with one of them.'), ConfigKey, ArrayItems('string')]
        public array $service_addresses,
    ) {
    }
}
