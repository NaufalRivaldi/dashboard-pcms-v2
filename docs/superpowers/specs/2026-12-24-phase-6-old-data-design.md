# Phase 6: moving the old data, design

Date: 2026-12-24. Status: waiting for approval.

This is the detailed design of Phase 6 of `2026-12-23-pcms-rebuild-design.md` (the main design, section 9). Where the two differ, this document wins.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

## 1. Intent

Branches, users and all approved months of the old app appear in the new one, and the numbers can be proven equal. The same command is used for trying it out now and for the real move in Phase 7.

**Out:** the move itself (Phase 7), changing the old app, automatic downloads from the server.

**What would make this a failure**

- A total that differs from the old app without the report saying so.
- An import that stops halfway and leaves half the data.
- A second run that deletes reports people already made in the new app.
- Names, passwords or the export file ending up in the repository, a log or the report.

## 2. Approaches considered

**A. A command that reads the old database. [Agreed]** The export is loaded into a separate MySQL database. One command copies it, and can be repeated until everything matches.

**B. A Laravel migration.** Runs without an extra step, but only once, and also in every test and on every new installation, where there is no old data. Correcting it means rolling back.

**C. Reading the `.sql` file directly.** Needs no MySQL, but we would have to write and trust our own reader for a file format made for MySQL.

## 3. The source

The export of 24 December is cut off: the server closed the connection, so `summary`, `users`, regions and student counts are missing. Phase 6 is built and tested with the complete copy of August 2026. The final move needs a new, complete export.

Counts below are from the August copy. The command must not depend on them, nor on record numbers: CHOIR is subject 140 on the server and 142 in the August copy.

| Found                                                                                | What happens                                                                                          |
| ------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------- |
| 3,027 monthly totals, all approved, no month twice                                   | 3,003 are copied; the 24 demo rows (numbers 1 to 24, year 2021) are skipped                           |
| A total that is not approved (none in August, possible in the final export)          | Copied as **submitted**, so an approver decides in the new app **[Call]**                             |
| 691 subject counts and 396 education counts without a monthly total                  | Skipped, counted in the report                                                                        |
| 2 totals without subject counts, 11 without education counts                         | Copied with their totals, listed                                                                      |
| 19 totals with more new, leaving or on-leave students than active ones               | Copied unchanged, listed                                                                              |
| 901,443 of 920,708 payment lines without a report                                    | Skipped, counted                                                                                      |
| 38 approved months still have payment lines; in 35 the sum equals the approved total | The lines of those 35 are copied; for the other 3 the approved total wins and the month is listed     |
| 22 branch-months with files but no total                                             | 18 become drafts, from all years **[Agreed]**; 4 with impossible months (1970, 2015, 2029) are listed |
| 150 users: 4 Admin, 35 Owner, 3 Approver, 108 branch users                           | All copied, all active                                                                                |
| 2 usernames used twice, 121 with capitals                                            | Small letters, as the new login expects; the later account of a pair gets `-2`; both kinds are listed |
| 2 branch users without a branch                                                      | Copied, listed; they see nothing until an Admin gives them a branch                                   |
| 20 branches without a position, 2 with position 0,0, 2 with a tab character in it    | Empty for the first 22; the tab is removed for the others                                             |
| LITTLE MOZART exists twice (12 and 143)                                              | Subjects with the same name become one, and their counts are added up                                 |
| Payment lines have no order code                                                     | The order code stays empty                                                                            |

## 4. Rules

- **Numbers of records** (ids) of users, branches, regions, sub-regions, subjects, education levels and approved reports stay the same. New records get higher numbers.
- **Users** all get the starting password `password` and must change it at their first login. **[Agreed]** The old passwords are not copied. The starting password is a setting (`OLD_DATA_PASSWORD`), so it can be another one at go-live. See section 8.
- **Language** is Indonesian for everyone. Email addresses count as confirmed only when they were in the old app.
- **Times**: the old app stored its times through a connection in Indonesian time (UTC+7). The command reads them the same way, whatever the time zone of the computer.
- **Approved reports**: submitted by the old creator at `created_at`, approved by the old approver at `updated_at`. They have no history, as agreed in Phase 4. All six parts are present with the source "From the old app".
- **Drafts** contain only the parts that exist in the old data, with the same source. Revenue and active students are the sums of the copied lines. The branch can replace, complete and submit them as usual.
- **Spellings** TEORI MUSIK, VOKAL and SASOPHONE are stored for their subjects, so uploads keep working.
- **Money** is written with two decimals and compared exactly after rounding.
- Not copied: `kategori`, `grade`, `materi_grade`, `level`, all `vw_` tables, tokens and the history of old migrations.

## 5. The command

```text
php artisan old-data:import            copy the old data into an empty app
php artisan old-data:import --check    do everything, show the report, keep nothing
php artisan old-data:import --replace  remove earlier imported data first, then copy
```

- **All or nothing.** Everything happens in one transaction. An error leaves the app as it was.
- **Never writes to the old database.** The connection is switched to read-only before the first query.
- **An app that is not empty** is refused, with the number of users, branches and reports found.
- **`--replace`** asks for confirmation, naming what will be removed. It refuses when someone has worked in the new app since the import: a report with history, a part that was not copied, or a part or payment that was edited. That data can only be removed on purpose, by other means. **[Call]**
- **Something unknown** stops the import and names the record: an unknown role, a missing branch, user or subject, a month twice, a negative number, a text that is too long. Nothing is guessed.

## 6. The check report

Shown on screen and saved as `storage/app/private/old-data-report.md`, which Git ignores.

1. **Totals per year, old against new:** reports, registration, course, active, new, leaving and on-leave students, students per subject and per education level.
2. **Every single report** is also compared. Any difference that is not on the list of section 3 stops the import.
3. **Lists:** skipped, changed and suspicious records, by branch code and month, or by username. No names of payers, no email addresses, no passwords.

## 7. What changes in the app itself

- Report parts can have the source "From the old app" (Indonesian: "Dari aplikasi lama").
- A second database connection `old`, used only by this command and empty by default.
- After go-live, the command, its connection and its tests are removed. **[Call]** The source label stays.

## 8. Risk to decide before go-live

With one shared starting password, anyone who knows a username can log in as that person, Admins included, until that person has changed it. On a site that is open to the internet, `password` is among the first guesses. For trying out locally this is fine.

For the real move I advise setting `OLD_DATA_PASSWORD` to something only your staff receive. It takes one line and no change to the program. The check report repeats this when the setting is still `password`.

## 9. Done when

- The August copy is imported into a private Postgres database, every report matches, and every exception is explained by section 3.
- The figures of the new Analysis page equal the old app's for revenue and new and leaving students per year, and for active students per month. Active students per year differ on purpose (Phase 5, section 2).
- All pages were looked at with the real data, including speed.
- Tests cover each line of section 3 with invented data, on SQLite and Postgres.
