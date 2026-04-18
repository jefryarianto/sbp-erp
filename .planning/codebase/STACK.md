# Technology Stack

**Analysis Date:** 2026-04-17

## Languages

**Primary:**
- PHP 8.3 - Laravel backend API and web server

**Secondary:**
- JavaScript (ES6+) - Frontend interactivity via Vite
- Blade Templates - Server-side rendering for admin UI

## Runtime

**Environment:**
- PHP 8.3+ (required by Laravel 13)
- Node.js 18+ (for Vite frontend build)

**Package Manager:**
- Composer (PHP) - Lockfile: `composer.lock` present
- npm (JavaScript) - Lockfile: `package-lock.json` present

## Frameworks

**Core:**
- Laravel 11.x - Core PHP framework
- Laravel Sanctum 4.3 - API token authentication
- Livewire 4.x - Full-stack Blade components for admin UI
- Spatie Laravel Permission 7.3 - Role and permission management

**Testing:**
- PHPUnit 12.x - Unit and feature testing
- Mockery 1.6 - Mocking library for tests
- FakerPHP 1.23 - Fake data generation
- Laravel Pint 1.27 - Code style fixer
- Laravel Pail 1.2.5 - Log tailing

**Build/Dev:**
- Vite 8.x - Frontend asset bundler
- Tailwind CSS 4.x - Utility-first CSS framework
- Laravel Vite Plugin 3.0 - Laravel integration for Vite
- Concurrently 9.x - Run multiple dev commands in parallel

## Key Dependencies

**PDF Generation:**
- barryvdh/laravel-dompdf 3.1 - PDF generation for reports
- dompdf/dompdf - Underlying PDF renderer

**Database:**
- doctrine/dbal 4.4 - Database abstraction layer for schema operations

**Utilities:**
- ramsey/uuid - UUID generation for primary keys
- nesbot/carbon - Date/time manipulation
- monolog/monolog - Logging framework

## Configuration

**Environment:**
- Configuration via `.env` file
- Default environment: `local`
- Debug mode: enabled (APP_DEBUG=true)

**Key configs:**
- `config/database.php` - PostgreSQL (default), SQLite, MySQL, MariaDB, PostgreSQL, SQL Server support
- `config/cache.php` - Database cache driver (default), Redis, Memcached, DynamoDB options
- `config/queue.php` - Database queue (default), Redis, SQS, Beanstalkd options
- `config/filesystems.php` - Local storage (default), S3 cloud storage option

## Database

**Primary:**
- PostgreSQL 14+ - Default production database
- Connection configured in `.env`:
  - Host: 127.0.0.1
  - Port: 5432
  - Database: sbp_erp

**Development:**
- SQLite - Available for local dev (configured in `config/database.php`)

**Caching:**
- Database cache driver (default)
- Redis support available
- Memcached support available

**Queue:**
- Database queue driver (default)
- Redis support available for production

## Platform Requirements

**Development:**
- PHP 8.3+
- Node.js 18+
- PostgreSQL 14+ (or SQLite for minimal dev)
- Composer
- npm

**Production:**
- PHP 8.3+ with extensions: pdo, mbstring, xml, curl, json
- PostgreSQL 14+
- Redis (optional, for caching/queues)
- Web server: Nginx or Apache

---

*Stack analysis: 2026-04-17*