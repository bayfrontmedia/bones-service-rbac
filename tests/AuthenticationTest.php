<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\BonesService\Rbac\Authenticators\PasswordAuthenticator;
use Bayfront\BonesService\Rbac\Authenticators\TokenAuthenticator;
use Bayfront\BonesService\Rbac\Authenticators\UserKeyAuthenticator;
use Bayfront\BonesService\Rbac\Exceptions\Authentication\InvalidPasswordException;
use Bayfront\BonesService\Rbac\Exceptions\Authentication\InvalidTokenException;
use Bayfront\BonesService\Rbac\Exceptions\Authentication\TokenDoesNotExistException;
use Bayfront\BonesService\Rbac\Exceptions\Authentication\UserDoesNotExistException;
use Bayfront\BonesService\Rbac\Models\UserKeysModel;
use Bayfront\BonesService\Rbac\Models\UserTokensModel;
use Bayfront\BonesService\Rbac\RbacService;

class AuthenticationTest extends RbacTestCase
{

    private string $user_id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user_id = $this->id($this->createUser('user@example.com'));
    }

    /**
     * Recreate service with merged config.
     *
     * @param array<string, mixed> $config
     * @return void
     */
    private function withConfig(array $config): void
    {
        $this->rbacService = new RbacService($this->rbacService->ormService, array_replace_recursive($this->config, $config));
    }

    public function testPasswordAuthentication(): void
    {

        $user = (new PasswordAuthenticator($this->rbacService))->authenticate('user@example.com', 'password');

        $this->assertSame($this->user_id, $user->getId());

    }

    public function testPasswordAuthenticationWithInvalidPassword(): void
    {
        $this->expectException(InvalidPasswordException::class);
        (new PasswordAuthenticator($this->rbacService))->authenticate('user@example.com', 'incorrect');
    }

    public function testPasswordAuthenticationWithUnknownUser(): void
    {
        $this->expectException(UserDoesNotExistException::class);
        (new PasswordAuthenticator($this->rbacService))->authenticate('unknown@example.com', 'password');
    }

    public function testAccessTokenWhenNotRevocable(): void
    {

        $token = (new UserTokensModel($this->rbacService))->createToken($this->user_id, UserTokensModel::TOKEN_TYPE_ACCESS);

        $user = (new TokenAuthenticator($this->rbacService))->authenticate($token, TokenAuthenticator::TOKEN_TYPE_ACCESS);

        $this->assertSame($this->user_id, $user->getId());

    }

    public function testAccessTokenWhenRevocable(): void
    {

        $this->withConfig(['user' => ['token' => ['revocable' => true]]]);

        $userTokensModel = new UserTokensModel($this->rbacService);

        $token = $userTokensModel->createToken($this->user_id, UserTokensModel::TOKEN_TYPE_ACCESS);

        $user = (new TokenAuthenticator($this->rbacService))->authenticate($token, TokenAuthenticator::TOKEN_TYPE_ACCESS);

        $this->assertSame($this->user_id, $user->getId());

        // Revoked

        $userTokensModel->deleteAllTokens($this->user_id);

        $this->expectException(TokenDoesNotExistException::class);

        (new TokenAuthenticator($this->rbacService))->authenticate($token, TokenAuthenticator::TOKEN_TYPE_ACCESS);

    }

    public function testRefreshToken(): void
    {

        $token = (new UserTokensModel($this->rbacService))->createToken($this->user_id, UserTokensModel::TOKEN_TYPE_REFRESH);

        $user = (new TokenAuthenticator($this->rbacService))->authenticate($token, TokenAuthenticator::TOKEN_TYPE_REFRESH);

        $this->assertSame($this->user_id, $user->getId());

    }

    public function testTokenOfWrongTypeIsInvalid(): void
    {

        $token = (new UserTokensModel($this->rbacService))->createToken($this->user_id, UserTokensModel::TOKEN_TYPE_ACCESS);

        $this->expectException(InvalidTokenException::class);

        (new TokenAuthenticator($this->rbacService))->authenticate($token, TokenAuthenticator::TOKEN_TYPE_REFRESH);

    }

    public function testUserKeyDoesNotExpireWhenMaxMinsIsZero(): void
    {

        $key = (new UserKeysModel($this->rbacService))->create([
            'user' => $this->user_id,
            'name' => 'Key'
        ]);

        $this->assertNull($key->get('expires_at'));

        $key_value = $key->get('key_value');
        $this->assertIsString($key_value);

        $user = (new UserKeyAuthenticator($this->rbacService))->authenticate($key_value);

        $this->assertSame($this->user_id, $user->getId());

    }

    public function testUserKeyExpiresUsingMaxMins(): void
    {

        $this->withConfig(['user' => ['key' => ['max_mins' => 60]]]);

        $key = (new UserKeysModel($this->rbacService))->create([
            'user' => $this->user_id,
            'name' => 'Key'
        ]);

        $this->assertIsString($key->get('expires_at'));

    }

}
