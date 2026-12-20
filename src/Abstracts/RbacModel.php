<?php

namespace Bayfront\BonesService\Rbac\Abstracts;

use Bayfront\BonesService\Orm\Models\ResourceModel;
use Bayfront\BonesService\Rbac\RbacService;

abstract class RbacModel extends ResourceModel
{

    public RbacService $rbacService;

    public function __construct(RbacService $rbacService, string $table)
    {
        $this->rbacService = $rbacService;

        $this->table_name = $rbacService->getTableName($table);

        /** @var int $default_limit */
        $default_limit = $rbacService->getConfig('model.' . $table . '.default_limit', $rbacService->ormService->getConfig('default_limit', 100));
        /** @var int $max_limit */
        $max_limit = $rbacService->getConfig('model.' . $table . '.max_limit', $rbacService->ormService->getConfig('max_limit', -1));
        /** @var int $max_related_depth */
        $max_related_depth = $rbacService->getConfig('model.' . $table . '.max_related_depth', $rbacService->ormService->getConfig('max_related_depth', 3));

        $this->default_limit = $default_limit;
        $this->max_limit = $max_limit;
        $this->max_related_depth = $max_related_depth;

        parent::__construct($rbacService->ormService);
    }

}