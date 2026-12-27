# CRM Laravel Project Guidelines

Read and follow these rules on every change in `projects/crm`.

## 1. Execution Environment (Docker First)
- Run **all** PHP, Composer, Artisan, and Pest commands inside `php85` from `E:\docker-projects`:
  - `docker compose exec -w /var/www/projects/crm php85 php artisan <command>`
  - `docker compose exec -w /var/www/projects/crm php85 php artisan test`
- Do **not** run `composer` or `php artisan` on Windows host PHP (host PHP is older than PHP 8.5).
- Database: MySQL `8.4` (`DB_HOST=mysql`, `DB_DATABASE=crm`); Redis (`REDIS_HOST=redis`); Mailpit (`MAIL_HOST=mailpit`, `MAIL_PORT=1025`). Tests use SQLite `:memory:` via `phpunit.xml`.
- Note on `vendor/laravel/boost/src/Console/InstallCommand.php`: Boost's `determineTestEnforcement()` subprocess timeout was bumped locally to `3600`s; after `composer update`, set `'enforce_tests' => false` in `config/boost.php` if `--list-tests` ever times out at 60s.

## 2. Architecture: Modular Laravel Monolith
- Organize all domain code under `app/Modules/<ModuleName>/` (autoloaded via `App\Modules\*` PSR-4):
  - `app/Modules/Administrator/` — SuperAdmin models, middleware, and org management
  - `app/Modules/Authentication/` — Token auth (API) and SuperAdmin web session auth
  - `app/Modules/Users/` — Tenant `User` model (`App\Modules\Users\Models\User`) and profile APIs
  - `app/Modules/Organizations/` — Multi-tenant `Organization`, `TenantContext`, tenant middleware & endpoints
- Each module keeps its own `Models/`, `Http/Controllers/`, `Http/Requests/`, `Http/Middleware/`, `Services/`, `Database/Migrations/`, and `Providers/<Module>ServiceProvider.php` registered in `bootstrap/providers.php`.
- Do **not** recreate `app/Models/User.php`; the canonical user model is `App\Modules\Users\Models\User` (with `UserFactory::$model = User::class`).
- `app/Helpers/Helper.php` is reserved for shared helpers (register in `composer.json` `autoload.files` when adding functions).

## 3. Domain Routing & Strict Separation
Domains are configured via `config/domains.php` (`APP_BASE_DOMAIN=crm.local` locally; e.g. `yourcrm.com` in production) and wired in `bootstrap/app.php` in strict precedence order:
1. **`routes/api.php`** (`api.{APP_BASE_DOMAIN}`, e.g. `api.crm.local`):
   - **Sanctum Bearer-token-only APIs** (`'guard' => []` in `config/sanctum.php`; never rely on web session cookies).
   - Tenant endpoints: `/v1/auth/login`, `/v1/auth/me`, `/v1/auth/logout`, `/v1/organizations`, `/v1/organizations/{company}` (require `User` token).
   - SuperAdmin endpoints: `/v1/admin/auth/login`, `/v1/admin/auth/me`, `/v1/admin/auth/logout`, `/v1/admin/organizations` (require `Administrator` token via `EnsureAdministrator:api`).
   - Tenant tokens and SuperAdmin tokens must remain strictly isolated (`403` if crossed).
2. **`routes/admin.php`** (`admin.{APP_BASE_DOMAIN}`, e.g. `admin.crm.local`):
   - **SuperAdmin portal only**, using the `admin` session guard (`administrators` table) and `EnsureAdministrator:web`.
   - `app/Modules/Authentication/Http/Controllers/Web/AuthController.php` is the **sole** `Web` auth controller—do **not** add tenant or user auth controllers under `Web/`.
3. **`routes/organization.php`** (`{company}.{APP_BASE_DOMAIN}`, e.g. `icaeduskills.crm.local`, `myidcm.crm.local`):
   - Dynamic tenant routes resolved by `ResolveOrganization` -> `TenantContext`.
   - **Web session auth is NOT allowed for tenant users**: routes use `api` middleware + `auth:sanctum` + `EnsureOrganizationMember` (`401`/`403` JSON, never `302` web login).
   - Reserved subdomains (`admin`, `api`, `www`, `mail`, `pma`, `app`, `static`, `assets`, `cdn`, `status`) are blocked from tenant registration (`StoreOrganizationRequest`) and route matching.
4. **`routes/web.php`** (`crm.local` / `127.0.0.1:8001`):
   - Root landing only; never add tenant/user web login routes here (`Web` auth is exclusively SuperAdmin).

## 4. Local Dev Hosts, Nginx & Seeded Data
- Nginx (`infra/nginx/conf.d/crm.conf`) routes `crm.local`, `crm.localhost`, `*.crm.local`, and port `8001` to `projects/crm/public` (`php85`).
- Windows `hosts` entries: `crm.local`, `admin.crm.local`, `api.crm.local`, `icaeduskills.crm.local`, `myidcm.crm.local`.
- `DatabaseSeeder` dev accounts (password: `password`):
  - SuperAdmin: `admin@crm.local`
  - Tenant `icaeduskills` owner: `user@icaeduskills.crm.local`
  - Tenant `myidcm` owner: `user@myidcm.crm.local`

## 5. Verification Checklist Before Finishing Tasks
- Run `docker compose exec -T -w /var/www/projects/crm php85 php artisan test` (must pass `tests/Feature/ModularArchitectureTest.php` and any new module tests).
- Never skip tenant isolation checks (`EnsureOrganizationMember`) or SuperAdmin guard checks (`EnsureAdministrator`) when adding new routes or modules.
