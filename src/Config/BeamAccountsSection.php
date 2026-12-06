<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\Attributes\ConfigRoot;
use Splicewire\Beam\Config\ConfigSection;
use Spatie\LaravelData\Optional;

/**
 * The `beam.accounts` Config Section (ADR-0245), generated from the package config.
 *
 */
#[ConfigRoot(root: 'beam.accounts', title: 'Beam accounts', description: 'Authentication, account access, teams, API tokens and operator account settings.')]
class BeamAccountsSection extends ConfigSection
{
    public function __construct(
        #[Title('Guard'), Description('The session guard people sign in to the account pages with. Token sign-in for an API is a separate setting, under API, and is off unless turned on.'), ConfigKey]
        public string $guard,
        #[Title('User model'), Description('The user model that registration creates and the profile pages edit. Leave it empty to use the model of the default auth provider.'), ConfigKey]
        public mixed $user_model,
        #[Title('Tenant user model'), Description('On a host with tenant databases, the user model each tenant keeps its own copy of users in. Every central user is kept in sync with that copy.'), ConfigKey]
        public mixed $tenant_user_model,
        #[Title('Register routes'), Description('Whether the package mounts its own profile and security settings pages. Turn it off to mount those routes yourself.'), ConfigKey(env: 'ACCOUNT_REGISTER_ROUTES')]
        public bool|string $register_routes,
        #[Title('Central migration fallback'), Description('When beam-tenancy is absent, makes the published team and tenant migrations available to Laravel\'s migrator on the central database. Turn it off if the host routes those migrations itself. Shared migrations and publishing are not affected.'), ConfigKey]
        public bool $central_migration_fallback,
        #[Title('Publish auth migrations'), Description('Whether install and vendor:publish copy the authentication migration files into the host project. It only affects publishing, never which migrations run.'), ConfigKey(env: 'ACCOUNT_PUBLISH_AUTH_MIGRATIONS')]
        public bool|string $publish_auth_migrations,
        #[Title('Publish migrations'), Description('Controls publishing the package migration stubs to the host project.'), ConfigKey(env: 'ACCOUNT_PUBLISH_MIGRATIONS')]
        public bool|string $publish_migrations,
        #[Title('Legacy register auth migrations'), Description('Deprecated compatibility key read by the migration publishing gate. The ACCOUNT_REGISTER_AUTH_MIGRATIONS environment fallback is also supported; use ACCOUNT_PUBLISH_AUTH_MIGRATIONS.'), ConfigKey]
        public bool|string|Optional $register_auth_migrations,
        #[Title('Legacy register migrations'), Description('Deprecated compatibility key read by the migration publishing gate. The ACCOUNT_REGISTER_MIGRATIONS environment fallback is also supported; use ACCOUNT_PUBLISH_MIGRATIONS.'), ConfigKey]
        public bool|string|Optional $register_migrations,
        #[Title('Bootstrap Fortify'), Description('Registers Fortify authentication actions and rate limiters. Disable this when the host provides its own authentication stack.'), ConfigKey(env: 'ACCOUNT_BOOTSTRAP_FORTIFY')]
        public bool|string $bootstrap_fortify,
        #[Title('Doors'), Description('Who may become a user here: open or closed registration, OAuth sign-in, accounts an operator creates, and addresses reserved for machine accounts. Every new account goes through these rules, and closed registration mounts no sign-up page.'), ConfigKey]
        public BeamAccountsDoorsConfig $doors,
        #[Title('Password reset URL'), Description('The page the password reset email links to, with the reset token and email address added to the link. Leave it empty to use the password.reset page, or /reset-password on the app URL if there is none.'), ConfigKey(env: 'PASSWORD_RESET_URL')]
        public ?string $password_reset_url,
        #[Title('Routes'), Description('The URL prefix and middleware of the account settings pages.'), ConfigKey]
        public BeamAccountsRoutesConfig $routes,
        #[Title('API root'), Description('The URL the account API is served under: creating and revoking tokens, changing or removing team members, and sending or revoking invitations.'), ConfigKey(env: 'ACCOUNT_API_ROOT')]
        public string $api_root,
        #[Title('Personal team name'), Description('The name of the personal team each new user gets when they register. {name} is replaced with their name.'), ConfigKey]
        public string $personal_team_name,
        #[Title('Permissions'), Description('Declares the permission schema this host uses, so the doctor can check that the published migrations and models agree with it. Nothing reads it while serving requests.'), ConfigKey]
        public BeamAccountsPermissionsConfig $permissions,
        #[Title('Demo'), Description('Demo sign-in: whether it is on, the signed sign-in links and user search on the login page, and the accounts the demo seeder creates.'), ConfigKey]
        public BeamAccountsDemoConfig $demo,
        #[Title('Impersonation'), Description('Lets an authorised operator act as a customer, with each use recorded. This is separate from demo sign-in.'), ConfigKey]
        public BeamAccountsImpersonationConfig $impersonation,
        #[Title('API'), Description('Token sign-in for an API this host offers its own users and mobile apps. It is off by default and adds no endpoints of its own.'), ConfigKey]
        public BeamAccountsApiConfig $api,
        #[Title('Keys'), Description('Access key management for this site. Each site manages only its own keys; no key store is shared between sites.'), ConfigKey]
        public BeamAccountsKeysConfig $keys,
        #[Title('OIDC'), Description('Lets this site prove who it is to services that accept OpenID Connect federation, such as Google Cloud Workload Identity Federation, with short-lived signed tokens instead of a stored secret.'), ConfigKey]
        public BeamAccountsOidcConfig $oidc,
        #[Title('Entitlements'), Description('What people are entitled to: named bundles of entitlements that plans map to, where each person\'s plan is read from, and any extra grants on top.'), ConfigKey]
        public BeamAccountsEntitlementsConfig $entitlements,
        #[Title('Teams'), Description('The team-admin resources (Members / Invitations) scope to the acting request\'s team. The domain-neutral default is the current user\'s current-or-personal team; a host whose active team is a different concept, such as a per-request tenant, supplies teams.resolver.'), ConfigKey]
        public BeamAccountsTeamsConfig $teams,
        #[Title('Roles'), Description('What each team role may do to records whose access is checked by permission. These permissions are given to a team role whenever one is created.'), ConfigKey]
        public BeamAccountsRolesConfig $roles,
        #[Title('Tokens'), Description('Personal access tokens: the model and database they are stored in, which tokens each person may see, the kinds of machine token, and the widest access a token may be given.'), ConfigKey]
        public BeamAccountsTokensConfig $tokens,
        #[Title('Invitations'), Description('Team invitations, and the database they are stored in, so the same invitations work on a host with tenant databases and on a single-database host.'), ConfigKey]
        public BeamAccountsInvitationsConfig $invitations,
        #[Title('Users'), Description('The list of users, and which of them each viewer may see. The same limit applies to the list and to opening a single user, so the two always agree.'), ConfigKey]
        public BeamAccountsUsersConfig $users,
        #[Title('Operator shell'), Description('The operator home page at /operator: counts of users, teams and pending invitations, with links to the operator pages this host offers. Turn it off to leave /operator to the host.'), ConfigKey]
        public BeamAccountsOperatorShellConfig $operator_shell,
    ) {
    }
}
