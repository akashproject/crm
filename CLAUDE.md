# CRM Laravel Project Guidelines

See [AGENTS.md](./AGENTS.md) for the complete CRM architecture, Docker commands, multi-domain routing, Sanctum token auth, and modular monolith rules.

Key rules at a glance:
- **Docker execution:** Run all `php`, `composer`, `artisan`, and Pest commands via `docker compose exec -w /var/www/projects/crm php85 ...`.
- **Modular monolith:** Place domain code in `app/Modules/{Administrator,Authentication,Users,Organizations}/` (never recreate `app/Models/User.php`).
- **Web auth is SuperAdmin-only:** `App\Modules\Authentication\Http\Controllers\Web\AuthController` is the sole `Web` auth controller (`routes/admin.php` on `admin.crm.local`).
- **Tenant & API auth:** Stateless Sanctum Bearer tokens (`routes/api.php` on `api.crm.local` and `routes/organization.php` on `{company}.crm.local`), strictly isolated by `EnsureOrganizationMember` and `EnsureAdministrator`.
