# Phase 1: Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Username login with four roles, branch visibility, a two-language interface, and a reusable table and form pattern proven by a complete Regions screen.

**Architecture:** Fortify keeps handling sign-in; three small web middlewares add language, active-account and forced-password checks. Lists are driven by one server-side `TableQuery` class and one generic React `DataTable`, with all state in the URL. Texts use the English sentence as key, with `lang/id.json` shared by PHP and React.

**Tech Stack:** Laravel 13, Fortify, Inertia 3, React 19, shadcn/ui, Tailwind 4, Pest 5, MySQL 8.4 (tests: in-memory SQLite). No new packages.

**Spec:** `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md` (Part 2, plus sections 4 and 5 of Part 1)

## Global Constraints

- Work on branch `phase-1-foundation`, created from `main`.
- No new Composer or npm packages in this phase. New shadcn components (`table`) are copied files, not packages.
- Code, routes, tables and columns are English. Every text a user reads is available in Indonesian and English; default is Indonesian (`id`).
- Tests run on in-memory SQLite, so migrations and queries must work on both SQLite and MySQL.
- Read `AGENTS.md` and the matching project skills (`laravel-best-practices`, `fortify-development`, `inertia-react-development`, `wayfinder-development`, `testing-best-practices`) before the first change in each area.
- Create files with `php artisan make:* --no-interaction`. Run `vendor/bin/pint --dirty --format agent` before each PHP commit, and `npm run check:fix && npm run types:check` before each frontend commit.
- Never edit `resources/js/{actions,routes,wayfinder}`. Regenerate with `php artisan wayfinder:generate --with-form`.
- Never write to the old database `dashboard-pcms`.
- Commit messages end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. The last row of the last page is deleted, or a bookmarked page no longer exists: show the last existing page, not an empty table. (Task 6)
2. A mangled URL such as `?search[]=x&filter=abc&sort[]=y`: ignored, never a 500. (Task 6)
3. Searching for `%` or `_`: matched literally, not as a wildcard. (Task 6)
4. Username typed with capitals or surrounding spaces, as phones do: login succeeds. (Task 2)
5. A language cookie with an unknown value: falls back to Indonesian, never a 500. (Task 4)

## File Map

| Area       | Files                                                                                                                                                                    |
| ---------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Enums      | `app/Enums/UserRole.php`, `app/Enums/Locale.php`                                                                                                                         |
| Models     | `app/Models/{Region,SubRegion,Branch,User}.php`                                                                                                                          |
| Sign-in    | `app/Actions/Fortify/AuthenticateUser.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`                                                             |
| Middleware | `app/Http/Middleware/{SetLocale,EnsureUserIsActive,EnsurePasswordIsChanged}.php`                                                                                         |
| Lists      | `app/Support/TableQuery.php`, `resources/js/components/data-table/*`                                                                                                     |
| Regions    | `app/Http/Controllers/Master/RegionController.php`, `app/Http/Requests/Master/RegionRequest.php`, `app/Policies/RegionPolicy.php`, `resources/js/pages/master/regions/*` |
| Language   | `lang/id.json`, `lang/id/*.php`, `resources/js/lib/i18n.ts`, `resources/js/hooks/use-translation.ts`, `resources/js/components/language-switcher.tsx`                    |

`app/Support` is a new folder. The approved plan is the permission for it.

---

### Task 1: Database, organisation models and local data

**Files:**

- Create: `app/Enums/UserRole.php`, `app/Enums/Locale.php`, `app/Models/Region.php`, `app/Models/SubRegion.php`, `app/Models/Branch.php`, their factories and three create-table migrations, `database/migrations/*_add_branch_id_to_users_table.php`, `database/seeders/LocalDevelopmentSeeder.php`
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php`, `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`, `resources/js/types/auth.ts`, `.env.example`, `CLAUDE.md` (untracked, local only)
- Test: `tests/Feature/Models/BranchVisibilityTest.php`, `tests/Feature/LocalDevelopmentSeederTest.php`

**Interfaces — Produces:**

- `enum UserRole: string { Admin='admin'; Owner='owner'; Approver='approver'; BranchUser='branch_user' }`
- `enum Locale: string { Indonesian='id'; English='en' }`
- `User`: `username`, `role: UserRole`, `is_active: bool`, `must_change_password: bool`, `locale: Locale`, `branch_id: ?int`; `isAdmin(): bool`; `branch(): BelongsTo`; `ownedBranches(): HasMany`
- `Branch::visibleTo(User $user)` query scope; relations `region()`, `subRegion()`, `owner()`, `users()`
- `Region::branches()`, `SubRegion::branches()`
- Factory states on `UserFactory`: `admin()`, `owner()`, `approver()`, `branchUser(?Branch $branch = null)`, `inactive()`, `mustChangePassword()`; `inactive()` on the other factories

- [ ] **Step 1: Database connection.** Comment the MySQL settings in `.env.example` as `DB_DATABASE=dashboard_pcms_v2`, leaving `DB_CONNECTION=sqlite` active so CI keeps working. The human sets `DB_CONNECTION=mysql` and credentials in `.env`; ask them if it is not done. Never print or copy credentials. Run `php artisan migrate --force` (creates the database). Update the SQLite sentence in `CLAUDE.md`.

- [ ] **Step 2: Write the failing visibility tests**

```php
test('admins and approvers see every branch', function (string $state) {
    Branch::factory()->count(3)->create();

    expect(Branch::visibleTo(User::factory()->{$state}()->create())->count())->toBe(3);
})->with(['admin', 'approver']);

test('owners see only the branches they own', function () {
    $owner = User::factory()->owner()->create();
    $owned = Branch::factory()->for($owner, 'owner')->create();
    Branch::factory()->create();

    expect(Branch::visibleTo($owner)->pluck('id')->all())->toBe([$owned->id]);
});

test('branch users see only their own branch', function () {
    $branch = Branch::factory()->create();
    Branch::factory()->create();

    expect(Branch::visibleTo(User::factory()->branchUser($branch)->create())->pluck('id')->all())->toBe([$branch->id]);
});

test('a branch user without a branch sees nothing', function () {
    Branch::factory()->count(2)->create();
    $user = User::factory()->branchUser()->create(['branch_id' => null]);

    expect(Branch::visibleTo($user)->count())->toBe(0);
});
```

- [ ] **Step 3: Write the failing seeder tests**: `the local seeder creates one active user per role` (expects the distinct `role` values to be all four and `Branch::count()` greater than 0) and `the local seeder refuses to run in production` (set `$this->app['env'] = 'production'`, expect `RuntimeException`, expect `User::count()` to be 0).

- [ ] **Step 4: Run both files.** `php artisan test --compact tests/Feature/Models/BranchVisibilityTest.php tests/Feature/LocalDevelopmentSeederTest.php`. Expected: FAIL, class `App\Models\Branch` not found.

- [ ] **Step 5: Write the migrations.** The app has never been deployed, so edit the base users migration directly: after `name`, `username` string(100) unique; after `password`, `role` string(20), `is_active` boolean default true, `must_change_password` boolean default false, `locale` string(2) default `id`.

| Table                     | Columns                                                                                                                                                                                                                         |
| ------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `regions`, `sub_regions`  | `code` string(20) unique, `name` string, `is_active` boolean default true, timestamps                                                                                                                                           |
| `branches`                | `code` string(20) unique, `name` string, `region_id`, `sub_region_id`, `owner_id` (→ `users`) all nullable and `restrictOnDelete`, `latitude`, `longitude` decimal(10,7) nullable, `is_active` boolean default true, timestamps |
| `users` (later migration) | `branch_id` nullable, `restrictOnDelete`                                                                                                                                                                                        |

- [ ] **Step 6: Write enums, models, factories and seeder.** Follow the attribute style of `User` (`#[Fillable]`, `casts()`, `@property` docs). `role`, `is_active`, `must_change_password` and `branch_id` are not mass assignable. `Branch::visibleTo` uses a `match` on the role. The seeder creates `admin`, `owner`, `approver` and `branch` (all with password `password`), two regions, two sub-regions and three branches, two of them owned by `owner` and one assigned to `branch`. `DatabaseSeeder` only calls it. Add the new fields to the `User` type in `auth.ts`.

- [ ] **Step 7: Run the tests again, then `php artisan migrate:fresh --seed`** on the new local database. First confirm with `php artisan config:show database.connections.mysql.database` that it is `dashboard_pcms_v2`. Expected: PASS, and the seed finishes on MySQL.

- [ ] **Step 8: Commit** `feat: add organisation tables, roles and branch visibility`

---

### Task 2: Username login and removed features

**Files:**

- Create: `app/Actions/Fortify/AuthenticateUser.php`
- Modify: `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `app/Models/User.php`, `routes/web.php`, `routes/settings.php`, `app/Http/Controllers/Settings/ProfileController.php`, `resources/js/app.tsx`, `resources/js/pages/auth/login.tsx`, `resources/js/pages/settings/profile.tsx`
- Delete: `app/Actions/Fortify/CreateNewUser.php`, `app/Http/Requests/Settings/ProfileDeleteRequest.php`, `resources/js/pages/{welcome,auth/register,auth/verify-email}.tsx`, `resources/js/components/delete-user.tsx`
- Test: `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Settings/ProfileUpdateTest.php`, `tests/Feature/ExampleTest.php`

**Interfaces — Produces:** `AuthenticateUser::__invoke(Request $request): ?User`, registered with `Fortify::authenticateUsing`. It returns the user only when username and password match. Task 3 adds the active check here. Route `home` keeps its name.

- [ ] **Step 1: Update existing tests.** In `AuthenticationTest` replace `'email' => $user->email` by `'username' => $user->username` in every login post, and `$user->email` by `$user->username` in the rate-limit key. In `ProfileUpdateTest` log in by username in the lower-case email test, and replace the two account-deletion tests (removal approved in the spec) with:

```php
test('users cannot delete their own account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete('/settings/profile')->assertMethodNotAllowed();

    expect($user->fresh())->not->toBeNull();
});
```

`ExampleTest` becomes two tests: `guests are sent to the login page` (`get(route('home'))` redirects to `login`) and `signed-in users are sent to the dashboard`.

- [ ] **Step 2: Add new tests**

```php
test('username ignores capitals and surrounding spaces', function () {
    $user = User::factory()->create(['username' => 'cabang.swj']);

    $this->post(route('login.store'), ['username' => ' Cabang.SWJ ', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('users cannot sign in with their email address', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['username' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('registration is not available', fn () => $this->get('/register')->assertNotFound());

test('users with an unverified email can open the dashboard', function () {
    $this->actingAs(User::factory()->unverified()->create())->get(route('dashboard'))->assertOk();
});
```

- [ ] **Step 3: Run** `php artisan test --compact tests/Feature/Auth tests/Feature/Settings tests/Feature/ExampleTest.php`. Expected: the changed and new tests FAIL.

- [ ] **Step 4: Implement the server side.** `config/fortify.php`: `'username' => 'username'`; remove `registration()` and `emailVerification()`. Remove `MustVerifyEmail` from `User`, the `verified` middleware from both route files, the `profile.destroy` route and controller method, the `mustVerifyEmail` prop, and the register and verify-email Fortify views. `/` redirects to `dashboard` for users and `login` for guests.

- [ ] **Step 5: Implement the frontend.** Login form: field `username`, type `text`, label `Username`, `autoComplete="username"`, `autoCapitalize="none"`, no sign-up link; heading description `Enter your username and password below to log in`. Remove the verification notice and `DeleteUser` from the profile page and the `welcome` case from `app.tsx`. Regenerate Wayfinder.

- [ ] **Step 6: Run the tests again, then `npm run check && npm run types:check`.** Expected: PASS; registration and verification test files are reported as skipped.

- [ ] **Step 7: Commit** `feat: sign in by username and remove self-service accounts`

---

### Task 3: Inactive accounts and forced password change

**Files:**

- Create: `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Middleware/EnsurePasswordIsChanged.php`, `app/Http/Controllers/Auth/ChangePasswordController.php`, `resources/js/pages/auth/change-password.tsx`
- Modify: `app/Actions/Fortify/AuthenticateUser.php`, `app/Actions/Fortify/ResetUserPassword.php`, `app/Http/Controllers/Settings/SecurityController.php`, `app/Http/Requests/Settings/PasswordUpdateRequest.php`, `app/Providers/FortifyServiceProvider.php`, `bootstrap/app.php`, `routes/web.php`
- Test: `tests/Feature/Auth/InactiveUserTest.php`, `tests/Feature/Auth/ForcedPasswordChangeTest.php`

**Interfaces — Produces:** route `password.change` (GET `/change-password`, invokable controller). `EnsurePasswordIsChanged` lets only these route names through: `password.change`, `user-password.update`, `logout`, `locale.update` (the last one arrives in Task 4). Web middleware order: `EnsureUserIsActive`, `EnsurePasswordIsChanged`, `HandleAppearance`, `HandleInertiaRequests`, `AddLinkHeadersForPreloadedAssets`.

- [ ] **Step 1: Write the failing tests for inactive users**

```php
test('inactive users cannot sign in with a password', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('inactive users cannot sign in with a passkey', function () {
    $passkey = new Passkey;
    $passkey->setRelation('user', User::factory()->inactive()->create());

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeFalse();
});

test('active users can sign in with a passkey', function () {
    $passkey = new Passkey;
    $passkey->setRelation('user', User::factory()->create());

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeTrue();
});

test('deactivating a user ends their open session', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->forceFill(['is_active' => false])->save();

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});
```

- [ ] **Step 2: Write the failing tests for the forced change**, using `User::factory()->mustChangePassword()`:

| Test                                                     | Assertion                                                                              |
| -------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `users who must change their password are redirected`    | `dashboard` and `profile.edit` redirect to `password.change`                           |
| `users who must change their password can still log out` | `logout` leaves them a guest                                                           |
| `changing the password unlocks the application`          | PUT `user-password.update` with `new-password` clears the flag; `dashboard` is then OK |
| `the new password must differ from the current one`      | posting `password` as new password gives an error on `password`; the flag stays true   |
| `resetting the password by email clears the flag`        | the flag is false after `password.update` with a valid token                           |
| `users who need no change skip the page`                 | GET `password.change` redirects to `dashboard`                                         |

- [ ] **Step 3: Run both files.** Expected: FAIL.

- [ ] **Step 4: Implement.** `AuthenticateUser` also requires `is_active`; the error stays the general `auth.failed`. Passkeys use `Passkeys::authorizeLoginUsing`. `EnsureUserIsActive` logs out, invalidates the session and redirects to `login` with status `Your account has been deactivated. Contact an administrator.` Add the `different:current_password` rule to the new password. Clear the flag with `forceFill` in `SecurityController::update` and `ResetUserPassword::reset`. The page uses the auth layout, passes `passwordRules` like `settings/security`, posts to `user-password.update`, and has a log-out link. Its text: title `Change your password`, description `Choose a new password before you continue.` After success `back()` lands on `password.change`, which redirects to the dashboard.

- [ ] **Step 5: Run both files and `tests/Feature/Settings`, then the frontend checks.** Expected: PASS.

- [ ] **Step 6: Commit** `feat: block inactive users and force password changes`

---

### Task 4: Language switch

**Files:**

- Create: `app/Http/Middleware/SetLocale.php`, `app/Http/Controllers/LocaleController.php`, `app/Http/Requests/LocaleUpdateRequest.php`, `lang/id.json`, `lang/id/{auth,passwords,pagination,validation}.php`, `resources/js/lib/i18n.ts`, `resources/js/hooks/use-translation.ts`, `resources/js/components/language-switcher.tsx`
- Modify: `bootstrap/app.php`, `routes/web.php`, `config/app.php`, `.env.example`, `phpunit.xml`, `app/Models/User.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/types/global.d.ts`, `tsconfig.json`, `resources/js/components/user-menu-content.tsx`, `resources/js/layouts/auth/auth-simple-layout.tsx`
- Test: `tests/Feature/LocaleTest.php`, `tests/Unit/TranslationCoverageTest.php`

**Interfaces — Produces:**

- Route `locale.update` (PUT `/locale`, field `locale`), open to guests. Shared prop `locale: 'id' | 'en'`.
- `translate(locale: AppLocale, key: string, replacements?: Record<string, string | number>): string` and `translatable(key: string): string` (returns the key unchanged; marks texts defined outside a component) in `i18n.ts`, with `type AppLocale = 'id' | 'en'`
- `useTranslation(): { t(key, replacements?): string; locale: AppLocale; formatNumber(value: number): string }`
- `<LanguageSwitcher variant="menu" | "inline" />`

- [ ] **Step 1: Write the failing locale tests**

```php
test('guests see indonesian by default', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('guests can switch language', function () {
    $this->from(route('login'))->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'))
        ->assertCookie('locale', 'en');

    $this->withCookie('locale', 'en')->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('an unknown language cookie falls back to indonesian', function () {
    $this->withCookie('locale', 'xx')->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('a signed-in user keeps their language over the cookie', function () {
    $user = User::factory()->create(['locale' => Locale::Indonesian]);

    $this->actingAs($user)->put(route('locale.update'), ['locale' => 'en']);

    expect($user->refresh()->locale)->toBe(Locale::English);
    $this->withCookie('locale', 'id')->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('unsupported languages are rejected', function () {
    $this->put(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

test('switching language returns to the same list view', function () {
    $url = route('dashboard', ['search' => 'jakarta', 'page' => 2]);

    $this->actingAs(User::factory()->create())->from($url)
        ->put(route('locale.update'), ['locale' => 'en'])->assertRedirect($url);
});

test('users who must change their password can switch language', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->put(route('locale.update'), ['locale' => 'en']);

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('validation messages follow the language', function () {
    $this->post(route('login.store'), [])->assertSessionHasErrors([
        'username' => 'Username wajib diisi.',
    ]);
});

test('emails use the language of the recipient', function () {
    expect(User::factory()->create(['locale' => Locale::English])->preferredLocale())->toBe('en');
});
```

- [ ] **Step 2: Write the failing coverage test.** `every text used in the code has an indonesian translation` collects literal keys from `t(...)` and `translatable(...)` in `resources/js/**/*.{ts,tsx}` (excluding generated folders) and `__(...)` in `app/**/*.php`, accepting single and double quotes and line breaks after the bracket. It ignores keys that match a `lang/id/*.php` entry and expects the list of keys missing from `lang/id.json` to equal `[]`. A second test, `translations keep their placeholders`, expects every `:name` in a key to appear in its translation.

- [ ] **Step 3: Run both files.** Expected: FAIL.

- [ ] **Step 4: Implement the server side.** `SetLocale` runs first in the web group. Order of preference: user's `locale`, cookie, `config('app.locale')`. The default becomes `id` in `config/app.php`, `.env.example` and `phpunit.xml`; the fallback stays `en`. Also change `APP_LOCALE` in the local `.env`, which would otherwise override it. The cookie is set by the server for one year, so it needs no encryption exemption. `User` implements `HasLocalePreference`. `lang/id/validation.php` covers every key of the framework's English file, with attribute names `username` → `Username`, `password` → `Kata sandi`, `name` → `Nama`, `email` → `Email`, `code` → `Kode`; `required` reads `:attribute wajib diisi.` `id.json` also translates the texts Fortify and Passkeys pass to `__()`, and the password reset email.

- [ ] **Step 5: Implement the frontend.** `i18n.ts` imports `lang/id.json` directly (enable `resolveJsonModule`). `translate` returns the key for English and for missing texts, and replaces `:name` placeholders. `formatNumber` uses `Intl.NumberFormat`. The switcher shows `Bahasa Indonesia` and `English`, sends the PUT with preserved scroll and state, and on success calls `router.flushAll()` (prefetched pages hold the old language) and sets `document.documentElement.lang`. Place it in the user menu and on the auth layout.

- [ ] **Step 6: Run the tests and frontend checks.** Expected: PASS.

- [ ] **Step 7: Commit** `feat: add switchable indonesian and english interface`

---

### Task 5: Translate the starter kit pages

**Files:**

- Modify: everything with visible text in `resources/js/pages`, `resources/js/components/*.tsx` and `resources/js/layouts`; `lang/id.json`
- Not modified: `resources/js/components/ui/*`, except visible or screen-reader texts passed in from outside

**Interfaces — Consumes:** `useTranslation`, `translatable` (Task 4). **Produces:** layouts, breadcrumbs, headings and navigation translate the titles they receive, so pages pass English keys marked with `translatable('...')` in `Page.layout`.

- [ ] **Step 1: Wrap every visible text**: headings, labels, placeholders, buttons, `aria-label`, `sr-only`, `Head` titles, dialog and toast texts. `AuthLayout` and `Breadcrumbs` call `t()` on the titles they are given.

- [ ] **Step 2: Run the coverage test.** Expected: FAIL, listing the missing keys.

- [ ] **Step 3: Add the Indonesian texts.** Use formal, short Indonesian with `Anda`. Fixed terms:

| English     | Indonesian | English               | Indonesian       |
| ----------- | ---------- | --------------------- | ---------------- |
| Log in      | Masuk      | Log out               | Keluar           |
| Username    | Username   | Password              | Kata sandi       |
| Remember me | Ingat saya | Forgot your password? | Lupa kata sandi? |
| Save        | Simpan     | Cancel                | Batal            |
| Settings    | Pengaturan | Profile               | Profil           |
| Security    | Keamanan   | Appearance            | Tampilan         |
| Dashboard   | Dasbor     | Passkey               | Passkey          |

- [ ] **Step 4: Run the coverage test and frontend checks.** Expected: PASS.

- [ ] **Step 5: Look for texts that were never wrapped**, which the test cannot see: `grep -rnE '>\s*[A-Z][a-z]+[^<{]*<|(placeholder|title|description|aria-label)="[A-Z]' resources/js/pages resources/js/components/*.tsx resources/js/layouts`. Expected: only product names and unused files.

- [ ] **Step 6: Commit** `feat: translate starter kit pages to indonesian`

---

### Task 6: Regions on the server, with the shared list query

**Files:**

- Create: `app/Support/TableQuery.php`, `app/Policies/RegionPolicy.php`, `app/Http/Controllers/Master/RegionController.php`, `app/Http/Requests/Master/RegionRequest.php`, `routes/master.php`, and a placeholder `resources/js/pages/master/regions/index.tsx` that Task 7 completes
- Modify: `routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/types/{auth,global.d}.ts`, `lang/id.json`
- Test: `tests/Feature/Master/RegionTest.php`, `tests/Feature/Master/RegionTableTest.php`

**Interfaces — Produces:**

```php
final class TableQuery
{
    public static function for(Builder $query, Request $request): self;
    public function searchable(string ...$columns): self;
    /** @param list<string> $columns  $default is a column, prefixed with "-" for descending */
    public function sortable(array $columns, string $default): self;
    /** @param array<string, list<string>> $filters  column => accepted values */
    public function filterable(array $filters): self;
    public function paginate(): LengthAwarePaginator;
    /** @return array{search: string, sort: string, filter: array<string, string>, per_page: int} */
    public function state(): array;
}
```

- URL format: `?search=jak&sort=-name&filter[is_active]=1&per_page=25&page=2`. Page sizes `10, 25, 50, 100`, default 10.
- Routes `regions.index|store|update|destroy` under `/master/regions`.
- Page `master/regions/index` with props `regions` (paginator) and `table` (`state()`).
- Gate `manage-master-data` (Admins). Shared prop `auth.can: { manageMasterData: boolean }`.

- [ ] **Step 1: Write the failing access and form tests** in `RegionTest`:

```php
test('only admins can manage regions', function (string $state) {
    $region = Region::factory()->create();
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(route('regions.index'))->assertForbidden();
    $this->post(route('regions.store'), ['code' => '99', 'name' => 'Bali', 'is_active' => true])->assertForbidden();
    $this->put(route('regions.update', $region), ['code' => '99', 'name' => 'Bali', 'is_active' => true])->assertForbidden();
    $this->delete(route('regions.destroy', $region))->assertForbidden();
})->with(['owner', 'approver', 'branchUser']);
```

| Test                                          | Assertion                                                                        |
| --------------------------------------------- | -------------------------------------------------------------------------------- |
| `guests are sent to login`                    | redirect to `login`                                                              |
| `admins can create a region`                  | code `jk1` is stored as `JK1`; success toast in the flash data                   |
| `region codes are unique`                     | creating `jk1` when `JK1` exists gives an error on `code`                        |
| `a region can keep its own code when updated` | no errors, name changed                                                          |
| `admins can deactivate a region`              | `is_active` is false after update                                                |
| `unused regions can be deleted`               | the row is gone                                                                  |
| `regions in use cannot be deleted`            | with a branch attached: the row remains, error toast, no exception               |
| `abilities are shared with the page`          | `auth.can.manageMasterData` is true for admin and false for owner on `dashboard` |

- [ ] **Step 2: Write the failing list tests** in `RegionTableTest`, signed in as admin and asserting on `regions.data`:

| Test                                                 | Request                                                | Expected                            |
| ---------------------------------------------------- | ------------------------------------------------------ | ----------------------------------- |
| `searches code and name`                             | `search=jak`                                           | only `Jakarta`                      |
| `treats wildcards literally`                         | `search=%` with regions `A%B` and `CD`                 | only `A%B`; same check for `_`      |
| `sorts both ways`                                    | `sort=name`, `sort=-name`                              | ascending, descending               |
| `ignores unknown sort columns`                       | `sort=created_at`                                      | default order by `code`, status 200 |
| `filters by status`                                  | `filter[is_active]=0`                                  | only inactive                       |
| `ignores unknown filters and values`                 | `filter[id]=1&filter[is_active]=x`                     | all rows                            |
| `ignores malformed parameters`                       | `search[]=x&sort[]=y&filter=abc&per_page[]=1&page[]=2` | status 200, all rows                |
| `limits the page size`                               | `per_page=1000`                                        | `per_page` is 10                    |
| `shows the last page when the page no longer exists` | 11 regions, `page=9`                                   | `current_page` 2 with 1 row         |
| `keeps the query in page links`                      | `search=a&page=1` with 11 matches                      | `next_page_url` contains `search=a` |

- [ ] **Step 3: Run** `php artisan test --compact tests/Feature/Master`. Expected: FAIL.

- [ ] **Step 4: Implement `TableQuery`.** Search groups its columns in one `where` closure, using `LIKE ? ESCAPE '!'` with `!`, `%` and `_` escaped, because SQLite and MySQL differ on the default escape character. Column names always come from the declared lists, never from the request. Add `id` as last sort column so paging is stable.

- [ ] **Step 5: Implement the region endpoints.** `RegionRequest` handles create and update: `code` trimmed and upper-cased, required, max 20, unique ignoring itself; `name` required, max 255; `is_active` required boolean. The controller authorises through `RegionPolicy` and returns to the previous URL so the list view is kept. Deleting checks `branches()->exists()` first. Toast texts: `Region created.`, `Region updated.`, `Region deleted.`, `This region is still used by branches. Deactivate it instead.`

- [ ] **Step 6: Run the tests again plus `TranslationCoverageTest`.** Expected: PASS.

- [ ] **Step 7: Commit** `feat: add region management endpoints and shared list query`

---

### Task 7: Shared table, Regions screen and navigation

**Files:**

- Create: `resources/js/components/data-table/{data-table,data-table-toolbar,data-table-pagination}.tsx`, `resources/js/components/data-table/use-table-query.ts`, `resources/js/components/confirm-dialog.tsx`, `resources/js/components/status-badge.tsx`, `resources/js/components/ui/table.tsx`, `resources/js/pages/master/regions/region-form-dialog.tsx`, `resources/js/types/table.ts`
- Modify: `resources/js/pages/master/regions/index.tsx`, `resources/js/components/{app-sidebar,nav-main}.tsx`, `resources/js/types/{index,navigation}.ts`, `lang/id.json`

**Interfaces — Consumes:** Task 6 props and routes, `useTranslation`. **Produces**, for every later list:

```ts
type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
};
type TableState = {
    search: string;
    sort: string;
    filter: Record<string, string>;
    per_page: number;
};
type Column<T> = {
    key: string;
    header: string;
    sortable?: boolean;
    className?: string;
    cell: (row: T) => ReactNode;
};
type TableFilter = {
    key: string;
    label: string;
    options: { value: string; label: string }[];
};

function DataTable<T extends { id: number }>(props: {
    rows: Paginated<T>;
    state: TableState;
    columns: Column<T>[];
    filters?: TableFilter[];
    searchPlaceholder: string;
    emptyMessage: string;
    actions?: ReactNode;
}): JSX.Element;
function useTableQuery(state: TableState): {
    update(changes: Partial<TableState> & { page?: number }): void;
    isLoading: boolean;
};
function ConfirmDialog(props: {
    open: boolean;
    onOpenChange(open: boolean): void;
    title: string;
    description: string;
    confirmLabel: string;
    onConfirm(): void;
    processing?: boolean;
}): JSX.Element;
```

- [ ] **Step 1: Build the table.** `update` calls `router.get` on the current path with `preserveState`, `preserveScroll` and `replace`, leaves out empty and default values, and returns to page 1 unless only `page` changes. Search waits 300 ms and cancels a pending request when a newer one starts. Sort headers are buttons and set `aria-sort`. While loading, rows are dimmed and the table has `aria-busy`. Wide tables scroll inside their own container. Footer text: `Showing :from to :to of :total`. All labels are English keys that the table translates.

- [ ] **Step 2: Build the Regions page** as sketched in spec section 15: columns code, name, status, actions; status filter All, Active, Inactive; `New region` button; one dialog for create and edit with an active checkbox; delete through `ConfirmDialog`. Dialogs close only on success and keep validation errors visible.

- [ ] **Step 3: Update the navigation.** `NavItem` gets `visible?: boolean`; `NavMain` accepts `title` and hides itself when it has no visible items. Groups: `Dashboard` for everyone, and `Master data` with `Regions` when `auth.can.manageMasterData`. Remove the starter kit's repository and documentation links.

- [ ] **Step 4: Run** `php artisan test --compact` and `npm run check && npm run types:check && npm run build`. Expected: PASS, no missing translations.

- [ ] **Step 5: Commit** `feat: add shared data table and regions screen`

---

### Task 8: Phase check

**Files:** none planned; fixes go to the file that needs them, each with a test where a test can catch it.

- [ ] **Step 1: Run `composer ci:check`.** Expected: every step passes.

- [ ] **Step 2: Check in the browser** at `http://dashboard-pcms-v2.test`. Herd serves it, so start no PHP server; if a Vite server is needed, reuse a running one and stop it afterwards. At 1280 and 375 pixels wide, in light and dark mode:
    1. Log in as `admin`. Create, edit, deactivate and delete a region. Try to delete one used by a branch.
    2. Search, filter, sort, change page, refresh: the view stays the same. The browser's back button works.
    3. Switch language on the login page, in the user menu and on a filtered list. No English text remains in Indonesian mode.
    4. Log in as `owner`, `approver` and `branch`: no master data menu, and `/master/regions` shows 403.
    5. Set `must_change_password` for one local user and complete the change.
    6. The browser console shows no errors.

- [ ] **Step 3: Commit any fixes**, then report what was checked and what was not.
