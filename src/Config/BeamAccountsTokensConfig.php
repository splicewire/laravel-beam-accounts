<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\MapValues;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Accounts\Tokens\TokenKind;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.accounts /tokens` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsTokensConfig extends Data
{
    public function __construct(
        #[Title('Model'), Description('Personal access token model used by account token endpoints.'), ConfigKey]
        public mixed $model,
        #[Title('Scope'), Description('A PHP callable (Builder, ?Authenticatable): Builder that limits the personal access tokens visible to the acting principal.'), ConfigKey]
        public mixed $scope,
        #[Title('Connection'), Description('The database connection personal access tokens are stored on. Leave it empty for the app default, which a host without tenants always uses; a host with tenant databases that keeps tokens centrally sets central.'), ConfigKey]
        public mixed $connection,
        /** @var array<string, class-string<TokenKind>> */
        #[Title('Kinds'), Description('Named token-kind classes stored by TokenKindRegistry and consumed by MachineTokenIssuer.'), ConfigKey(ceiling: ConfigTier::Host), MapValues('string')]
        public array $kinds,
        #[Title('Decision name sources'), Description('Classes whose permission names are added to the widest set of abilities a token may be limited to, beside the user\'s own permissions.'), ConfigKey, ArrayItems('string')]
        public array $decision_name_sources,
    ) {
    }
}
