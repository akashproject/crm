<?php

use App\Modules\Administrator\Providers\AdministratorServiceProvider;
use App\Modules\Authentication\Providers\AuthenticationServiceProvider;
use App\Modules\Organizations\Providers\OrganizationsServiceProvider;
use App\Modules\Users\Providers\UsersServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdministratorServiceProvider::class,
    AuthenticationServiceProvider::class,
    UsersServiceProvider::class,
    OrganizationsServiceProvider::class,
];
