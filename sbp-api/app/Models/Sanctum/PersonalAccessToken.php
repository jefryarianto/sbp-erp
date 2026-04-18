<?php

namespace App\Models\Sanctum;

use App\Models\Concerns\UsesUuidPrimaryKey;

class PersonalAccessToken extends \Laravel\Sanctum\PersonalAccessToken
{
    use UsesUuidPrimaryKey;
}
