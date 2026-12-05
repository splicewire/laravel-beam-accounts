<?php

namespace Splicewire\Beam\Accounts\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;
use Splicewire\Beam\Localization\BeamSchemaText;

/**
 * The role vocabulary payload the team UI's selects render from — both context subsets of the
 * {@see RoleDefinitionRegistry} in one read: `assignable` and `invitable` are projections of the
 * registered role gates. Served inside the standard `{data: …}` envelope; no hand-authored TS list
 * can drift (FC-11/FC-12).
 */
#[TypeScript]
class RoleOptionsData extends Data
{
    /**
     * @param  RoleOptionData[]  $assignable
     * @param  RoleOptionData[]  $invitable
     */
    public function __construct(
        /** @var RoleOptionData[] */
        public array $assignable,
        /** @var RoleOptionData[] */
        public array $invitable,
    ) {}

    /** The live vocabulary, derived from the registered role gates. */
    public static function current(): self
    {
        $roles = app(RoleDefinitionRegistry::class);

        return new self(
            assignable: self::translatedOptions($roles->assignable()),
            invitable: self::translatedOptions($roles->invitable()),
        );
    }

    /** Built-in labels retain enum localization; host labels are already explicit declarations. */
    private static function translatedOptions(array $roles): array
    {
        return array_map(static function (RoleDefinition $role): RoleOptionData {
            $case = Role::tryFrom($role->key);

            return new RoleOptionData(
                value: $role->key,
                label: $case === null ? $role->label : app(BeamSchemaText::class)->enumCaseLabel($case, $role->label),
            );
        }, $roles);
    }
}
