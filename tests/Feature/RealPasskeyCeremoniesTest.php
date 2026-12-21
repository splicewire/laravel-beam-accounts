<?php

namespace Splicewire\Beam\Accounts\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Laravel\Passkeys\PasskeysServiceProvider;
use Laravel\Passkeys\Support\WebAuthn;
use Laravel\Sanctum\Sanctum;
use Laravel\Sanctum\SanctumServiceProvider;
use Splicewire\Beam\Accounts\Models\PersonalAccessToken;
use Splicewire\Beam\Accounts\Passkeys\PasskeyAuthenticator;
use Splicewire\Beam\Accounts\Passkeys\PasskeyChallengeStore;
use Splicewire\Beam\Accounts\Tests\Fixtures\PasskeyCeremonyUser;
use Splicewire\Beam\Accounts\Tests\Fixtures\SoftwareAuthenticator;
use Splicewire\Beam\Accounts\Tests\TestCase;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Passkey registration and sign-in through laravel/passkeys' REAL actions, with a software authenticator signing
 * the ceremonies, for both consumers this package wires: the session consumer (Fortify's passkey routes over the
 * upstream controllers) and the token consumer (this package's api/v1 controllers over {@see PasskeyAuthenticator}
 * and {@see PasskeyChallengeStore}). {@see \PasskeyAuthenticatorTest} mocks all four actions and so says nothing
 * about the upstream contract; this file is what a laravel/passkeys or web-auth upgrade has to keep green.
 *
 * The fixture credential was written by laravel/passkeys 0.2.1 through the token consumer below and is replayed
 * byte for byte: a host's stored credentials must keep reading through the `credential` cast and verifying after
 * an upgrade, without re-registration.
 */
class RealPasskeyCeremoniesTest extends TestCase
{
    public const FIXTURE = __DIR__.'/../Fixtures/passkeys/credential-written-by-passkeys-0.2.1.json';

    private string $previousUserModel;

    /**
     * laravel/passkeys' own provider, where a host's package discovery loads it (laravel/* after Fortify, before this
     * package): it binds the default registration, confirmation and deletion responses the upstream controllers
     * return. Testbench does not auto-discover, and the suite's harness has had no passkey ceremony that needed it.
     */
    protected function getPackageProviders($app): array
    {
        $providers = parent::getPackageProviders($app);
        array_splice($providers, array_search(FortifyServiceProvider::class, $providers, true) + 1, 0, [PasskeysServiceProvider::class]);

        return $providers;
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $config = $app['config'];
        $config->set('fortify.features', [...$config->get('fortify.features'), Features::passkeys()]);
        $config->set('auth.providers.users.model', PasskeyCeremonyUser::class);
        $config->set('app.url', 'http://localhost');
        $config->set('passkeys.relying_party_id', 'localhost');
        $config->set('passkeys.allowed_origins', ['http://localhost']);
        // The shipped default reads app.key when the config file loads, before the harness sets it.
        $config->set('passkeys.user_handle_secret', $config->get('app.key'));
        $config->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousUserModel = Passkeys::userModel();
        Passkeys::useUserModel(PasskeyCeremonyUser::class);

        // The package's test app loads no Sanctum provider; a host's does (as ApiLoginLandingTest).
        $this->app->register(SanctumServiceProvider::class);
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        $this->createPersonalAccessTokensSchema();

        // The table this package publishes, from its own stub rather than a hand-made copy.
        (require dirname(__DIR__, 2).'/database/migrations/create_passkeys_table.php.stub')->up();

        Route::get('dashboard', fn () => 'app')->name('dashboard');
        Route::prefix('api/v1')->name('api.v1.')->middleware(['api'])->group(fn () => Route::splicewireAccountsAuthV1());
        Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'auth:sanctum'])->group(fn () => Route::splicewireAccountsSessionV1());
        Route::getRoutes()->refreshNameLookups();
    }

    protected function tearDown(): void
    {
        Passkeys::useUserModel($this->previousUserModel);

        parent::tearDown();
    }

    public function test_session_consumer_registers_and_signs_in_through_fortify_passkey_routes(): void
    {
        $user = $this->makeUser();
        $device = SoftwareAuthenticator::create();

        $creation = $this->actingAs($user, 'web')
            ->withSession(['auth.password_confirmed_at' => time()])
            ->getJson('/user/passkeys/options')
            ->assertOk()
            ->json('options');

        $this->postJson('/user/passkeys', ['name' => 'laptop', 'credential' => $device->register($creation)])
            ->assertSuccessful();

        $passkey = $user->passkeys()->sole();
        $this->assertSame(SoftwareAuthenticator::encode($device->credentialId), $passkey->credential_id);

        $this->app['auth']->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->assertGuest('web');

        $request = $this->getJson('/passkeys/login/options')->assertOk()->json('options');

        $this->postJson('/passkeys/login', ['credential' => $device->assert($request)])
            ->assertOk()
            ->assertJsonPath('redirect', url('/dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($passkey->fresh()->last_used_at);
    }

    public function test_token_consumer_registers_and_signs_in_through_the_api_controllers(): void
    {
        $user = $this->makeUser();
        $device = SoftwareAuthenticator::create();
        Sanctum::actingAs($user, ['*']);

        $creation = $this->postJson('/api/v1/passkeys/registration-options')->assertOk()->json('data');

        $this->postJson('/api/v1/passkeys', [
            'handle' => $creation['handle'],
            'name' => 'phone',
            'credential' => $device->register($creation['options']),
        ])->assertCreated()->assertJsonPath('data.name', 'phone');

        $this->assertSame(SoftwareAuthenticator::encode($device->credentialId), $user->passkeys()->sole()->credential_id);

        $this->app['auth']->forgetGuards();

        $request = $this->postJson('/api/v1/passkey/login-options')->assertOk()->json('data');
        $assertion = $device->assert($request['options']);

        $token = $this->postJson('/api/v1/passkey/login', ['handle' => $request['handle'], 'credential' => $assertion])
            ->assertOk()
            ->assertJsonPath('data.email', 'ada@example.test')
            ->json('data.accessToken');

        $this->assertIsString($token);
        $this->assertStringContainsString('|', $token);
        $this->assertSame(1, $user->tokens()->count());

        // The challenge is single-use: the same assertion against the spent handle is refused.
        $this->postJson('/api/v1/passkey/login', ['handle' => $request['handle'], 'credential' => $assertion])
            ->assertUnauthorized();
    }

    public function test_a_credential_written_by_passkeys_0_2_1_reads_and_verifies_on_the_installed_version(): void
    {
        $fixture = json_decode((string) file_get_contents(self::FIXTURE), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('v0.2.1', $fixture['written_by']['laravel/passkeys']);

        $user = PasskeyCeremonyUser::create($fixture['user'] + ['password' => 'password-1234']);
        DB::table('passkeys')->insert($fixture['row']);

        // The stored column reads through the model's cast and deserializes as a credential record.
        $passkey = Passkey::query()->sole();
        $this->assertIsArray($passkey->credential);
        $record = WebAuthn::fromJson(json_encode($passkey->credential, JSON_THROW_ON_ERROR), CredentialRecord::class);

        $device = SoftwareAuthenticator::fromFixture($fixture['authenticator']);
        $this->assertSame($device->credentialId, $record->publicKeyCredentialId);
        $this->assertSame($device->userHandle(), $record->userHandle);

        // It verifies through the token consumer...
        $request = $this->postJson('/api/v1/passkey/login-options')->assertOk()->json('data');
        $this->postJson('/api/v1/passkey/login', ['handle' => $request['handle'], 'credential' => $device->assert($request['options'])])
            ->assertOk()
            ->assertJsonPath('data.email', $fixture['user']['email']);
        $this->assertNotNull($passkey->fresh()->last_used_at);

        // ...and, with its re-saved record, through the session consumer.
        $this->app['auth']->forgetGuards();
        $options = $this->getJson('/passkeys/login/options')->assertOk()->json('options');
        $this->postJson('/passkeys/login', ['credential' => $device->assert($options)])->assertOk();
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_the_challenge_store_round_trips_both_option_kinds_once(): void
    {
        $user = $this->makeUser();
        $store = app(PasskeyChallengeStore::class);
        $authenticator = app(PasskeyAuthenticator::class);

        $creation = $authenticator->registrationOptions($user);
        $request = $authenticator->loginOptions();
        $creationHandle = $store->put($creation, PublicKeyCredentialCreationOptions::class);
        $requestHandle = $store->put($request, PublicKeyCredentialRequestOptions::class);

        $creationBack = $store->pull($creationHandle);
        $requestBack = $store->pull($requestHandle);

        $this->assertInstanceOf(PublicKeyCredentialCreationOptions::class, $creationBack);
        $this->assertInstanceOf(PublicKeyCredentialRequestOptions::class, $requestBack);
        $this->assertSame(WebAuthn::toJson($creation), WebAuthn::toJson($creationBack));
        $this->assertSame(WebAuthn::toJson($request), WebAuthn::toJson($requestBack));
        $this->assertNull($store->pull($creationHandle));
    }

    protected function makeUser(): PasskeyCeremonyUser
    {
        return PasskeyCeremonyUser::create(['name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'password-1234']);
    }
}
