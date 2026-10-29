# Repository Guide

## Architecture

- This repository is a full-stack site: `backend/` is Laravel 13 with Botble CMS, and `frontend/` is Nuxt 4. Docker Compose is split across the root `docker-compose.yml` and the infra/backend/frontend compose files; `manage.sh` delegates operations to `scripts/manage.sh`. See the root [AGENTS.md](../AGENTS.md) for the existing project workflow.
- The backend is headless: `backend/routes/api.php` exposes versioned `/api/v1` routes, and `backend/app/Http/Controllers/Api/` serves CMS content and domain data from Botble models. Responses use the shared `{ success, message, data }` shape, with optional pagination metadata, from `BaseApiController`.
- The Nuxt app lives in `frontend/app/`. Pages define the public routes; composables and services provide data access to those pages and components.
- Frontend API calls normally go through the Nitro `/api-proxy/*` route, which forwards to the backend and rewrites internal storage URLs. Blog requests use the separate `/blog-api/*` server routes to retrieve admin posts. Keep `KEY_API` server-side; do not expose it through `runtimeConfig.public` or browser code.

## Build, Test, and Analysis

Run frontend commands from `frontend/`:

- `npm run dev` — local development server.
- `npm run build` — production build.
- `npm run generate` — static generation.
- `npm run preview` — preview a production build.

The frontend package currently defines no test or lint script.

Run backend commands from `backend/`:

- `php artisan test` — run the configured PHPUnit suites.
- `php artisan test tests/Feature/SeoHelper/PropertyMetaTest.php` — run one test file.
- `php artisan test --filter=test_property_collection_renders_property_attribute_without_prefix` — run one test method.
- `composer analyse` — run the configured PHPStan analysis.
- `vendor/bin/pint --test` — check PHP formatting without changing files.

For Docker-based workflows, use the root `bash manage.sh` wrapper; for example, `bash manage.sh local up` starts the local stack and `bash manage.sh npm "run build"` runs a frontend npm command through the project setup.

## Repository Conventions

- Keep frontend changes in `frontend/` and backend changes in `backend/`; when a change crosses the boundary, preserve the existing `/api/v1` payload and route contract rather than duplicating backend behavior in the frontend.
- Add frontend data access through the existing composables/services and the appropriate Nitro server route. Use `/api-proxy/*` for the Laravel API; use the blog proxy for admin blog endpoints that require the API key.
- Implement API behavior in the existing API controllers and route groups, reusing `BaseApiController` response helpers. Botble models and extensions are supplied by `backend/platform/`; check their existing relationships and conventions before adding parallel data structures.
- The Nuxt app uses the Nuxt 4 `frontend/app/` layout. Keep route-specific behavior in pages and reusable UI in components; put shared content/API behavior in composables or services.
