# Phase 5: dashboard, analysis, compare and rankings, design

Date: 2026-12-24. Status: waiting for approval.

This is the detailed design of Phase 5 of `2026-12-23-pcms-rebuild-design.md` (the main design). Its rules still apply.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

## 1. Intent

The approved monthly numbers become useful: where the branches are, how revenue and students develop, how branches compare, who leads, who falls behind, and who has not reported.

**In:** the map, analysis, compare, rankings, missing reports, printing.

**Out:** the old data (Phase 6), forecasts, targets, Excel export, analysis of single payments or students.

**What would make this a failure**

- A figure that nobody can trace back to approved reports.
- An owner seeing numbers of a branch that is not theirs.
- A drop in a chart that only means "not everyone has reported yet", without the page saying so.

## 2. What the old app does

| Finding                                                                                                   | Consequence                                                              |
| --------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Analysis and All Cabang are the same page; the second has no filters and is open to Approvers             | One Analysis page for Admin, Owner and Approver **[Agreed]**             |
| Per year, active students of all months are added up: one student counts as 12                            | Per year, each branch counts with its latest approved month **[Agreed]** |
| Top 5 for students adds active, new, on leave and leaving students                                        | Ranked by active students only **[Agreed]**                              |
| A month range over three or more calendar years leaves out the years in between                           | Every month in the range is shown                                        |
| Top 5 has five charts, but royalty ranks like revenue, and both breakdowns rank like active students      | Two rankings, each with all its figures **[Call]**                       |
| Months without data are drawn as 0                                                                        | A gap, and the number of branches that reported **[Call]**               |
| 21 subjects are stacked in one chart, for every month                                                     | A bar per subject for the last period; every number is in a table below  |
| Compare accepts only two branches, regions or sub-regions                                                 | Two to four **[Call]**; the main design already says "several"           |
| The list of missing branches includes inactive ones                                                       | Active branches only, with the parts that are missing                    |
| In Analysis and Compare, an owner who changes the branch id in the request gets the figures of any branch | The server refuses a choice the user may not see                         |

Figures that differ from the old app because of the two agreed changes are explained in the Phase 6 comparison.

## 3. Approaches considered

**A. Group in the database, combine periods in PHP. [Call]** One query adds up revenue and students per month, one finds each branch's latest month, one adds up subjects or education levels. A small PHP class turns months into years. The same code runs on SQLite and Postgres, and one set of classes serves all pages.

**B. A table with prepared totals, updated on every approval.** Faster to read, but the same number would live in two places. About 100 branches and 70 months do not need it.

**C. Load all reports and calculate everything in PHP.** Simple, but subjects alone would be about 150,000 rows.

## 4. Rules for every figure

- Only **approved** reports of **active** branches that the user may see. A reopened report disappears until it is approved again.
- **Per month**: the numbers of that month.
- **Per year**: revenue, new and leaving students are added up. Active and on-leave students, and students per subject and education level, are the state at one moment, so each branch counts with its latest approved month of that year. **[Agreed; on leave is a Call]**
- **Royalty**: the configured rate times the total shown, rounded half up to 2 decimals. It is calculated from the total, not by adding rounded amounts. **[Call]**
- A period without approved reports is empty, not 0.
- Every period shows how many of the selected active branches it contains, for example "87 of 101".
- A **Total** row exists only where adding up makes sense: revenue, royalty, new and leaving students.

## 5. Access

| Page            | Admin | Owner        | Approver | Branch user |
| --------------- | ----- | ------------ | -------- | ----------- |
| Dashboard map   | all   | own branches | all      | own branch  |
| Analysis        | all   | own branches | all      | no          |
| Compare         | all   | own branches | no       | no          |
| Rankings        | all   | own branches | all      | no          |
| Missing reports | all   | no           | all      | no          |

Pages a user may not open are not in the menu either. The lists to choose from contain only active branches the user may see, and the regions and sub-regions of those branches.

## 6. Pages

All choices are in the address, so a page can be bookmarked and shared; the receiver sees only what they may see. Invalid dates or an end before the start are explained next to the field.

### Dashboard

A map with a marker for every active branch the user may see. A marker opens a small box with name, code and region. Branches without coordinates are listed below the map, so nobody thinks they are gone.

The map pictures come from OpenStreetMap, so the user's browser contacts that service. Branch names and numbers are not sent to it. If the pictures do not load, the markers still work.

### Analysis

```text
Analysis                                                        [Print]
Per  (Month | Year)   From [Jan 2026]  To [Dec 2026]
Show [All branches v]   or a branch, region or sub-region

Revenue             bars: registration + course (stacked)
Royalty             line
Active students     line, with new, leaving and on leave as a table
Students per subject            bars, largest first, for the last period
Students per education level    bars, in school order, for the last period
```

- Under each chart is a table with all periods and all numbers.
- Starts with the last 12 months. At most 36 months or all years at once. **[Call]**
- One filter at a time: a branch, a region **or** a sub-region, as today.
- "Last period" is the newest one in the range with data; its name is in the title.

### Compare

Two to four branches, two to four regions, or two to four sub-regions, over the same months or years. The same five charts as Analysis, with one line or bar per choice, always in the same colour. The tables show the choices side by side. Without a choice, the page explains what to do.

### Rankings

```text
Rankings       (Top 5 | Bottom 5)   Per (Month | Year)   [Nov 2026]   [Print]

Revenue    branch, registration, course, total, royalty, months
Students   branch, active, new, on leave, leaving
           + students per subject and education level of these branches
```

- Starts with the newest month that has an approved report.
- Only branches with an approved report in that period take part, also for the bottom 5. The page says how many took part.
- Per year, the number of approved months is shown, because a branch with 3 months is not comparable with one with 12.
- Equal values are ordered by branch code.

### Missing reports

One month, starting with the current one. Lists active branches whose report has not been started or is still a draft: branch, owner, state, and the missing parts. A returned or reopened report is a draft and is listed too. A submitted report is not missing. Uses the shared table with search and a filter for month and state.

### Printing

`Print` opens the browser's print window, where it can also be saved as PDF. The menu and the filter fields are left out, the choices are printed as text, colours are light, and a chart is never cut in half. **[Agreed in the main design]**

## 7. Charts

- `recharts` 3 through the shadcn chart component, and `leaflet` with `react-leaflet`, all already approved in the main design. Both load only on the pages that use them.
- Colours come from the theme, work in light and dark, and are checked for colour blindness. Lines also differ in marker shape. No meaning depends on colour alone.
- The tables are the accessible version of the charts.
- Large amounts on an axis are shortened ("Rp 1,2 M" for miliar in Indonesian, "IDR 1.2B" in English); tooltips and tables show the full amount.

## 8. Database

No new tables or columns. The existing indexes on (`period`, `status`) and (`branch_id`, `period`) are enough. This is checked with 100 branches and 72 months: every page must answer within one second.

## 9. Tests and completion

The tests use one small data set whose results were calculated by hand (see the plan). They cover both period types, every role, all filters, drafts, submitted reports and inactive branches, gaps, rounding, ties, and refused choices.

Phase 5 is done when the tests pass on SQLite and Postgres, `composer ci:check` is clean, the speed check passes, and every page has been used in the browser as each role, on desktop and phone widths, in both languages, in light and dark, and has been printed.
