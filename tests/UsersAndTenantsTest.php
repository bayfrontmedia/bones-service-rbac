<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\BonesService\Rbac\Models\TenantInvitationsModel;
use Bayfront\BonesService\Rbac\Models\TenantRolesModel;
use Bayfront\BonesService\Rbac\Models\TenantUsersModel;
use Bayfront\BonesService\Rbac\Models\UsersModel;
use Bayfront\BonesService\Rbac\RbacService;
use Bayfront\BonesService\Rbac\User;

class UsersAndTenantsTest extends RbacTestCase
{

    public function testInvitationDoesNotExpireWhenDurationIsZero(): void
    {

        $owner = $this->createUser('owner@example.com');
        $invited = $this->createUser('invited@example.com');
        $tenant = $this->createTenant($owner, 'tenant');

        $role = (new TenantRolesModel($this->rbacService))->create([
            'tenant' => $this->id($tenant),
            'name' => 'Role'
        ]);

        $tenantInvitationsModel = new TenantInvitationsModel($this->rbacService);

        $invitation = $tenantInvitationsModel->create([
            'email' => 'invited@example.com',
            'tenant' => $this->id($tenant),
            'role' => $this->id($role)
        ]);

        $this->assertNull($invitation->get('expires_at'));

        $tenantInvitationsModel->acceptFromEmail('invited@example.com', $this->id($tenant));

        $this->assertTrue((new TenantUsersModel($this->rbacService))->userInTenant($this->id($tenant), $this->id($invited)));

        $user = new User($this->rbacService, $invited);

        $this->assertTrue($user->hasRole($this->id($tenant), $this->id($role)));

    }

    public function testInvitationExpiresUsingDuration(): void
    {

        $rbacService = new RbacService($this->rbacService->ormService, ['invitation_duration' => 60]);

        $owner = $this->createUser('owner@example.com');
        $tenant = $this->createTenant($owner, 'tenant');

        $role = (new TenantRolesModel($rbacService))->create([
            'tenant' => $this->id($tenant),
            'name' => 'Role'
        ]);

        $invitation = (new TenantInvitationsModel($rbacService))->create([
            'email' => 'invited@example.com',
            'tenant' => $this->id($tenant),
            'role' => $this->id($role)
        ]);

        $this->assertIsString($invitation->get('expires_at'));

    }

    public function testDeleteUnverifiedSkipsTenantOwners(): void
    {

        $rbacService = new RbacService($this->rbacService->ormService, ['user' => ['require_verification' => true]]);

        $owner = $this->createUser('owner@example.com');
        $this->createUser('unverified@example.com');
        $this->createTenant($owner, 'tenant');

        $usersModel = new UsersModel($rbacService);

        $usersModel->deleteUnverified(time() + 60);

        $this->assertSame(1, $usersModel->getCount());
        $this->assertSame($this->id($owner), $this->id($usersModel->findByEmail('owner@example.com')));

    }

    public function testDeleteUnverifiedWhenTenantHasNoOwner(): void
    {

        $rbacService = new RbacService($this->rbacService->ormService, ['user' => ['require_verification' => true]]);

        $owner = $this->createUser('owner@example.com');
        $this->createUser('unverified@example.com');
        $tenant = $this->createTenant($owner, 'tenant');

        // Owner is set to NULL when the owner is deleted
        $this->rbacService->ormService->db->update('tenants', ['owner' => null], ['id' => $this->id($tenant)]);

        $usersModel = new UsersModel($rbacService);

        $usersModel->deleteUnverified(time() + 60);

        $this->assertSame(0, $usersModel->getCount());

    }

    public function testUserWithoutRolesHasNoPermissions(): void
    {

        $owner = $this->createUser('owner@example.com');
        $member = $this->createUser('member@example.com');
        $tenant = $this->createTenant($owner, 'tenant');

        (new TenantUsersModel($this->rbacService))->create([
            'tenant' => $this->id($tenant),
            'user' => $this->id($member)
        ]);

        $user = new User($this->rbacService, $member);

        $this->assertTrue($user->inTenant($this->id($tenant)));
        $this->assertSame([], $user->getRoles($this->id($tenant)));
        $this->assertSame([], $user->getPermissions($this->id($tenant)));

    }

    public function testUserMetaDefaults(): void
    {

        $user = new User($this->rbacService, $this->createUser('user@example.com'));

        $this->assertSame('user@example.com', $user->getEmail());
        $this->assertTrue($user->isEnabled());
        $this->assertFalse($user->isAdmin());
        $this->assertSame('default', $user->getMeta('name', 'default'));
        $this->assertNull($user->getUserMeta('does-not-exist'));

    }

}
