<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /routes` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsRoutesConfig extends Data
{
    public function __construct(
        #[Title('Prefix'), Description('URL prefix for the account settings routes.'), ConfigKey]
        public string $prefix,
        #[Title('Middleware'), Description('Middleware applied to the account settings routes.'), ConfigKey, ArrayItems('string')]
        public array $middleware,
    ) {}
}
