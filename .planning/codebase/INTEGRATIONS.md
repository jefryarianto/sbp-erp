# External Integrations

**Analysis Date:** 2026-04-17

## APIs & External Services

**No external API integrations detected** - This is a self-contained ERP system with no third-party API dependencies currently implemented.

## Data Storage

**Databases:**
- PostgreSQL - Primary database
  - Connection: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
  - Client: Laravel Eloquent ORM with Doctrine DBAL

- SQLite - Development database (optional)
  - Connection: `DB_DATABASE` (file path)

**File Storage:**
- Local filesystem - Default storage
  - Location: `storage/app/private`
  - Public storage: `storage/app/public`
  - Configured in `config/filesystems.php`

- AWS S3 - Cloud storage option (not configured)
  - Keys: `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`
  - Region: `AWS_DEFAULT_REGION`
  - Bucket: `AWS_BUCKET`

**Caching:**
- Database (default) - Uses `cache` table
- Redis - Available but not configured
  - Client: phpredis
  - Connection: `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`

## Authentication & Identity

**Auth Provider:**
- Laravel Sanctum - Token-based API authentication
  - Implementation: SPA auth with bearer tokens
  - Routes: `routes/api.php` uses `auth:sanctum` middleware

**Session:**
- Database session driver (default)
- Configured in `config/session.php`

**Permissions:**
- Spatie Laravel Permission - Role-based access control (RBAC)
  - Config file: `config/permission.php`
  - Models: `Role`, `Permission` from Spatie
  - Usage: Web routes use `permission:` middleware

## Monitoring & Observability

**Logs:**
- Laravel/Monolog logging framework
- Default channel: `stack` with `single` driver
- Log file: `storage/logs/laravel.log`
- Configured in `config/logging.php`
- Deprecations: routed to `null` channel

**Error Tracking:**
- Laravel Whoops (included via laravel/framework) - Development error handler

## Mail

**Mail Configuration:**
- Default driver: `log` (development)
- Available drivers (configured):
  - SMTP - Standard email
  - Mailgun - Email service
  - Amazon SES - AWS email service
  - Postmark - Email service
  - Resend - Modern email API
  - Sendmail - Local sendmail

- Configured in `config/mail.php`
- Environment vars: `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`

## CI/CD & Deployment

**Not detected** - No CI/CD pipeline configuration found in repository.

**Hosting:**
- Self-hosted - No specific cloud hosting configuration
- Can deploy to any PHP 8.3+ hosting: Laravel Forge, Vapor, or manual Nginx/Apache

## Environment Configuration

**Required env vars:**
- `APP_KEY` - Laravel encryption key (base64 encoded)
- `APP_NAME` - Application name
- `APP_ENV` - Environment (local/production)
- `APP_DEBUG` - Debug mode toggle
- `DB_CONNECTION` - Database driver (pgsql/sqlite/mysql)
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` - DB credentials

**Optional env vars:**
- `REDIS_*` - Redis configuration
- `AWS_*` - AWS/S3 configuration
- `MAIL_*` - Mail configuration
- `SESSION_*` - Session configuration

## Webhooks & Callbacks

**No webhooks configured** - No incoming or outgoing webhook endpoints detected.

## Additional Services (Available but Not Used)

The following services are configured but not actively used:
- AWS SES (email)
- Postmark (email)
- Resend (email)
- Slack (notifications) - webhook URL configuration available
- AWS S3 (file storage)
- Redis (caching/queues)

---

*Integration audit: 2026-04-17*