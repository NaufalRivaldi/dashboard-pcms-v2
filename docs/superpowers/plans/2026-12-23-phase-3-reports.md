# Phase 3 Monthly Reports Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A branch can complete the draft of a month by uploading its six files or typing the numbers in.

**Architecture:** One `MonthlyReport` per branch and month has six `ReportPart` rows and detail rows. File reading is separate from saving: a parser turns a file into rows or a list of errors, and one action stores a part in a locked transaction, whether it was uploaded or typed.

**Tech Stack:** Laravel 13, Inertia 3, React 19, shadcn/ui, Pest 5, Postgres 17 (tests: in-memory SQLite and Postgres). No new packages.

**Spec:** `docs/superpowers/specs/2026-12-23-phase-3-reports-design.md`; main design: `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md`

## Global Constraints

- No new packages. New folders: `app/Actions/Reports`, `app/Support/Reports`, `app/Support/Reports/Parsers`, `app/Http/Controllers/Reports`, `app/Http/Requests/Reports`, `tests/Fixtures/reports`. Approving this plan is the permission for them.
- Every text exists in English and Indonesian. Backend messages use `__()`; `TranslationCoverageTest` must pass.
- Branch access goes through `Branch::visibleTo()`; permission checks live in policies.
- Money is `decimal(15,2)`, handled as strings and summed by the database, never as floats.
- Never write to the old database `dashboard-pcms`. Never reset the user's local database. Never print credentials.
- Payer names never appear in logs, and test files use invented names only.
- Every task runs the full tests on SQLite. Tasks 1, 3, 4, 5 and 8 also run them on a temporary private Postgres cluster in the scratchpad, never on the user's server.
- Run `npm run build` after every frontend change, before browser checks and tests that render pages.
- Commits end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. A correct file of another month or branch is uploaded to the open report: refused, naming both, and nothing changes. (Task 4)
2. A file with one broken line among many replaces an existing part: refused, and the old part and totals stay. (Task 4)
3. A file with a UTF-8 BOM, Windows line ends, blank last lines, a `;` inside quotes or Windows-1252 letters is read correctly. (Task 2)
4. A branch user changes a payment through the address of another branch's report, or a payment id that belongs to another report: refused. (Task 6)
5. A payment is edited, then the file is uploaded again: the lines and totals equal the file and the edited mark is gone. (Task 6)

## File Map

| Area      | Files                                                                                                                                                                                                                                        |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Data      | `app/Enums/{ReportStatus,ReportPartType,ReportPartSource,PaymentType}.php`, `app/Models/{MonthlyReport,ReportPart,ReportPayment,ReportSubjectCount,ReportEducationCount}.php`, migrations, factories, `app/Policies/MonthlyReportPolicy.php` |
| Reading   | `app/Support/Reports/{ReportFileName,ReportFileReader,ParsedFile,SubjectMatcher}.php`, `app/Support/Reports/Parsers/{PartParser,PaymentsParser,CountsParser,StudentsParser}.php`                                                             |
| Saving    | `app/Actions/Reports/{ImportReportFile,StoreReportPart,EditPayment}.php`, `app/Support/Reports/PartData.php`                                                                                                                                 |
| Endpoints | `app/Http/Controllers/Reports/*`, `app/Http/Requests/Reports/*`, `routes/reports.php`                                                                                                                                                        |
| Screens   | `resources/js/pages/reports/{index,show,payments}.tsx` with their dialogs, `resources/js/types/report.ts`, `resources/js/lib/reports.ts`                                                                                                     |

---

### Task 1: Report data and access

**Files:** the Data row above; modify `app/Models/Branch.php` (`reports()`), `app/Providers/AppServiceProvider.php` (route patterns `report`, `payment`). Test: `tests/Feature/Reports/ReportAccessTest.php`.

**Interfaces — Produces:**

- `ReportStatus`: `Draft`, `Submitted`, `Approved` (`draft`, ...). `ReportPartSource`: `Uploaded`, `Manual`. `PaymentType`: `Registration`, `Course`, with `fromFileCode(string): ?self` (`1`, `2`).
- `ReportPartType`: `Payments`, `Subjects`, `EducationLevels`, `NewStudents`, `LeavingStudents`, `OnLeaveStudents` (snake case values), with `fileLabel(): string` → `LA03`, `LA06`, `LA07`, `LA09`, `LA12`, `LA13`.
- `MonthlyReport`: columns of the main design; relations `branch`, `parts`, `payments`, `subjectCounts`, `educationCounts`; scope `visibleTo(User $user)`; `isDraft(): bool`; `warnings(): list<string>` returning translated texts.
- `MonthlyReportPolicy`: `viewAny` (everyone), `view` (branch is visible), `create` (Admin, or branch user with an active branch), `update` and `delete` (draft, active branch, and Admin or branch user of that branch).
- Factory states: `submitted()`, `approved()`, `withPart(ReportPartType $type)`.

- [ ] **Step 1: Write the failing tests:** each role sees only reports of its branches (Owner two of three, branch user one, without a branch none); the `update` table per role for own, other, submitted and inactive-branch reports; one report per branch and month (unique error); deleting a report deletes its details; deleting a used branch or subject shows the "still in use" message; warnings for 214 against 212, for 5 new with 4 active, and none when a total is missing.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** `period` is a date set to the first of the month. Detail tables have no timestamps and cascade with the report; all other foreign keys restrict.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add monthly report data and access rules`

### Task 2: Reading files

**Files:** the Reading row above without `SubjectMatcher`, `CountsParser`; `tests/Fixtures/reports/KMG-{LA03,LA06,LA07,LA09,LA12,LA13}-202611.CSV`. Tests: `tests/Unit/Reports/{ReportFileNameTest,ReportFileReaderTest}.php`, `tests/Feature/Reports/{PaymentsParserTest,StudentsParserTest}.php`.

**Interfaces — Produces:**

- `ReportFileName::parse(string $name): ?self` with `branchCode`, `label`, `period` (`CarbonImmutable`); null for a wrong format or a month outside 01 to 12.
- `ReportFileReader::read(string $contents): array<int, list<string>>`: line number (from 1) to trimmed columns.
- `ParsedFile`: `rows` (`list<array<string, mixed>>`), `count` (int), `errors` (`list<string>`), `hasErrors(): bool`.
- `interface PartParser { public function parse(array $lines, MonthlyReport $report): ParsedFile; }`

| Test            | Assertion                                                                                                                                                              |
| --------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| file name       | `kmg-la03-202611.csv` gives `KMG`, `LA03`, 2026-11-01; `KMG-LA03-202613.CSV`, `KMG_LA03_202611.CSV` and `KMG-LA03-202611.xlsx` give null                               |
| reader          | BOM removed; `\r\n`, `\r` and `\n`; blank lines skipped but counted; `"A;B"` is one value; Windows-1252 `é` becomes UTF-8; an unclosed quote only affects its own line |
| payments        | the fixture gives rows with `order_code`, `payer_name`, `type`, `amount`; `150000.0000` → `150000.00`                                                                  |
| payments errors | 13 columns; order code of another branch, another month or a wrong format; type `3`; amounts `-5`, `1.234`, `x` and 14 digits; empty payer. Each names its line        |
| students        | the fixture's number of lines is `count`; errors for 24 columns, a registration number of another branch, an empty student number                                      |

- [ ] **Step 1: Write the fixtures and failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Split each line with `str_getcsv($line, ';', '"', '')`. Column numbers are named constants, as listed in the main design under "File formats".
- [ ] **Step 4: Run** the full tests and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: read payment and student report files`

### Task 3: Subject and education files

**Files:** `app/Support/Reports/SubjectMatcher.php`, `app/Support/Reports/Parsers/CountsParser.php`; modify `database/seeders/LocalDevelopmentSeeder.php`. Tests: `tests/Feature/Reports/{SubjectMatcherTest,CountsParserTest}.php`.

**Interfaces — Consumes:** `NameNormalizer::normalize()`, `ParsedFile`, `PartParser`. **Produces:** `SubjectMatcher::match(string $name): ?Subject`; `CountsParser::forSubjects(SubjectMatcher)` and `CountsParser::forEducationLevels()`, whose rows are `{id, students_count}` with counts above 0 and whose `count` is the total.

| Test             | Assertion                                                                                                                                               |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| matcher          | `# biola` → BIOLA; `VOKAL` → VOCAL; `PIANO KLASIK WD`, `BIOLA WEEKEND HOBBY` and `VOKAL WE` → their subject; `HOBY` → HOBY; `BIOLA X`, `WEEKEND` → null |
| longest name     | with subjects PIANO and PIANO POP, `PIANO POP WD` → PIANO POP                                                                                           |
| month column     | a November report reads the 11th month; December may be empty; an empty November is an error; `x` in any month is an error                              |
| same subject     | `BIOLA` 5 and `BIOLA WD` 3 give one row of 8                                                                                                            |
| unknown name     | an error with line and name, even with 0 students                                                                                                       |
| inactive subject | 0 students accepted, 1 refused with a message to contact an Admin                                                                                       |
| zeros            | no rows and total 0                                                                                                                                     |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** The matcher loads all subjects with spellings once. It tries an exact match, then the longest name followed only by the suffixes `WEEKDAYS`, `WEEKDAY`, `WEEKEND`, `HOBBY`, `HOBY`, `WD`, `WE`. The seeder adds the 21 subjects and 3 synonyms of the old `MateriNameResolver`.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres. Expected: PASS.
- [ ] **Step 5: Commit** `feat: read subject and education level files`

### Task 4: Upload endpoints

**Files:** `app/Actions/Reports/{ImportReportFile,StoreReportPart}.php`, `app/Http/Controllers/Reports/{ReportController,ReportUploadController}.php`, `app/Http/Requests/Reports/{StartReportRequest,UploadReportFileRequest}.php`, `routes/reports.php`, placeholder pages; modify `app/Support/TableQuery.php`, `routes/web.php`, `lang/id.json`. Tests: `tests/Feature/Reports/{ReportManagementTest,ReportUploadTest}.php`, `tests/Feature/Master/RegionTableTest.php`.

**Interfaces — Produces:**

- Routes: `reports.index|store|show|destroy` under `/reports`, and `reports.parts.upload` as `POST /reports/{report}/parts/{part}/upload`, with `{part}` bound to `ReportPartType`.
- `StoreReportPart::handle(MonthlyReport $report, ReportPartType $type, ReportPartSource $source, User $user, PartData $data): void`. `PartData` (`app/Support/Reports/PartData.php`) holds `rows`, `count`, `registrationRevenue`, `courseRevenue`, `filename`. In one transaction it locks the report, checks again that it is a draft, replaces the detail rows (inserts of 500), sets the totals and replaces the part row without edited mark.
- `ImportReportFile::handle(MonthlyReport $report, ReportPartType $type, UploadedFile $file, User $user): list<string>`: the errors, or an empty list after saving.
- Flash `fileErrors: { part, filename, errors, total }` with at most 100 errors.
- `TableQuery::searchableRelation(string $relation, string ...$columns)`; searching also works when only relations are searchable.
- Page props: `reports/index`: `reports` (rows `id, period, branch: {code, name}, status, parts_count, revenue, active_students_count`), `table`, `options: { periods, branches }`, `can: { create }`. `reports/show`: `report` with `parts` (all six, `source` null when missing), counts, `warnings`, `can: { update, delete }`.

| Test           | Assertion                                                                                                                                                   |
| -------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| start a report | a branch user gets one for their own branch, whatever `branch_id` is sent; an Admin must choose; an existing one opens; a future month and 2019 are refused |
| list           | visible branches only; filter by month and status; search by branch code and name; fixed number of queries                                                  |
| each fixture   | six datasets: detail rows, totals, part row with file name and user                                                                                         |
| wrong file     | another part, branch or month, an `.xlsx`, over 5 MB, empty: refused with a clear message                                                                   |
| broken line    | an existing part, its rows and totals are unchanged                                                                                                         |
| many errors    | 150 broken lines give 100 errors and `total` 150                                                                                                            |
| replace        | a second upload leaves only the new rows                                                                                                                    |
| access         | 403 for Owner, Approver, another branch, a submitted report and an inactive branch                                                                          |
| delete         | a draft is deleted by its branch user; a submitted report gives 403                                                                                         |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Revenue totals are summed by the database after inserting.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add report upload endpoints`

### Task 5: Entry by hand

**Files:** `app/Http/Controllers/Reports/ReportEntryController.php`, `app/Http/Requests/Reports/ReportEntryRequest.php`; modify `routes/reports.php`, `lang/id.json`. Test: `tests/Feature/Reports/ReportEntryTest.php`.

**Interfaces — Consumes:** `StoreReportPart`, `PartData`. **Produces:** `reports.parts.enter` as `PUT /reports/{report}/parts/{part}`. Body: payments `{registration_revenue, course_revenue}`; subjects and levels `{counts: [{id, students_count}]}`; the others `{students_count}`. `reports/show` also gets `options: { subjects, educationLevels }`.

- [ ] **Step 1: Write the failing tests:** each kind stores its totals with source `manual`; 0 is accepted; empty counts are 0 and not stored; negative, text, too large and repeated ids are refused; an unknown id is refused; an inactive subject is refused unless the report already has it; typing over an upload removes its lines, and an upload over typed totals replaces them; access as in Task 4.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** The largest accepted count is 999,999 and the largest amount 9,999,999,999,999.99.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add report entry by hand`

### Task 6: Payment lines

**Files:** `app/Actions/Reports/EditPayment.php`, `app/Http/Controllers/Reports/ReportPaymentController.php`, `app/Http/Requests/Reports/ReportPaymentRequest.php`; modify `routes/reports.php`, `lang/id.json`. Test: `tests/Feature/Reports/ReportPaymentTest.php`.

**Interfaces — Produces:** `reports.payments.index|update|destroy` under `/reports/{report}/payments`, with scoped binding. `EditPayment::update(ReportPayment $payment, array $attributes, User $user): void` and `delete(ReportPayment $payment, User $user): void`; both lock the report, recalculate both totals and set `edited_by` and `edited_at`.

- [ ] **Step 1: Write the failing tests:** list with search, type filter and paging; changing an amount or type updates both totals and sets the mark; the order code cannot be changed; deleting the last line gives totals of 0; uploading again clears the mark; a payment of another report gives 404; Owner and Approver can read but not change; a submitted report gives 403.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the full tests and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add payment line editing`

### Task 7: Report screens

**Files:** `resources/js/pages/reports/{index,show,payments,start-report-dialog,part-dialog,counts-dialog,payment-form-dialog}.tsx`, `resources/js/types/report.ts`, `resources/js/lib/reports.ts`; modify `hooks/use-translation.ts`, `components/app-sidebar.tsx`, `types/index.ts`, `lang/id.json`, `database/seeders/LocalDevelopmentSeeder.php`.

**Interfaces — Consumes:** the props, routes and flash of Tasks 4 to 6; `DataTable`, `FormDialog`, `FormField`, `RecordSelect`, `DeleteRecordDialog`. **Produces:** `formatMonth(period)` and `formatMoney(amount)` from `useTranslation`, following the language.

- [ ] **Step 1: List and `New report` dialog.** Month and year are two dropdowns, because not every browser has a month picker.
- [ ] **Step 2: Report page** as drawn in the design, with warnings on top.
- [ ] **Step 3: Part dialog** with the choice `Upload file` or `Enter by hand`, the expected file name (`KMG-LA03-202611.CSV`), upload progress, and a notice when current data will be replaced. A refused file shows its errors in a scrollable list in the same dialog, which stays open.
- [ ] **Step 4: Counts dialog and payments page.**
- [ ] **Step 5: Seed** a complete draft, a partial draft and an approved report for local use.
- [ ] **Step 6: Run** the full tests and frontend checks, and `npm run build`. Expected: PASS.
- [ ] **Step 7: Commit** `feat: add report screens`

### Task 8: Phase check

**Files:** none planned; fixes go to the file that needs them, each with a test where a test can catch it.

- [ ] **Step 1: Run `composer ci:check`**, and the tests on Postgres. Expected: every step passes.
- [ ] **Step 2: Speed.** Upload a generated LA03 file of 5,000 lines on Postgres. Expected: under 5 seconds.
- [ ] **Step 3: Check in the browser** on the temporary Postgres, at 1280 and 375 pixels, light and dark, in both languages:
    1. As a branch user: start a report, upload all six fixtures, see 6 of 6.
    2. Upload a wrong month, a wrong part and a file with errors; read the messages; the old data stays.
    3. Replace an uploaded part by hand and back.
    4. Change and delete a payment; the mark and totals change; upload again and the mark is gone.
    5. As Owner and Approver: reports are visible without buttons. As a user of another branch: 403.
    6. As Admin: start a report for a chosen branch, delete a draft.
    7. The browser console shows no errors.
- [ ] **Step 4: Commit any fixes**, then report what was checked and what was not, including that no real file has been tried.
