<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /oidc` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsOidcConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Enables the OpenID Connect issuer endpoints.'), ConfigKey(env: 'ACCOUNT_OIDC_ENABLED')]
        public bool|string $enabled,
        #[Title('Issuer'), Description('The public HTTPS address this site signs tokens as. Other services fetch /.well-known/openid-configuration from it, so it must be reachable from outside. Defaults to the app URL; change it only to use a separate address.'), ConfigKey(env: 'ACCOUNT_OIDC_ISSUER')]
        public string $issuer,
        #[Title('Signing key path'), Description('Where the RSA key pair that signs tokens is kept on disk. The host generates it; keep it outside the web root and out of version control.'), ConfigKey(env: 'ACCOUNT_OIDC_SIGNING_KEY_PATH')]
        public string $signing_key_path,
    ) {
    }
}
