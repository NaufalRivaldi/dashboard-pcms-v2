# Phase 2: Master Data and Users Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** An Admin can manage regions, sub-regions, branches, subjects with other spellings, education levels and users.

**Architecture:** Every table gets a thin controller, form request and page on the Phase 1 pattern (`TableQuery`, `DataTable`, dialogs). What repeats exists once: one policy, one safe-delete concern, one request and one page for code-and-name records, one dialog-state hook. User creation and access resets are action classes that return a temporary password.

**Tech Stack:** Laravel 13, Fortify, Inertia 3, React 19, shadcn/ui, Tailwind 4, Pest 5. No new packages.

**Spec:** `docs/superpowers/specs/2026-12-23-phase-2-master-data-and-users-design.md`; main design: `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md`

## Global Constraints

- Work on branch `phase-2-master-data`.
- No new Composer or npm packages. A shadcn `textarea` may be copied in; it needs no package.
- Code, routes, tables and columns are English. Every text a user reads exists in Indonesian and English (`lang/id.json`).
- Migrations and queries must work on both SQLite (tests) and MySQL.
- Read `AGENTS.md` and the matching project skills before the first change in each area.
- Create files with `php artisan make:* --no-interaction`. Run `vendor/bin/pint --dirty --format agent` before each PHP commit, and `npm run check:fix && npm run types:check` before each frontend commit. New Inertia pages need `npm run build` before their tests pass.
- Never edit `resources/js/{actions,routes,wayfinder}`. Regenerate with `php artisan wayfinder:generate --with-form`.
- Never write to the old database `dashboard-pcms`. Never reset the user's local database without asking.
- `role`, `branch_id`, `is_active` and `must_change_password` stay out of `User`'s fillable list.
- Commit messages end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. An Admin opens a record whose region, owner or branch was deactivated since, changes only the name, and saves: it works. (Tasks 3 and 6)
2. A subject is saved with a spelling that differs only in case, `#` or hyphens from another subject's name: refused, naming that subject. (Task 4)
3. A crafted request makes an Admin demote, deactivate or reset themselves: refused on the server, not only hidden. (Task 6)
4. A user with two-factor and a passkey is reset: the old password, passkey and remembered session no longer give access. (Task 6)
5. Coordinates typed as `-6,2` or only one of the two filled in: accepted as `-6.2`; refused with a clear message. (Task 3)

## File Map

| Area            | Files                                                                                                                                                                                                               |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Shared backend  | `app/Policies/MasterDataPolicy.php`, `app/Concerns/DeletesUnusedRecords.php`, `app/Http/Requests/Master/CodedRecordRequest.php`, `app/Rules/ActiveOrUnchanged.php`                                                  |
| Shared frontend | `resources/js/hooks/use-record-dialogs.ts`, `resources/js/components/master/{coded-records-page,coded-record-form-dialog}.tsx`, `resources/js/components/{form-field,record-select,row-actions}.tsx`                |
| Master data     | `app/Http/Controllers/Master/{SubRegion,Branch,Subject,EducationLevel}Controller.php`, matching requests, `resources/js/pages/master/{sub-regions,branches,subjects,education-levels}/*`                            |
| Name cleaning   | `app/Support/NameNormalizer.php`                                                                                                                                                                                    |
| Users           | `app/Http/Controllers/UserController.php`, `app/Http/Controllers/UserAccessController.php`, `app/Http/Requests/UserRequest.php`, `app/Policies/UserPolicy.php`, `app/Actions/Users/*`, `resources/js/pages/users/*` |

`app/Rules` and `app/Actions/Users` are new folders. Approving this plan is the permission for them.

---

### Task 1: Shared backend parts and sub-regions

**Files:**

- Create: `app/Policies/MasterDataPolicy.php`, `app/Concerns/DeletesUnusedRecords.php`, `app/Http/Requests/Master/{CodedRecordRequest,SubRegionRequest}.php`, `app/Http/Controllers/Master/SubRegionController.php`, placeholder `resources/js/pages/master/sub-regions/index.tsx`
- Modify: `app/Models/{Region,SubRegion,Branch}.php`, `app/Http/Controllers/Master/RegionController.php`, `app/Http/Requests/Master/RegionRequest.php`, `routes/master.php`, `lang/id.json`
- Delete: `app/Policies/RegionPolicy.php` (replaced by `MasterDataPolicy`)
- Test: `tests/Feature/Master/SubRegionTest.php`; `RegionTest` and `RegionTableTest` must keep passing unchanged

**Interfaces — Produces:**

- `MasterDataPolicy`: `viewAny(User)`, `create(User)`, `update(User, Model)`, `delete(User, Model)`, all `can('manage-master-data')`. Linked with `#[UsePolicy(MasterDataPolicy::class)]` on each master model.
- `trait DeletesUnusedRecords { protected function deleteUnused(Model $record, string $deletedMessage, string $inUseMessage): RedirectResponse }`: deletes, flashes a success or error toast, returns `back()`. It catches `QueryException` with SQLSTATE `23000`, which is a foreign key violation on both databases, and rethrows anything else.
- `abstract class CodedRecordRequest extends FormRequest`: `abstract protected function modelClass(): string`; `authorize()`, `rules()` (`code`, `name`, `is_active` as in Phase 1) and the code clean-up. The current record comes from the only route parameter.
- Routes `sub-regions.index|store|update|destroy` under `/master/sub-regions`, parameter `sub_region`.
- Page `master/sub-regions/index` with props `subRegions` (rows `id, code, name, is_active`) and `table`.

- [ ] **Step 1: Write the failing `SubRegionTest`**

| Test                                               | Assertion                                                                          |
| -------------------------------------------------- | ---------------------------------------------------------------------------------- |
| `only admins can manage sub-regions` (3 roles)     | 403 on index, store, update, destroy                                               |
| `admins see the sub-regions`                       | component `master/sub-regions/index`, row with exactly `id, code, name, is_active` |
| `admins can create a sub-region`                   | `0101a` is stored as `0101A`; toast `Sub-wilayah dibuat.`                          |
| `sub-region codes are unique`                      | error on `code`; updating with its own code gives no error                         |
| `the same code may exist as region and sub-region` | no errors                                                                          |
| `unused sub-regions can be deleted`                | row gone, success toast                                                            |
| `sub-regions in use cannot be deleted`             | with a branch attached: row remains, error toast, status 302                       |

- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Master/SubRegionTest.php`. Expected: FAIL, route not defined.
- [ ] **Step 3: Implement the shared parts and the sub-region endpoints**, then move regions onto them. Toast texts: `Sub-region created.`, `Sub-region updated.`, `Sub-region deleted.`, `This sub-region is still used by branches. Deactivate it instead.` The region texts stay as they are.
- [ ] **Step 4: Run** `php artisan test --compact` and `composer types:check`. Expected: PASS, and the region tests pass without edits.
- [ ] **Step 5: Commit** `feat: add sub-region endpoints and share master data rules`

---

### Task 2: Shared frontend parts, Regions and Sub-regions screens

**Files:**

- Create: `resources/js/hooks/use-record-dialogs.ts`, `resources/js/components/master/{coded-records-page,coded-record-form-dialog}.tsx`, `resources/js/components/{form-field,row-actions}.tsx`
- Modify: `resources/js/pages/master/{regions,sub-regions}/index.tsx`, `resources/js/components/app-sidebar.tsx`, `resources/js/types/master.ts`, `lang/id.json`
- Delete: `resources/js/pages/master/regions/region-form-dialog.tsx` (replaced by `coded-record-form-dialog`)

**Interfaces — Produces:**

```ts
type CodedRecord = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

function useRecordDialogs<T extends { id: number }>(): {
    selected: T | null;
    form: DialogState;
    remove: DialogState;
    openForm(record: T | null): void;
    openRemove(record: T): void;
};
type DialogState = { open: boolean; onOpenChange(open: boolean): void };

function FormField(props: {
    id: string;
    label: string; // already translated
    error?: string;
    hint?: string;
    children: ReactNode;
}): JSX.Element;
function RowActions(props: {
    name: string;
    onEdit(): void;
    onDelete?(): void;
}): JSX.Element;
function CodedRecordsPage(props: {
    rows: Paginated<CodedRecord>;
    table: TableState;
    texts: {
        title: string;
        description: string;
        create: string;
        edit: string;
        remove: string;
        hint: string;
        empty: string;
    };
    routes: { store: RouteFn; update: RouteFnWithId; destroy: RouteFnWithId };
}): JSX.Element;
```

- `texts` are English keys marked with `translatable()`. `RouteFn` types come from the generated Wayfinder functions.

- [ ] **Step 1: Extract the shared parts from the Regions page** without changing what it does. `FormField` links `error` and `hint` to its input through `aria-describedby`.
- [ ] **Step 2: Build the Sub-regions page** on `CodedRecordsPage`, and add `Sub-regions` below `Regions` in the sidebar.
- [ ] **Step 3: Run** `php artisan test --compact` and `npm run check && npm run types:check && npm run build`. Expected: PASS, no missing translations.
- [ ] **Step 4: Commit** `feat: add sub-regions screen on shared master data page`

---

### Task 3: Branches

**Files:**

- Create: `app/Http/Controllers/Master/BranchController.php`, `app/Http/Requests/Master/BranchRequest.php`, `app/Rules/ActiveOrUnchanged.php`, `resources/js/components/record-select.tsx`, `resources/js/pages/master/branches/{index,branch-form-dialog}.tsx`
- Modify: `routes/master.php`, `resources/js/types/master.ts`, `resources/js/components/app-sidebar.tsx`, `lang/id.json`, `lang/id/validation.php` (attribute names)
- Test: `tests/Feature/Master/BranchTest.php`

**Interfaces — Consumes:** Task 1 and 2 parts. **Produces:**

- `final class ActiveOrUnchanged implements ValidationRule { public function __construct(private Builder $query, private ?int $currentId) }`: passes when the id exists in `$query` and is active, or equals `$currentId`. Message `The selected :attribute is not available.`
- Routes `branches.index|store|update|destroy` under `/master/branches`.
- Page props: `branches` (rows `id, code, name, latitude, longitude, is_active, region_id, sub_region_id, owner_id`, plus `region`, `sub_region`, `owner` as `{id, name}` or null), `table`, `options: { regions, subRegions, owners }`, each a list of `{ id, name, is_active }` sorted by name.
- `RecordSelect({ id, value: number | null, onChange, options, placeholder, invalid? })`: shows active options plus the current value, marking an inactive one `(inactive)`.

- [ ] **Step 1: Write the failing `BranchTest`**

| Test                                            | Assertion                                                                          |
| ----------------------------------------------- | ---------------------------------------------------------------------------------- |
| `only admins can manage branches` (3 roles)     | 403 on index, store, update, destroy                                               |
| `admins see branches with region and owner`     | names present; `owner` holds only `id` and `name`                                  |
| `the list needs a fixed number of queries`      | same query count for 2 and 10 branches                                             |
| `admins can create a branch`                    | `kmg` stored as `KMG`; `-6,2` and `106,8` stored as `-6.2000000` and `106.8000000` |
| `a branch needs its main fields`                | errors on `code, name, region_id, sub_region_id, owner_id, is_active`              |
| `branch codes are letters and digits`           | `KM-G` and `KM G` give an error on `code`                                          |
| `coordinates are optional but come in pairs`    | none: no errors; only latitude: error on `longitude`; `91` and `181`: errors       |
| `only owners can own a branch`                  | an approver's id gives an error on `owner_id`                                      |
| `inactive choices are refused for a new branch` | inactive region, sub-region and owner each give an error                           |
| `inactive choices already in use can stay`      | all three deactivated: updating only the name gives no errors                      |
| `branches can be filtered by region`            | `filter[region_id]=<id>` returns only its branches; an unknown id is ignored       |
| `branches with users cannot be deleted`         | row remains, error toast                                                           |

- [ ] **Step 2: Run it.** Expected: FAIL.
- [ ] **Step 3: Implement the endpoints.** Default sort `code`; sortable `code, name, is_active`; filters `is_active` and `region_id`, whose accepted values are the existing region ids as strings. Messages follow the pattern of Task 1.
- [ ] **Step 4: Build the page.** Two columns in the dialog from `sm`, one on phones, and the dialog scrolls when it is taller than the screen. Hint under code: `Upload file names start with this code.` Add `Branches` as the first item of `Master data`.
- [ ] **Step 5: Run** `php artisan test --compact` and the frontend checks. Expected: PASS.
- [ ] **Step 6: Commit** `feat: add branch management`

---

### Task 4: Subjects and their spellings

**Files:**

- Create: `app/Models/{Subject,SubjectAlias}.php`, their factories and migrations, `app/Support/NameNormalizer.php`, `app/Http/Controllers/Master/SubjectController.php`, `app/Http/Requests/Master/SubjectRequest.php`, `app/Actions/SaveSubject.php`, `resources/js/components/ui/textarea.tsx`, `resources/js/pages/master/subjects/{index,subject-form-dialog}.tsx`
- Modify: `routes/master.php`, `database/seeders/LocalDevelopmentSeeder.php`, `resources/js/types/master.ts`, `resources/js/components/app-sidebar.tsx`, `lang/id.json`
- Test: `tests/Unit/NameNormalizerTest.php`, `tests/Feature/Master/SubjectTest.php`

**Interfaces — Produces:**

- `final class NameNormalizer { public static function normalize(string $name): string }`: upper case (multibyte), leading `#` and spaces removed, `-` to space, repeated spaces to one, trimmed.
- `Subject`: `name`, `is_active`, `aliases(): HasMany`. `SubjectAlias`: `subject_id` (cascade), `name` (unique).
- `SaveSubject::handle(Subject $subject, string $name, bool $isActive, list<string> $aliases): void`, in one transaction. When an existing subject gets a new name, the old name joins its spellings. A spelling equal to its own name is dropped.
- Routes `subjects.*`; page props `subjects` (rows `id, name, is_active, aliases: string[]`) and `table`. The form sends `aliases` as a list of strings.

- [ ] **Step 1: Write the failing normalizer test** with this data set: `'# biola' => 'BIOLA'`, `'GITAR--KLASIK' => 'GITAR KLASIK'`, `'  piano   pop ' => 'PIANO POP'`, `'#' => ''`.
- [ ] **Step 2: Write the failing `SubjectTest`**

| Test                                             | Assertion                                                                                                                                    |
| ------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `only admins can manage subjects` (3 roles)      | 403 on every action                                                                                                                          |
| `admins can create a subject with spellings`     | `# vocal` with `['vokal', 'VOKAL', '']` stores `VOCAL` and one spelling `VOKAL`                                                              |
| `a name that is empty after cleaning is refused` | `##` gives an error on `name`                                                                                                                |
| `names and spellings belong to one subject`      | another subject's name used as spelling, its spelling as name, and its spelling as spelling: each an error that contains that subject's name |
| `a subject can swap its own name and spelling`   | `VOCAL` with `VOKAL` updated to name `VOKAL`, spelling `VOCAL`: no errors, both stored once                                                  |
| `renaming keeps the old name as a spelling`      | `HOBY` renamed to `HOBBY` with no spellings sent: spelling `HOBY` exists                                                                     |
| `a spelling can be removed`                      | updating with the name unchanged and `aliases: []` leaves none                                                                               |
| `search finds spellings`                         | `search=vokal` returns `VOCAL` once                                                                                                          |
| `deleting a subject removes its spellings`       | both tables empty                                                                                                                            |

- [ ] **Step 3: Run both.** Expected: FAIL.
- [ ] **Step 4: Implement.** Extend `TableQuery` so a searchable column may be `relation.column`, using `orWhereHas` with the same escaping; add one test for it to `SubjectTest` (`%` stays literal in a spelling search). At most 50 spellings of 100 characters each.
- [ ] **Step 5: Build the page.** Spellings are a textarea with one per line; the list shows them separated by commas. Hint: `Names as they appear in the LA06 files, one per line.` Errors on `aliases.*` appear under the textarea. Seed a few subjects locally.
- [ ] **Step 6: Run** the full tests and frontend checks. Expected: PASS.
- [ ] **Step 7: Commit** `feat: add subject management with other spellings`

---

### Task 5: Education levels

**Files:**

- Create: `app/Models/EducationLevel.php`, factory and migration, `app/Http/Controllers/Master/EducationLevelController.php`, `app/Http/Requests/Master/EducationLevelRequest.php`, `resources/js/pages/master/education-levels/{index,education-level-form-dialog}.tsx`
- Modify: `routes/master.php`, `database/seeders/LocalDevelopmentSeeder.php`, `resources/js/types/master.ts`, `resources/js/components/app-sidebar.tsx`, `lang/id.json`
- Test: `tests/Feature/Master/EducationLevelTest.php`

**Interfaces — Produces:** `EducationLevel`: `name` (cleaned with `NameNormalizer`, unique), `color` (nullable, `#rrggbb` lower case), `sort_order` (0 to 999). Routes `education-levels.*`, parameter `education_level`. Props `educationLevels` and `table`; default sort `sort_order`.

- [ ] **Step 1: Write the failing tests:** access per role; create `sd` stored as `SD`; unique after cleaning; `color` accepts null and `#FF2E2E` (stored `#ff2e2e`), refuses `red` and `#fff`; `sort_order` refuses `-1`, `1000` and `x`; default order follows `sort_order`; an unused level can be deleted.
- [ ] **Step 2: Run it.** Expected: FAIL.
- [ ] **Step 3: Implement the endpoints and page.** The colour uses the browser's colour input with a `No color` checkbox, because that input cannot be empty. The list shows a swatch with its code. In-use message: `This education level is still in use and cannot be deleted.` Seed the six levels TK, SD, SMP, SMA, UNIVERSITAS, UMUM locally.
- [ ] **Step 4: Run** the full tests and frontend checks. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add education level management`

---

### Task 6: User endpoints

**Files:**

- Create: `app/Http/Controllers/{UserController,UserAccessController}.php`, `app/Http/Requests/UserRequest.php`, `app/Policies/UserPolicy.php`, `app/Actions/Users/{SaveUser,ResetUserAccess}.php`, `app/Support/TemporaryPassword.php`, `routes/users.php`, placeholder `resources/js/pages/users/index.tsx`
- Modify: `routes/web.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/types/auth.ts`, `lang/id.json`, `lang/id/validation.php`
- Test: `tests/Feature/Users/{UserManagementTest,UserAccessResetTest}.php`

**Interfaces — Produces:**

- `UserPolicy`: `viewAny`, `create`, `update(User $user, User $subject)`: Admins; `resetAccess(User $user, User $subject)`: Admins, not for themselves. Shared prop `auth.can.manageUsers`.
- `TemporaryPassword::generate(): string`: 12 characters from an alphabet without `0 O 1 l I`, using `random_int`.
- `SaveUser::handle(User $user, array $attributes): ?string`: saves with `forceFill`; clears `branch_id` unless the role is `BranchUser`; for a new user sets a temporary password and `must_change_password`, and returns that password; otherwise returns null.
- `ResetUserAccess::handle(User $user): string`, in one transaction: new temporary password, `must_change_password = true`, new `remember_token`, two-factor removed through Fortify's `DisableTwoFactorAuthentication`, passkeys deleted; returns the password.
- Routes: `users.index|store|update` under `/users`, `users.reset-access` as `PUT /users/{user}/access`. There is no destroy route.
- Flash `temporaryPassword: { username, password }` after create and reset.
- Page props: `users` (rows `id, name, username, email, role, is_active, branch_id, branch: {id, name} | null, owned_branches_count`), `table`, `options: { branches }`.

- [ ] **Step 1: Write the failing `UserManagementTest`**

| Test                                             | Assertion                                                                                                    |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------ |
| `only admins can manage users` (3 roles)         | 403 on index, store, update, reset                                                                           |
| `the list exposes no secrets`                    | rows have exactly the listed fields                                                                          |
| `admins can create a user`                       | username lower-cased; `must_change_password` true; locale `id`; the flashed password matches the stored hash |
| `usernames and emails are unique in any case`    | `Budi` against `budi`, and the same for email                                                                |
| `usernames have a fixed format`                  | `ab`, `a b c` and 51 characters give errors; `budi.s-1_x` does not                                           |
| `an old username may stay`                       | a stored `a b` with an unchanged username: no errors; changed to `c d`: error                                |
| `a branch user needs a branch`                   | error on `branch_id`                                                                                         |
| `other roles have no branch`                     | an owner sent with a `branch_id` is stored without one; so is a branch user changed to approver              |
| `an inactive branch is refused unless unchanged` | error for a new user; none when it was already set                                                           |
| `an owner with branches keeps the role`          | changing to approver gives an error on `role` with the number of branches                                    |
| `admins cannot change their own role or status`  | errors on `role` and `is_active`; name and email can change                                                  |
| `users can be deactivated and activated`         | `is_active` follows; a deactivated user's next request redirects to login                                    |
| `users cannot be deleted`                        | `DELETE /users/{id}` returns 405                                                                             |
| `users can be filtered by role and status`       | matching rows only                                                                                           |

- [ ] **Step 2: Write the failing `UserAccessResetTest`:** the flashed password logs in and lands on `password.change`; the old password fails; two-factor columns are null, passkeys are gone and `remember_token` changed; an open session of that user is redirected to `password.change`; resetting yourself gives 403; two resets give different passwords; `TemporaryPassword` never contains `0 O 1 l I` in 200 runs.
- [ ] **Step 3: Run both.** Expected: FAIL.
- [ ] **Step 4: Implement.** Reuse `ProfileValidationRules` for name and email. Default sort `name`; sortable `name, username, is_active`; searchable `name, username, email`. Toasts: `User updated.` only; create and reset show the password dialog instead.
- [ ] **Step 5: Run** the full tests and `composer types:check`. Expected: PASS.
- [ ] **Step 6: Commit** `feat: add user management endpoints`

---

### Task 7: Users screen

**Files:**

- Create: `resources/js/pages/users/{index,user-form-dialog}.tsx`, `resources/js/components/temporary-password-dialog.tsx`
- Modify: `resources/js/components/{app-sidebar,row-actions}.tsx`, `resources/js/types/{auth,index}.ts`, `lang/id.json`

**Interfaces — Consumes:** Task 6 props, routes and flash; `RecordSelect`, `FormField`, `useRecordDialogs`.

- [ ] **Step 1: Build the list and form.** The branch field appears only for the branch user role. For the Admin's own row, role and active are disabled with the hint `You cannot change your own role or status.`, and `Reset access` is hidden. The role shows as text: Admin, Owner, Approver, Branch user.
- [ ] **Step 2: Build the password dialog.** It opens from Inertia's `flash` event, which is not kept in the browser history. It shows username and password in a selectable font, a copy button that confirms with `Copied`, and `This password is shown only once.` It closes only with its button, not by clicking outside or pressing Escape. Copying falls back to selecting the text where the clipboard is unavailable, as on a plain `http` site.
- [ ] **Step 3: Add `Reset access`** with a confirmation: `:name gets a new temporary password. Two-factor sign-in and passkeys are removed.`
- [ ] **Step 4: Add the `Administration` group** with `Users` when `auth.can.manageUsers`.
- [ ] **Step 5: Run** the full tests and frontend checks. Expected: PASS.
- [ ] **Step 6: Commit** `feat: add users screen`

---

### Task 8: Phase check

**Files:** none planned; fixes go to the file that needs them, each with a test where a test can catch it.

- [ ] **Step 1: Run `composer ci:check`.** Expected: every step passes.
- [ ] **Step 2: MySQL.** If `.env` points to `dashboard_pcms_v2` on MySQL, run `php artisan migrate --seed` and use that database in Step 3. If not, use a temporary SQLite file and report MySQL as not verified. Never run `migrate:fresh` without asking.
- [ ] **Step 3: Check in the browser** at 1280 and 375 pixels, light and dark, in both languages:
    1. Create, edit, deactivate and delete one record on every screen; try to delete one in use.
    2. Edit a branch whose region is inactive. Rename a subject and search its old name.
    3. Create a branch user, copy the password, sign in with it in a second session, change it.
    4. Reset that user's access while the second session is open.
    5. As an Admin, open your own row: role, status and reset are not available.
    6. Dialogs with many fields scroll on a phone; the list keeps its filters after saving.
    7. As owner, approver and branch user: no menu groups, 403 on every new page.
    8. The browser console shows no errors.
- [ ] **Step 4: Commit any fixes**, then report what was checked and what was not.
