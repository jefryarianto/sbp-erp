<?php

use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

return [
    AppServiceProvider::class,
    EventServiceProvider::class,
    PermissionServiceProvider::class,
];
