---
phase: 01
plan: 01
type: execute
wave: 1
depends_on: []
files_modified:
  - sbp-api/app/Http/Controllers/Admin/ProjectController.php
  - sbp-api/app/Http/Controllers/Api/AuthController.php
  - sbp-api/app/Http/Controllers/Auth/LoginController.php
  - sbp-api/config/auth.php
requirements_addressed: [AUTH-01, AUTH-04, AUTH-05]
---

<objective>

Enable authorization policy on Admin ProjectController, add is_active check on login (both API and Web), and configure Sanctum token expiration and abilities.

</objective>

<read_first>

- sbp-api/app/Http/Controllers/Admin/ProjectController.php (line 17: commented authorizeResource)
- sbp-api/app/Http/Controllers/Api/AuthController.php (line 38: createToken)
- sbp-api/app/Http/Controllers/Auth/LoginController.php (web login)
- sbp-api/config/auth.php (authentication config)
- sbp-api/app/Models/User.php (is_active field)

</read_first>

<tasks>

<task>
type: execute
files: [sbp-api/app/Http/Controllers/Admin/ProjectController.php]
action: |

Uncomment line 18: `$this->authorizeResource(Project::class, 'project');`

The constructor should become:

```php
public function __construct(
    private ActivityLogService $activityLogService,
) {
    $this->authorizeResource(Project::class, 'project');
}
```

</action>
verify: |

1. grep -n "authorizeResource" sbp-api/app/Http/Controllers/Admin/ProjectController.php
2. Verify line 18 contains: `$this->authorizeResource(Project::class, 'project');`
3. Verify ProjectPolicy exists: test -f sbp-api/app/Policies/ProjectPolicy.php

</verify>
acceptance_criteria:

- Line 18 contains uncommented `$this->authorizeResource(Project::class, 'project');`
- ProjectPolicy file exists at sbp-api/app/Policies/ProjectPolicy.php

</task>

<task>
type: execute
files: [sbp-api/app/Http/Controllers/Api/AuthController.php]
action: |

Add is_active check before token creation. After password verification (line 36), add:

```php
if (! $user->is_active) {
    throw ValidationException::withMessages([
        'email' => ['Your account is inactive. Please contact administrator.'],
    ]);
}
```

Then modify token creation (line 38) to include abilities and expiration:

```php
$token = $user->createToken(
    $credentials['device_name'] ?? 'api-client',
    ['projects-view', 'projects-create', 'reports-export'],
    now()->addDays(config('sanctum.token_expiration_days', 7))
);
```

</action>
verify: |

1. grep -n "is_active" sbp-api/app/Http/Controllers/Api/AuthController.php
2. grep -n "createToken" sbp-api/app/Http/Controllers/Api/AuthController.php
3. Verify second argument to createToken is an array of abilities

</verify>
acceptance_criteria:

- AuthController checks is_active before creating token
- createToken receives abilities array: ['projects-view', 'projects-create', 'reports-export']

</task>

<task>
type: execute
files: [sbp-api/app/Http/Controllers/Auth/LoginController.php]
action: |

Check if LoginController extends AuthenticatesUsers. Add is_active check in attemptLogin method.

Read the file first to find the authentication logic, then add:

```php
protected function credentials(Request $request)
{
    return array_merge($request->only($this->username(), 'password'), [
        'is_active' => true,
    ]);
}
```

Or override attemptLogin to add the check.

</action>
verify: |

1. grep -n "is_active" sbp-api/app/Http/Controllers/Auth/LoginController.php
2. Verify LoginController extends AuthenticatesUsers

</verify>
acceptance_criteria:

- LoginController adds is_active=true to authentication credentials

</task>

<task>
type: execute
files: [sbp-api/config/auth.php]
action: |

Add Sanctum token expiration configuration. Add to providers array or create custom 'sanctum' guard that includes expiration settings.

In config/auth.php, add token_expiration configuration to the 'defaults' section or in sanctum config:

Create or update sbp-api/config/sanctum.php:

```php
<?php

return [
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,localhost:5173,127.0.0.1,127.0.0.1:8000,::1',
        env('APP_URL') ? ',' . parse_url(env('APP_URL'), PHP_URL_HOST) : ''
    ))),

    'guard' => ['web'],

    'expiration' => config('auth.token_expiration_days', 7) * 24 * 60,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
```

And add to auth.php defaults:

```php
'token_expiration_days' => env('TOKEN_EXPIRATION_DAYS', 7),
```

</action>
verify: |

1. test -f sbp-api/config/sanctum.php
2. grep -n "expiration" sbp-api/config/sanctum.php || grep -n "expiration" sbp-api/config/auth.php

</verify>
acceptance_criteria:

- sanctum.php exists with expiration config
- TOKEN_EXPIRATION_DAYS env var is documented (add to .env.example)

</task>

<task>
type: execute
files: [sbp-api/.env.example]
action: |

Add token expiration environment variable to .env.example:

```bash
# Token expiration in days (default: 7)
TOKEN_EXPIRATION_DAYS=7
```

</action>
verify: |

grep -n "TOKEN_EXPIRATION" sbp-api/.env.example

</verify>
acceptance_criteria:

- .env.example contains TOKEN_EXPIRATION_DAYS

</task>

</tasks>

<verification>

1. Run: `php artisan route:list --path=admin` to verify routes registered
2. Run: `grep -r "authorizeResource" sbp-api/app/Http/Controllers/Admin/` to verify authorization enabled
3. Run: `php artisan config:cache` to ensure new config is loaded

</verification>

<success_criteria>

- Admin ProjectController has active authorization policy (authorizeResource uncommented)
- API AuthController checks is_active flag before creating tokens
- Web LoginController validates is_active during authentication
- Sanctum tokens have configured expiration and abilities
- All changes are transactional and follow Laravel 11 conventions

</success_criteria>

---