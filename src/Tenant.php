<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\BonesService\Rbac;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\BonesService\Orm\Exceptions\DoesNotExistException;
use Bayfront\BonesService\Orm\Exceptions\OrmServiceException;
use Bayfront\BonesService\Orm\Exceptions\UnexpectedException;
use Bayfront\BonesService\Orm\OrmResource;
use Bayfront\BonesService\Rbac\Models\TenantMetaModel;

/**
 * Read-only tenant.
 */
class Tenant
{

    public RbacService $rbacService;
    public OrmResource $ormResource;
    /** @var array<mixed> */
    private array $tenant;

    /**
     * @param RbacService $rbacService
     * @param OrmResource $ormResource (TenantsModel resource)
     */
    public function __construct(RbacService $rbacService, OrmResource $ormResource)
    {
        $this->rbacService = $rbacService;
        $this->ormResource = $ormResource;
        $this->tenant = $ormResource->read();
    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant
     * |--------------------------------------------------------------------------
     */

    /**
     * Get tenant resource.
     *
     * @return OrmResource
     */
    public function getResource(): OrmResource
    {
        return $this->ormResource;
    }

    /**
     * Get entire tenant as an object.
     *
     * @return object
     */
    public function asObject(): object
    {
        return $this->ormResource->asObject();
    }

    /**
     * Get entire tenant array.
     *
     * @return array<mixed>
     */
    public function read(): array
    {
        return $this->tenant;
    }

    /**
     * Get single tenant field.
     *
     * @param string $field
     * @param mixed $default (Default value to return)
     * @return mixed
     */
    public function get(string $field, mixed $default = null): mixed
    {
        return Arr::get($this->tenant, $field, $default);
    }

    /**
     * Get tenant ID.
     *
     * @return mixed
     */
    public function getId(): mixed
    {
        return $this->ormResource->getPrimaryKey();
    }

    /**
     * Get owner user ID.
     *
     * @return string
     */
    public function getOwner(): string
    {
        /** @var string $owner */
        $owner = Arr::get($this->tenant, 'owner', '');
        return $owner;
    }

    /**
     * Get domain.
     *
     * @return string
     */
    public function getDomain(): string
    {
        /** @var string $domain */
        $domain = Arr::get($this->tenant, 'domain', '');
        return $domain;
    }

    /**
     * Get name.
     *
     * @return string
     */
    public function getName(): string
    {
        /** @var string $name */
        $name = Arr::get($this->tenant, 'name', '');
        return $name;
    }

    /**
     * Get meta key in dot notation, or default value if not existing.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getMeta(string $key, mixed $default = null): mixed
    {
        $meta = Arr::get($this->tenant, 'meta', []);

        if (!is_array($meta)) { // Meta may be NULL
            return $default;
        }

        return Arr::get($meta, $key, $default);
    }

    /**
     * Is tenant enabled?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return (bool)Arr::get($this->tenant, 'enabled', false);
    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant meta
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, string|null> */
    private array $tenant_meta = [];

    /**
     *
     * @param string $meta_key
     * @return void
     * @throws UnexpectedException
     */
    private function defineTenantMeta(string $meta_key): void
    {

        if (array_key_exists($meta_key, $this->tenant_meta)) { // May be NULL
            return;
        }

        $tenantMetaModel = new TenantMetaModel($this->rbacService);

        try {
            /** @var string $tenant_id */
            $tenant_id = $this->getId();
            $meta = $tenantMetaModel->findByKey($tenant_id, $meta_key);
            /** @var string|null $meta_value */
            $meta_value = $meta->get('meta_value');
            $this->tenant_meta[$meta_key] = $meta_value;
        } catch (DoesNotExistException) {
            $this->tenant_meta[$meta_key] = null;
        }

    }

    /**
     * Get tenant meta by meta key, or NULL if not existing.
     *
     * @param string $meta_key
     * @return string|null
     * @throws UnexpectedException
     */
    public function getTenantMeta(string $meta_key): ?string
    {

        try {
            $this->defineTenantMeta($meta_key);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve tenant meta');
        }

        return $this->tenant_meta[$meta_key];

    }

}