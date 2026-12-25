<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /teams` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsTeamsConfig extends Data
{
    public function __construct(
        #[Title('Resolver'), Description('A PHP callable (): ?object that returns the acting request’s team or tenant scope object; its getKey() supplies team_id. When unset, the authenticated user’s current-or-personal team is used.'), ConfigKey]
        public mixed $resolver,
        #[Title('Model'), Description('The model used by the package’s own team creation and invitation flows. Null derives Beam’s Team model unless the teams estate is absent; false disables those flows; a Beam Team subclass customizes them.'), ConfigKey]
        public string|bool|null $model,
        #[Title('Pages'), Description('Enables the package-provided team pages and invitation acceptance page.'), ConfigKey(env: 'BEAM_ACCOUNTS_TEAM_PAGES')]
        public bool $pages,
    ) {}
}
