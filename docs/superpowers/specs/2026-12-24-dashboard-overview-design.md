# Dashboard overview: design

Date: 2026-12-24. Status: approved ("Work and figures").

Adds to the dashboard of `2026-12-24-phase-5-analysis-design.md`; its rules for figures and access still apply. Decisions marked **[Call]** were made by the author and are open to correction.

## 1. Intent

The dashboard only shows a map. It should answer two questions as soon as someone logs in: what do I need to do, and how are we doing?

**Out:** new pages, forecasts, targets, choosing another month on the dashboard. Analysis is the place for that.

**What would make this a failure**

- A figure that differs from the Analysis page.
- A late report that looks like a drop in revenue or students.
- A user seeing a name or number of a branch that is not theirs.
- Work that waits but is not shown.

## 2. Approaches considered

- **Work and figures. [Agreed]** Everything below. Most of it reuses Phase 5.
- **Only open work.** Smaller, but owners still have to open Analysis to see how things are going.
- **Only figures.** Tells nobody what to do next.

## 3. The month

Everything is about the **last finished month**, because reports of the current month are not complete yet. The month is named at the top.

## 4. To do

| Role            | Shows                                                                                   |
| --------------- | --------------------------------------------------------------------------------------- |
| Admin, Approver | Reports waiting for approval, of every month, longest waiting first                     |
| Admin, Approver | Branches that have not submitted the month, not started or draft                        |
| Owner           | Their own branches that have not submitted the month                                    |
| Branch user     | Their report of the month with its status, and every other report that is still a draft |

- Lists for Admin and Approver show five items, the total, and a link to the full list. The full list has the same reports in the same order. Owners see all, because they cannot open Missing reports. **[Call]**
- For branch users, a draft that was returned or reopened says so and shows the note. A returned report of an older month must not disappear, so branch users see all their drafts. **[Call]**
- Inactive branches are left out: nobody can act on their reports.

## 5. Figures

Revenue, royalty and active students of the month, and how many branches are approved, for example "88 of 100".

- They come from the same code as Analysis: approved reports of active branches that the user may see.
- Without an approved report the cards show "-", not 0.
- **Change from the month before** compares only branches approved in both months, and says how many those are. Revenue and royalty in percent with one decimal, students as a number. Without such a branch, or with a previous revenue of 0, there is no change to show.

## 6. Trend and map

- Revenue (registration and course) and active students over the twelve months up to the month. The numbers can be opened below each chart.
- When a month misses reports, the page says that such months look lower.
- The map stays as it is, below the charts and less high.

Branch users see the figures, trend and map of their own branch. They still cannot open Analysis.

## 7. Done when

- Tests cover the figures by hand-calculated values, the change with a branch that reported only one of the months, every role's to-do list, and an empty system.
- All checks pass on SQLite and Postgres, and all four roles were looked at in a browser on desktop and phone.
