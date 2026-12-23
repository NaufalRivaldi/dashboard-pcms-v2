# Phase 2: master data and users, design

Date: 2026-12-23. Status: approved 2026-12-23.

This is the detailed design of Phase 2 of `2026-12-23-pcms-rebuild-design.md` (the main design). Its rules still apply: roles, languages, the shared table, no deletion of records in use.

Decisions are marked **[Agreed]** (chosen by the project owner) or **[Call]** (made by the author, open to correction).

## 1. Intent

An Admin can manage every master table and every user without a programmer or direct database access. Phase 3 fills these tables with the old data and Phase 4 validates uploads against them, so their rules must be right first.

**In:** regions (exists), sub-regions, branches, subjects with other spellings, education levels, users.

**Out:** importing the old data, reading upload files, reports, and any history of who changed what.

**What would make this a failure**

- A user ends up with access to a branch that is not theirs.
- The last Admin locks everyone out.
- Renaming a subject silently breaks the uploads of the branches.

## 2. What the old data shows

| Finding                                                                          | Consequence                                                           |
| -------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| 1 category exists, named `-`. No report or chart uses it                         | Categories are dropped **[Agreed]**                                   |
| 150 users: 4 Admins, 35 Owners, 3 Approvers, 108 branch users                    | One list with role and status filters is enough                       |
| All 103 branches have a region, sub-region and owner; 20 have no coordinates     | The first three are required on the form, coordinates are optional    |
| 28 owners have 1 to 27 branches; 7 owners have none                              | An owner without a branch is allowed                                  |
| 7 branches have more than one user                                               | Several users per branch are allowed                                  |
| 2 branch users have no branch                                                    | They see nothing; the next edit requires a branch                     |
| No branch, subject or region is inactive. User deletion was already switched off | Users are only deactivated                                            |
| Creating a user or resetting a password always sets the same fixed password      | Random temporary passwords                                            |
| The accepted spellings of subjects are a list in the code                        | The spellings move to the database, editable by an Admin **[Agreed]** |

## 3. Approaches considered

**A. Separate screens on shared parts. [Call]** Each table has its own small controller, request and page. The parts that repeat (permission rules, deleting safely, opening dialogs, the code-and-name form) exist once. Trade-off: a few more files, each easy to read and change.

**B. One generic "master data" screen driven by configuration.** Fewer files, but branches, subjects and users each need exceptions, and the configuration becomes its own small language. Rejected.

**C. An admin package such as Filament.** Fastest to build, but brings a second frontend next to the agreed starter kit. Rejected.

## 4. Database changes

- `categories` and `subjects.category_id` are removed from the main design.
- `subjects`: `name` (unique), `is_active`.
- `subject_aliases` (new): `subject_id` (deleted with its subject), `name` (unique).
- `education_levels`: `name` (unique), `color` (nullable, `#rrggbb`), `sort_order` (unsigned small integer).

Subject names, other spellings and education levels are stored in one cleaned form: upper case, no leading `#`, hyphens as spaces, single spaces. This is the old app's rule. Phase 4 cleans file contents with the same code before comparing.

## 5. Screens

The sidebar gets two groups, both for Admins only:

```text
Master data            Administration
  Branches               Users
  Regions
  Sub-regions
  Subjects
  Education levels
```

| Screen           | Columns                                                 | Search                | Filters        | Form fields                                                        |
| ---------------- | ------------------------------------------------------- | --------------------- | -------------- | ------------------------------------------------------------------ |
| Branches         | code, name, region, sub-region, owner, status           | code, name            | region, status | code, name, region, sub-region, owner, latitude, longitude, active |
| Regions          | code, name, status                                      | code, name            | status         | code, name, active                                                 |
| Sub-regions      | code, name, status                                      | code, name            | status         | code, name, active                                                 |
| Subjects         | name, other spellings, status                           | name, other spellings | status         | name, other spellings (one per line), active                       |
| Education levels | order, name, color                                      | name                  | none           | name, color, order                                                 |
| Users            | name, username, email, role, branch or branches, status | name, username, email | role, status   | name, username, email, role, branch (branch users only), active    |

- Every form opens in a dialog, also the larger ones. The main design suggested separate pages for those. A dialog keeps the search, filters and page of the list, and eight fields fit in two columns. **[Call]**
- An owner's row shows the number of branches; a branch user's row shows the branch name.
- Dropdowns offer active records only. A record that was deactivated later stays selected where it is already used, marked `(inactive)`, and does not block saving. **[Call]**
- Long dropdowns, such as 103 branches, jump to an item when the user types its first letters. This needs no package. **[Call]**

## 6. Rules for master data

- **Deleting** works only when nothing refers to the record. The database decides this, not a check per screen, so tables added in later phases are covered automatically. Otherwise the user is told to deactivate the record. Education levels have no status, so there the message only says it is in use.
- **Deactivating** a region, sub-region, branch or subject is always allowed. It only stops the record from being chosen for something new. What an inactive branch or subject means for reports is decided in Phase 4 and 6.
- **Branch codes** are letters and digits, stored in upper case. The form warns that upload file names start with this code.
- **Coordinates**: both or neither, within valid ranges. A decimal comma is accepted.
- **Subject names and spellings** share one set: a name or spelling can belong to one subject only. The error names the other subject.
- **Renaming a subject** adds the old name to its spellings, so files with the old name keep working. The Admin can remove it. **[Call]**
- Schedule suffixes such as `WEEKEND` stay in the code. They are a file rule, not a spelling, and belong to Phase 4.

## 7. Rules for users

- **Role and branch**: a branch user must have a branch. Every other role has none, and changing the role clears it.
- **Changing an Owner to another role** is refused while they still own branches. The message says how many. Give those branches another owner first. **[Call]**
- **Usernames** are stored in lower case: 3 to 50 letters, digits, dots, hyphens or underscores. An existing username that breaks this rule may stay until it is changed, because some old usernames do. **[Call]**
- **Own account**: an Admin cannot change their own role, deactivate themselves or reset their own access here. This also guarantees that there is always one active Admin. **[Call]**
- **No deleting.** Users are deactivated, because reports refer to them. An open session of a deactivated user ends at the next click, as in Phase 1. Reactivating works the same way.
- **Language** of a new user is Indonesian. Users change it themselves.

### Temporary passwords **[Agreed]**

- Creating a user, or choosing `Reset access`, makes a random temporary password of 12 characters without look-alikes (`0`/`O`, `1`/`l`/`I`).
- It is shown once, in a dialog with the username and a copy button. After closing, nobody can see it again; the Admin resets again if it was lost.
- The user must choose their own password at first login.
- `Reset access` also removes two-factor sign-in and all passkeys, because it is the way back in for someone who lost their phone. The confirmation says so. **[Call]**
- The old password stops working at once. Sessions that are still open are signed out at the next click. This holds for every password change: other devices are signed out, the current one stays signed in.
- The password is never logged or stored in the user record as text. Between saving and showing it, it passes through the Admin's own session for one request and is then gone.

## 8. Permissions

Admins only, for every screen and action. Other roles get a 403 and do not see the menu. Users have their own ability, separate from master data, so the two can be split later without touching the pages.

## 9. Tests and completion

Tests cover, for every screen: access per role, create, edit, validation, refused and allowed deletion, search and filters. In addition: spelling conflicts, renaming, inactive choices, role and branch combinations, the own-account rules, temporary passwords, and that a reset user can sign in and must change the password.

Phase 2 is done when these pass, `composer ci:check` is clean, and every screen has been used in the browser on desktop and phone widths, in both languages. It also needs a run on MySQL, which Phase 1 still lacks.

## 10. Effects on later phases

- **Phase 3** no longer moves categories. It stores the old synonyms (`TEORI MUSIK`, `VOKAL`, `SASOPHONE`) as spellings.
- **Phase 4** looks up subjects by name or spelling, and cleans names with the code built here.
