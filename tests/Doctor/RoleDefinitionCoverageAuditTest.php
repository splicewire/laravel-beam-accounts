<?php

namespace Splicewire\Beam\Accounts\Tests\Doctor;

use Rushing\Doctor\DoctorStatus;
use Splicewire\Beam\Accounts\Authorization\RolePermissions;
use Splicewire\Beam\Accounts\Doctor\RoleDefinitionCoverageAudit;
use Splicewire\Beam\Accounts\Roles\RoleDefinition;
use Splicewire\Beam\Accounts\Roles\RoleDefinitionRegistry;
use Splicewire\Beam\Accounts\Tests\TestCase;
use Splicewire\Beam\Doctor\BeamDoctorManifest;

class RoleDefinitionCoverageAuditTest extends TestCase
{
    public function test_role_ability_and_grant_coverage_is_advisory_and_names_stale_keys(): void
    {
        $roles = app(RoleDefinitionRegistry::class);
        $roles->register(new RoleDefinition('quiet', 'Quiet', invitable: false, assignable: true, grantEligible: false));
        $roles->register(new RoleDefinition('grant-only', 'Grant only', invitable: false, assignable: true, grantEligible: true));
        config()->set('beam.accounts.roles.grants', ['grant-only' => [], 'removed' => []]);
        config()->set('beam.accounts.roles.abilities', [...RolePermissions::DEFAULT_ABILITIES, 'removed' => []]);

        $findings = app(RoleDefinitionCoverageAudit::class)->run();
        $details = array_column(array_map(fn ($finding) => ['detail' => $finding->detail], $findings), 'detail');
        $registration = collect(app(BeamDoctorManifest::class)->registrations())
            ->first(fn ($item) => $item->audit === RoleDefinitionCoverageAudit::class);

        self::assertSame(DoctorStatus::Pass, $findings[0]->status);
        self::assertStringContainsString('INFO: Registered role [quiet]', $details[0]);
        self::assertTrue(collect($details)->contains(fn (string $detail) => str_contains($detail, 'INFO: Registered role [grant-only] has grants but no abilities')));
        self::assertTrue(collect($details)->contains(fn (string $detail) => str_contains($detail, 'unregistered role [removed]')));
        self::assertNotNull($registration);
        self::assertFalse($registration->gate);
    }
}
