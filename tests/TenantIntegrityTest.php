<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\BonesService\Orm\Exceptions\InvalidFieldException;
use Bayfront\BonesService\Orm\OrmResource;
use Bayfront\BonesService\Rbac\Models\TenantInvitationsModel;
use Bayfront\BonesService\Rbac\Models\TenantPermissionsModel;
use Bayfront\BonesService\Rbac\Models\TenantRolePermissionsModel;
use Bayfront\BonesService\Rbac\Models\TenantRolesModel;
use Bayfront\BonesService\Rbac\Models\TenantTeamsModel;
use Bayfront\BonesService\Rbac\Models\TenantUserRolesModel;
use Bayfront\BonesService\Rbac\Models\TenantUsersModel;
use Bayfront\BonesService\Rbac\Models\TenantUserTeamsModel;
use Bayfront\BonesService\Rbac\Models\PermissionsModel;
use Bayfront\BonesService\Rbac\User;

/**
 * Related tenant resources must belong to the same tenant.
 */
class TenantIntegrityTest extends RbacTestCase
{

    private OrmResource $tenant_a;
    private OrmResource $tenant_b;
    private string $tenant_user_a; // Tenant user of the owner of tenant A
    private OrmResource $member;
    private string $member_tenant_user_a; // Tenant user of the member in tenant A

    protected function setUp(): void
    {

        parent::setUp();

        $owner = $this->createUser('owner@example.com');

        $this->tenant_a = $this->createTenant($owner, 'tenant-a');
        $this->tenant_b = $this->createTenant($owner, 'tenant-b');

        $tenant_user = (new TenantUsersModel($this->rbacService))->findByUserId($this->id($this->tenant_a), $this->id($owner));

        $this->tenant_user_a = $this->id($tenant_user);

        $this->member = $this->createUser('member@example.com');

        $this->member_tenant_user_a = $this->id((new TenantUsersModel($this->rbacService))->create([
            'tenant' => $this->id($this->tenant_a),
            'user' => $this->id($this->member)
        ]));

    }

    /**
     * Insert row directly, bypassing model validation (as existing data may).
     *
     * @param string $table
     * @param array<string, string> $values
     * @return void
     */
    private function insertRow(string $table, array $values): void
    {
        $this->rbacService->ormService->db->insert($table, array_merge(['id' => uniqid()], $values), false);
    }

    private function createRole(OrmResource $tenant): string
    {
        return $this->id((new TenantRolesModel($this->rbacService))->create([
            'tenant' => $this->id($tenant),
            'name' => 'Role'
        ]));
    }

    private function createTeam(OrmResource $tenant): string
    {
        return $this->id((new TenantTeamsModel($this->rbacService))->create([
            'tenant' => $this->id($tenant),
            'name' => 'Team'
        ]));
    }

    private function createTenantPermission(OrmResource $tenant, string $name): string
    {

        $permission = (new PermissionsModel($this->rbacService))->create([
            'name' => $name
        ]);

        return $this->id((new TenantPermissionsModel($this->rbacService))->create([
            'tenant' => $this->id($tenant),
            'permission' => $this->id($permission)
        ]));

    }

    public function testTenantUserRoleMustBelongToTenant(): void
    {

        $tenantUserRolesModel = new TenantUserRolesModel($this->rbacService);

        $user_role = $tenantUserRolesModel->create([
            'tenant_user' => $this->tenant_user_a,
            'role' => $this->createRole($this->tenant_a)
        ]);

        $this->expectException(InvalidFieldException::class);

        $tenantUserRolesModel->update($this->id($user_role), [
            'role' => $this->createRole($this->tenant_b)
        ]);

    }

    public function testTenantUserRoleFromOtherTenantCannotBeCreated(): void
    {

        $this->expectException(InvalidFieldException::class);

        (new TenantUserRolesModel($this->rbacService))->create([
            'tenant_user' => $this->tenant_user_a,
            'role' => $this->createRole($this->tenant_b)
        ]);

    }

    public function testTenantUserTeamMustBelongToTenant(): void
    {

        $tenantUserTeamsModel = new TenantUserTeamsModel($this->rbacService);

        $tenantUserTeamsModel->create([
            'tenant_user' => $this->tenant_user_a,
            'team' => $this->createTeam($this->tenant_a)
        ]);

        $this->expectException(InvalidFieldException::class);

        $tenantUserTeamsModel->create([
            'tenant_user' => $this->tenant_user_a,
            'team' => $this->createTeam($this->tenant_b)
        ]);

    }

    public function testTenantRolePermissionMustBelongToTenant(): void
    {

        $tenantRolePermissionsModel = new TenantRolePermissionsModel($this->rbacService);

        $role = $this->createRole($this->tenant_a);

        $tenantRolePermissionsModel->create([
            'role' => $role,
            'tenant_permission' => $this->createTenantPermission($this->tenant_a, 'records.read')
        ]);

        $this->expectException(InvalidFieldException::class);

        $tenantRolePermissionsModel->create([
            'role' => $role,
            'tenant_permission' => $this->createTenantPermission($this->tenant_b, 'records.update')
        ]);

    }

    public function testTenantInvitationRoleMustBelongToTenant(): void
    {

        $tenantInvitationsModel = new TenantInvitationsModel($this->rbacService);

        $tenantInvitationsModel->create([
            'email' => 'invited@example.com',
            'tenant' => $this->id($this->tenant_a),
            'role' => $this->createRole($this->tenant_a)
        ]);

        $this->expectException(InvalidFieldException::class);

        $tenantInvitationsModel->create([
            'email' => 'other@example.com',
            'tenant' => $this->id($this->tenant_a),
            'role' => $this->createRole($this->tenant_b)
        ]);

    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function tenantResourceProvider(): array
    {
        return [
            'role' => [TenantRolesModel::class, 'role'],
            'team' => [TenantTeamsModel::class, 'team'],
            'tenant user' => [TenantUsersModel::class, 'tenant user'],
            'tenant permission' => [TenantPermissionsModel::class, 'tenant permission']
        ];
    }

    /**
     * @dataProvider tenantResourceProvider
     * @param class-string $model_class
     */
    public function testTenantCannotBeChanged(string $model_class, string $type): void
    {

        $id = match ($type) {
            'role' => $this->createRole($this->tenant_a),
            'team' => $this->createTeam($this->tenant_a),
            'tenant user' => $this->member_tenant_user_a,
            default => $this->createTenantPermission($this->tenant_a, 'records.read')
        };

        /** @var TenantRolesModel|TenantTeamsModel|TenantUsersModel|TenantPermissionsModel $model */
        $model = new $model_class($this->rbacService);

        // Same tenant is allowed
        $model->update($id, ['tenant' => $this->id($this->tenant_a)]);

        $this->expectException(InvalidFieldException::class);

        $model->update($id, ['tenant' => $this->id($this->tenant_b)]);

    }

    public function testUserInheritsPermissionsFromRole(): void
    {

        $role = $this->createRole($this->tenant_a);

        (new TenantRolePermissionsModel($this->rbacService))->create([
            'role' => $role,
            'tenant_permission' => $this->createTenantPermission($this->tenant_a, 'records.read')
        ]);

        // Existing permission of another tenant is ignored

        $this->insertRow('tenant_role_permissions', [
            'role' => $role,
            'tenant_permission' => $this->createTenantPermission($this->tenant_b, 'records.delete')
        ]);

        (new TenantUserRolesModel($this->rbacService))->create([
            'tenant_user' => $this->member_tenant_user_a,
            'role' => $role
        ]);

        $user = new User($this->rbacService, $this->member);
        $tenant_id = $this->id($this->tenant_a);

        $this->assertSame(['records.read'], array_column($user->getPermissions($tenant_id), 'name'));
        $this->assertTrue($user->canDoAll($tenant_id, ['records.read']));
        $this->assertFalse($user->canDoAny($tenant_id, ['records.delete']));

    }

    public function testUserIgnoresExistingCrossTenantRoles(): void
    {

        $role_a = $this->createRole($this->tenant_a);
        $role_b = $this->createRole($this->tenant_b);

        // Tenant B permission assigned to tenant A role, and tenant B role assigned to tenant A user

        $this->insertRow('tenant_role_permissions', [
            'role' => $role_a,
            'tenant_permission' => $this->createTenantPermission($this->tenant_b, 'records.delete')
        ]);

        $this->insertRow('tenant_user_roles', ['tenant_user' => $this->member_tenant_user_a, 'role' => $role_a]);
        $this->insertRow('tenant_user_roles', ['tenant_user' => $this->member_tenant_user_a, 'role' => $role_b]);
        $this->insertRow('tenant_user_teams', ['tenant_user' => $this->member_tenant_user_a, 'team' => $this->createTeam($this->tenant_b)]);

        $user = new User($this->rbacService, $this->member);
        $tenant_id = $this->id($this->tenant_a);

        $this->assertTrue($user->hasRole($tenant_id, $role_a));
        $this->assertFalse($user->hasRole($tenant_id, $role_b));
        $this->assertSame([], $user->getTeams($tenant_id));
        $this->assertSame([], $user->getPermissions($tenant_id));
        $this->assertFalse($user->canDoAny($tenant_id, ['records.delete']));

    }

}
