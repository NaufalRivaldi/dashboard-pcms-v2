# Phase 6 Old Data Import Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** One repeatable command copies the old app's data and proves that the numbers are the same.

**Architecture:** `OldDatabase` is the only class that knows the old table and column names; it returns plain rows in the words of the new app. Three importers write them with the query builder, inside one transaction started by `ImportOldData`. `OldDataComparison` then reads both sides back and compares. Everything worth telling goes into an `ImportReport`, which the command prints and saves.

**Tech Stack:** Laravel 13, Pest, Postgres 17 (target), MySQL 8.4 or MariaDB (source). Tests use a second in-memory SQLite database as the source. No new packages.

**Spec:** `docs/superpowers/specs/2026-12-24-phase-6-old-data-design.md`; main design: `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md`

## Global Constraints

- New folders: `app/Support/OldData`, `tests/Feature/OldData`. Approving this plan is the permission for them.
- Never write to the old database. Never touch the user's local new database or edit `.env`. Never print credentials.
- No real data in tests, fixtures, commits, logs or output: no payer names, email addresses or passwords. Tests use invented names.
- SQL on the source must run on MySQL and SQLite; SQL on the target on Postgres and SQLite.
- Money is handled as text or `Brick\Math\BigDecimal`, with two decimals.
- Rows are written in blocks of 1,000. Model events and casts are not used for bulk rows.
- Every task runs the full tests on SQLite and on the private Postgres, plus PHPStan, tsc and the format checks.
- Commits end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. After an import, a new user, branch, subject or report can be created: Postgres continues numbering after the copied numbers. (Tasks 2 and 3)
2. An error in the last step leaves the target exactly as it was. (Task 5)
3. `--replace` after someone took a step or changed a payment: refused, nothing removed. (Task 5)
4. The computer runs in another time zone than Indonesia: the times are still right. (Task 1, and against the August copy in Task 6)
5. A username pair where the new name (`x-2`) already exists: the next free number is used. (Task 2)

---

### Task 1: Reading the old database

**Files:** create `app/Support/OldData/OldDatabase.php`, `tests/Support/OldDataSample.php`, `tests/Feature/OldData/OldDatabaseTest.php`; modify `config/database.php`, `config/reports.php`, `.env.example`, `phpunit.xml`.

**Interfaces:**

- Produces connection `old`: driver `mysql`, `OLD_DB_HOST`, `OLD_DB_PORT`, `OLD_DB_DATABASE`, `OLD_DB_USERNAME`, `OLD_DB_PASSWORD`, `timezone` `+07:00`; `config('reports.old_data_password')` from `OLD_DATA_PASSWORD`, default `password`.
- Produces `OldDatabase::open(): self`, which throws `OldDataException` when the database is unreachable or a needed table is missing (the case of the cut-off export; the message names the tables), and sets MySQL sessions to read-only.
- Produces methods returning `Collection<int, stdClass>` or `LazyCollection`: `regions()`, `subRegions()`, `branches()`, `users()`, `subjects()`, `educationLevels()`, `summaries()`, `subjectCounts()`, `educationCounts()`, `files()` (branch, period, part type, user, time, count or detail id), `payments(int $id)`, `subjectDetails(int $id)`, `educationDetails(int $id)`. Months come out as `Y-m-01`, or null when they are not a real month.
- `OldDataSample::create()` builds the old tables on the in-memory `old` connection and fills them with one case for every line of section 3 of the spec.

- [x] **Step 1:** Failing tests: `it reads months as the first day of the month`, `it refuses an export without the monthly totals` (message contains `summary` and `users`), `it does not change the old database` (row counts equal before and after a full read).
- [x] **Step 2:** Run, expect failure: class not found.
- [x] **Step 3:** Implement.
- [x] **Step 4:** Run, expect pass. Commit `feat: read the database of the old app`.

### Task 2: Master data, users and branches

**Files:** create `app/Support/OldData/ImportReport.php`, `app/Support/OldData/PeopleAndBranches.php`, `app/Support/OldData/Numbering.php`, `tests/Feature/OldData/PeopleAndBranchesTest.php`.

**Interfaces:**

- `ImportReport`: `skipped(string $what, string $which)`, `changed(...)`, `suspicious(...)`, `toMarkdown(): string`.
- `PeopleAndBranches::import(OldDatabase $old, ImportReport $report): void`. Order: regions, sub-regions, users without branch, branches, then the users' branches; subjects with the spellings; education levels with their number as sort order.
- `PeopleAndBranches::subjectIds(): array<int, int>`: old to new subject, for merged subjects.
- `Numbering::continueAfterCopied(string ...$tables): void`: sets the Postgres sequences; does nothing on SQLite.

- [x] **Step 1:** Failing tests:
    - users keep number, name, email and role (levels 1 to 4 become admin, owner, approver, branch_user), are active, Indonesian, and must change their password;
    - `Hash::check('password', ...)` holds, the old hash is gone, and another `OLD_DATA_PASSWORD` is respected;
    - `Budi` and `budi` become `budi` and `budi-2`, or `budi-3` when `budi-2` exists, and both are listed;
    - a position with a tab is cleaned, `0,0` and empty become null;
    - two subjects with the same name become one, and the three spellings belong to the right subject;
    - an unknown level stops with the username in the message;
    - after the import `User::factory()->create()` and the same for branches and subjects succeed.
- [x] **Step 2 to 4:** Fail, implement, pass. Commit `feat: import users, branches and master data`.

### Task 3: Monthly totals

**Files:** create `app/Support/OldData/MonthlyTotals.php`, `tests/Feature/OldData/MonthlyTotalsTest.php`; modify `app/Enums/ReportPartSource.php` (`Migrated = 'migrated'`), `resources/js/types/report.ts`, `resources/js/pages/reports/part-row.tsx`, `lang/id.json`.

**Interfaces:** `MonthlyTotals::import(OldDatabase $old, ImportReport $report, array $subjectIds): void`.

- [x] **Step 1:** Failing tests:
    - an approved total keeps its number, month, six figures, submitter, approver and both times, has six parts with source `migrated` and no history;
    - a total that is not approved becomes submitted, without approver;
    - demo rows and counts without a total are skipped and counted;
    - counts of merged subjects are added up;
    - payment lines are copied when their sums equal the total (1 = registration, 2 = course) and left out and listed when they do not;
    - a total without counts, and one with more leaving than active students, is copied and listed;
    - stops with branch and month in the message for: the same month twice, a negative number, an unknown branch or user, an impossible month;
    - the report page of an imported report opens and shows "From the old app".
- [x] **Step 2 to 4:** Fail, implement, pass. Commit `feat: import the approved months of the old app`.

### Task 4: Unfinished months

**Files:** create `app/Support/OldData/UnfinishedMonths.php`, `tests/Feature/OldData/UnfinishedMonthsTest.php`.

**Interfaces:** `UnfinishedMonths::import(OldDatabase $old, ImportReport $report, array $subjectIds): void`. Runs after Task 3, with new numbers.

- [x] **Step 1:** Failing tests:
    - files of one branch and month become one draft with only those parts, whatever the year;
    - payments give revenue, subject counts give active students, figures of missing parts stay null;
    - months before January 2020 or after the current month are skipped and listed;
    - a branch user can complete, submit, and an approver can approve such a draft.
- [x] **Step 2 to 4:** Fail, implement, pass. Commit `feat: import unfinished months as drafts`.

### Task 5: Comparison and the command

**Files:** create `app/Support/OldData/OldDataComparison.php`, `app/Support/OldData/ImportOldData.php`, `app/Console/Commands/ImportOldDataCommand.php`, `tests/Feature/OldData/ImportOldDataTest.php`.

**Interfaces:**

- `OldDataComparison::check(OldDatabase $old, ImportReport $report): void` adds the table per year and throws `OldDataException` naming the first ten reports that differ.
- `ImportOldData::handle(bool $keep, bool $replace): ImportReport`.
- Command `old-data:import {--check} {--replace}`; exit code 1 with a clear message on `OldDataException`.

- [x] **Step 1:** Failing tests:
    - a full import prints the totals per year and writes the report file; the file contains no payer name, email address or password;
    - `--check` shows the same report and leaves the target empty;
    - a target with a user, branch or report is refused;
    - a second run with `--replace` gives the same result as the first;
    - `--replace` is refused after a step was taken, a file was uploaded or a payment was edited, and removes nothing;
    - an error in the comparison leaves the target empty (change a figure through a listener between import and comparison);
    - the report warns while the starting password is `password`.
- [x] **Step 2 to 4:** Fail, implement, pass. Commit `feat: add the command that imports the old data`.

### Task 6: The August copy

No new code unless something is found. The target is the private Postgres in the scratchpad; the source is the local old database, read-only.

- [x] **Step 1:** Run `--check`, then the import. Expected: 3,003 reports with a total and 18 drafts, no unexplained difference, every count of section 3 of the spec. Note the duration.
- [x] **Step 2:** Compare `ReportFigures` with the old app's queries for every year and month: revenue, new, leaving and on-leave students, and active students per month. Expected: equal.
- [x] **Step 3:** Run it again with the computer's time zone set to UTC. Expected: the same times.
- [x] **Step 4:** Open every page as the four roles on desktop and phone with the real data; every page under one second. Screenshots stay in the scratchpad.
- [x] **Step 5:** Row counts of the old database are the same as before. Update "Current state" in `CLAUDE.md`. One fresh reviewer checks the whole branch; one round of fixes.
- [x] **Step 6:** Remove the private copy of the real data and the screenshots.
