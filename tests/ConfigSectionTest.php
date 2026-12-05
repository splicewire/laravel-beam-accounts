<?php

namespace Splicewire\Beam\Accounts\Tests;

use ReflectionClass;
use ReflectionNamedType;
use Schemastud\DataSchemas\Migration\AcceptanceGate;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Accounts\BeamAccountsManager;
use Splicewire\Beam\Accounts\Config\BeamAccountsSection;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\ConfigSectionCoverage;
use Splicewire\Beam\Config\ConfigSectionReader;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Config\ConfigSectionSchema;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;

class ConfigSectionTest extends TestCase
{
    public function test_the_package_registers_its_section(): void
    {
        $registered = app(ConfigSectionRegistry::class)->get('beam.accounts');

        $this->assertNotNull($registered);
        $this->assertSame(BeamAccountsSection::class, $registered->section);
        $this->assertSame('splicewire/laravel-beam-accounts', $registered->owner);
        $this->assertSame(dirname(__DIR__).'/config/beam/accounts.php', $registered->packageFile);
    }

    public function test_the_shipped_config_is_covered_without_drafts_and_passes_the_gate(): void
    {
        $shipped = require dirname(__DIR__).'/config/beam/accounts.php';
        $schema = app(ConfigSectionSchema::class)->for(BeamAccountsSection::class);

        $this->assertSame([], ConfigSectionCoverage::uncovered(BeamAccountsSection::class, $shipped));
        $this->assertSame([], ConfigSectionCoverage::drafts(BeamAccountsSection::class));
        $this->assertTrue(app(AcceptanceGate::class)->accepts($shipped, $schema));

        $hostOverride = array_replace_recursive($shipped, ['api' => ['enabled' => false]]);
        $this->assertTrue(app(AcceptanceGate::class)->accepts($hostOverride, $schema));
    }

    public function test_role_definitions_are_declared_as_a_map_of_complete_role_entries(): void
    {
        $schema = app(ConfigSectionSchema::class)->for(BeamAccountsSection::class);

        $definitions = $schema['$defs']['BeamAccountsRolesConfig']['properties']['definitions'];

        $this->assertSame('object', $definitions['anyOf'][0]['type']);
        $this->assertSame('#/$defs/BeamAccountsRoleDefinitionConfig', $definitions['anyOf'][0]['additionalProperties']['$ref']);
        $this->assertSame(
            ['label', 'invitable', 'assignable', 'grantEligible'],
            $schema['$defs']['BeamAccountsRoleDefinitionConfig']['required'],
        );
    }

    public function test_every_key_has_the_expected_tier_control_and_secret_declaration(): void
    {
        $walk = function (string $class, array $path = []) use (&$walk): void {
            foreach ((new ReflectionClass($class))->getConstructor()->getParameters() as $parameter) {
                $segment = $parameter->getName();
                $keyPath = [...$path, $segment];
                $this->assertNotEmpty($parameter->getAttributes(ConfigKey::class), implode('.', $keyPath));
                $key = BeamAccountsSection::keyDeclaration($keyPath);

                $this->assertSame(ConfigTier::Host, $key->ceiling, implode('.', $keyPath));
                $this->assertSame(ConfigEffect::Deploy, $key->effect, implode('.', $keyPath));
                $this->assertSame($keyPath === ['demo', 'password'], $key->secret, implode('.', $keyPath));

                $type = $parameter->getType();
                if ($type instanceof ReflectionNamedType && ! $type->isBuiltin() && is_subclass_of($type->getName(), Data::class)) {
                    $walk($type->getName(), $keyPath);
                }
            }
        };

        $walk(BeamAccountsSection::class);
        $this->assertSame(ConfigTier::Host, BeamAccountsSection::keyDeclaration(['entitlements', 'bundles'])->ceiling);
        $this->assertSame(ConfigTier::Host, BeamAccountsSection::keyDeclaration(['tokens', 'kinds'])->ceiling);
    }

    public function test_host_values_admit_documented_false_null_and_empty_list_shapes(): void
    {
        $shipped = require dirname(__DIR__).'/config/beam/accounts.php';
        $schema = app(ConfigSectionSchema::class)->for(BeamAccountsSection::class);
        $hostValues = array_replace_recursive($shipped, [
            'demo' => ['enabled' => true],
            'entitlements' => ['grantees' => null],
            'roles' => ['grants' => ['member' => [self::class => []]]],
            'teams' => ['model' => false],
        ]);

        $this->assertTrue(app(AcceptanceGate::class)->accepts($hostValues, $schema));

        config(['beam.accounts.teams.model' => false]);
        $this->assertNull(app(BeamAccountsManager::class)->teamModel());
    }

    public function test_callable_scope_values_are_read_as_class_markers(): void
    {
        $resolver = static fn (): ?object => null;
        $userScope = static fn ($query, $user) => $query;
        $tokenScope = static fn ($query, $user) => $query;
        config([
            'beam.accounts.teams.resolver' => $resolver,
            'beam.accounts.users.scope' => $userScope,
            'beam.accounts.tokens.scope' => $tokenScope,
        ]);

        $registered = app(ConfigSectionRegistry::class)->get('beam.accounts');
        $row = app(ConfigSectionReader::class)->read($registered);
        $values = collect($row->keys)->keyBy('pointer');

        $this->assertSame(['$object' => $resolver::class], $values['/teams/resolver']->value);
        $this->assertSame(['$object' => $userScope::class], $values['/users/scope']->value);
        $this->assertSame(['$object' => $tokenScope::class], $values['/tokens/scope']->value);
    }

    public function test_read_redacts_the_demo_password_without_changing_runtime_config(): void
    {
        $fake = 'FAKE-accounts-password-for-redaction-test';
        config(['beam.accounts.demo.password' => $fake]);
        $registered = app(ConfigSectionRegistry::class)->get('beam.accounts');

        $row = app(ConfigSectionReader::class)->read($registered);
        $serialized = json_encode($row, JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString($fake, $serialized);
        $secretKey = collect($row->keys)->firstWhere('pointer', '/demo/password');
        $this->assertNotNull($secretKey);
        $this->assertTrue($secretKey->secret);
        $this->assertNull($secretKey->value);
        $this->assertSame($fake, config('beam.accounts.demo.password'));
    }
}
