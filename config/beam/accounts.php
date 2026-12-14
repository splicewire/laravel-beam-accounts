<?php

use Splicewire\Beam\Accounts\Authorization\RolePermissions;
use Splicewire\Beam\Accounts\Entitlements\TeamGranteeSource;

return [
    // The session guard the account surface runs on. Satellites are session/cookie
    // consumer apps — the token 'api' guard is a separate, opt-in door (issue 07).
    'guard' => 'web',

    // The Authenticatable model registrations create and the profile surface edits.
    // null falls back to the default auth provider model.
    'user_model' => null,

    // The tenant-side (per-tenant replica) user model the central User syncs into, as a
    // SyncMaster. The base User names it via config rather than importing a host class, so
    // beam-accounts stays host-agnostic (ADR-0138). A host that resource-syncs users into
    // tenant schemas binds this to its own model (e.g. \App\Models\TenantUser::class);
    // null is a safe null-object (the framework Authenticatable).
    'tenant_user_model' => null,

    // Register the package's settings routes (profile/security). Turn off if the host
    // wants to wire the macro itself.
    'register_routes' => env('ACCOUNT_REGISTER_ROUTES', true),

    // Register published teams/ and tenant/ migrations on the central connection when
    // beam-tenancy is absent. Hosts with their own tenancy migration routing set false;
    // shared/ paths and stub publishing are unaffected. Default preserves single-host use.
    'central_migration_fallback' => true,

    // Gate what configurePackage() declares via ->hasMigrations(). These control PUBLISH
    // (vendor:publish / splicewire:beam:install) — copying a .stub onto the host's disk — and never
    // runtime registration, which publish-only stubs do not do regardless of these flags. They were
    // named `register_*` until beam-docs-satellite ticket 25; the old keys are still honoured (see
    // below) but say the opposite of what they do, three lines under a docblock that gets it right.
    //
    // OFF IS A CLAIM, AND THE INSTALLER VERIFIES IT. Turning one of these off asserts "every member
    // of that estate is already committed on my disk" — which is what all three starters mean, having
    // published once and committed the output. `splicewire:beam:install` now checks the claim
    // ({@see \Splicewire\Beam\Doctor\PublishGateCoverageAudit}), because tower's `420f9e0` turned the
    // gate off, deleted its own `users` and `passkeys` creates, and nothing noticed until a fresh
    // install could not build a database at all.
    //
    // THREE-STATE, and the third state is what makes the second auditable — the same shape
    // `ParticleOperation`'s `ability:`/`input:` carry, for the same reason (an omission and a decision
    // must not be spelled identically):
    //
    //   true       publish this estate's stubs onto this host's disk.
    //   false      do not publish: every member is ALREADY COMMITTED here. A claim, and the audit
    //              fails the host that gets it wrong.
    //   'absent'   do not publish: this estate has NO PLACE at this host and never will. The audit
    //              reads it as satisfied. `splicewire-app` is the live instance — it runs its own team
    //              system over `tenant_users` and must never create `beam_teams`/`beam_memberships`.
    //
    // The third state is deliberately unreachable by omission: an unset key defaults to `true`, and
    // `null` / `''` / a missing env var are falsy and therefore still the audited `false` claim. Only a
    // host that types the word gets it. Absence is itself a claim, so it is still checked — see
    // {@see \Splicewire\Beam\Accounts\BeamAccountsServiceProvider::estateDeclaredAbsent()}.
    //
    //  - publish_auth_migrations — users/permission_tables/passkeys/PAT-create/PAT-provenance/the
    //    tenant identity estate.
    //  - publish_migrations — the teams/memberships/invitations/access-grants/
    //    view-requests estate (shared/ — identical schema on every connection; see
    //    shared/create_teams_table.php.stub's docblock). A host running its own separate team
    //    system turns this off so these tables are never published, matching splicewire-app.
    'publish_auth_migrations' => env('ACCOUNT_PUBLISH_AUTH_MIGRATIONS', env('ACCOUNT_REGISTER_AUTH_MIGRATIONS', true)),
    'publish_migrations' => env('ACCOUNT_PUBLISH_MIGRATIONS', env('ACCOUNT_REGISTER_MIGRATIONS', true)),

    // Wire Fortify as the default auth substrate (registration/reset actions +
    // login/two-factor rate limiters). A host that consumes only the code primitive
    // (models/contracts/enum/traits) over its OWN auth — e.g. the platform app on
    // Sanctum, not Fortify — turns this off to keep its auth surface untouched.
    'bootstrap_fortify' => env('ACCOUNT_BOOTSTRAP_FORTIFY', true),

    // Who may become a user here (purchase-walkthrough M10, rule BUY-9), declared ONCE. `Doors\AccountDoors` decides
    // every door from it and is the only central User create. Fortify's registration feature follows `registration`
    // (a closed door mounts no route). OAuth creates an account only for an exact, declared email domain. `operator`
    // lets a Root operator add people. The invitation claim is its own door, always available where invitations
    // exist. The defaults keep every door shut but the operator's.
    'doors' => [
        // Undeclared (null): the host's own Fortify feature list stands, and the package's registration action admits
        // nobody. Declare 'open' or 'closed' (ACCOUNT_REGISTRATION) to let the policy set Fortify's registration feature.
        'registration' => env('ACCOUNT_REGISTRATION'),
        'oauth' => [
            'providers' => [],
            'create' => 'never',
            'domains' => [],
            // Where a refused or failed OAuth sign-in returns (with `?error=`). Null: the named `login` route.
            'sign_in' => null,
        ],
        'operator' => true,
        // Addresses reserved for the service door (launch 289): a machine identity a host provisions through
        // Door::Service. Every other door refuses them, so no person registers, signs up or is invited as one.
        'service_addresses' => [],
    ],

    // Where the reset-link email points, carrying the broker token + email in the query string. A host that resets
    // in an SPA declares its page here (e.g. the flagship's `/ui/reset-password`). Unset → the named
    // `password.reset` page (Fortify's), else `/reset-password` on the app URL. The package ships no app path.
    'password_reset_url' => env('PASSWORD_RESET_URL'),

    // Prefix + route middleware for the settings surface.
    'routes' => [
        'prefix' => 'settings',
        'middleware' => ['web', 'auth'],
    ],

    // The URI root the account-tier REST survivors mount under — tokens (reveal-once mint +
    // lifecycle), members (role change + remove), invitations (send/resend/revoke). Each nests as
    // `{api_root}/{resource}`: legacy `beam.accounts.{resource}.*` route names, and `beam.accounts.api.{resource}.*` for
    // the AccountsRoutes export during the dual mount (13c amend; ticket16 renames the export back).
    //
    // ⚠️ THIS KEY WAS READ BEFORE IT WAS DECLARED. `~/Herd/splicewire-app` has mounted its own copy
    // of this family at `config('beam.accounts.api_root', 'beam/accounts')` since the ADR-0124 tier
    // move (`routes/tenant.php:1231`), against a key this config file did not carry — so the literal
    // default was the only value the estate had ever used, and a host that set the key would have
    // been overriding nothing it could find. Declaring it here makes the flagship's read resolve to a
    // real declaration and gives `Route::splicewireAccountApiRoutes()` its default.
    //
    // A host still owns the EXPOSURE: the macro takes an explicit prefix and middleware, and nothing
    // in this package mounts it. See `routes/account-api.php`.
    'api_root' => env('ACCOUNT_API_ROOT', 'beam/accounts'),

    // Name given to the personal team provisioned on registration. {name} is the user's name.
    'personal_team_name' => "{name}'s Team",

    // The permission schema this host is committed to — the declared half of a pairing this package
    // ships both sides of and binds NEITHER.
    //
    // `create_permission_tables.php.stub` keys `roles`/`permissions` by uuid, and `Models\Role` /
    // `Models\Permission` are the six-line `HasUuids` subclasses that make Eloquent generate one. The
    // package does not default `config('permission.models.role')` to them (beam-facade ticket 98) —
    // that would push uuid strings at the live bigint keys of the hosts still on the integer schema.
    // So the pairing is a HOST decision, and `PermissionModelPairingAudit` is what stops it from being
    // an unstated one: publish the uuid migration without rebinding the models and
    // `TeamProvisioner::syncSpatieRole()` returns a 500 on signup.
    //
    // `key_type` is not a switch — nothing reads it at runtime. It is a DECLARATION the doctor reads,
    // and it exists because the estate's stale-snapshot repair (republish the package's stub) is the
    // act that breaks an integer host, and `spatie/laravel-permission` ships a stub with the identical
    // basename, so the estate's basename match cannot tell a working Spatie publish from a stale
    // beam-accounts one. Set it to 'int' to say "this host is deliberately pinned to the integer
    // schema, do not republish"; set it to 'uuid' to assert the shipped shape; leave it null and the
    // audit reports what it finds. A value that contradicts the published migration is itself a
    // finding — a stale declaration is worse than none.
    'permissions' => [
        'key_type' => env('ACCOUNT_PERMISSION_KEY_TYPE'),
    ],

    // ⚠️ There is no `data.auth_user` slot any more (particle-contribution-seam 18). It held ONE
    // class-string, so two packages could never both add props to the auth projection — which is
    // why a commerce concept and an embed concept had to meet in the top host instead of shipping
    // with the packages that own them. A package now adds its own named slice of the `me` read
    // projection through the particle contribution seam
    // ({@see \Splicewire\Beam\Particle\Contribution\ResourceContribution}), which composes.

    // Demo subjects + the `splicewire:beam:accounts:login-as` affordance — a standardized way to land in
    // the app as a known subject at a known access level (owner/admin/member/solo) and
    // verify the account/billing/admin surfaces gate correctly. A development/preview
    // convenience, never for real end-users.
    'demo' => [
        // Master switch. null (default) = on in every non-production environment, off in
        // production. Set true to allow in a preview deploy — there the login-as links
        // must be signed (the artisan command mints them), so it opens no hole.
        'enabled' => env('ACCOUNT_DEMO_ENABLED'),

        // DEMO MODE — may this host publish signed login-as links into a page a guest can load?
        // Ships FALSE, and is the one key a host flips to get one-click demo sign-in on its login
        // screen (beam-facade ticket 172). Separate from `enabled` above, and narrower, because a
        // published link is a BEARER CREDENTIAL: anyone who can load the anonymous login page
        // becomes that demo subject with nothing typed, bounded only by the link's expiry.
        // `enabled`'s null default is "on everywhere but production", which is right for seeding
        // and for the artisan command (both reached by someone who already holds a shell) and
        // wrong for an anonymous page — it would arm every preview and shared dev host in the
        // estate on install. Read at the MINT point
        // ({@see \Splicewire\Beam\Accounts\Actions\DemoLoginLinks::all()}), never only in the
        // component that renders the links, so a non-demo host emits nothing into its props at
        // all. Fails CLOSED: absent, null, empty or misspelled all mean off; only a strict
        // true/1/'true'/'1'/'on'/'yes' turns it on, and `enabled` must hold as well.
        'login_links' => env('ACCOUNT_DEMO_LOGIN_LINKS', false),

        // LOG IN AS ANY USER — may the login page offer a typeahead over EVERY user in the system, each result a
        // signed login-as link (owner-review-20261026 ticket 01, S1)? The widest demo door the package has: a guest
        // types a name and becomes that user, demo subject or not. So it is a THIRD gate, stricter than both above,
        // and LOCAL-ONLY by construction: it holds only when `enabled` and `login_links` hold, the app environment
        // is literally `local`, and this key is a strict true. No other environment can turn it on, production
        // included, whatever the flags say. Ships false and fails closed like `login_links`.
        // ({@see \Splicewire\Beam\Accounts\BeamDemoManager::offersUserPicker()}). When it holds, the package mounts
        // `GET users/demo-search` ({@see \Splicewire\Beam\Accounts\Ops\SearchDemoUsers}); when it does not, that
        // route does not exist.
        'user_picker' => env('ACCOUNT_DEMO_USER_PICKER', false),

        // How long a minted login-as link stays valid, in MINUTES. This is the ONLY bound on a
        // leaked link: the operation admits an anonymous holder on a valid signature alone, and a
        // signature carries no per-link revocation (rotating APP_KEY invalidates every link at
        // once, which is not a control anybody reaches for). Laravel's `hasValidSignature()`
        // enforces `expires` only when it is PRESENT, so a link minted without one admits forever
        // — which is why every mint goes through
        // {@see \Splicewire\Beam\Accounts\Actions\DemoLoginLinks} and never `URL::signedRoute()`
        // directly (api-surface-coherence ticket 99). Short enough that a link scraped out of a
        // cached page or a chat log stops working; long enough to survive a human or an agent
        // reading the page and then clicking. A host wanting a longer support-escalation window
        // raises it here rather than at a call site. Non-numeric or <= 0 falls back to
        // DemoLoginLinks::DEFAULT_MINUTES.
        'login_link_minutes' => env('ACCOUNT_DEMO_LOGIN_LINK_MINUTES', 30),

        // The DemoTeamSeeder's seed step is a `demo` step: which environment runs it is the Seeding
        // Scenario's choice (config/beam/seed.php, seeding-scenarios 01). `local` includes demo;
        // every environment without a scenario of its name gets `baseline`, which does not. This
        // key is only the host's opt-out: false keeps the step off under every scenario. null
        // (default) and true leave it to the scenario. The provider also closes it when this host
        // declared the teams estate absent.
        'seed_users' => env('ACCOUNT_SEED_DEMO_USERS'),

        // Deterministic credentials the DemoTeamSeeder provisions and login-as targets.
        'password' => env('ACCOUNT_DEMO_PASSWORD', 'password'),
        'email_domain' => env('ACCOUNT_DEMO_EMAIL_DOMAIN', 'example.test'),
        // A demo login lands through Landing::for() like every other door (ux-walkthrough UX-11): no redirect key.
    ],

    /*
     * Operator impersonation (particle-identity-resources ticket 03) — the audited "act as this
     * customer" power, distinct from the demo login-as above.
     */
    'impersonation' => [
        // The table backing ImpersonationEvent. Null ⇒ `beam_impersonation_events` via the beam
        // table-prefix seam. A host that ALREADY has an `impersonation_events` table (audiostud,
        // numero) points this at it and skips the published migration — keeping its existing rows
        // and its typed foreign keys, with no data migration at all.
        'table' => null,

        // There is NO `staff_ability` key here, and that is deliberate. "This account is STAFF" —
        // the fact UserPolicy uses to refuse impersonating a peer operator — is
        // `entitlement:os.operate`, hardcoded in the policy. The estate has one staff vocabulary;
        // a config key here could only ever be a way to reintroduce a second one
        // (particle-identity-resources ticket 04, which removed the migration bridge that briefly
        // lived at this spot).

        // The ability gating the ACTOR on `impersonate` — may this principal impersonate anyone?
        // The SUBJECT-side rule (not yourself, never another staff account) is UserPolicy and is not
        // configurable. audiostud gates on its own `bypass-marquee`; the estate default is the
        // operator entitlement.
        'ability' => 'entitlement:os.operate',

        // Both halves land through Landing::for() (ux-walkthrough UX-11): no redirect keys.
    ],

    // The "proprietary API layer" seam — a satellite's second door, for exposing its
    // own token-authenticated API to its own end-users/mobile clients. Prepared but
    // NOT provisioned: default-off, wired to no consumer, no endpoints. When a real
    // consumer appears, install laravel/sanctum and flip `enabled` — no rebuild.
    //
    // Sanctum (not Passport): a satellite exposing its own API wants
    // personal-access-tokens + SPA-cookie auth, not a full OAuth2 authorization server.
    // Passport stays the platform's concern (the operator console is the OAuth provider).
    'api' => [
        'enabled' => false,
        'guard' => 'api',
        'driver' => 'sanctum',
        // null falls back to the same provider as the web guard.
        'provider' => null,

        // Scoped-PAT enforcement (ADR-0109; fleet ADR 0006). When true, the acting API token's
        // abilities become the permission-cascade's credential-scope, so a scoped token can do at
        // most `token abilities ∩ the user's live permissions`, and every Gate decision whose
        // name it does not carry is refused (the cascade fails closed). When false, a scoped
        // token (abilities other than `*`) is REFUSED at authentication, never treated as
        // unscoped; a session and a `*` login token are unchanged. Blast-radius control, not a
        // trust boundary — a scoped token is still not safe to hand to an untrusted party.
        // Off also stops the machine-token issuer: no token of any kind is minted (the Tokens page,
        // mint-key, a satellite's engine key, every delegated kind): `token_issuer_enforcement_off`.
        // Default on since credential-scope 06, after every host's consumer proof. A host that publishes
        // `false` refuses scoped bearers and mints nothing.
        'scope_enforcement' => true,
    ],

    // The per-host KEY-MANAGEMENT seam. beam operates separately from splicewire, so a
    // beam site manages keys only for ITSELF — each site owns its own keys, there is no
    // central token store and no cross-host reach. A deterministic, reset-surviving key is
    // a machine-token issuer request of a declared kind (Tokens\MachineTokenIssuer with a
    // deterministicId + deterministicPlaintext; credential-scope 04 retired the query-builder
    // Keys\DeterministicToken), always available to call from PHP (seeders use it directly);
    // this toggle only gates the HOST-FACING affordance: the `splicewire:beam:accounts:mint-key`
    // artisan command, so a non-satellite beam site that never seeds keys gets nothing extra.
    // Default-off, mirroring the `api` seam — prepared, opt-in, no rebuild to activate.
    'keys' => [
        'enabled' => env('ACCOUNT_KEYS_ENABLED', false),

        // A renamed personal-access-tokens table, read by the token-writes scan so a write to it is
        // still found. Keys are written through `tokens.model` by the issuer, not to this name.
        'table' => 'personal_access_tokens',
    ],

    // The per-host OIDC-ISSUER seam (tenant-database-upsell ticket 16): tower proves its own
    // identity to any OIDC-federation-capable consumer (GCP Workload Identity Federation,
    // most immediately) via a self-hosted JWKS + short-lived self-signed JWTs, never a static
    // secret. Per-host, never cross-host — mirrors the `keys` seam's posture exactly, just for
    // an outbound identity instead of an inbound bearer. Default-off; a host turns this on,
    // runs `splicewire:beam:accounts:oidc:generate-signing-key` once, and the
    // `/.well-known/openid-configuration` + `/.well-known/jwks.json` routes go live.
    'oidc' => [
        'enabled' => env('ACCOUNT_OIDC_ENABLED', false),

        // Tower's issuer URL — must be the real, publicly-reachable HTTPS origin a federation
        // consumer's own outbound fetch of `{issuer}/.well-known/openid-configuration` resolves
        // against. Defaults to APP_URL; override only if the issuer must differ (e.g. a
        // dedicated subdomain).
        'issuer' => env('ACCOUNT_OIDC_ISSUER', rtrim((string) env('APP_URL', 'http://localhost'), '/')),

        // Where the RSA signing keypair lives on disk. Outside the webroot and outside any
        // publish-only stub estate — this is host-generated secret material, never shipped by
        // the package and never checked in.
        'signing_key_path' => env('ACCOUNT_OIDC_SIGNING_KEY_PATH', storage_path('app/private/oidc-signing-key.pem')),
    ],

    // Declarative named ENTITLEMENT BUNDLES (Frame OS ticket 09, ADR-0013 §3/§5). A bundle is a
    // named Set<entitlementKey> — the reusable product-facing unit a plan maps to. A host declares
    // its bundles here (`name => [keys]`), maps a plan to a bundle name, and resolves a principal's
    // effective set as `plan-baseline ∪ grants − denies` via the EntitlementComposer. Empty by
    // default (an unconfigured host holds nothing — the null-default discipline, ADR-0009). This is
    // the CONSUMER/host-principal path; the multi-tenant commerce cascade
    // (Splicewire\Beam\Commerce\Entitlements\EntitlementResolver) keeps the tenant principal.
    //
    //   'entitlements' => [
    //       'bundles' => [
    //           'own-a-song'    => ['own-a-song', 'publish'],
    //           'go-songwriter' => ['own-a-song', 'go-songwriter', 'publish', 'generate'],
    //       ],
    //   ],
    //
    // The DEFAULT resolver (Entitlements\DefaultEntitlementResolver) — bound OOTB unless the host set
    // `config('permission-cascade.entitlement_resolver')` — carries NO staff flag (ACC-01 retired `is_staff`
    // entirely). It grants `author-ux-{realm}` (+ the coarse `author-ux` alias, + `os.enter`/`app-operator`
    // for the `operator` realm specifically) off `manage` grants an Owner/Admin-held Team holds on a realm's
    // root entry — data, not a boolean column. A host that wants plan/grant logic binds its own resolver
    // (which wins) and this default steps aside.
    'entitlements' => [
        'bundles' => [
            //
        ],

        // The realm-root lookup port (Entitlements\Contracts\RealmGrantable) DefaultEntitlementResolver's
        // grant cascade rides — unbound by default (null-default discipline, ADR-0009): with no realm roots
        // to resolve, the cascade grants nothing. `splicewire/laravel-beam-ux` binds its own OOTB
        // implementation (BeamUxEntry IS the realm root) when installed.
        'realm_grantable' => null,

        // Selects and authorizes records whose access grants are read on behalf of a principal.
        // The resolver trusts returned records, so a host source must exclude member-equivalent seats.
        // Missing in an older published nested config falls back to TeamGranteeSource; explicit null
        // opts out. A host may bind a tenant-backed source without changing the realm-root lookup above.
        'grantees' => TeamGranteeSource::class,

        // tutorial-dx 04: where the principal's PLAN lives, read by the default module resolver
        // (Entitlements\ModuleEntitlementResolver: realm defaults ∪ bundle(plan) ∪ grants). Strict:
        //   - null: no plan, no bundle composed (the default resolver's answer, unchanged);
        //   - a class implementing Entitlements\PlanSource: a COMPUTED plan, e.g. a method like
        //     `currentTeamOrPersonal()->plan` (a class that does not implement it is refused);
        //   - any other string: a data_get path on the principal, a STORED plan ('plan_tier', 'team.plan').
        'plan' => null,

        // The bundle a principal with no plan composes (null: none).
        'plan_default' => null,

        // Derived grants: Entitlements\GrantSource classes, each declaring its keys statically.
        'grants' => [],
    ],

    // The team-admin resources (Members / Invitations) scope to the acting request's team. The
    // domain-neutral default is the current user's current-or-personal team; a host whose "active
    // team" is a different notion (e.g. a per-request TENANT) binds a resolver here — a `(): ?object`
    // callable returning the scope object whose `getKey()` is the invitations/memberships `team_id`.
    //
    // `model` is the team the package's OWN team flows create and seat people on — self-service team
    // creation and the emailed invitation link (`Route::splicewireTeamRoutes()`). null derives it:
    // beam's `Models\Team`, or nothing when `publish_migrations` is `'absent'`. Bind a `Team` subclass
    // to extend it; `false` (or the host's own team class) turns those flows off, and the macro then
    // mounts none of its routes. Read through `BeamAccounts::teamModel()`.
    //
    // `pages` opts the package's auto-mount into the team PAGES — `teams.create` and the emailed
    // `invitations.accept` link (with their two ops). Both render Inertia pages that ship in
    // `@splicewire/beam-inertia`'s page map, not in the host, so they are off until the host's page
    // resolver can reach that map; a host resolving only its own `resources/js/pages` would otherwise
    // render a blank page or a 500. A host that calls `Route::splicewireTeamRoutes()` itself has opted
    // in already. With the names absent, `DashboardWelcome` offers neither "Create a team" nor the
    // invitation hint, and no invitation mail is sent (there is no link that could work).
    'teams' => [
        'resolver' => null,
        'model' => null,
        'pages' => (bool) env('BEAM_ACCOUNTS_TEAM_PAGES', false),
    ],

    // What each team role may DO to a cascade-policed model — the permission rows
    // `Authorization\RolePermissions` writes and attaches whenever a team-scoped spatie role is
    // created ({@see \Splicewire\Beam\Accounts\Teams\TeamProvisioner::syncSpatieRole()}).
    //
    // ⚠️ Without these, a beam host authorizes NOTHING. `rushing/laravel-permission-cascade`'s
    // `BaseModelPolicy::viewAny()` resolves `<morph-alias>.view`, so a model carrying
    // `#[UseCascadePolicy]` denies every principal — the team's own owner included — until some row
    // exists. Nothing in the family wrote one before 2026-09-05, which is why an out-of-the-box
    // install rendered one nav row: the only resource whose model has no policy at all.
    //
    // The MODEL side is not listed here and must not be: it is derived from the Gate's policy map,
    // so a package that adds a policed model is covered at every host with no edit here. Only the
    // ability tiers are a decision, and this is the decision. Keys are `Enums\Role` values; a role
    // absent from this map holds nothing. Tokens are the cascade's own spelling — `force-delete`,
    // not `forceDelete`.
    'roles' => [
        // Open role vocabulary. Each host/package entry states every gate explicitly; beam's
        // owner/admin/member definitions are registered in code and can be superseded by key.
        'definitions' => [],
        'abilities' => RolePermissions::DEFAULT_ABILITIES,

        // Tokens granted to a role BY NAME: `[role => [ModelClass::class => [abilities]]]`. The tiering
        // above is derived from every cascade-policed model EXCEPT those whose policy implements
        // `Rushing\PermissionCascade\Contracts\GrantedExplicitly` (a commerce `Plan`, a tower
        // `Conduit`): their tokens reach a role only through this key. Empty by default, so those
        // models are writable by the host's `Gate::before` superuser (Root) and nobody else.
        'grants' => [],
    ],

    // The API-tokens resource. `model` is the PAT model the list/revoke reads (a host with a bespoke
    // PAT — its own connection, a uuid key — binds its class; null = the package's own model). `scope`
    // is the load-bearing row-level isolation: an `(Builder, ?Authenticatable): Builder` callable; the
    // default scopes to the authenticated principal's OWN tokens.
    'tokens' => [
        'model' => null,
        'scope' => null,

        // The connection `personal_access_tokens` lives on. null = the app default, which is the only
        // answer a non-tenanted host can use. A tenanted host whose tokens live on the shared central
        // database sets 'central' here.
        //
        // This is a config key rather than a `protected $connection` on the model because a hardcoded
        // one is unoverridable off the host it was written for: `splicewire/tower`'s token model pinned
        // 'central' (beam-docs-satellite ticket 25). That resolves fine wherever stancl/tenancy clones
        // the default connection into `central` at boot — which is why it never broke — and is
        // unusable on a host composing tower without that step.
        'connection' => null,

        // The declared machine-token kinds (fleet ADR 0006, credential-scope 03): `name => class-string` of a
        // Tokens\SamePrincipalTokenKind or Tokens\DelegatedTokenKind. Tokens\MachineTokenIssuer mints only these,
        // never `*`, and records the name on the token's `kind` column. A package or host that mints for another
        // principal (satellite tenant, broker, loopback, federation) declares its delegated kind here.
        'kinds' => [
            'personal-access-token' => Splicewire\Beam\Accounts\Tokens\Kinds\PersonalAccessTokenKind::class,
        ],

        // Contracts\DecisionNameSource classes whose names join a user's permission snapshot in the widest set a
        // token can be scoped to (Tokens\WidestTokenScope). Empty here: the permission cascade's names
        // (Tokens\CascadeDecisionNameSource: registered names and each policy verb's class-level names) are built
        // in and always read; list a host's own sources here.
        'decision_name_sources' => [],
    ],

    // The invitations resource. `connection` is the seam that lets the one packaged `Invitation`
    // serve a TENANTED host as well as a single-database one, and it is why
    // `splicewire/laravel-beam-tenancy` no longer forks a `TenantInvitation`/`tenant_invitations`
    // pair of its own.
    //
    // An invitation is PROSPECTIVE membership: it is addressed to an email before the invitee has
    // any tenant context, and the accept flow resolves its bearer token on a central route with no
    // tenancy middleware. `create_invitations_table` is a `shared/` stub, so the table exists in
    // every tenant schema as well as centrally — and a host that let `send` write the tenant copy
    // while `accept` read the central one would mint invitations nobody could redeem, silently,
    // behind a 201. A tenanted host therefore sets 'central' here.
    //
    // null = the app default, which is the only answer a non-tenanted host can use. Same shape and
    // same argument as `tokens.connection` above: a config key rather than a `protected $connection`
    // on the model, because a hardcoded pin is unoverridable off the host it was written for.
    'invitations' => [
        'connection' => null,
    ],

    // The users resource — the identity roster. `scope` is the load-bearing row-level isolation on
    // the widest shared table in the package: an `(Builder, ?Authenticatable): Builder` callable
    // applied to BOTH the list and the per-record read, so the two can never disagree. The default
    // shows the acting principal themselves plus everyone they share a team with; a CENTRAL Root
    // principal sees all; an unauthenticated caller sees nothing. Bind this when your seats don't
    // live on beam's memberships table. There is no `model` key, and you do not need one: the resource
    // honours the top-level `user_model` above. `UserData` declares
    // `backing: ConfiguredUserBacking::class`, which reads it when the container resolves the backing at
    // request time, so you do not need to override the DTO at all. And do not reach for the old escape
    // hatch as a fallback: a host subclass that re-declares `key: 'users'` and is LISTED in
    // `beam.core.resources.classes` is registered before beam's own attributed classes and is displaced
    // by them — measured 2026-08-28 at `~/Herd/splicewire`, whose override loses today. Only a
    // re-registration from the host's own provider `boot()` lands after beam's and wins. `UserData`'s
    // docblock carries the measurement and both routes.
    'users' => [
        'scope' => null,
    ],

    // The package's `/operator` home (`operator.home`): the user, team and pending-invitation counts,
    // and links to the operator pages this host mounts. `enabled` false leaves `/operator` entirely to
    // the host (so does a host route already named `operator.home`). The links are read off the router:
    // every GET route named `operator.*` with no required parameter whose `can:` gates the viewer
    // passes (a parameter in its domain counts: a link cannot be built without it). `areas` names or hides
    // them by route name, e.g. `['operator.admin' => 'Everything else', 'operator.debug' => false]`; an
    // unnamed one is labelled from its route name in plain words. `developer_note` draws a developer's
    // note about ejecting the page at its foot. It is off, and a local environment or `app.debug` does not
    // turn it on: the owner browsing their own site locally is the operator who is signed in.
    'operator_shell' => [
        'enabled' => true,
        'areas' => [],
        'developer_note' => false,
    ],
];
