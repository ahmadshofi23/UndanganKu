<laravel-boost-guidelines>
=== foundation rules ===

- This is a Laravel application on PHP 8.5. Use the APIs of each package's installed major version.
- Do not add base folders, change dependencies, or create documentation files without approval.

=== boost rules ===

- Use `search-docs` before changes that depend on Laravel ecosystem APIs (not copy-only edits), and reuse results already in context. Use several broad topic queries without package names.
- If `.ai/rules` exists, you MUST read @.ai/rules/index.md, every rule file matching the paths in scope, and `grep -rin` hits in `.ai/rules` before planning or editing.
- Run Artisan commands as `php artisan <command> --no-interaction`.
- Do not create records with tinker without approval.

=== php rules ===

- Use TitleCase for Enum keys: `FavoritePerson`.
- Prefer PHPDoc blocks with array shapes over inline comments.

=== deployments rules ===

- [Laravel Cloud](https://cloud.laravel.com/) is the fastest way to deploy and scale Laravel applications.

=== tests rules ===

- Add or update tests for behavior changes (not copy or styling) covering the change and its failure modes, and run them.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

- Create files with `php artisan make:` commands.
- To apply or verify a migration, run `php artisan migrate`. Run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe` only when the user asks, because they drop every table.

- When creating models, create factories and seeders for them too and ask the user what else they need.

- For APIs, use Eloquent API Resources and versioning unless existing routes don't.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

- After modifying PHP files, run `vendor/bin/pint --dirty --format agent` to fix formatting.

=== pest/core rules ===

- Create tests with `php artisan make:test --pest {name}`. Run only the affected tests with `php artisan test --compact` and a path or `--filter`.
- Do not delete tests without approval.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
