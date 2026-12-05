<?php

namespace Splicewire\Beam\Accounts\Roles;

use InvalidArgumentException;
use LogicException;
use Rushing\Popcorn\Registries\BasicRegistry;
use Rushing\Popcorn\Registries\ForwardsToRegistryStore;
use Rushing\Popcorn\Registries\Gated;
use Rushing\Popcorn\Registries\IsRegistry;
use Rushing\Popcorn\Registries\OnKeyDuplicate;
use Rushing\Popcorn\Registries\PopulationRequirement;
use Rushing\Popcorn\Registries\Registrar;
use Rushing\Popcorn\Registries\Registry;
use Rushing\Popcorn\Registries\RegistryKey;

#[IsRegistry(
    root: 'beam.accounts.roles.definitions',
    entryType: RoleDefinition::class,
    onKeyDuplicate: OnKeyDuplicate::Supersede,
    populationRequirement: PopulationRequirement::Required,
    description: 'Team roles and their invitation, assignment, and grant-eligibility gates.',
)]
class RoleDefinitionRegistry implements Gated, Registry
{
    use ForwardsToRegistryStore;

    private BasicRegistry $definitions;

    public function __construct()
    {
        $this->definitions = BasicRegistry::for($this);
    }

    public function register(RegistryKey|string|RoleDefinition $key, mixed $entry = null, ?string $by = null, ?string $ability = null): static
    {
        if ($key instanceof RoleDefinition) {
            $entry = $key;
            $key = $entry->key;
        } elseif (is_array($entry)) {
            $entry = $this->fromConfig((string) $key, $entry);
        }

        if (! $entry instanceof RoleDefinition) {
            throw new InvalidArgumentException(sprintf('A role definition for `%s` must be a %s or a config array.', (string) $key, RoleDefinition::class));
        }

        if ((string) $key !== $entry->key) {
            throw new InvalidArgumentException(sprintf('Role key `%s` does not match definition key `%s`.', (string) $key, $entry->key));
        }

        $this->definitions->register($key, $entry, $by, $ability);

        return $this;
    }

    public function attach(Registrar $registrar): void
    {
        // Route every registered value through this registry's config conversion and checks.
        // Passing the inner store would let a ConfigRegistrar install raw arrays as entries.
        $registrar->fill($this);
    }

    protected function store(): BasicRegistry
    {
        return $this->definitions;
    }

    /** A role read from persisted membership/invitation data, or null if this host does not know it. */
    public function get(string $key): ?RoleDefinition
    {
        $definition = $this->tryResolve($key);

        return $definition instanceof RoleDefinition ? $definition : null;
    }

    /** A role key selected by current code/config; missing declarations are programming errors. */
    public function require(string $key): RoleDefinition
    {
        $definition = $this->resolve($key);

        if (! $definition instanceof RoleDefinition) {
            throw new InvalidArgumentException(sprintf('Registry key `%s` did not resolve to a role definition.', $key));
        }

        return $definition;
    }

    /** Fail host boot when its final, superseding configuration removes or disables ownership assignment. */
    public function assertOwnerAssignable(): void
    {
        $owner = $this->get('owner');

        if ($owner === null) {
            throw new LogicException('Required role [owner] is missing from registry [beam.accounts.roles.definitions].');
        }

        if (! $owner->assignable) {
            throw new LogicException('Required role [owner] in registry [beam.accounts.roles.definitions] must be assignable.');
        }
    }

    /** @return array<string, RoleDefinition> */
    public function all(): array
    {
        $definitions = [];

        foreach ($this->definitions->relativeKeys() as $key) {
            $entry = $this->resolve($key);
            if ($entry instanceof RoleDefinition) {
                $definitions[(string) $key] = $entry;
            }
        }

        return $definitions;
    }

    /** @return list<RoleDefinition> */
    public function assignable(): array
    {
        return array_values(array_filter($this->all(), static fn (RoleDefinition $role): bool => $role->assignable));
    }

    /** @return list<RoleDefinition> */
    public function invitable(): array
    {
        return array_values(array_filter($this->all(), static fn (RoleDefinition $role): bool => $role->invitable));
    }

    /** @return list<RoleDefinition> */
    public function grantEligible(): array
    {
        return array_values(array_filter($this->all(), static fn (RoleDefinition $role): bool => $role->grantEligible));
    }

    /** @return list<string> */
    public function values(): array
    {
        return array_map(static fn (RoleDefinition $role): string => $role->key, array_values($this->all()));
    }

    /** @return list<string> */
    public function assignableValues(): array
    {
        return array_map(static fn (RoleDefinition $role): string => $role->key, $this->assignable());
    }

    /** @return list<string> */
    public function invitableValues(): array
    {
        return array_map(static fn (RoleDefinition $role): string => $role->key, $this->invitable());
    }

    /** @return list<string> */
    public function grantEligibleValues(): array
    {
        return array_map(static fn (RoleDefinition $role): string => $role->key, $this->grantEligible());
    }

    /**
     * @param  list<RoleDefinition>|null  $roles
     * @return list<array{value: string, label: string}>
     */
    public function options(?array $roles = null): array
    {
        return array_map(static fn (RoleDefinition $role): array => ['value' => $role->key, 'label' => $role->label], $roles ?? array_values($this->all()));
    }

    /** @param array<string, mixed> $config */
    private function fromConfig(string $key, array $config): RoleDefinition
    {
        foreach (['invitable', 'assignable', 'grantEligible'] as $gate) {
            if (! array_key_exists($gate, $config)) {
                throw new InvalidArgumentException("Config [beam.accounts.roles.definitions.{$key}] omits required gate [{$gate}].");
            }

            if (! is_bool($config[$gate])) {
                throw new InvalidArgumentException("Config [beam.accounts.roles.definitions.{$key}] gate [{$gate}] must be a boolean.");
            }
        }

        if (! isset($config['label']) || ! is_string($config['label'])) {
            throw new InvalidArgumentException("Config [beam.accounts.roles.definitions.{$key}] omits required label [label].");
        }

        return new RoleDefinition(
            key: $key,
            label: $config['label'],
            invitable: $config['invitable'],
            assignable: $config['assignable'],
            grantEligible: $config['grantEligible'],
        );
    }
}
