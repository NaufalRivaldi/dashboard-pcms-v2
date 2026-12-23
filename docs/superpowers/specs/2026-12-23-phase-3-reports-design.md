# Phase 3: monthly reports, design

Date: 2026-12-23. Status: waiting for approval.

This is the detailed design of Phase 3 of `2026-12-23-pcms-rebuild-design.md` (the main design). Its rules still apply: roles, languages, file formats and the shared table.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

## 1. Intent

A branch can complete the draft of a month from its real files, or by typing the numbers in, and sees at once what is missing or wrong.

**In:** starting a report, uploading the six files, entering a part by hand, changing payment lines, the list and page of reports, deleting drafts.

**Out:** submitting and approving, "confirm as zero", emails and PDF (Phase 4); charts and rankings (Phase 5); old reports (Phase 6).

**What would make this a failure**

- A wrong file changes the numbers without anyone noticing.
- A user sees or changes a report of a branch that is not theirs.
- A refused file leaves half of its lines behind.

## 2. What the old app does

| Finding                                                                    | Consequence                                                                                     |
| -------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Six separate menus, then a "generate summary" step                         | One page per branch and month with six parts **[Agreed]**                                       |
| Files are checked line by line before saving, but only 5 errors are shown  | The checks are kept. The first 100 errors are shown, with the number of further ones **[Call]** |
| Lines are split on every `;`, also inside quotes                           | Quoted values are read properly, so a payer name may contain `;`                                |
| Letters that are not UTF-8 are passed on as they are                       | They are converted from Windows-1252, because Postgres refuses them otherwise **[Call]**        |
| Any payment type from 1 upwards is accepted                                | Only 1 (registration) and 2 (course), as in the main design                                     |
| LA13 is called LA11 in the code                                            | Only LA13 is used                                                                               |
| 21 subject names, 3 synonyms and 7 schedule suffixes are fixed in the code | Names and synonyms come from the Subjects screen, the suffixes stay in the code                 |

No real file was available. The formats come from the old code, so one real set per file type should be tried before go-live.

## 3. Approaches considered

**A. Open a month, then one file per part. [Agreed]** The page shows the state of all six parts. Trade-off: six uploads per month.

**B. Drop all files at once.** Faster every month, but not chosen. The code that reads one file does not depend on the screen, so this can be added later.

**C. Process files in a background job.** Rejected: the largest known file has about 3,600 lines, which is quick enough to handle directly, and the user gets the errors at once.

## 4. Screens

`Reports` is a new menu item for every role.

### List

Columns: month, branch, status, parts (such as `4 of 6`), revenue, active students. Search by branch code or name. Filters: month, status. Newest month first. Users only see reports of their own branches; Admins and Approvers see all.

`New report` (branch users and Admins) asks for the month, and for Admins also the branch. The previous month is preselected. If the report already exists, it opens. **[Call]**

### Report page

```text
Kemang (KMG) - November 2026                         Draft   [Delete]

! Subjects count 214 students, education levels count 212.

Payments          Uploaded, edited by hand   Rp 84.250.000   [View] [Replace]
Subjects          Uploaded                   214 students    [View] [Replace]
Education levels  Entered by hand            212 students    [View] [Replace]
New students      Uploaded                   12 students            [Replace]
Leaving students  Missing                    -          [Upload] [Enter by hand]
On leave          Missing                    -          [Upload] [Enter by hand]
```

- Each part shows who filled it, when, and the file name. Edited payments also show who edited them last and when. **[Agreed]**
- `Replace` offers both ways, upload or by hand, and says that the current data of that part is replaced, including payment lines changed by hand.
- `View` shows the counts per subject or level in a dialog. Payments open their own page.
- Without the right to edit, the page shows the same information without buttons.

### Payments page

Columns: order code, payer, type, amount. Search by order code or payer, filter by type. In a draft, a line can be changed (payer, type, amount) or deleted. The order code cannot be changed, and lines cannot be added. **[Call]**

## 5. Rules

### Reports

- **Months** run from January 2020 to the current month. **[Call]**
- **Editing** needs a draft of an active branch, and a branch user of that branch or an Admin. Everyone else who may see the report reads it.
- **Deleting** a draft: branch users for their own branch, and Admins. Deleting other reports comes in Phase 4 with their statuses.
- **An inactive branch** keeps its reports, but nothing new can be started or changed. **[Call]**

### Uploads

- Accepted: `.csv` in any letter case, up to 5 MB. The file name must match the part, branch and month of the open report.
- All or nothing: one error refuses the file and leaves the part as it was. Every error names its line, and the user sees them all together.
- An empty file is refused, because it is more likely a failed export than a month without students. Zero is entered by hand. **[Call]**
- **Amounts** are zero or more. Extra decimals are accepted only when they are zeros (`150000.0000`).
- **Subjects** match by name or spelling, first exactly, then without schedule suffixes. Lines for the same subject are added together.
- **Education levels** match by name only. Lines for the same level are added together.
- **An inactive subject** is accepted with 0 students in the report's month and refused with more. The message tells the user to contact an Admin. **[Call]**
- Subjects and levels with 0 students are not stored; the total is. **[Call]**
- Only the column of the report's month is saved. The other months must be numbers or empty.
- Two people saving the same report at the same moment are handled one after the other; the last one wins.

### Entry by hand

- **Payments:** two totals, registration and course. No lines are created. **[Call]**
- **Subjects and levels:** one number per active item, filled in with the current counts. Empty means 0. An inactive subject is listed only when the report already uses it.
- **New, leaving and on leave:** one number each.

### Warnings

They never block and are worked out from the current numbers, so approvers will see them too:

- Subjects and education levels have different totals.
- New, leaving or on-leave students exceed active students.

## 6. Database

`monthly_reports`, `report_parts`, `report_payments`, `report_subject_counts` and `report_education_counts` as in the main design, with these details:

- `report_imports` is called `report_parts`, because a part can also be typed in. It gets `edited_by` and `edited_at`.
- A branch, subject, level or user that a report uses cannot be deleted; the existing "still in use" message covers this.
- All statuses exist from the start, so read-only behaviour is tested now. Sources start with `uploaded` and `manual`; later phases add theirs.

Payer names are personal data. They are visible only to users who may see the report, and never written to the log.

## 7. Sample data

The local seeder adds the old app's 21 subjects and 3 synonyms, and a few reports. `tests/Fixtures/reports` holds one correct file per type for branch KMG and November 2026, with invented names. The tests use them, and they can be uploaded by hand.

## 8. Tests and completion

Tests cover each file type (correct, wrong name, wrong branch or month, broken lines, unknown and inactive names), access per role, read-only reports, replacing in both directions, the edited mark, totals and warnings.

Phase 3 is done when the tests pass on SQLite and Postgres, `composer ci:check` is clean, and the flow has been used in the browser on Postgres, on desktop and phone widths, in both languages. Trying real files is a separate, open point until the project owner provides them.
