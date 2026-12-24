# Phase 4 Approval, Emails and PDF Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A branch submits a finished report, an approver approves or returns it, and everyone involved is informed.

**Architecture:** A `ReportStep` enum describes the five steps. One action, `TakeReportStep`, locks the report, checks its status and last history entry, saves the new status, records a `ReportEvent`, and queues an email. The PDF is a Blade view rendered by DomPDF.

**Tech Stack:** Laravel 13, Inertia 3, React 19, shadcn/ui, Pest 5, Postgres 17 (tests: in-memory SQLite and Postgres), `barryvdh/laravel-dompdf` ^3.1 (new, approved in the main design).

**Spec:** `docs/superpowers/specs/2026-12-24-phase-4-approval-design.md`; main design: `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md`

## Global Constraints

- The only new package is `barryvdh/laravel-dompdf`. New folders: `app/Console/Commands`, `app/Notifications`, `resources/views/mail`, `resources/views/pdf`. Approving this plan is the permission for them.
- Every text exists in English and Indonesian; `TranslationCoverageTest` must pass and also covers `resources/views`.
- Permission checks live in `MonthlyReportPolicy`; branch access goes through `Branch::visibleTo()`.
- Money is handled as strings and `Brick\Math\BigDecimal`, never as floats.
- Payer names and amounts never appear in emails or logs. The PDF has no payer names.
- Never write to the old database `dashboard-pcms`. Never reset the user's local database or edit `.env`. Never print credentials. Never send mail to a real address.
- Every task runs the full tests on SQLite and on a temporary private Postgres in the scratchpad, plus `composer types:check`.
- Run `npm run build` after frontend changes, before browser checks and page tests.
- Commits end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. An approver's page is open while the branch takes the report back, changes it and submits again; `Approve` on the old page changes nothing and says the report has changed. (Task 2)
2. A missing optional part is submitted without its zero being confirmed, or a confirmation arrives for a part that has been filled meanwhile: the first is refused, the second leaves the filled part alone. (Task 2)
3. A note with HTML, a Markdown link and blank lines is shown as plain text on the page and in the email. (Task 3)
4. The submitter was deactivated or moved to another branch before the report is returned: the email goes to the active users of the branch, not to them. (Task 3)
5. A branch or subject name with `&`, `<` or accents, and a report confirmed as zero with no detail rows, give a correct PDF. (Task 5)

## File Map

| Area    | Files                                                                                                                                                                                      |
| ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Data    | `app/Enums/ReportStep.php`, `app/Models/ReportEvent.php`, factory, two migrations, `config/reports.php`; modify `MonthlyReport`, `ReportPartSource`, `MonthlyReportPolicy`, `ReportMonths` |
| Steps   | `app/Actions/Reports/TakeReportStep.php`, `app/Http/Controllers/Reports/ReportStepController.php`, `app/Http/Requests/Reports/ReportStepRequest.php`                                       |
| Emails  | `app/Notifications/{ReportStepTaken,ReportsAwaitingApproval}.php`, `resources/views/mail/*`, `app/Console/Commands/SendApprovalSummary.php`, `routes/console.php`                          |
| PDF     | `app/Http/Controllers/Reports/ReportPdfController.php`, `resources/views/pdf/report.blade.php`                                                                                             |
| Screens | `resources/js/pages/reports/{show,step-dialog,report-history,report-steps}.tsx`, `types/report.ts`, `lib/reports.ts`                                                                       |

---

### Task 1: Steps, history and permissions

**Files:** the Data row above. Test: `tests/Feature/Reports/ReportStepAccessTest.php`; adjust `ReportAccessTest`, `ReportManagementTest` for deleting by Admins.

**Interfaces — Produces:**

- `enum ReportStep: string`: `Submit` (`submit`), `TakeBack` (`take_back`), `Return` (`return`), `Approve` (`approve`), `Reopen` (`reopen`), with `startsAt(): ReportStatus`, `endsAt(): ReportStatus` and `needsNote(): bool`.
- `ReportEvent`: `monthly_report_id`, `step`, `user_id`, `note`, `created_at`; relations `report`, `user`. No `updated_at`.
- `MonthlyReport`: `events()` (HasMany), `submitter()`, `approver()` (BelongsTo), `royalty(): ?string` (two decimals, half up; null without revenue). `lockDraft()` stays.
- `MonthlyReportPolicy`: `takeStep(User, MonthlyReport, ReportStep): bool`, which checks role and active branch but **not** the status; `exportPdf(User, MonthlyReport): bool` (may view, and not a draft); `delete`: Admin always, branch user as before.
- `ReportPartSource::ConfirmedZero` (`confirmed_zero`).
- `config('reports.royalty_rate')` = `'0.10'` and `config('reports.timezone')` = `'Asia/Jakarta'`; `ReportMonths` uses the latter.

| Test      | Assertion                                                                                                                                                       |
| --------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| who       | a dataset of every role × every step gives the table in the design; branch users only for their own branch; every step is refused for an inactive branch        |
| royalty   | 1000000.50 + 500000.25 gives `150000.08`; null while a revenue is null                                                                                          |
| delete    | Admin deletes a submitted, an approved and an inactive branch's report, with its events; branch user still gets 403 for a submitted one; Owner and Approver 403 |
| migration | `review_note` is gone; rolling back restores it                                                                                                                 |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** New migrations only; the existing `monthly_reports` migration may already have run at the user's side.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add report steps, history and permissions`

### Task 2: Taking steps

**Files:** the Steps row above; modify `routes/reports.php`, `ReportController::show` and `destroy`, `lang/id.json`. Test: `tests/Feature/Reports/ReportStepTest.php`.

**Interfaces — Consumes:** Task 1. **Produces:**

- Route `reports.step`: `POST /reports/{report}/steps/{step}`, `{step}` bound to `ReportStep`. Body: `last_event_id` (nullable integer, must be present), `note` (required for return and reopen, max 1000), `confirmed_zero` (list of `new_students`, `leaving_students`, `on_leave_students`; submit only).
- `TakeReportStep::handle(MonthlyReport $report, ReportStep $step, User $user, ?int $lastEventId, ?string $note = null, array $confirmedZero = []): bool`: false when the status or last event no longer matches. Throws `ValidationException` on `parts` for missing required parts and on `confirmed_zero` for unconfirmed ones.
- Page props of `reports/show` get `report.last_event_id`, `report.events` (newest first: `id, step, user, note, created_at`), and `can.steps` (the steps allowed for this user **and** status), `can.export`.
- `destroy` deletes inside a transaction. For anyone but an Admin it calls `lockDraft()` first.

| Test             | Assertion                                                                                                                                          |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| each step        | status, `submitted_*`, `approved_*` and one event with user and note are saved; draft clears all four columns                                      |
| wrong status     | each step from each wrong status changes nothing and flashes an error toast                                                                        |
| outdated page    | Review Focus 1: old `last_event_id` → nothing changes, error toast, redirect back                                                                  |
| missing required | without payments, subjects or education levels: error on `parts` naming them, still a draft                                                        |
| zero             | Review Focus 2; a confirmed part gets source `confirmed_zero`, count 0 and the user; it can be replaced after a return                             |
| notes            | missing, blank and 1,001 characters are refused for return and reopen; a note sent with approve is ignored                                         |
| whole journey    | submit → return → edit → submit → approve → reopen → submit → approve gives seven events in order, and data can be edited only while it is a draft |
| page             | `can.steps` per role and status; the page needs a fixed number of queries with many events                                                         |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Lock the report row, then compare status and the highest event id. Missing parts are read after locking.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: submit, return, approve and reopen reports`

### Task 3: Emails about a report

**Files:** `app/Notifications/ReportStepTaken.php`, `resources/views/mail/report-step.blade.php`; modify `TakeReportStep`, `tests/Unit/TranslationCoverageTest.php` (also read `resources/views`), `lang/id.json`. Test: `tests/Feature/Reports/ReportStepMailTest.php`.

**Interfaces — Produces:** `ReportStepTaken(MonthlyReport $report, ReportStep $step, User $actor, ?string $note)`, queued, sent after the transaction commits. `MonthlyReport::stepRecipients(User $actor): Collection<int, User>`, called before the submitter is cleared.

| Test       | Assertion                                                                                                               |
| ---------- | ----------------------------------------------------------------------------------------------------------------------- |
| recipients | approve, return and reopen reach the submitter; submit and take back reach nobody; the actor never gets their own email |
| fallback   | Review Focus 4, for a deactivated submitter and one moved to another branch; inactive branch users are skipped          |
| language   | an Indonesian and an English recipient get their own language, including the month name                                 |
| content    | branch, month, actor, note and link; Review Focus 3 on the rendered HTML; no amounts                                    |
| failure    | when a step is refused, nothing is queued; the notification implements `ShouldQueue` and runs after commit              |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** The note is escaped with `e()`, and its line ends become `<br>`, so that Markdown never reads it.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: email the branch when a report is reviewed`

### Task 4: Daily summary for approvers

**Files:** `app/Console/Commands/SendApprovalSummary.php`, `app/Notifications/ReportsAwaitingApproval.php`, `resources/views/mail/reports-awaiting-approval.blade.php`; modify `routes/console.php`, `lang/id.json`, `CLAUDE.md` (queue worker and scheduler are needed). Test: `tests/Feature/Reports/ApprovalSummaryTest.php`.

**Interfaces — Produces:** `reports:send-approval-summary`, scheduled daily at 07:00 in `config('reports.timezone')`.

| Test       | Assertion                                                                                                                               |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| recipients | every active Approver; not Admins, inactive Approvers or other roles                                                                    |
| content    | only submitted reports of active branches, oldest `submitted_at` first; 23 reports list 20 and "and 3 more"; links to the filtered list |
| nothing    | no email when nothing is waiting                                                                                                        |
| schedule   | the command is due at 00:00 UTC and not at 07:00 UTC                                                                                    |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: send approvers a daily summary of waiting reports`

### Task 5: PDF

**Files:** the PDF row above; modify `composer.json` through `composer require barryvdh/laravel-dompdf:^3.1`, `routes/reports.php`, `lang/id.json`. Test: `tests/Feature/Reports/ReportPdfTest.php`.

**Interfaces — Produces:** `reports.pdf`: `GET /reports/{report}/pdf`, a download named `<CODE>-<YYYYMM>.pdf`.

| Test     | Assertion                                                                                                                                                           |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| access   | everyone who may see the report; 403 for another branch and for a draft                                                                                             |
| response | content type `application/pdf`, file name, body starts with `%PDF`                                                                                                  |
| content  | the rendered view shows totals, royalty, counts, submitter, approver and Jakarta dates; "Not approved yet" for a submitted report; no payer name; no `http` address |
| language | the same report in Indonesian and in English                                                                                                                        |
| edge     | Review Focus 5                                                                                                                                                      |

- [ ] **Step 1: Write the failing tests.**
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Tables for layout, because DomPDF knows no flex or grid; font DejaVu Sans; remote files stay disabled.
- [ ] **Step 4: Run** the full tests on SQLite and Postgres, and `composer types:check`. Then open one PDF as a picture and look at it. Expected: PASS and readable.
- [ ] **Step 5: Commit** `feat: export a report as PDF`

### Task 6: Screens

**Files:** the Screens row above; modify `resources/js/pages/reports/part-row.tsx` (badge "Confirmed as zero"), `database/seeders/LocalDevelopmentSeeder.php`, `lang/id.json`.

**Interfaces — Consumes:** props and routes of Tasks 2 and 5.

- `report-steps.tsx`: the buttons from `can.steps` and the PDF link. `Submit` is disabled while a required part is missing, with the missing parts named next to it.
- `step-dialog.tsx`: one dialog for all steps, built on `FormDialog` and `DialogForm`: a note field for return and reopen, a checkbox per missing optional part for submit, the warnings for submit and approve.
- `report-history.tsx`: the list from the design. In a draft, the note of the latest return or reopen is also shown above the parts, if no later submit exists.
- Delete dialog: extra sentence when the report is submitted or approved.
- Seeder: a submitted report, and history entries for the approved one.

- [ ] **Step 1: Build the screens** as drawn in the design, in both languages.
- [ ] **Step 2: Run** `npm run check:fix`, `npm run types:check`, `npm run build` and the full tests. Expected: PASS.
- [ ] **Step 3: Commit** `feat: add approval screens`

### Task 7: Full check

- [ ] **Step 1: Run** `composer ci:check`, and the full tests on Postgres. Expected: PASS.
- [ ] **Step 2: Use the app in the browser** on the private Postgres, never on the user's database, with mail going to the log:
    1. Branch user: submit with two zero confirmations; take back; submit again.
    2. Approver: return with a note of several lines.
    3. Branch user: see the note, replace a part, submit.
    4. Approver with an old page still open: `Approve` is refused with an explanation; reload and approve.
    5. Admin: reopen, then delete.
    6. Owner: sees history and PDF, no step buttons.
    7. Run the queue worker once and the daily command, and read the emails in both languages.
    8. Repeat the report page at 375 px, in light and dark.
- [ ] **Step 3: Fix** what is found, each with a failing test first where a test can catch it.
- [ ] **Step 4: Commit** if anything changed.

After Task 7, a fresh reviewer checks the whole branch against this plan, the design and the Review Focus. Important findings are fixed in one pass. Merging waits for the project owner.
