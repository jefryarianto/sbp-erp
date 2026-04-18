# Research: Phase 7 - API Versioning

**Phase**: 7 - API Versioning
**Mode**: ecosystem
**Date**: 18 April 2026

---

## Executive Summary

Research confirms that URL-based versioning with route groups and controller inheritance is the recommended pattern for Laravel APIs. This approach balances simplicity with maintainability, allowing V2 endpoints to inherit from V1 controllers and only override changed methods.

---

## Standard Stack

### Recommended: URL Prefix Versioning

```php
// routes/api.php
Route::prefix('v1')->group(function () {
    require base_path('routes/api/v1.php');
});

Route::prefix('v2')->group(function () {
    require base_path('routes/api/v2.php');
});
```

**Why**: Simplest to implement, test, debug, and document. Visible in every request URL.

### Alternative: Header-Based

```php
X-API-Version: 2
Accept: application/vnd.app.v2+json
```

**Pros**: Cleaner URLs
**Cons**: Hidden, harder to debug, less obvious to consumers

### Decision: Use URL prefix versioning for this project

| Factor | Choice |
|--------|-------|
| Simplicity | ✓ URL prefix wins |
| Debugging | ✓ URL prefix wins |
| Consumer visibility | ✓ URL prefix wins |
| Code duplication | Addressed via controller inheritance |

---

## Architecture Patterns

### Controller Inheritance Pattern

```php
// app/Http/Controllers/Api/V1/ProjectController.php
class ProjectController extends Controller
{
    public function index() { /* ... */ }
    public function show($id) { /* ... */ }
}

// app/Http/Controllers/Api/V2/ProjectController.php
class ProjectController extends V1\ProjectController
{
    public function show($id) {
        // Enhanced response for v2
        return new ProjectResourceV2($project);
    }
}
```

**Benefit**: V1 users unaffected, V2 gets enhanced format, deprecation on own timeline.

### Response Transformers

For v1 → v2 format migration without controller changes:

```php
// app/Http/Resources/V2/ProjectResource.php
class ProjectResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // New v2 fields
            'created_at' => $this->created_at->toIso8601String(),
            // Renamed fields for backward compat
            'project_id' => $this->id, // v1: project_id, v2: id
        ];
    }
}
```

### API Version Middleware

```php
// app/Http/Middleware/ResolveApiVersion.php
class ResolveApiVersion
{
    public function handle($request, Closure $next)
    {
        $version = (int) $request->header('X-API-Version', 1);
        app()->instance('api.version', $version);
        return $next($request);
    }
}
```

---

## Don't Hand-Roll

### Libraries Available

1. **philiprehberger/laravel-api-versioning** - Full-featured package supporting:
   - Header, Accept header, URL path detection
   - Version aliases (latest → v2)
   - SemVer support
   - Automatic deprecation headers

2. **shahghasiadil/laravel-api-versioning** - Attribute-based:
   - `#[ApiVersion]` attribute
   - `#[Deprecated]` attribute
   - RFC 7807 error responses

**Recommendation**: For SBP ERP, build custom middleware using Laravel's built-in routing. The existing API is simple enough that a package adds overhead.

---

## Common Pitfalls

### 1. Code Duplication
**Fix**: Use controller inheritance pattern

### 2. Inconsistent Response Formats
**Fix**: Use Laravel API Resources with transformers

### 3. Breaking Changes Without Warning
**Fix**: Add deprecation headers from day one

### 4. No Pagination at Scale
**Fix**: Always paginate, use cursor-based for large datasets

---

## Implementation Plan

### Step 1: Create Route Groups

- `/api/v1/` - Current endpoints with deprecation headers
- `/api/v2/` - Future endpoints

### Step 2: Create Version Middleware

- `ResolveApiVersion` - Detect and set version
- `AddDeprecationHeaders` - Add Sunset/Deprecation headers for v1

### Step 3: Response Transformers

- Create V2 resources extending V1 with enhanced fields

### Step 4: Deprecation Endpoints

- `/api/v1/deprecations` - List deprecated endpoints
- `/api/versions` - API version documentation

### Step 5: Rate Limiting

- Configure per-version rate limits in `bootstrap/app.php`

---

## Backward Compatibility Rules

1. **Strict request, tolerant response** - Validate input hard, return backward-compatible responses
2. **Additive changes** - Add new fields, never remove
3. **Explicit deprecation** - Use `Deprecation` and `Sunset` headers
4. **Observability** - Log version usage before removing

---

## Code Examples

### Route Setup

```php
// routes/api.php
Route::prefix('v1')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    // ... existing endpoints
});
```

### Deprecation Headers (RFC 8594)

```php
// In middleware for v1 routes
$response->headers->set('Deprecation', 'Sun, 01 Jun 2026 00:00:00 GMT');
$response->headers->set('Sunset', 'Mon, 01 Dec 2026 00:00:00 GMT');
$response->headers->set('Link', '<https://api.example.com/v2/projects>; rel="successor-version"');
```

### Deprecation Endpoint

```php
// routes/api/v1.php
Route::get('/deprecations', [DeprecationController::class, 'index']);
```

```php
// app/Http/Controllers/Api/DeprecationController.php
public function index()
{
    return response()->json([
        'deprecated_at' => '2026-06-01',
        'sunset_at' => '2026-12-01',
        'endpoints' => [
            ['path' => '/api/v1/projects', 'replacement' => '/api/v2/projects'],
            // ...
        ]
    ]);
}
```

---

## References

- [QCode: Laravel API Versioning](https://qcode.in/laravel-api-versioning-designing-backward-compatible-apis-with-minimal-overhead/)
- [Hafiz Riaz: Laravel API Best Practices](https://hafiz.dev/blog/laravel-api-development-restful-best-practices)
- [Laravel 13 Docs (upcoming)](https://laravel.com/docs)
- [RFC 8594: API Deprecation](https://datatracker.ietf.org/doc/html/rfc8594)