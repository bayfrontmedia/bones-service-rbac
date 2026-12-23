<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\BonesService\Rbac;

use Bayfront\ArrayHelpers\Arr;
use Bayfront\BonesService\Orm\Exceptions\DoesNotExistException;
use Bayfront\BonesService\Orm\Exceptions\InvalidRequestException;
use Bayfront\BonesService\Orm\Exceptions\OrmServiceException;
use Bayfront\BonesService\Orm\Exceptions\UnexpectedException;
use Bayfront\BonesService\Orm\OrmResource;
use Bayfront\BonesService\Orm\Utilities\Parsers\QueryParser;
use Bayfront\BonesService\Rbac\Models\TenantInvitationsModel;
use Bayfront\BonesService\Rbac\Models\TenantPermissionsModel;
use Bayfront\BonesService\Rbac\Models\TenantRolePermissionsModel;
use Bayfront\BonesService\Rbac\Models\TenantUserMetaModel;
use Bayfront\BonesService\Rbac\Models\TenantUserRolesModel;
use Bayfront\BonesService\Rbac\Models\TenantUsersModel;
use Bayfront\BonesService\Rbac\Models\TenantUserTeamsModel;
use Bayfront\BonesService\Rbac\Models\UserMetaModel;

/**
 * Read-only user.
 */
class User
{

    public RbacService $rbacService;
    public OrmResource $ormResource;
    /** @var array<mixed> */
    private array $user;

    /**
     * @param RbacService $rbacService
     * @param OrmResource $ormResource (UsersModel resource)
     */
    public function __construct(RbacService $rbacService, OrmResource $ormResource)
    {
        $this->rbacService = $rbacService;
        $this->ormResource = $ormResource;
        $this->user = $ormResource->read();
    }

    /*
     * |--------------------------------------------------------------------------
     * | User
     * |--------------------------------------------------------------------------
     */

    /**
     * Get user resource.
     *
     * @return OrmResource
     */
    public function getResource(): OrmResource
    {
        return $this->ormResource;
    }

    /**
     * Get entire user as an object.
     *
     * @return object
     */
    public function asObject(): object
    {
        return $this->ormResource->asObject();
    }

    /**
     * Get entire user array.
     *
     * @return array<mixed>
     */
    public function read(): array
    {
        return $this->user;
    }

    /**
     * Get single user field.
     *
     * @param string $field
     * @param mixed $default (Default value to return)
     * @return mixed
     */
    public function get(string $field, mixed $default = null): mixed
    {
        return Arr::get($this->user, $field, $default);
    }

    /**
     * Get user ID.
     *
     * @return mixed
     */
    public function getId(): mixed
    {
        return $this->ormResource->getPrimaryKey();
    }

    /**
     * Get email.
     *
     * @return string
     */
    public function getEmail(): string
    {
        /** @var string $email */
        $email = Arr::get($this->user, 'email', '');
        return $email;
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
        $meta = Arr::get($this->user, 'meta', []);

        if (!is_array($meta)) { // Meta may be NULL
            return $default;
        }

        return Arr::get($meta, $key, $default);
    }

    /**
     * Is user an admin?
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return (bool)Arr::get($this->user, 'admin', false);
    }

    /**
     * Is user enabled?
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return (bool)Arr::get($this->user, 'enabled', false);
    }

    /***
     * Is user verified?
     *
     * @return bool
     */
    public function isVerified(): bool
    {
        return Arr::get($this->user, 'verified_at') !== null;
    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant invitations
     * |--------------------------------------------------------------------------
     */

    /** @var array<array<mixed>>|null */
    private ?array $invitations = null;

    /**
     * @return void
     * @throws InvalidRequestException
     * @throws UnexpectedException
     */
    private function defineInvitations(): void
    {

        if (is_array($this->invitations)) {
            return;
        }

        $tenantInvitationsModel = new TenantInvitationsModel($this->rbacService);

        $invitations = $tenantInvitationsModel->list(new QueryParser([
            'fields' => [
                '*.*'
            ],
            'filter' => [
                [
                    'email' => [
                        'eq' => $this->getEmail()
                    ]
                ]
            ]
        ]), true);

        $this->invitations = $invitations->list();

    }

    /**
     * Get all user tenant invitations.
     *
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getTenantInvitations(): array
    {

        try {
            $this->defineInvitations();
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user tenant invitations');
        }

        return $this->invitations ?? [];

    }

    /**
     * Does user have invitation ID?
     *
     * @param string $invitation_id
     * @return bool
     * @throws UnexpectedException
     */
    public function hasTenantInvitation(string $invitation_id): bool
    {
        return in_array($invitation_id, Arr::pluck($this->getTenantInvitations(), 'id'));
    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenants
     * |--------------------------------------------------------------------------
     */

    /** @var array<array<mixed>>|null */
    private ?array $tenants = null;

    /** @var array<array{tenant: string, tenant_user: string}> */
    private array $tenant_users = [];

    /**
     * @return void
     * @throws UnexpectedException
     * @throws InvalidRequestException
     */
    private function defineTenants(): void
    {

        if (is_array($this->tenants)) {
            return;
        }

        $tenantUsersModel = new TenantUsersModel($this->rbacService);

        $tenants = $tenantUsersModel->list(new QueryParser([
            'fields' => [
                'id',
                'tenant.*'
            ],
            'filter' => [
                [
                    'user' => [
                        'eq' => $this->getId()
                    ]
                ]
            ]
        ]), true);

        /** @var array<array{id: string, tenant: array{id: string}}> $user_tenants */
        $user_tenants = $tenants->list();

        /** @var array<array<mixed>> $tenant_list */
        $tenant_list = Arr::pluck($user_tenants, 'tenant');
        $this->tenants = $tenant_list;

        foreach ($user_tenants as $ut) {
            $this->tenant_users[] = [
                'tenant' => $ut['tenant']['id'],
                'tenant_user' => $ut['id']
            ];
        }

    }

    /**
     * Get all tenants user belongs to.
     *
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getTenants(): array
    {

        try {
            $this->defineTenants();
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user tenants');
        }

        return $this->tenants ?? [];
    }

    /**
     * Is user in tenant?
     *
     * @param string $tenant_id
     * @return bool
     * @throws UnexpectedException
     */
    public function inTenant(string $tenant_id): bool
    {
        return in_array($tenant_id, Arr::pluck($this->getTenants(), 'id'));
    }

    /**
     * Is user in enabled tenant?
     *
     * @param string $tenant_id
     * @return bool
     * @throws UnexpectedException
     */
    public function inEnabledTenant(string $tenant_id): bool
    {

        foreach ($this->getTenants() as $tenant) {

            if (Arr::get($tenant, 'id') == $tenant_id) {

                return Arr::get($tenant, 'enabled') === true;

            }

        }

        return false;

    }

    /**
     * Get all tenants owned by user.
     *
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getOwnedTenants(): array
    {

        $tenants = $this->getTenants();

        foreach ($tenants as $k => $tenant) {

            if (Arr::get($tenant, 'owner') !== $this->getId()) {
                unset($tenants[$k]);
            }

        }

        return array_values($tenants); // Reset keys

    }

    /**
     * Does user own tenant?
     *
     * @param string $tenant_id
     * @return bool
     * @throws UnexpectedException
     */
    public function ownsTenant(string $tenant_id): bool
    {
        return in_array($tenant_id, Arr::pluck($this->getOwnedTenants(), 'id'));
    }

    /**
     * Get tenant user ID's.
     *
     * @return array<array{tenant: string, tenant_user: string}>
     * @throws UnexpectedException
     */
    public function getTenantUserIds(): array
    {

        try {
            $this->defineTenants();
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve tenant user IDs');
        }

        return $this->tenant_users;
    }

    /**
     * Get tenant user ID for tenant, or NULL if not existing.
     *
     * @param string $tenant_id
     * @return string|null
     * @throws UnexpectedException
     */
    public function getTenantUserId(string $tenant_id): ?string
    {

        foreach ($this->getTenantUserIds() as $tu) {

            if ($tu['tenant'] == $tenant_id) {
                return $tu['tenant_user'];
            }
        }

        return null;

    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant roles
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, array<array<mixed>>> */
    private array $roles = [];

    /**
     * @param string $tenant_id
     * @return void
     * @throws InvalidRequestException
     * @throws UnexpectedException
     */
    private function defineRoles(string $tenant_id): void
    {

        if (isset($this->roles[$tenant_id])) {
            return;
        }

        $tenant_user_id = $this->getTenantUserId($tenant_id);

        if ($tenant_user_id === null) { // Does not belong to tenant
            $this->roles[$tenant_id] = [];
            return;
        }

        $tenantUserRolesModel = new TenantUserRolesModel($this->rbacService);

        $roles = $tenantUserRolesModel->list(new QueryParser([
            'fields' => [
                'role.*'
            ],
            'filter' => [
                [
                    'tenant_user' => [
                        'eq' => $tenant_user_id
                    ]
                ]
            ]
        ]), true);

        /** @var array<array<mixed>> $role_list */
        $role_list = Arr::pluck($roles->list(), 'role');

        // Only include roles which belong to the tenant
        $this->roles[$tenant_id] = array_values(array_filter($role_list, function (array $role) use ($tenant_id): bool {
            return Arr::get($role, 'tenant') === $tenant_id;
        }));

    }

    /**
     * Get user roles for tenant.
     * Only roles which belong to the tenant are returned.
     *
     * @param string $tenant_id
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getRoles(string $tenant_id): array
    {

        try {
            $this->defineRoles($tenant_id);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user roles');
        }

        return $this->roles[$tenant_id] ?? [];
    }

    /**
     * Does user have all roles for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $role_ids (Array of role ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function hasAllRoles(string $tenant_id, array $role_ids): bool
    {
        return Arr::hasAllValues(Arr::pluck($this->getRoles($tenant_id), 'id'), $role_ids);
    }

    /**
     * Does user have any roles for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $role_ids (Array of role ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function hasAnyRoles(string $tenant_id, array $role_ids): bool
    {
        return Arr::hasAnyValues(Arr::pluck($this->getRoles($tenant_id), 'id'), $role_ids);
    }

    /**
     * Does user have role?
     *
     * @param string $tenant_id
     * @param string $role_id
     * @return bool
     * @throws UnexpectedException
     */
    public function hasRole(string $tenant_id, string $role_id): bool
    {
        return in_array($role_id, Arr::pluck($this->getRoles($tenant_id), 'id'));
    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant teams
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, array<array<mixed>>> */
    private array $teams = [];

    /**
     * @param string $tenant_id
     * @return void
     * @throws InvalidRequestException
     * @throws UnexpectedException
     */
    private function defineTeams(string $tenant_id): void
    {

        if (isset($this->teams[$tenant_id])) {
            return;
        }

        $tenant_user_id = $this->getTenantUserId($tenant_id);

        if ($tenant_user_id === null) { // Does not belong to tenant
            $this->teams[$tenant_id] = [];
            return;
        }

        $tenantUserTeamsModel = new TenantUserTeamsModel($this->rbacService);

        $teams = $tenantUserTeamsModel->list(new QueryParser([
            'fields' => [
                'team.*'
            ],
            'filter' => [
                [
                    'tenant_user' => [
                        'eq' => $tenant_user_id
                    ]
                ]
            ]
        ]), true);

        /** @var array<array<mixed>> $team_list */
        $team_list = Arr::pluck($teams->list(), 'team');

        // Only include teams which belong to the tenant
        $this->teams[$tenant_id] = array_values(array_filter($team_list, function (array $team) use ($tenant_id): bool {
            return Arr::get($team, 'tenant') === $tenant_id;
        }));

    }

    /**
     * Get user teams for tenant.
     * Only teams which belong to the tenant are returned.
     *
     * @param string $tenant_id
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getTeams(string $tenant_id): array
    {

        try {
            $this->defineTeams($tenant_id);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user teams');
        }

        return $this->teams[$tenant_id] ?? [];
    }

    /**
     * Is user in all teams for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $team_ids (Array of team ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function inAllTeams(string $tenant_id, array $team_ids): bool
    {
        return Arr::hasAllValues(Arr::pluck($this->getTeams($tenant_id), 'id'), $team_ids);
    }

    /**
     * Is user in any teams for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $team_ids (Array of team ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function inAnyTeams(string $tenant_id, array $team_ids): bool
    {
        return Arr::hasAnyValues(Arr::pluck($this->getTeams($tenant_id), 'id'), $team_ids);
    }

    /**
     * Is user in team?
     *
     * @param string $tenant_id
     * @param string $team_id
     * @return bool
     * @throws UnexpectedException
     */
    public function inTeam(string $tenant_id, string $team_id): bool
    {
        return in_array($team_id, Arr::pluck($this->getTeams($tenant_id), 'id'));
    }

    /*
     * |--------------------------------------------------------------------------
     * | User permissions
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, array<array<mixed>>> */
    private array $permissions = [];

    /**
     * Is tenant enabled?
     *
     * @param string $tenant_id
     * @return bool
     * @throws UnexpectedException
     */
    private function tenantIsEnabled(string $tenant_id): bool
    {

        foreach ($this->getTenants() as $tenant) {

            if (Arr::get($tenant, 'id') == $tenant_id) {
                if (Arr::get($tenant, 'enabled') === true) {
                    return true;
                }

                return false;

            }

        }

        return false;

    }

    /**
     * @param string $tenant_id
     * @return void
     * @throws InvalidRequestException
     * @throws UnexpectedException
     */
    private function definePermissions(string $tenant_id): void
    {

        if (isset($this->permissions[$tenant_id])) {
            return;
        }

        if (!$this->isEnabled()) {
            $this->permissions[$tenant_id] = [];
            return;
        }

        /*
         * The following block allows admins to automatically inherit all known permissions
         * for the entire application, rather than only tenant permissions.
         */
        /*
        if ($this->isAdmin()) {

            $permissionsModel = new PermissionsModel($this->rbacService);

            $permissions = $permissionsModel->list(new QueryParser([
                'fields' => [
                    '*'
                ]
            ]), true);

            $this->permissions[$tenant_id] = $permissions->list();

        }
        */

        if (!$this->isAdmin() && !$this->tenantIsEnabled($tenant_id)) {
            $this->permissions[$tenant_id] = [];
            return;
        }

        if ($this->isAdmin() || $this->ownsTenant($tenant_id)) {

            $tenantPermissionsModel = new TenantPermissionsModel($this->rbacService);

            $permissions = $tenantPermissionsModel->list(new QueryParser([
                'fields' => [
                    'permission.*'
                ],
                'filter' => [
                    [
                        'tenant' => [
                            'eq' => $tenant_id
                        ]
                    ]
                ]
            ]), true);

            /** @var array<array<mixed>> $permission_list */
            $permission_list = Arr::pluck($permissions->list(), 'permission');
            $this->permissions[$tenant_id] = $permission_list;

        } else {

            /** @var array<string> $role_ids */
            $role_ids = Arr::pluck($this->getRoles($tenant_id), 'id');

            if (empty($role_ids)) { // No roles, so no permissions to query
                $this->permissions[$tenant_id] = [];
                return;
            }

            $tenantRolePermissionsModel = new TenantRolePermissionsModel($this->rbacService);

            $permissions = $tenantRolePermissionsModel->list(new QueryParser([
                'fields' => [
                    'tenant_permission.*.*'
                ],
                'filter' => [
                    [
                        'role' => [
                            'in' => implode(',', $role_ids)
                        ]
                    ]
                ]
            ]), true);

            // Only include tenant permissions which belong to the tenant
            $tenant_permissions = array_filter($permissions->list(), function (array $role_permission) use ($tenant_id): bool {
                return Arr::get($role_permission, 'tenant_permission.tenant.id') === $tenant_id;
            });

            /** @var array<array<mixed>> $permission_list */
            $permission_list = Arr::pluck($tenant_permissions, 'tenant_permission.permission');
            $this->permissions[$tenant_id] = $permission_list;

        }

    }

    /**
     * Get all user permissions for tenant.
     * Admins inherit all existing permissions.
     * Tenant owners inherit all tenant permissions.
     * If user or tenant is disabled, user will inherit no permissions.
     *
     * @param string $tenant_id
     * @return array<array<mixed>>
     * @throws UnexpectedException
     */
    public function getPermissions(string $tenant_id): array
    {

        try {
            $this->definePermissions($tenant_id);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user permissions');
        }

        return $this->permissions[$tenant_id] ?? [];
    }

    /**
     * Does user have all permissions for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $permission_ids (Array of permission ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function hasAllPermissions(string $tenant_id, array $permission_ids): bool
    {
        return Arr::hasAllValues(Arr::pluck($this->getPermissions($tenant_id), 'id'), $permission_ids);
    }

    /**
     * Does user have any permissions for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $permission_ids (Array of permission ID's)
     * @return bool
     * @throws UnexpectedException
     */
    public function hasAnyPermissions(string $tenant_id, array $permission_ids): bool
    {
        return Arr::hasAnyValues(Arr::pluck($this->getPermissions($tenant_id), 'id'), $permission_ids);
    }

    /**
     * Does user have all permission names for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $permission_names (Case-sensitive permission names)
     * @return bool
     * @throws UnexpectedException
     */
    public function canDoAll(string $tenant_id, array $permission_names): bool
    {
        return Arr::hasAllValues(Arr::pluck($this->getPermissions($tenant_id), 'name'), $permission_names);
    }

    /**
     * Does user have any permission names for tenant?
     *
     * @param string $tenant_id
     * @param array<string> $permission_names (Case-sensitive permission names)
     * @return bool
     * @throws UnexpectedException
     */
    public function canDoAny(string $tenant_id, array $permission_names): bool
    {
        return Arr::hasAnyValues(Arr::pluck($this->getPermissions($tenant_id), 'name'), $permission_names);
    }

    /*
     * |--------------------------------------------------------------------------
     * | User meta
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, string|null> */
    private array $user_meta = [];

    /**
     *
     * @param string $meta_key
     * @return void
     * @throws UnexpectedException
     */
    private function defineUserMeta(string $meta_key): void
    {

        if (array_key_exists($meta_key, $this->user_meta)) { // May be NULL
            return;
        }

        $userMetaModel = new UserMetaModel($this->rbacService);

        try {
            /** @var string $user_id */
            $user_id = $this->getId();
            $meta = $userMetaModel->findByKey($user_id, $meta_key);
            /** @var string|null $meta_value */
            $meta_value = $meta->get('meta_value');
            $this->user_meta[$meta_key] = $meta_value;
        } catch (DoesNotExistException) {
            $this->user_meta[$meta_key] = null;
        }

    }

    /**
     * Get user meta by meta key, or NULL if not existing.
     *
     * @param string $meta_key
     * @return string|null
     * @throws UnexpectedException
     */
    public function getUserMeta(string $meta_key): ?string
    {

        try {
            $this->defineUserMeta($meta_key);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve user meta');
        }

        return $this->user_meta[$meta_key];

    }

    /*
     * |--------------------------------------------------------------------------
     * | Tenant user meta
     * |--------------------------------------------------------------------------
     */

    /** @var array<string, array<string, string|null>> */
    private array $tenant_user_meta = [];

    /**
     * @param string $tenant_id
     * @param string $meta_key
     * @return void
     * @throws UnexpectedException
     */
    private function defineTenantUserMeta(string $tenant_id, string $meta_key): void
    {

        if (isset($this->tenant_user_meta[$tenant_id]) && array_key_exists($meta_key, $this->tenant_user_meta[$tenant_id])) { // May be NULL
            return;
        }

        $tenant_user_id = $this->getTenantUserId($tenant_id);

        if ($tenant_user_id === null) {
            $this->tenant_user_meta[$tenant_id][$meta_key] = null;
            return;
        }

        $tenantUserMetaModel = new TenantUserMetaModel($this->rbacService);

        try {
            $meta = $tenantUserMetaModel->findByKey($tenant_user_id, $meta_key);
            /** @var string|null $meta_value */
            $meta_value = $meta->get('meta_value');
            $this->tenant_user_meta[$tenant_id][$meta_key] = $meta_value;
        } catch (DoesNotExistException) {
            $this->tenant_user_meta[$tenant_id][$meta_key] = null;
        }

    }

    /**
     * Get tenant user meta by meta key, or null if not existing.
     *
     * @param string $tenant_id
     * @param string $meta_key
     * @return string|null
     * @throws UnexpectedException
     */
    public function getTenantUserMeta(string $tenant_id, string $meta_key): ?string
    {

        try {
            $this->defineTenantUserMeta($tenant_id, $meta_key);
        } catch (OrmServiceException) {
            throw new UnexpectedException('Unable to retrieve tenant user meta');
        }

        return $this->tenant_user_meta[$tenant_id][$meta_key];

    }

}