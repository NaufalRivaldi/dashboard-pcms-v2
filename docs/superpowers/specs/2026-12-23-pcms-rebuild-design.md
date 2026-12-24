# PCMS dashboard rebuild: design

Date: 2026-12-23. Status: approved 2026-12-23.

Part 1 covers the whole rebuild. Part 2 is the detailed design of Phase 1. Phases 2 to 7 each get their own detailed design before they are built.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

---

# Part 1: The whole rebuild

## 1. Intent

PCMS is the internal dashboard of a franchise music-course business with about 100 branches. Every month each branch uploads six reports exported from another system. The numbers are approved centrally and then feed the analysis and ranking screens.

The old app (`../dashboard-pcms`, Laravel 10, Blade, Vue 2) works, but its database has Indonesian names, wrong data types and no integrity. The rebuild keeps the business process and replaces the foundation.

**Goals**

- English table and column names. Stored data may stay Indonesian. **[Agreed]**
- Correct structure and data types, enforced by the database. **[Agreed]**
- The current starter kit frontend (Inertia 3, React 19, shadcn/ui). Nothing from the old frontend. **[Agreed]**
- Current, maintained packages, and as few as possible. **[Agreed]**
- An interface in Indonesian and English. **[Agreed]**
- Uploaded detail stays after approval, read-only. **[Agreed]**
- The existing history is moved into the new app.

**Non-goals**

- A public API or mobile app.
- New analysis screens beyond what the old app offers.
- A full audit history of every status change or re-upload.
- Student-level records. LA09, LA12 and LA13 remain counts.

**What would make this a failure**

- Migrated totals that differ from the old app without an explanation.
- A user seeing a branch that is not theirs.

## 2. Findings from the old app

Measured on the local copy of the old database (MySQL 8.4).

| Finding                                                                                                                          | Consequence for the design                                                                                         |
| -------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| All tables are MyISAM with no working foreign keys                                                                               | InnoDB, real foreign keys, transactions                                                                            |
| 901,443 of 920,708 payment lines have no parent report. The same holds for about 98% of LA06 and LA07 detail                     | Orphans are not migrated. This includes 691 and 396 orphan rows in `summary_sa_materi` and `summary_sa_pendidikan` |
| All 3,027 summaries are approved; most have no source detail                                                                     | Totals must be stored, not only derived                                                                            |
| `summary` rows 1 to 24 (2021, branches 1 and 3) are random data from `SummarySeeder`                                             | Not migrated **[Call]**, leaving 3,003                                                                             |
| From 2022 on, active students always equal the sum per subject and the sum per education level, where a breakdown exists         | A difference between LA06 and LA07 is worth a warning                                                              |
| 19 rows have more new, on-leave or leaving students than active ones                                                             | Migrated unchanged and listed for review                                                                           |
| Branch CKR shows 1,782 to 1,923 leaving students per month in 2024. The slow growth suggests its LA12 file held the full history | Warn on implausible counts at upload                                                                               |
| Regenerating a pending summary calls `$model->sum('jumlah')`, which sums the whole table                                         | The generate step no longer exists                                                                                 |
| `App\Mail\MailNotify` does not exist, so notifications fail                                                                      | Notifications are rebuilt                                                                                          |
| New users and password resets all get the same fixed default password                                                            | Random temporary passwords and a forced change                                                                     |
| `materi_grade` is empty and no payment refers to it                                                                              | `grade` and `materi_grade` are dropped                                                                             |
| 3 sub-regions are used by branches in 2 different regions                                                                        | Region and sub-region stay independent                                                                             |

## 3. Approaches considered

**A. One report that fills up. [Agreed]** One record per branch and month. Each file fills in a part. Totals update on every upload. Trade-off: users learn a slightly different flow.

**B. Separate imports, then generate a summary.** Today's flow with better names. Rejected: the same numbers live in two places and can disagree after a re-upload.

`../dashboard-pcms-new` (an earlier Filament attempt) is a naming reference only. It keeps text months, `double` money and has no uniqueness rules.

## 4. Roles and access

| Role        | Old level | Branches                   | Reports                       | Analysis, compare | Report screens                                         | Master data, users |
| ----------- | --------- | -------------------------- | ----------------------------- | ----------------- | ------------------------------------------------------ | ------------------ |
| Admin       | 1         | all                        | everything                    | yes               | all                                                    | yes                |
| Owner       | 2         | `branches.owner_id` = self | view                          | yes               | all branches, top 5, bottom 5, limited to own branches | no                 |
| Approver    | 3         | all                        | view, approve, return, reopen | analysis only     | all                                                    | no                 |
| Branch user | 4         | own `branch_id`            | upload, enter, submit         | no                | no                                                     | no                 |

- Report, analysis and master data access follows the old **menu**. Two differences:
    - Owners can view the monthly reports of their own branches. The old menu hid these, although the routes allowed it. **[Call]**
    - Owners and Approvers cannot upload or enter data. The old routes allowed it, and Approvers had a button to type in a summary. Of 3,027 summaries, branch users created 3,026 and an Admin 1. **[Call]**
- Old level 5 (read-only) has no users and is dropped. **[Call]**
- Every query for branch data goes through one shared scope. Access checks live in policies, never in controllers or pages alone.

## 5. Database

Postgres 17 with UTF-8, for local development and production. **[Agreed, 2026-12-23; replaces MySQL]** Tests keep using in-memory SQLite and are also run on Postgres when queries change. The old database stays on MySQL, so the Phase 6 import reads from MySQL and writes to Postgres.

All tables have `id` and timestamps unless noted. Foreign keys restrict deletion unless noted.

### Organisation and master data

| Table              | Columns                                                                                                                                                     |
| ------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`            | starter kit columns, plus `username` (unique, lowercase), `role`, `branch_id` (nullable), `is_active`, `must_change_password`, `locale` (`id` or `en`)      |
| `regions`          | `code` (unique), `name`, `is_active`                                                                                                                        |
| `sub_regions`      | `code` (unique), `name`, `is_active`                                                                                                                        |
| `branches`         | `code` (unique), `name`, `region_id`, `sub_region_id`, `owner_id` → users (all three nullable), `latitude`, `longitude` decimal(10,7) nullable, `is_active` |
| `subjects`         | `name` (unique), `is_active`                                                                                                                                |
| `subject_aliases`  | `subject_id`, `name` (unique): other spellings used in upload files                                                                                         |
| `education_levels` | `name` (unique), `color` (nullable), `sort_order`                                                                                                           |

Records in use cannot be deleted, only deactivated. There are no soft deletes: the old app has them but no branch was ever deleted. **[Call]**

### Reports

**`monthly_reports`**

| Column                                   | Type                    | Notes                             |
| ---------------------------------------- | ----------------------- | --------------------------------- |
| `branch_id`                              | FK                      | unique together with `period`     |
| `period`                                 | date                    | always the first day of the month |
| `status`                                 | string, enum cast       | `draft`, `submitted`, `approved`  |
| `registration_revenue`, `course_revenue` | decimal(15,2), nullable | from LA03                         |
| `active_students_count`                  | unsigned int, nullable  | sum of LA06                       |
| `new_students_count`                     | unsigned int, nullable  | LA09                              |
| `leaving_students_count`                 | unsigned int, nullable  | LA12                              |
| `on_leave_students_count`                | unsigned int, nullable  | LA13                              |
| `submitted_by`, `submitted_at`           | FK, timestamp, nullable | empty in a draft                  |
| `approved_by`, `approved_at`             | FK, timestamp, nullable | empty unless approved             |

A null total means "not provided yet". Index on (`period`, `status`).

**`report_parts`** (first planned as `report_imports`): one row per report and part, unique (`monthly_report_id`, `type`). `type`: `payments`, `subjects`, `education_levels`, `new_students`, `leaving_students`, `on_leave_students`. `source`: `uploaded`, `manual`, `confirmed_zero`, `migrated`. Also `original_filename` (nullable), `user_id`, and `edited_by` and `edited_at` (nullable), set when uploaded payments are changed by hand. **[Agreed]** A re-upload replaces the row. The file itself is not stored. **[Call]**

**`report_payments`**: `monthly_report_id`, `type` (`registration`, `course`), `order_code` (nullable), `payer_name` (nullable), `amount` decimal(15,2). No timestamps. Index (`monthly_report_id`, `type`).

**`report_subject_counts`**: `monthly_report_id`, `subject_id`, `students_count`. Unique on the pair. No timestamps.

**`report_education_counts`**: `monthly_report_id`, `education_level_id`, `students_count`. Unique on the pair. No timestamps.

**`report_events`**: every submit, take back, return, approve and reopen, with `step`, `user_id`, `note` and `created_at`. **[Agreed, 2026-12-24]** See `2026-12-24-phase-4-approval-design.md`.

The three detail tables, `report_parts` and `report_events` are deleted with their report.

## 6. Report flow

```text
Draft ──submit──> Submitted ──approve──> Approved
  ^                   │                      │
  └──return (note)────┴───reopen (note)──────┘
```

- Starting a report for a branch and month creates an empty draft. Its six parts are then filled one at a time. **[Agreed]**
- Only drafts can be edited. Submitted and approved reports are read-only.
- **Submit** needs LA03, LA06 and LA07. If LA09, LA12 or LA13 is missing, the user must confirm it is zero, which stores 0 with source `confirmed_zero`. **[Agreed]**
- **Manual entry** is possible per part, and the report shows whether a part was uploaded or typed. **[Agreed]** For payments the user types two totals; for subjects and education levels, one count per item.
- Changing from uploaded to typed, or back, replaces that part's detail.
- **Approve, return and reopen**: Approvers and Admins only. **[Agreed for reopening]** Return and reopen need a note. **[Call]**
- **Delete**: branch users can delete their own drafts. Admins can delete any report. **[Call]**
- Editing and deleting single payment lines stays possible in a draft; totals are recalculated and the report shows that the payments were edited by hand. **[Agreed]**
- Only approved reports of active branches count in analysis and report screens, as today. A reopened report leaves them until it is approved again.
- **Take back**: the branch can make a submitted report a draft again until it is approved. **[Agreed, 2026-12-24]**
- **Emails**, queued: one daily summary of waiting reports to all active Approvers **[Agreed, 2026-12-24]**; approved, returned or reopened → the submitter.

### File formats

Files are text, separated by `;`, values possibly quoted, no header row, possibly with a UTF-8 BOM. The name must be `<BRANCH>-<LAxx>-<YYYYMM>.CSV`, must match the report's branch and month, and must not be in the future.

| File             | Columns (from 0)                                                                           | Meaning                                                     |
| ---------------- | ------------------------------------------------------------------------------------------ | ----------------------------------------------------------- |
| LA03             | 0 order code `<BRANCH>-xx/YY/MM/n`, 4 type (1 registration, 2 course), 10 amount, 13 payer | at least 14 columns; order code must match branch and month |
| LA06             | 1 subject, 2 to 13 students per month Jan to Dec                                           | the column of the report's month is used                    |
| LA07             | 1 education level, 2 to 13 students per month                                              | same                                                        |
| LA09, LA12, LA13 | 0 registration number starting with the branch code, 1 student number                      | at least 25 columns; the **number of rows** is the count    |

- LA13 (on leave) is called LA11 inside the old code. The new app only uses LA13.
- Any invalid line rejects the whole file with a line-by-line error list. Nothing is saved.
- An LA03 type other than 1 or 2 is an error.
- Subject names are normalised (upper case, leading `#`, hyphens, spaces). Other spellings come from `subject_aliases`; schedule suffixes such as `WD` and `WEEKEND` are resolved as in the old `MateriNameResolver`. Lines that resolve to the same subject are added together. Unknown subjects are an error and are never created automatically.
- Warnings that do not block: LA06 and LA07 totals differ; new, on-leave or leaving students exceed active students.
- One upload runs in one database transaction, directly in the request. The largest known file has about 3,600 lines.

## 7. Analysis and reports

Rebuilt from the old screens. The detailed design comes in Phase 5.

- **Dashboard**: a map of the branches the user may see.
- **Analysis**: revenue, royalty, active students, students per subject and per education level, by month range or year range, filtered by branch, region or sub-region.
- **Compare**: the same charts for several branches, regions or sub-regions side by side.
- **Reports**: all branches, top 5, bottom 5, and branches that have not reported (now with the missing parts). "All branches" is the Analysis page without a filter, so there is one page for both, also for Approvers. **[Agreed, 2026-12-24]**
- **Royalty** is 10% of registration plus course revenue. The rate is one configuration value.
- One shared set of query classes replaces the copied `getDataSet*()` methods.

## 8. Packages

| Need                   | Choice                                                     | Why                                                             |
| ---------------------- | ---------------------------------------------------------- | --------------------------------------------------------------- |
| Tables                 | Own component on Laravel pagination, Inertia and shadcn/ui | Yajra 13 supports Laravel 13 but serves jQuery DataTables       |
| File parsing           | Plain PHP                                                  | The files are simple separated text; Laravel Excel adds nothing |
| PDF of one report      | `barryvdh/laravel-dompdf` 3.1                              | Supports Laravel 13                                             |
| Printing chart screens | Browser print styles                                       | DomPDF cannot draw browser charts                               |
| Charts                 | `recharts`, through shadcn charts                          | Fits the existing components                                    |
| Map                    | `leaflet` and `react-leaflet` with OpenStreetMap tiles     | Same library as today, no access token needed                   |
| Roles                  | Laravel enum, policies and gates                           | Four fixed roles need no package                                |
| Two languages          | Laravel JSON translations and a small React function       | One shared file, no package needed                              |

Each package is installed in the phase that needs it. Approving this document approves these additions.

## 9. Moving the old data (Phase 6)

Detailed in `2026-12-24-phase-6-old-data-design.md`, which wins where the two differ.

A command reads the old database through a separate, read-only connection and fills the new tables. It can be run again from scratch and never writes to the old database.

- Old ids of users, branches, master data and summaries are kept.
- Users get a shared starting password and must change it at first login. **[Agreed, 2026-12-24; replaces keeping the old password]**
- `created_at` and `updated_at` are kept. `submitted_at` comes from `created_at`, `approved_at` from `updated_at`.
- Subject and education counts of approved reports come from `summary_sa_materi` and `summary_sa_pendidikan`. 2 reports have no subject counts and 11 have no education counts; they keep their totals and are listed.
- For approved reports, all six parts get source `migrated`. For drafts, only the parts that exist in the old data do; the others stay missing.
- 38 approved summaries still have payment detail. It is attached only when its totals equal the approved totals; otherwise the approved totals win and the report is listed. Leftover LA06, LA07, LA09, LA12 and LA13 rows of approved reports are ignored.
- The branch-months with source data but no summary (9 with payments) become drafts.
- Skipped: orphans, the 24 demo rows, staging tables, `kategori`, `grade`, `materi_grade`, and the unused duplicate subject 143 (LITTLE MOZART).
- Two usernames are used twice. The later account gets a suffix. Two branches have unusable coordinates, which become empty.
- The command ends with a reconciliation: number of reports, revenue and students per year, old against new, plus a list of everything skipped, changed or suspicious.

## 10. Phases

| #   | Phase                                                                          | Finished when                                                                                             |
| --- | ------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------- |
| 1   | Foundation: login, roles, branch access, two languages, shared table and forms | See Part 2                                                                                                |
| 2   | Master data and users                                                          | An Admin can manage every master table and user. See `2026-12-23-phase-2-master-data-and-users-design.md` |
| 3   | Reports: six uploads and manual entry                                          | A branch can complete a draft from real files                                                             |
| 4   | Submit, approve, return, reopen, emails, PDF                                   | The full flow works for every role. See `2026-12-24-phase-4-approval-design.md`                           |
| 5   | Dashboard, analysis, compare, reports                                          | Figures match a hand-checked sample data set                                                              |
| 6   | Old data migration                                                             | Reconciliation matches or is explained; Phase 5 figures match the old app                                 |
| 7   | Go-live                                                                        | Old app closed for input, final migration run, reconciliation accepted                                    |

The old data moves after the report screens. **[Agreed, 2026-12-23]** Until then, Phases 3 to 5 are built with sample data and a few real LA files. The comparison with the old app's figures therefore happens in Phase 6, and differences found there may still change earlier screens.

---

# Part 2: Phase 1, Foundation

## 11. Scope

In: database connection, organisation tables, login, roles, branch access, navigation, the language switch, the shared table and form pattern, and **Regions** as the first complete screen that proves the pattern.

Out: all other master screens and user management (Phase 2).

## 12. Data

Local development moves to Postgres. `.env.example` and automated checks must keep working without a Postgres server, so the example file stays on SQLite and the Postgres settings are documented in it. `CLAUDE.md` is updated to match.

Migrations, models and factories for `regions`, `sub_regions` and `branches`, and the extra `users` columns. A local seeder creates one user per role and a few branches. It must refuse to run in production.

## 13. Login

- Login is by `username` and password. Usernames are stored and compared in lower case.
- Registration and email verification are turned off in `config/fortify.php`. `MustVerifyEmail` is removed from `User` and the `verified` middleware from the routes, because most existing users are unverified.
- Existing tests: those for registration and email verification are skipped by `skipUnlessFortifyHas`. Tests that log in by email, and the one expecting `/` to return 200, are updated. The account-deletion tests in `ProfileUpdateTest` are replaced by one proving the route is gone. **Approving this document approves removing them.**
- Password reset by email, two-factor and passkeys stay available and optional.
- `/` redirects to the dashboard, or to login for guests. The `welcome` page is removed.
- **Inactive users** cannot sign in by any method, passkeys included, and an open session ends at the next request.
- **Forced password change**: while `must_change_password` is true, every page redirects to a change-password page. Changing or resetting the password clears it.
- Deleting your own account is removed from the settings page. Accounts are deactivated by an Admin instead. Users can edit their name and email, not their username, role or branch.

## 14. Roles and branch access

- `UserRole` enum: `Admin`, `Owner`, `Approver`, `BranchUser`.
- `Branch::visibleTo(User $user)` is the only place that decides which branches a user sees. Other models build on it later.
- A branch user without a branch sees nothing.
- Policies per model. Forbidden pages return 403.
- The server shares a small set of abilities with every page. The sidebar uses them to show or hide items; the policies still do the enforcing.

## 15. Shared table and form pattern

```text
Regions                                          [ + New region ]
[ Search code or name...      ]  [ Status: All v ]
┌────────┬───────────────────┬──────────┬───────┐
│ Code ^ │ Name              │ Status   │       │
├────────┼───────────────────┼──────────┼───────┤
│ JKT    │ Jakarta           │ Active   │  ...  │
│ JBR    │ Jawa Barat        │ Inactive │  ...  │
└────────┴───────────────────┴──────────┴───────┘
Showing 1 to 10 of 11          [ 10 v ]   < 1 2 >
```

- Search, filters, sorting, page and page size live in the URL, so a view can be bookmarked and survives a refresh.
- The server does the work. Each list declares which columns can be searched, sorted and filtered; anything else is ignored. Page sizes: 10, 25, 50, 100.
- The React table takes column definitions, a Laravel paginator and the current query. It knows nothing about specific models.
- It includes an empty state, a loading state and keyboard-accessible sorting.
- Create and edit use a dialog for small records such as regions; larger forms use their own page. Validation is in form requests. Success is shown as a toast.
- Delete asks for confirmation. If the record is in use, the user is told to deactivate it instead.

## 16. Tests and completion

Tests cover: login by username, blocked inactive users (password, passkey, open session), forced password change, branch visibility for each role, access to Regions for each role, table search, sort, filter and rejected columns, language switching for users and guests, missing translations, and region create, edit, deactivate and refused delete.

Phase 1 is done when these pass, `composer ci:check` is clean, and the Regions screen has been checked in the browser on desktop and phone widths.

## 17. Interface language

Indonesian and English, switchable by the user. **[Agreed]** Code, routes and database names stay English. The details below are **[Call]**.

- **Default** is Indonesian, for guests and for every migrated or new user.
- **Switching**: a language choice in the user menu and on the login page. It is saved in `users.locale` for signed-in users and in a cookie for guests. The page changes at once, without losing the current list view.
- **Texts**: the English text is the key, using Laravel's JSON translations. Only `lang/id.json` has to be written, and PHP and React read the same file. React gets a small translate function that supports placeholders. No translation package.
- **Laravel's own messages** (validation, login, passwords, pagination) get Indonesian files in `lang/id`.
- **Missing translations** fall back to English. An automated check fails when a text used in the code has no Indonesian translation.
- **Dates, months and numbers** follow the chosen language. Money is always rupiah.
- **Emails** use the recipient's language; PDFs use the language of the person exporting.
- **Not translated**: stored data such as subject, branch and education level names, and notes typed by users.
- Phase 1 translates the remaining starter kit pages. Every later phase delivers its screens in both languages.

## 18. Left to the builder

Class and file structure within the project's conventions, exact component interfaces, string lengths, index names, wording of messages, and the order of tasks within a phase.
