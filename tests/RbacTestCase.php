<?php

namespace Bayfront\BonesService\Rbac\Tests;

use Bayfront\Bones\Application\Services\Events\EventService;
use Bayfront\Bones\Application\Services\Filters\FilterService;
use Bayfront\Bones\Application\Utilities\App;
use Bayfront\Bones\Bones;
use Bayfront\BonesService\Orm\OrmResource;
use Bayfront\BonesService\Orm\OrmService;
use Bayfront\BonesService\Rbac\Models\TenantsModel;
use Bayfront\BonesService\Rbac\Models\UsersModel;
use Bayfront\BonesService\Rbac\RbacService;
use Bayfront\Container\Container;
use Bayfront\Hooks\Hooks;
use Bayfront\SimplePdo\Db;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Creates an RbacService using an in-memory SQLite database.
 */
abstract class RbacTestCase extends TestCase
{

    protected RbacService $rbacService;

    /**
     * RBAC service config.
     *
     * @var array<string, mixed>
     */
    protected array $config = [
        'user' => [
            'require_verification' => false,
            'token' => [
                'revocable' => false
            ]
        ]
    ];

    protected function setUp(): void
    {

        $this->setAppConfig([
            'app' => [
                'key' => 'test-app-key-test-app-key-test-app-key'
            ]
        ]);

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $created = 'created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NULL';

        $pdo->exec("CREATE TABLE users (id TEXT PRIMARY KEY, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, salt TEXT NOT NULL, meta TEXT NULL, admin INTEGER NOT NULL DEFAULT 0, enabled INTEGER NOT NULL DEFAULT 0, $created, verified_at TEXT NULL)");
        $pdo->exec("CREATE TABLE tenants (id TEXT PRIMARY KEY, owner TEXT NULL, domain TEXT NOT NULL UNIQUE, name TEXT NOT NULL, meta TEXT NULL, enabled INTEGER NOT NULL DEFAULT 0, $created)");
        $pdo->exec("CREATE TABLE tenant_users (id TEXT PRIMARY KEY, tenant TEXT NOT NULL, user TEXT NOT NULL, $created, UNIQUE (tenant, user))");
        $pdo->exec("CREATE TABLE tenant_roles (id TEXT PRIMARY KEY, tenant TEXT NOT NULL, name TEXT NOT NULL, description TEXT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_teams (id TEXT PRIMARY KEY, tenant TEXT NOT NULL, name TEXT NOT NULL, description TEXT NULL, $created)");
        $pdo->exec("CREATE TABLE permissions (id TEXT PRIMARY KEY, name TEXT NOT NULL UNIQUE, description TEXT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_permissions (id TEXT PRIMARY KEY, tenant TEXT NOT NULL, permission TEXT NOT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_role_permissions (id TEXT PRIMARY KEY, role TEXT NOT NULL, tenant_permission TEXT NOT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_user_roles (id TEXT PRIMARY KEY, tenant_user TEXT NOT NULL, role TEXT NOT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_user_teams (id TEXT PRIMARY KEY, tenant_user TEXT NOT NULL, team TEXT NOT NULL, $created)");
        $pdo->exec("CREATE TABLE tenant_invitations (id TEXT PRIMARY KEY, email TEXT NOT NULL, tenant TEXT NOT NULL, role TEXT NOT NULL, expires_at TEXT NULL, $created)");
        $pdo->exec("CREATE TABLE user_meta (id TEXT PRIMARY KEY, user TEXT NOT NULL, meta_key TEXT NOT NULL COLLATE NOCASE, meta_value TEXT NULL, $created, UNIQUE (user, meta_key))");
        $pdo->exec("CREATE TABLE user_keys (id TEXT PRIMARY KEY, user TEXT NOT NULL, name TEXT NULL, key_value BLOB NULL, allowed_domains TEXT NULL, allowed_ips TEXT NULL, expires_at TEXT NULL, last_used TEXT NULL, $created)");
        $pdo->exec("CREATE TABLE user_tokens (id TEXT PRIMARY KEY, user TEXT NOT NULL, type TEXT NOT NULL, expires INTEGER NOT NULL, ip TEXT NULL, meta TEXT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");

        $hooks = new Hooks();

        $ormService = new OrmService(new EventService($hooks), new FilterService($hooks), new Db($pdo), [
            'resource' => [
                'default_limit' => 100,
                'max_limit' => 500,
                'max_related_depth' => 3
            ]
        ]);

        $this->rbacService = new RbacService($ormService, $this->config);

        $container = new Container();
        $container->set(OrmService::class, $ormService);
        $container->set(RbacService::class, $this->rbacService);

        Bones::$container = $container;

    }

    /**
     * Set app config values, bypassing config files.
     *
     * @param array<string, mixed> $config
     * @return void
     */
    protected function setAppConfig(array $config): void
    {
        (new ReflectionProperty(App::class, 'config'))->setValue(null, $config);
        (new ReflectionProperty(App::class, 'config_cached'))->setValue(null, true);
    }

    /**
     * Get primary key of resource as a string.
     *
     * @param OrmResource $resource
     * @return string
     */
    protected function id(OrmResource $resource): string
    {
        $id = $resource->getPrimaryKey();
        $this->assertIsString($id);
        return $id;
    }

    /**
     * Create enabled user.
     *
     * @param string $email
     * @return OrmResource
     */
    protected function createUser(string $email): OrmResource
    {
        return (new UsersModel($this->rbacService))->create([
            'email' => $email,
            'password' => 'password',
            'enabled' => true
        ]);
    }

    /**
     * Create enabled tenant, which adds the owner as a tenant user.
     *
     * @param OrmResource $owner
     * @param string $domain
     * @return OrmResource
     */
    protected function createTenant(OrmResource $owner, string $domain): OrmResource
    {
        return (new TenantsModel($this->rbacService))->create([
            'owner' => $this->id($owner),
            'domain' => $domain,
            'name' => $domain,
            'enabled' => true
        ]);
    }

}
