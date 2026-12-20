<?php /** @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection */

namespace Bayfront\BonesService\Rbac\Models;

use Bayfront\BonesService\Orm\Exceptions\InvalidFieldException;
use Bayfront\BonesService\Orm\OrmResource;
use Bayfront\BonesService\Rbac\Abstracts\RbacModel;
use Bayfront\BonesService\Rbac\RbacService;
use Bayfront\SimplePdo\Query;

class TenantUserRolesModel extends RbacModel
{

    /**
     * The container will resolve any dependencies.
     * OrmService and Db are required by the abstract model.
     *
     * @param RbacService $rbacService
     */

    public function __construct(RbacService $rbacService)
    {
        parent::__construct($rbacService, $rbacService::TABLE_TENANT_USER_ROLES);
    }

    /**
     * Table name.
     *
     * @var string
     */
    protected string $table_name;

    /**
     * Primary key field.
     * This field must be readable.
     *
     * @var string
     */
    protected string $primary_key = 'id';

    /**
     * Unique, sequential field to use for cursor-based pagination.
     * This field must be readable.
     *
     * @var string
     */
    protected string $cursor_field = 'id';

    /**
     * Related field definitions as:
     * column => ResourceModel::class
     *
     * This associates the column in this model's table with the primary key of the related ResourceModel.
     *
     * @var array<string, string>
     */
    protected array $related_fields = [
        'tenant_user' => TenantUsersModel::class,
        'role' => TenantRolesModel::class
    ];

    /**
     * Fields which are required when creating resource.
     *
     * @var array<string>
     */
    protected array $required_fields = [
        'tenant_user',
        'role'
    ];

    /**
     * Rules for any fields which can be written to the resource.
     * If a field is required, use $required_fields instead.
     *
     * See: https://github.com/bayfrontmedia/php-validator/blob/master/docs/validator.md
     *
     * @var array<string, mixed>
     */
    protected array $allowed_fields_write = [
        'tenant_user' => 'isString|lengthEquals:36',
        'role' => 'isString|lengthEquals:36'
    ];

    /**
     * Unique fields whose values are checked on create/update.
     * The database is queried once for each key.
     *
     * Uniqueness of a single field as a string, or across multiple fields as an array.
     *
     * @var array<string|array<string>>
     */
    protected array $unique_fields = [
        [
            'tenant_user',
            'role'
        ]
    ];

    /**
     * Fields which can be read from the resource.
     *
     * @var array<string>
     */
    protected array $allowed_fields_read = [
        'id',
        'tenant_user',
        'role',
        'created_at',
        'updated_at'
    ];

    /**
     * Fields which are searched. These fields must be readable.
     * For best performance, all searchable fields should be indexed.
     *
     * When empty, all readable fields will be used.
     *
     * @var array<string>
     */
    protected array $search_fields = [
        'id',
        'tenant_user',
        'role'
    ];

    /**
     * Maximum related field depth allowed to query.
     * If set, this value overrides the ORM service config value.
     *
     * @var int
     */
    protected int $max_related_depth;

    /**
     * Default query limit when none is specified.
     * If set, this value overrides the ORM service config value.
     *
     * @var int
     */
    protected int $default_limit;

    /**
     * Maximum limit allowed to query, or -1 for unlimited.
     * If set, this value overrides the ORM service config value.
     *
     * @var int
     */
    protected int $max_limit;

    /*
     * |--------------------------------------------------------------------------
     * | Actions
     * |--------------------------------------------------------------------------
     */

    /**
     * Filter fields before creating resource.
     *
     * - Ensure tenant_user and role belong to the same tenant
     * - Create UUID
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     * @throws InvalidFieldException
     */
    protected function onCreating(array $fields): array
    {

        if (!$this->roleInTenantUserTenant($fields['tenant_user'], $fields['role'])) {
            throw new InvalidFieldException('Unable to create tenant user role: Role does not exist in tenant');
        }

        $fields['id'] = $this->createUuid();
        return $fields;
    }

    /**
     * Actions to perform after a resource is created.
     *
     * @param OrmResource $resource
     * @return void
     */
    protected function onCreated(OrmResource $resource): void
    {

    }

    /**
     * Filter query before reading resource(s).
     *
     * @param Query $query
     * @return Query
     */
    protected function onReading(Query $query): Query
    {
        return $query;
    }

    /**
     * Filter fields after a resource is read.
     *
     * @param array<mixed> $fields
     * @return array<mixed>
     */
    protected function onRead(array $fields): array
    {
        return $fields;
    }

    /**
     * Filter fields before updating resource.
     *
     * - Ensure tenant_user and role belong to the same tenant
     *
     * @param OrmResource $existing
     * @param array<string, mixed> $fields (Fields to update)
     * @return array<string, mixed>
     * @throws InvalidFieldException
     */
    protected function onUpdating(OrmResource $existing, array $fields): array
    {

        if (isset($fields['tenant_user']) || isset($fields['role'])) {

            if (!$this->roleInTenantUserTenant($fields['tenant_user'] ?? $existing->get('tenant_user', ''), $fields['role'] ?? $existing->get('role', ''))) {
                throw new InvalidFieldException('Unable to update tenant user role: Role does not exist in tenant');
            }

        }

        return $fields;
    }

    /**
     * Actions to perform after a resource is updated.
     *
     * @param OrmResource $resource (Newly updated resource)
     * @param OrmResource $previous (Previously existing resource)
     * @param array<string, mixed> $fields (Updated fields)
     * @return void
     */
    protected function onUpdated(OrmResource $resource, OrmResource $previous, array $fields): void
    {

    }

    /**
     * Filter fields before writing to resource (creating and updating).
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    protected function onWriting(array $fields): array
    {
        return $fields;
    }

    /**
     * Actions to perform after a resource is written (created and updated).
     *
     * @param OrmResource $resource
     * @return void
     */
    protected function onWritten(OrmResource $resource): void
    {

    }

    /**
     * Actions to perform before a resource is deleted.
     *
     * @param OrmResource $resource
     * @return void
     */
    protected function onDeleting(OrmResource $resource): void
    {

    }

    /**
     * Actions to perform after a resource is deleted.
     *
     * @param OrmResource $resource
     * @return void
     */
    protected function onDeleted(OrmResource $resource): void
    {

    }

    /**
     * Called before any actionable ResourceModel function is executed.
     * Functions executed inside another are ignored.
     * The name of the function is passed as a parameter.
     *
     * @param string $function (Function which began)
     * @return void
     */
    protected function onBegin(string $function): void
    {

    }

    /**
     * Called after any actionable ResourceModel function is executed.
     * Functions executed inside another are ignored.
     * The name of the function is passed as a parameter.
     *
     * @param string $function (Function which completed)
     * @return void
     */
    protected function onComplete(string $function): void
    {

    }

    /*
     * |--------------------------------------------------------------------------
     * | Model-specific
     * |--------------------------------------------------------------------------
     */

    /**
     * Does role belong to the same tenant as the tenant user?
     *
     * @param mixed $tenant_user_id
     * @param mixed $role_id
     * @return bool
     */
    private function roleInTenantUserTenant(mixed $tenant_user_id, mixed $role_id): bool
    {

        if (!is_string($tenant_user_id) || !is_string($role_id)) {
            return false;
        }

        $table_a = $this->rbacService->getTableName($this->rbacService::TABLE_TENANT_USERS);
        $table_b = $this->rbacService->getTableName($this->rbacService::TABLE_TENANT_ROLES);

        return $this->ormService->db->single("SELECT COUNT(*) FROM $table_a a INNER JOIN $table_b b ON b.tenant = a.tenant WHERE a.id = :tenantUser AND b.id = :role", [
            'tenantUser' => $tenant_user_id,
            'role' => $role_id
        ]) > 0;

    }

}