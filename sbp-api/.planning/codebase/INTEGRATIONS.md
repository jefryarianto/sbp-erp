# External Integrations

**Analysis Date:** 19 April 2026

## PDF Generation

**Library:**
- **barryvdh/laravel-dompdf 3.1** - Laravel wrapper for DOMPDF
- **dompdf/dompdf** - Underlying PDF rendering engine

**Usage in Codebase:**
- `app/Console/Commands/SendWeeklyPortfolioReport.php` - Weekly portfolio PDF reports
- `app/Http/Controllers/Admin/ProjectDashboardController.php` - Project dashboard PDFs
- `app/Http/Controllers/Admin/ProjectDashboardPageController.php` - Project page PDFs
- `app/Http/Controllers/Admin/WeeklyPortfolioReportController.php` - Portfolio report export

**Configuration:**
- Default PDF paper size: A4
- Default encoding: UTF-8
- Rendered via facade: `Pdf::loadView('blade.view', $data)->download()`

## Spreadsheet/Excel Integration

**Library:**
- **phpoffice/phpspreadsheet 5.6** - Excel import/export capabilities
- Supports .xlsx, .xls, .csv formats

**Current Usage:**
- Not yet implemented in codebase (dependency installed)

## Authentication & Identity

**Primary Authentication:**
- **Laravel Sanctum 4.3** - Token-based API authentication
- Session-based authentication for web (guard: `web`)
- Token-based authentication for API (guard: `sanctum`)

**Configuration (`config/sanctum.php`):**
- Token expiration: 7 days (configurable via `TOKEN_EXPIRATION_DAYS`)
- Stateful domains: localhost, 127.0.0.1
- Guard: `web`

**Auth Guards Defined:**
```php
'guards' => [
    'web' => ['driver' => 'session', 'provider' => 'users'],
    'api' => ['driver' => 'sanctum', 'provider' => 'users'],
]
```

## Role & Permission Management

**Library:**
- **spatie/laravel-permission 7.3** - Role and permission management

**Configuration:**
- Permission table: `permissions`
- Role table: `roles`
- Model: `Spatie\Permission\Models\Role`, `Spatie\Permission\Models\Permission`

**Usage Pattern:**
- Uses `HasRoles` trait on User model
- Middleware: `permission:middleware` or `role:middleware`

## Database

**Primary Database:**
- **PostgreSQL 14+** - Default production database
- Connection via `.env`:
  ```
  DB_CONNECTION=pgsql
  DB_HOST=127.0.0.1
  DB_PORT=5432
  DB_DATABASE=sbp_erp
  DB_USERNAME=postgres
  DB_PASSWORD=postgres
  ```

**Available Options:**
- SQLite for local development
- MySQL/MariaDB support configured
- SQL Server support configured

## File Storage

**Configuration (`config/filesystems.php`):**

| Disk | Driver | Purpose |
|------|--------|---------|
| `local` | local | Default private storage |
| `public` | local | Public accessible files |
| `s3` | s3 | AWS S3 cloud storage |

**Local Storage:**
- Path: `storage/app/private/`
- Public path: `storage/app/public/`
- Symlinked: `public/storage` -> `storage/app/public`

**AWS S3 Configuration (`.env`):**
```
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

## Caching

**Driver Configured:**
- Default: Database cache driver
- Available: Redis, Memcached, Array

**Redis Configuration (`.env`):**
```
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

**Memcached Configuration (`.env`):**
```
MEMCACHED_HOST=127.0.0.1
```

## Queue System

**Driver Configured:**
- Default: Database queue
- Available: Redis, SQS, Beanstalkd, Sync

**Configuration (`.env`):**
```
QUEUE_CONNECTION=database
```

## Logging

**Configuration:**
- Channel: `stack`
- Stack: `single`
- Level: `debug` (in local env)
- Log file: `storage/logs/laravel.log`

**Library:**
- **monolog/monolog** - PSR-3 compliant logging

## Mail Configuration

**Driver:** Log (development)
```
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_FROM_ADDRESS="hello@example.com"
```

**Available Drivers:**
- SMTP, SendMail, Mailgun, SES, Postmark, SparkPost

## Frontend Build

**Tools:**
- **Vite 8.x** - Asset bundler
- **Tailwind CSS 4.x** - CSS framework
- **Laravel Vite Plugin 3.0** - Laravel integration
- **@tailwindcss/vite 4.0.0** - Tailwind Vite plugin
- **Axios** - HTTP client for API calls
- **Concurrently 9.x** - Parallel dev server

**Build Scripts:**
```bash
npm run dev     # Start Vite dev server
npm run build  # Production build
```

**Dev Workflow:**
```bash
composer dev   # Runs: php artisan serve + queue:listen + pail + npm run dev
```

## Environment Variables Required

**Critical:**
- `APP_KEY` - Application encryption key
- `DB_CONNECTION` - Database driver
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

**Optional:**
- `REDIS_HOST`, `REDIS_PORT` - Redis cache
- `AWS_*` - S3 storage configuration
- `SANCTUM_STATEFUL_DOMAINS` - SPA authentication domains

---

*Integration audit: 19 April 2026*