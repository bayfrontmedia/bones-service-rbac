<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\BonesService\Orm\Exceptions\InvalidFieldException;
use Bayfront\BonesService\Orm\Exceptions\OrmServiceException;
use Bayfront\BonesService\Rbac\Models\UserMetaModel;

class ProtectedPrefixTest extends RbacTestCase
{

    private UserMetaModel $userMetaModel;
    private string $user_id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userMetaModel = new UserMetaModel($this->rbacService);
        $this->user_id = $this->id($this->createUser('user@example.com'));
    }

    public function testUnprotectedKeyCanBeWritten(): void
    {

        $meta = $this->userMetaModel->create([
            'user' => $this->user_id,
            'meta_key' => 'theme',
            'meta_value' => 'dark'
        ]);

        $this->assertSame('dark', $meta->get('meta_value'));

    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedKeyProvider(): array
    {
        return [
            'lowercase' => ['_app-tfa'],
            'uppercase' => ['_APP-tfa'],
            'mixed case' => ['_App-tfa']
        ];
    }

    /**
     * @dataProvider protectedKeyProvider
     */
    public function testProtectedKeyCannotBeWrittenInAnyCase(string $meta_key): void
    {

        $this->expectException(InvalidFieldException::class);

        $this->userMetaModel->create([
            'user' => $this->user_id,
            'meta_key' => $meta_key,
            'meta_value' => 'value'
        ]);

    }

    public function testProtectedKeyCanBeWrittenWithProtectedPrefix(): void
    {

        $meta = $this->userMetaModel->withProtectedPrefix()->create([
            'user' => $this->user_id,
            'meta_key' => '_app-tfa',
            'meta_value' => 'value'
        ]);

        $this->assertSame('_app-tfa', $meta->get('meta_key'));

        // The filter is reset after the action completes

        $this->expectException(InvalidFieldException::class);

        $this->userMetaModel->create([
            'user' => $this->user_id,
            'meta_key' => '_app-other',
            'meta_value' => 'value'
        ]);

    }

    public function testProtectedPrefixFilterIsResetWhenExceptionIsThrown(): void
    {

        try {

            $this->userMetaModel->withProtectedPrefix()->create([ // Missing required meta_key
                'user' => $this->user_id,
                'meta_value' => 'value'
            ]);

            $this->fail('Expected exception was not thrown');

        } catch (OrmServiceException) {
            // Expected
        }

        $this->expectException(InvalidFieldException::class);

        $this->userMetaModel->create([
            'user' => $this->user_id,
            'meta_key' => '_app-tfa',
            'meta_value' => 'value'
        ]);

    }

    public function testDeleteExpiredTotps(): void
    {

        $this->userMetaModel->withProtectedPrefix()->create([
            'user' => $this->user_id,
            'meta_key' => '_app-tfa',
            'meta_value' => json_encode(['created_at' => 1, 'expires_at' => 2, 'value' => 'hash'])
        ]);

        $this->userMetaModel->deleteExpiredTotps('_app-tfa');

        $this->assertFalse($this->rbacService->ormService->db->exists('user_meta', [
            'meta_key' => '_app-tfa'
        ]));

    }

}
