<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /demo` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsDemoConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Turns demo sign-in on or off. Left unset, it is on everywhere except production. Turning it on for a preview deploy is safe, because sign-in links there only work when signed.'), ConfigKey(env: 'ACCOUNT_DEMO_ENABLED')]
        public bool|string|null $enabled,
        #[Title('Login links'), Description('Whether the login page shows signed links that sign a visitor in as a demo user in one click. Off by default; turn it on for a demo site.'), ConfigKey(env: 'ACCOUNT_DEMO_LOGIN_LINKS')]
        public bool|string $login_links,
        #[Title('User picker'), Description('Whether the login page offers a search over every user, where picking one signs the visitor in as that user. This is the widest demo option: anyone who can load the page can become any user, not only demo users.'), ConfigKey(env: 'ACCOUNT_DEMO_USER_PICKER')]
        public bool|string $user_picker,
        #[Title('Login link minutes'), Description('Lifetime in minutes for signed demo login links; rotating APP_KEY invalidates all outstanding links.'), ConfigKey(env: 'ACCOUNT_DEMO_LOGIN_LINK_MINUTES')]
        public int|string $login_link_minutes,
        #[Title('Seed users'), Description('Set it to false to stop the seeder creating demo users anywhere. Left unset or true, each environment\'s seeding scenario decides; the local scenario creates them and the baseline does not.'), ConfigKey(env: 'ACCOUNT_SEED_DEMO_USERS')]
        public bool|string|null $seed_users,
        #[Title('Password'), Description('The password every demo account the seeder creates is given.'), ConfigKey(secret: true, env: 'ACCOUNT_DEMO_PASSWORD')]
        public string $password,
        #[Title('Email domain'), Description('Email domain used for demo accounts created by the demo seeder.'), ConfigKey(env: 'ACCOUNT_DEMO_EMAIL_DOMAIN')]
        public string $email_domain,
    ) {
    }
}
