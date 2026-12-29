<?php

namespace Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DomainRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_registry_has_expected_structure_and_valid_statuses(): void
    {
        $registry = config('domain_registry');
        $expectedDomainKeys = [
            'authentication',
            'administration',
            'assignment',
            'assessment',
            'attendance',
            'report_card',
            'maintenance',
            'finance',
        ];

        $this->assertSame($expectedDomainKeys, array_keys($registry['domains']));
        $this->assertSame(['dashboard.view'], $registry['cross_domain_permissions']);

        foreach ($registry['domains'] as $domain) {
            $this->assertSame(
                ['label', 'status', 'description', 'permissions'],
                array_keys($domain)
            );
            $this->assertNotSame('', $domain['label']);
            $this->assertContains($domain['status'], ['active', 'planned', 'maintenance']);
            $this->assertNotSame('', $domain['description']);
            $this->assertIsArray($domain['permissions']);
        }

        $this->assertSame('active', $registry['domains']['administration']['status']);
        $this->assertSame('active', $registry['domains']['assignment']['status']);
        $this->assertSame('active', $registry['domains']['attendance']['status']);
        $this->assertSame('active', $registry['domains']['maintenance']['status']);
        $this->assertSame('planned', $registry['domains']['finance']['status']);
        $this->assertSame([], $registry['domains']['finance']['permissions']);
        $this->assertNotContains(
            'dashboard.view',
            $registry['domains']['authentication']['permissions']
        );
    }

    public function test_registry_accounts_for_every_permission_seeded_for_web_guard(): void
    {
        $this->seed(PermissionSeeder::class);

        $registry = config('domain_registry');
        $registeredPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $mappedPermissions = $registry['cross_domain_permissions'];

        foreach ($registry['domains'] as $domain) {
            $mappedPermissions = array_merge($mappedPermissions, $domain['permissions']);
        }

        sort($mappedPermissions);

        $this->assertCount(56, $registeredPermissions);
        $this->assertCount(56, $mappedPermissions);
        $this->assertSame($registeredPermissions, $mappedPermissions);
        $this->assertSame(count($mappedPermissions), count(array_unique($mappedPermissions)));
    }

    public function test_every_registered_permission_has_an_indonesian_label(): void
    {
        $this->seed(PermissionSeeder::class);

        $registeredPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();

        $this->assertSame(
            [],
            array_values(array_diff($registeredPermissions, array_keys(config('domain_registry.permission_labels'))))
        );
        $this->assertArrayNotHasKey(
            'rpp.manage',
            config('domain_registry.permission_labels')
        );
    }
}
