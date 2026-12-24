# Phase 4: approval, emails and PDF, design

Date: 2026-12-24. Status: approved 2026-12-24.

This is the detailed design of Phase 4 of `2026-12-23-pcms-rebuild-design.md` (the main design). Its rules and those of Phase 3 still apply.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

## 1. Intent

A branch hands in a finished month, an approver checks it, and both always know where the report stands and why.

**In:** submit, take back, return, approve, reopen, confirming missing parts as zero, history, emails, PDF of one report, deleting by Admins.

**Out:** charts and rankings (Phase 5), notifications inside the app, comments on single numbers, exporting many reports at once.

**What would make this a failure**

- An approver approves numbers they have not seen.
- A report is returned or reopened and nobody can tell why.
- A mail problem stops someone from submitting or approving.

## 2. What the old app does

| Finding                                                                                 | Consequence                                                                |
| --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| The mail class does not exist, so approving saves the report and then reports a failure | Emails are sent from the queue, after saving                               |
| `Pending` tells the branch that something is wrong, but not what                        | Returning needs a note                                                     |
| `Pending` leaves the status as it was; approvals cannot be undone                       | Return and reopen are real steps                                           |
| Approving deletes all uploaded detail                                                   | Detail stays, read-only **[Agreed]**                                       |
| The PDF loads its styles from the internet and fails when a report is not approved      | The PDF needs no internet and also works while a report waits for approval |
| The PDF shows a royalty of 10%; the web page does not                                   | Same here: the royalty is on the PDF. The rate is one setting **[Call]**   |

## 3. Approaches considered

**A. One action for all steps, with a history table. [Call]** A step is a fixed value that knows its start status, end status and whether it needs a note. One place checks, locks, saves and records. The report keeps its current status; the history lists every step.

**B. Only status columns on the report.** The main design had this. Rejected: reopening would erase who approved, and the owner chose to keep every step.

**C. A workflow package.** Rejected: five steps do not justify a dependency.

## 4. Steps

```text
        ──submit──>            ──approve──>
Draft   <─take back─ Submitted              Approved
        <──return───                           │
  ^────────────────── reopen ──────────────────┘
```

| Step      | From → to            | Who                               | Note     |
| --------- | -------------------- | --------------------------------- | -------- |
| Submit    | draft → submitted    | branch user of that branch, Admin | no       |
| Take back | submitted → draft    | branch user of that branch        | no       |
| Return    | submitted → draft    | Approver, Admin                   | required |
| Approve   | submitted → approved | Approver, Admin                   | no       |
| Reopen    | approved → draft     | Approver, Admin                   | required |

- **Take back** works until the report is approved. **[Agreed]** Admins do not get this button, because they can return the report. **[Call]**
- An Admin may approve a report they submitted themselves. **[Call]**
- **Inactive branches** stay frozen: no step is possible until an Admin activates the branch again. **[Call]**
- Notes have at most 1,000 characters and are shown as typed, never as formatting or links.

### Submitting

- Payments, subjects and education levels must be filled. Otherwise `Submit` is disabled and the page names what is missing.
- For missing new, leaving or on-leave students, the user ticks "This is zero" per part. That stores 0 with source `confirmed_zero`, shown as "Confirmed as zero". **[Agreed]** After a return, such a part can be replaced like any other.
- Warnings are shown again in the dialog but do not block.

### Someone else was faster

The page sends along the last history entry it showed. If the report has moved on since, nothing happens, the user is told that the report has changed, and the page shows the current state. This prevents an approver from approving numbers that were taken back, changed and submitted again while their page was open. **[Call]**

## 5. Screens

### Report page

```text
Kemang (KMG) - November 2026          Submitted   [PDF] [Return] [Approve]

! Subjects count 214 students, education levels count 212.

  (the six parts, as in Phase 3)

History
  Submitted   Rina   24 Dec 2026, 09.10
  Returned    Budi   23 Dec 2026, 16.02   "Please check the payments of 14 Nov."
  Submitted   Rina   23 Dec 2026, 10.45
```

- Only the buttons the user may use now are shown.
- In a draft that was returned or reopened, the last note is also shown at the top, with who wrote it.
- Every step asks for confirmation in a dialog. Return and reopen ask for the note there.
- The history is visible to everyone who may see the report, newest first.

### Deleting

Branch users delete their own drafts, as now. Admins can delete any report, also approved ones and those of inactive branches. **[Agreed in the main design]** The dialog says so when the report is submitted or approved. The history is deleted with the report.

### List

Unchanged, except that the status filter now has submitted reports to find. The daily email links to the list with that filter.

## 6. Emails

| When                            | To                   | Content                                                   |
| ------------------------------- | -------------------- | --------------------------------------------------------- |
| Every day at 07:00 Jakarta time | all active Approvers | reports waiting for approval, oldest first **[Agreed]**   |
| Approved, returned, reopened    | the submitter        | branch, month, who did it, the note, a link to the report |

- The daily email is not sent when nothing is waiting. It lists at most 20 reports, then "and N more". Reports of inactive branches are left out. **[Call]**
- If the submitter is inactive or may no longer see the report, the active users of that branch get the email instead. Nobody gets an email about their own action. **[Call]**
- Submitting and taking back send no email.
- Emails use the recipient's language. They contain no amounts and no payer names. **[Call]**
- They are sent from the queue after the step is saved, so a mail problem never blocks a step.

**Needed on the server:** a mail account, a running queue worker, and Laravel's scheduler (one cron line). Locally, mail goes to the log.

## 7. PDF

One A4 page for a normal report, two when there are many subjects: branch, month, status, revenue (registration, course, total, royalty), student numbers, students per subject and per education level, who submitted and approved it and when.

- Available to everyone who may see the report, once it is submitted. A report that is not approved yet says so clearly. **[Call]**
- No payment lines and no payer names.
- In the language of the person exporting, with dates in Jakarta time. File name: `KMG-202611.pdf`.
- Uses `barryvdh/laravel-dompdf` 3.1, already approved in the main design. No fonts, styles or pictures are loaded from the internet.

## 8. Database

**`report_events`** (new): `monthly_report_id` (deleted with the report), `step` (`submit`, `take_back`, `return`, `approve`, `reopen`), `user_id`, `note` (nullable), `created_at`. Index (`monthly_report_id`, `id`).

**`monthly_reports`**: `submitted_by`, `submitted_at`, `approved_by` and `approved_at` describe the current status and are empty in a draft. `review_note` is removed, because notes are in the history. Nothing has used that column.

**`report_parts.source`** gets `confirmed_zero`.

Old reports (Phase 6) get their submitter and approver, but no history.

## 9. Tests and completion

Tests cover every step for every role and from every status, required notes, missing and zero parts, a step on an outdated page, who gets which email and in which language, the daily summary, the PDF content and access, and deleting.

Phase 4 is done when the tests pass on SQLite and Postgres, `composer ci:check` is clean, the full flow has been used in the browser on Postgres as each role, on desktop and phone widths and in both languages, and the emails and a PDF have been looked at. Sending through a real mail account is checked in Phase 7.
