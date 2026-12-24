# Phase 5 Dashboard, Analysis, Compare and Rankings Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Approved monthly numbers can be seen on a map, over time, side by side, as rankings, and with the branches that have not reported.

**Architecture:** A `MonthlyReport` scope decides which reports count. `ReportFigures` turns a query of such reports and an `AnalysisRange` into figures per period; Analysis and Compare both use it. `BranchRanking` does the same per branch. Thin controllers validate the address and render Inertia pages; charts only draw what the server calculated.

**Tech Stack:** Laravel 13, Inertia 3, React 19, shadcn/ui, Pest 5, Postgres 17 (tests: in-memory SQLite and Postgres), `recharts` ^3, `leaflet` ^1.9, `react-leaflet` ^5, `@types/leaflet` ^1.9 (dev).

**Spec:** `docs/superpowers/specs/2026-12-24-phase-5-analysis-design.md`; main design: `docs/superpowers/specs/2026-12-23-pcms-rebuild-design.md`

## Global Constraints

- New packages: only those named above. New folders: `app/Support/Analysis`, `app/Http/Controllers/Analysis`, `app/Http/Requests/Analysis`, `resources/js/pages/analysis`, `resources/js/components/charts`. Approving this plan is the permission for them.
- Every text exists in English and Indonesian; `TranslationCoverageTest` must pass.
- Branch access goes through `Branch::visibleTo()`. Page access goes through gates in `AppServiceProvider`.
- Money leaves the server as text with two decimals and is calculated with `Brick\Math\BigDecimal` or in SQL. Only the drawing of a chart may turn it into a number.
- SQL must run on SQLite and Postgres: no year or month functions; years are combined in PHP.
- Never write to the old database `dashboard-pcms`. Never reset the user's local database or edit `.env`. Never print credentials.
- Load the `dataviz` skill before writing the first chart.
- Every task runs the full tests on SQLite and on a temporary private Postgres in the scratchpad, plus `composer types:check`. Run `npm run build` before page tests.
- Commits end with `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`.

## Review Focus

Each line is pinned by a test in the task named.

1. An owner puts the id of someone else's branch, or of a region where they have no branch, in the address: refused, and no name or number is shown. (Tasks 2 and 3)
2. A region contains branches of several owners: an owner sees only the sum of their own. (Task 1)
3. A year in which a branch stopped reporting in June: the branch counts with June for active students, not with 0 and not with all months. (Task 1)
4. A range of more than two calendar years, and a range with months nobody reported: all months appear, the empty ones as gaps. (Task 1)
5. An empty system, or an owner without branches: every page opens with a clear message instead of an error. (Tasks 2 to 6)

## Sample Data

`tests/Support/AnalysisSample.php` creates this set. All expected values below were calculated by hand; never replace them with the output of the code.

Branches: `AAA` (region R1, sub-region S1, owner O), `BBB` (R1, S2, owner O), `CCC` (R2, S1, owner P), `DDD` (R1, S1, owner O, **inactive**).

| Branch, month  | Status        | Registration | Course       | Active | New | Leaving | On leave | Subjects          |
| -------------- | ------------- | ------------ | ------------ | ------ | --- | ------- | -------- | ----------------- |
| `AAA` Nov 2025 | approved      | 1,000,000.00 | 5,000,000.00 | 50     | 5   | 2       | 1        | DRUM 30, PIANO 20 |
| `AAA` Dec 2025 | approved      | 500,000.00   | 5,500,000.00 | 53     | 4   | 1       | 2        | DRUM 31, PIANO 22 |
| `AAA` Jan 2026 | approved      | 750,000.55   | 5,249,999.50 | 55     | 3   | 1       | 0        | DRUM 33, PIANO 22 |
| `BBB` Dec 2025 | approved      | 200,000.00   | 2,000,000.00 | 20     | 2   | 0       | 1        | PIANO 20          |
| `BBB` Jan 2026 | **submitted** | 9,000,000.00 | 9,000,000.00 | 99     | 9   | 9       | 9        | DRUM 99           |
| `CCC` Nov 2025 | approved      | 300,000.00   | 3,000,000.00 | 30     | 1   | 3       | 0        | DRUM 30           |
| `CCC` Jan 2026 | approved      | 0.00         | 3,500,000.00 | 28     | 0   | 2       | 1        | DRUM 28           |
| `DDD` Jan 2026 | approved      | 7,000,000.00 | 7,000,000.00 | 77     | 7   | 7       | 7        | DRUM 77           |

Education levels: every approved report has all its active students in `SD`.

Expected for an Admin, all branches:

| Period   | Branches | Registration | Course        | Total         | Royalty      | Active | New | Leaving | On leave | DRUM | PIANO |
| -------- | -------- | ------------ | ------------- | ------------- | ------------ | ------ | --- | ------- | -------- | ---- | ----- |
| Nov 2025 | 2 of 3   | 1,300,000.00 | 8,000,000.00  | 9,300,000.00  | 930,000.00   | 80     | 6   | 5       | 1        | 60   | 20    |
| Dec 2025 | 2 of 3   | 700,000.00   | 7,500,000.00  | 8,200,000.00  | 820,000.00   | 73     | 6   | 1       | 3        | 31   | 42    |
| Jan 2026 | 2 of 3   | 750,000.55   | 8,749,999.50  | 9,500,000.05  | 950,000.01   | 83     | 3   | 3       | 1        | 61   | 22    |
| 2025     | 3 of 3   | 2,000,000.00 | 15,500,000.00 | 17,500,000.00 | 1,750,000.00 | 103    | 12  | 6       | 3        | 61   | 42    |
| 2026     | 2 of 3   | 750,000.55   | 8,749,999.50  | 9,500,000.05  | 950,000.01   | 83     | 3   | 3       | 1        | 61   | 22    |

2025, active: `AAA` Dec 53 + `BBB` Dec 20 + `CCC` Nov 30 = 103. DRUM: 31 + 0 + 30 = 61. PIANO: 22 + 20 + 0 = 42.

---

### Task 1: Figures

**Files:** create `app/Enums/{PeriodUnit,BranchGroup}.php`, `app/Support/Analysis/{AnalysisRange,ReportFigures}.php`, `tests/Support/AnalysisSample.php`; modify `app/Models/MonthlyReport.php`, `app/Models/Branch.php`. Test: `tests/Feature/Analysis/ReportFiguresTest.php`.

**Interfaces — Produces:**

- `MonthlyReport::query()->countedFor(User $user)`: approved, active branch, visible to the user.
- `enum PeriodUnit: string`: `Month` (`month`), `Year` (`year`).
- `enum BranchGroup: string`: `Branch` (`branch`), `Region` (`region`), `SubRegion` (`sub_region`), with `column(): string` on `branches`: `id`, `region_id`, `sub_region_id`.
- `Branch::query()->inGroup(BranchGroup $group, int $id)`.
- `AnalysisRange` (readonly): `__construct(PeriodUnit $unit, CarbonImmutable $from, CarbonImmutable $to)` with `periods(): list<string>` (`2025-11` or `2025`), `periodOf(CarbonImmutable): string`, `firstMonth()`, `lastMonth()`; `static lastTwelveMonths(): self`.
- `ReportFigures::for(User $user, AnalysisRange $range, ?BranchGroup $group = null, ?int $id = null): array` with this shape:
    - `branches`: number of selected active branches.
    - `periods`: list of `period`, `branches`, and `registration`, `course`, `total`, `royalty` (text or null), `active`, `new`, `leaving`, `on_leave` (integer or null).
    - `totals`: `registration`, `course`, `total`, `royalty`, `new`, `leaving`.
    - `subjects` and `education_levels`: list of `id`, `name`, `counts` (period → integer or null). Subjects are sorted by their count in the last period with data, largest first, then by name; education levels by `sort_order`. Items without any student in the range are left out.

| Test                               | Assertion                                                                                   |
| ---------------------------------- | ------------------------------------------------------------------------------------------- |
| per month and per year             | exactly the tables above, including education levels                                        |
| only counted reports               | nothing of `BBB` Jan 2026 or `DDD`; reopening `AAA` Jan 2026 removes it                     |
| region R1                          | Dec 2025: 2 of 2 branches, total 8,200,000.00, active 73; Nov 2025: 1 of 2, 6,000,000.00    |
| region with several owners         | after giving `BBB` to P: owner O sees for R1 in Dec 2025 total 6,000,000.00 and active 53   |
| branch that stopped                | a branch with approved reports for Jan to Jun 2024 only: 2024 active equals June            |
| Oct 2023 to Jan 2026               | 28 periods in order; the periods without data have `branches` 0 and null figures            |
| totals of Nov 2025 to Jan 2026     | total 27,000,000.05, royalty 2,700,000.01, new 15, leaving 9; no key for active or on leave |
| no reports, owner without branches | null figures, `branches` 0, empty lists, no error                                           |
| number of queries                  | the same for 3 and for 12 branches                                                          |

- [ ] **Step 1: Write the sample and the tests.** Run `php artisan test --compact tests/Feature/Analysis/ReportFiguresTest.php`. Expected: FAIL, classes missing.
- [ ] **Step 2: Implement.** Group by `period` in SQL. For years, first read `branch_id` and `period` of the counted reports, keep the id of the newest per branch and year, and use those ids for active, on leave, subjects and education levels. Format SQL sums to two decimals, because SQLite returns floats.
- [ ] **Step 3: Run the full tests** on both databases, Pint and PHPStan. Expected: PASS.
- [ ] **Step 4: Commit** `feat: calculate figures from approved reports`

### Task 2: Analysis page

**Files:** create `app/Http/Controllers/Analysis/AnalysisController.php`, `app/Http/Requests/Analysis/{AnalysisRequest.php,Concerns/ReadsAnalysisRange.php}`, `app/Support/Analysis/BranchOptions.php`, `routes/analysis.php`, `resources/js/pages/analysis/{index,range-fields,figure-table}.tsx`, `resources/js/components/charts/*.tsx`, `resources/js/components/ui/chart.tsx` (shadcn), `resources/js/types/analysis.ts`, `resources/js/lib/analysis.ts`; modify `AppServiceProvider`, `HandleInertiaRequests` and `types/auth.ts`, `app-sidebar.tsx`, `use-translation.ts`, `resources/css/app.css`, `routes/web.php`, `lang/id.json`, `package.json`. Test: `tests/Feature/Analysis/AnalysisPageTest.php`.

**Interfaces — Consumes:** Task 1. **Produces:**

- Gates `view-analysis` (Admin, Owner, Approver), `compare-branches` (Admin, Owner), `view-missing-reports` (Admin, Approver); shared as `auth.can.viewAnalysis`, `compareBranches`, `viewMissingReports`.
- `GET /analysis?unit=month&from=2025-11&to=2026-01&group=region&id=1` → `analysis.index`. Without parameters: the last twelve months, all branches. Years use `from=2024&to=2026`.
- Props: `range` (`unit`, `from`, `to`), `selection` (`group`, `id`, `name`) or null, `figures`, `options` (`branches`, `regions`, `sub_regions`: `id`, `name`), `limits` (`first`, `latest`).
- `BranchOptions::for(User): array`, `BranchOptions::allows(User, BranchGroup, int $id): bool`.
- `ReadsAnalysisRange`: rules for `unit`, `from`, `to`, and `range(): AnalysisRange`. From `ReportMonths::first()` to `latest()`, end not before start, at most 36 months.
- Components with ready data only: `RevenueChart`, `TrendChart` (one line per series), `BreakdownChart` (horizontal bars), each in a `ChartCard` with title and table; `formatMoneyShort` in `useTranslation`.

| Test                         | Assertion                                                                                                                               |
| ---------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| access                       | Admin, Owner, Approver 200; branch user 403; guest to login; menu flags per role                                                        |
| address                      | the sample's Nov 2025 to Jan 2026 for region R1 gives the figures of Task 1                                                             |
| owner                        | options hold only `AAA`, `BBB`, `R1`, `S1`, `S2`; `CCC`, `R2` and `DDD` are refused and not named in the answer                         |
| wrong input                  | end before start, 37 months, `2026-13`, `from[]=x`, a year with `unit=month`, an id without a group: an error on the field, never a 500 |
| validation on a direct visit | an invalid address opens the page with the default range and the errors, no redirect loop                                               |
| empty system                 | 200, no figures                                                                                                                         |

- [ ] **Step 1: Write the tests; run them.** Expected: FAIL, route missing.
- [ ] **Step 2: Install** `recharts` and add the shadcn chart component. Load the `dataviz` skill; choose and check the theme colours for light and dark.
- [ ] **Step 3: Implement** controller, request, gates and page as drawn in the design.
- [ ] **Step 4: Run** the full tests on both databases, `npm run check:fix`, `npm run types:check`, `npm run build`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: add analysis page`

### Task 3: Compare page

**Files:** create `app/Http/Controllers/Analysis/CompareController.php`, `app/Http/Requests/Analysis/CompareRequest.php`, `resources/js/pages/analysis/compare.tsx`. Test: `tests/Feature/Analysis/ComparePageTest.php`.

**Interfaces — Consumes:** `ReportFigures`, `BranchOptions`, `ReadsAnalysisRange`, the charts. **Produces:** `GET /compare?group=branch&ids[]=1&ids[]=2&unit=…&from=…&to=…` → `compare.index`; props `range`, `group`, `options`, `limits`, `series` (list of `id`, `name`, `figures`, in the chosen order; empty without a choice).

| Test                   | Assertion                                                                                                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| two branches           | `AAA` and `CCC`, Nov 2025 to Jan 2026: totals 6,000,000.00 / 6,000,000.00 / 6,000,000.05 and 3,300,000.00 / null / 3,500,000.00 |
| two regions            | R1 and R2 per year 2025: active 73 and 30, total 14,200,000.00 and 3,300,000.00                                                 |
| number                 | one, five and duplicate choices: an error on `ids`; without any choice: the page with an empty list                             |
| access                 | Admin and Owner 200; Approver and branch user 403                                                                               |
| foreign id             | an owner with `AAA` and `CCC`: refused, `CCC` is not named                                                                      |
| owner without branches | 200, empty options, no error                                                                                                    |

- [ ] **Step 1: Write the tests; run them.** Expected: FAIL.
- [ ] **Step 2: Implement.** A choice keeps its colour in all charts. Subjects and education levels use one bar per choice for the last period with data of any choice; the table lists all periods.
- [ ] **Step 3: Run** all checks as in Task 2. Expected: PASS.
- [ ] **Step 4: Commit** `feat: compare branches, regions and sub-regions`

### Task 4: Rankings page

**Files:** create `app/Support/Analysis/BranchRanking.php`, `app/Http/Controllers/Analysis/RankingController.php`, `app/Http/Requests/Analysis/RankingRequest.php`, `resources/js/pages/analysis/rankings.tsx`. Test: `tests/Feature/Analysis/RankingPageTest.php`.

**Interfaces — Consumes:** `countedFor`, `AnalysisRange`, the charts. **Produces:**

- `BranchRanking::for(User $user, AnalysisRange $period, bool $isTop): array` with `participants`, `revenue` (list of `branch` {`code`, `name`}, `registration`, `course`, `total`, `royalty`, `months`), `students` (list of `branch`, `active`, `new`, `on_leave`, `leaving`, `months`), and `subjects` and `education_levels` of the branches in `students` (`name`, `counts` by branch code). At most five entries.
- `GET /rankings?order=top|bottom&unit=month|year&period=2025-11` → `rankings.index`. Without a period: the newest month with a counted report, otherwise the current month.

| Test           | Assertion                                                                                                                     |
| -------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| 2025, top      | revenue `AAA` 12,000,000.00 (2 months), `CCC` 3,300,000.00 (1), `BBB` 2,200,000.00 (1); students `AAA` 53, `CCC` 30, `BBB` 20 |
| 2025, bottom   | the same in reverse; participants 3                                                                                           |
| active only    | a branch with active 40, leaving 60 ranks below one with active 50, leaving 0                                                 |
| more than five | seven branches: five shown, participants 7                                                                                    |
| equal values   | ordered by branch code, for top and for bottom                                                                                |
| not counted    | `DDD` and the submitted report never appear                                                                                   |
| access         | Admin, Owner, Approver 200; branch user 403; owner O sees only `AAA` and `BBB`                                                |
| default        | opens with Jan 2026; empty system: 200 with a message                                                                         |

- [ ] **Step 1: Write the tests; run them.** Expected: FAIL.
- [ ] **Step 2: Implement.** Rank in SQL on exact values. Per year, students use each branch's newest month, as in Task 1; share that code.
- [ ] **Step 3: Run** all checks as in Task 2. Expected: PASS.
- [ ] **Step 4: Commit** `feat: add branch rankings`

### Task 5: Missing reports page

**Files:** create `app/Http/Controllers/Analysis/MissingReportController.php`, `resources/js/pages/analysis/missing-reports.tsx`. Test: `tests/Feature/Analysis/MissingReportPageTest.php`.

**Interfaces — Consumes:** `TableQuery`, `DataTable`, `ReportPartType::label()`, `ReportMonths`. **Produces:** `GET /missing-reports?period=2026-01&filter[state]=draft` → `missing-reports.index`; rows `id`, `code`, `name`, `owner`, `state` (`not_started`, `draft`), `report_id` (null when not started), `missing_parts` (list of part types).

| Test                  | Assertion                                                            |
| --------------------- | -------------------------------------------------------------------- |
| sample, Dec 2025      | only `CCC`, not started, all six parts missing                       |
| sample, Jan 2026      | nothing: `BBB` is submitted, `DDD` is inactive                       |
| draft with two parts  | listed as draft with the other four parts and a link to the report   |
| complete draft        | listed as draft with no missing parts ("Only needs to be submitted") |
| search, state, sort   | by branch code, name and owner; both states; by code and name        |
| access                | Admin and Approver 200; Owner and branch user 403                    |
| wrong month, no month | falls back to the current month                                      |
| empty system          | 200, an empty table with a message                                   |
| number of queries     | the same for 3 and for 12 branches                                   |

- [ ] **Step 1: Write the tests; run them.** Expected: FAIL.
- [ ] **Step 2: Implement** as a query on `branches` with the report of the month; extend `TableQuery` only if a filter on a calculated state needs it.
- [ ] **Step 3: Run** all checks as in Task 2. Expected: PASS.
- [ ] **Step 4: Commit** `feat: list branches with missing reports`

### Task 6: Dashboard map

**Files:** create `app/Http/Controllers/DashboardController.php`, `resources/js/components/branch-map.tsx`; modify `resources/js/pages/dashboard.tsx`, `routes/web.php`, `package.json`. Test: `tests/Feature/DashboardTest.php` (extend).

**Interfaces — Produces:** prop `branches`: list of `id`, `code`, `name`, `region`, `latitude`, `longitude` (numbers or null) of active branches visible to the user.

| Test                                 | Assertion                                                                                    |
| ------------------------------------ | -------------------------------------------------------------------------------------------- |
| per role                             | Admin and Approver: `AAA`, `BBB`, `CCC`; owner O: `AAA`, `BBB`; branch user: own branch only |
| inactive                             | `DDD` never appears                                                                          |
| no position                          | a branch without coordinates is in the list with null values                                 |
| empty system, owner without branches | 200, an empty list                                                                           |

- [ ] **Step 1: Write the tests; run them.** Expected: FAIL, prop missing.
- [ ] **Step 2: Implement.** Install the map packages. Load the map only in the browser and only on this page. Fit the view to the markers, limit the zoom for a single branch, and use all of Indonesia without markers. Show the OpenStreetMap attribution. Bundle the marker pictures. Names are rendered by React, never as HTML text.
- [ ] **Step 3: Run** all checks as in Task 2. Expected: PASS.
- [ ] **Step 4: Commit** `feat: show branches on a map`

### Task 7: Printing and full check

**Files:** `resources/js/components/print-button.tsx`; modify `resources/css/app.css`, the four analysis pages, `database/seeders/LocalDevelopmentSeeder.php`, `CLAUDE.md` (current state).

- [ ] **Step 1: Build printing** as described in the design. The seeder gets approved reports of the last 14 months for all its branches.
- [ ] **Step 2: Run** `composer ci:check` and the full tests on Postgres. Expected: PASS.
- [ ] **Step 3: Check the speed** on the private Postgres with 100 branches, 72 months, 21 subjects and 6 education levels, all approved. Every page answers within one second: Analysis with 36 months and with all years, Compare with four regions, Rankings per year, Missing reports. Note the times in the ledger.
- [ ] **Step 4: Use the app in the browser** on the private Postgres, never on the user's database:
    1. Admin: every page, per month and per year, with each kind of filter; compare the sample's figures with the tables above.
    2. Owner, Approver, branch user: menu, pages, and an address with a foreign id.
    3. A range with gaps, and one over three calendar years.
    4. 375 px and desktop, light and dark, both languages; long subject names; four choices in Compare.
    5. Keyboard only: filters and map markers.
    6. The map with OpenStreetMap blocked.
    7. Print preview of each page, from dark mode.
- [ ] **Step 5: Fix** what is found, each with a failing test first where a test can catch it.
- [ ] **Step 6: Commit** `feat: print analysis pages`

After Task 7, a fresh reviewer checks the whole branch against this plan, the design and the Review Focus. Important findings are fixed in one pass. Merging waits for the project owner.
