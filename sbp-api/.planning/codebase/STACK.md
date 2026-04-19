# Technology Stack

**Analysis Date:** 19 April 2026

## Languages

**Primary:**
- **PHP 8.3** - Laravel backend API and web server

**Secondary:**
- **JavaScript (ES6+)** - Frontend interactivity via Vite

## Runtime

**Environment:**
- **PHP 8.3+** (required by Laravel 13)
- **Node.js 18+** (for Vite frontend build)

**Package Manager:**
- **Composer** (PHP) - Lockfile: `composer.lock` present
- **npm** (JavaScript) - Lockfile: `package-lock.json` present

## Frameworks

**Core:**
- **Laravel 13.4.0** - Core PHP framework
- **Livewire 4.2.4** - Full-stack Blade components for admin UI
- **Laravel Sanctum 4.3** - API token authentication

**Testing:**
- **PHPUnit 12.5.12** - Unit and feature testing
- **Mockery 1.6** - Mocking library for tests
- **FakerPHP 1.23** - Fake data generation

**Build/Dev:**
- **Laravel Pint 1.27** - Code style fixer
- **Laravel Pail 1.2.5** - Log tailing
- **Vite 8.x** - Frontend asset bundler
- **Tailwind CSS 4.x** - Utility-first CSS framework
- **Laravel Vite Plugin 3.0** - Laravel integration for Vite
- **Concurrently 9.x** - Run multiple dev commands in parallel

## Key Dependencies

**Critical:**
- **barryvdh/laravel-dompdf 3.1** - PDF generation for reports
- **dompdf/dompdf** - Underlying PDF renderer
- **phpoffice/phpspreadsheet 5.6** - Excel/spreadsheet import/export
- **doctrine/dbal 4.4** - Database abstraction layer for schema operations

**Authentication & Permissions:**
- **spatie/laravel-permission 7.3** - Role and permission management
- **laravel/sanctum 4.3** - Token-based API authentication

**Utilities:**
- **ramsey/uuid** - UUID generation for primary keys
- **nesbot/carbon** - Date/time manipulation
- **monolog/monolog** - Logging framework

## Configuration

**Environment:**
- Configuration via `.env` file
- Default environment: `local`
- Debug mode: `APP_DEBUG=true`

**Database Config (`config/database.php`):**
- **PostgreSQL** - Default (connection: `pgsql`)
- **SQLite** - Available for local dev
- **MySQL** - Supported
- **MariaDB** - Supported
- **SQL Server** - Supported

**Cache (`config/cache.php`):**
- **Database** - Default cache driver
- **Redis** - Available
- **Memcached** - Available

**Queue (`config/queue.php`):**
- **Database** - Default queue driver
- **Redis** - Available
- **SQS** - Available
- **Beanstalkd** - Available

**Filesystems (`config/filesystems.php`):**
- **Local** - Default (`local` disk)
- **S3** - Available (AWS configured via env vars)

## Platform Requirements

**Development:**
- PHP 8.3+ with extensions: pdo, mbstring, xml, curl, json
- Node.js 18+
- Composer
- npm

**Production:**
- PostgreSQL 14+ (or SQLite for minimal dev)
- Redis (optional, for caching/queues)
- Web server: Nginx or Apache

---

*Stack analysis: 19 April 2026*