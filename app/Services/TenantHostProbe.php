<?php

namespace App\Services;

use App\Models\Tenant;

interface TenantHostProbe
{
    public function check(Tenant $tenant): string;
}
