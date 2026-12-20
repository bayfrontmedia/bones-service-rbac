<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\BonesService\Rbac\RbacService;
use Bayfront\BonesService\Rbac\Totp;

class RbacServiceTest extends RbacTestCase
{

    public function testGetConfig(): void
    {
        $this->assertFalse($this->rbacService->getConfig('user.require_verification'));
        $this->assertSame('default', $this->rbacService->getConfig('does.not.exist', 'default'));
    }

    public function testGetTableNameUsesPrefix(): void
    {
        $this->assertSame('users', $this->rbacService->getTableName(RbacService::TABLE_USERS));

        $prefixed = new RbacService($this->rbacService->ormService, ['table_prefix' => 'rbac_']);

        $this->assertSame('rbac_users', $prefixed->getTableName(RbacService::TABLE_USERS));
    }

    public function testHashMatches(): void
    {
        $hash = $this->rbacService->createHash('value');

        $this->assertNotSame('value', $hash);
        $this->assertTrue($this->rbacService->hashMatches($hash, 'value'));
        $this->assertFalse($this->rbacService->hashMatches($hash, 'other'));
    }

    public function testTotpGetters(): void
    {

        $totp = new Totp([
            'created_at' => 100,
            'expires_at' => 200,
            'value' => 'abc'
        ]);

        $this->assertSame(100, $totp->getCreatedAt());
        $this->assertSame(200, $totp->getExpiresAt());
        $this->assertSame('abc', $totp->getValue());
        $this->assertSame(0, (new Totp([]))->getExpiresAt());
        $this->assertSame('', (new Totp([]))->getValue());

    }

}
