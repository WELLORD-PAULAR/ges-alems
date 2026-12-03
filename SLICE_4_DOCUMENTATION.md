# Slice 4 — Enrollment Verification

## Development and Verification Report

**Project:** GES-ALEMS
**Repository:** `WELLORD-PAULAR/ges-alems`
**Branch:** `slice-4-verification` (built on `slice-8-assignments`)
**Lane:** C
**Date:** November 30, 2026
**Status:** Development complete. Automated checks, the manual click-through and the parity check are pending (see section 9).

---

## 1. Overview

Slice 4 gives teachers and admins the enrollment verification screens:

1. **The list** (`/verification`): every enrollment, with status tabs and counts, filters, search, sorting and paging.
2. **The edit form** (`/verification/{id}/edit`): one form that edits every part of an enrollment (the student, the enrollment, and the address, parents, medical and special-needs records) and, for admins, the verification status.

It replaces the old `forms/verify` page. It is the largest slice in Lane C and the one that depended on a team decision: which status changes are allowed. That decision is recorded in section 4.

It adds one table, `audit_logs`, which records every status change. That table belongs to Lane A's schema and is tracked in section 11.

## 2. Implemented Features

### The list (teachers and admins)

- Seven status tabs (Processing, Verified, Rejected, Withdrawn, Transferred In, Transferred Out, Dropped), each with a count, plus an "All" tab with the total.
- Filters for grade, school year and sex. The school years offered are the ones present in the data, newest first.
- Search by name or LRN. Every word must match, in any order, so "ana cruz" and "cruz ana" find the same student. Search characters `%` and `_` are ignored, not treated as wildcards.
- Sorting on any column: name, LRN, sex, birth date, grade, school year and status, in either direction. Grade sorts in school order with Kindergarten first.
- Paging at 25 per page.
- The tab counts follow the other filters (grade, school year, sex and search), but not the chosen tab, so they always add up to what the filters would show with no tab chosen.
- Unknown filter or sort values are ignored instead of breaking the page.

### The edit form (teachers and admins)

- One page with six sections: personal information, enrollment details, address, parents and guardian, medical information, and special needs.
- One Save writes all of them in a single database transaction. Either every group is saved or none is.
- A group that is sent replaces that group, so a blank value clears the field. (The old app skipped blank values, so a field could never be emptied.) A group that is not sent is left alone.
- A missing address, parents, medical or special-needs record is created when its group has something in it. An empty group does not create an empty record.
- Lists (learning modality, medical conditions, chronic conditions, diagnosis, manifestations) are stored as lists. Yes/no answers are stored as true or false.
- A value that an old record already holds, but that is not on the current list of choices, is offered as an extra choice for that record. It is accepted and kept on save, so editing an old record neither fails nor silently drops the value.
- The old stored value `TUBERCOLOSIS` is kept, with the label corrected to "Tuberculosis".
- A "Recent changes" panel shows the last ten recorded changes for the enrollment.

### Validation rules

- Student: last and first name required (up to 50 characters); middle name, extension, place of birth and PSA number optional; birth date a real date that is not in the future; sex one of the two values; mother tongue, religion and indigenous group must exist.
- Enrollment: grade level required (Kindergarten to Grade 6); school year required in `YYYY-YYYY` form with consecutive years; LRN digits only, up to 12; learning classification and modality from the list; school ID digits only, up to 10.
- A student cannot have two enrollments in the same school year. Keeping the enrollment's own school year is not a clash.
- Every other field has a length limit, and every dropdown or checkbox must hold a listed (or already stored) value.

### Changing a status

- Only an admin can change a status. A teacher who sends a status change by hand is refused with an error, and nothing is saved.
- A status can only change along the paths in section 4. A disallowed change is refused with a message that lists the allowed next statuses.
- Saving with the same status, or a blank status, is not a change.
- An unknown status is an error. (The old app ignored it silently.)
- Anything that only needs to change a status, such as a one-click Verify or Reject button, uses `EnrollmentUpdater::changeStatus()`. It follows the same rules and writes the same audit entry as the edit form, and throws `StatusChangeNotAllowed` (with a message ready to show) when the change is not allowed.

### What a change does to the section

- A student who becomes **Withdrawn, Dropped or Transferred Out** loses their section (agreed with the team).
- A student whose **grade level or school year changes** loses a section that no longer fits it.
- The section stays cleared if the student later comes back. They have to be sectioned again.
- Both cases are written to the audit log, including the name of the section that was cleared.

### The audit log

- Every status change is recorded: who made it, which enrollment, the old and new status, and when.
- Clearing a section because the grade or school year changed is recorded as its own entry.
- An entry keeps the actor's and the student's names, so it still reads correctly after the account or the enrollment has been deleted.
- Edits to other details are not logged. Only status changes and section clearing, as the checklist asks.

### Access control

- All three routes require a logged-in teacher or admin. Guests are redirected to login.
- The edit page for a teacher shows the status as read-only text, with no status choices.
- The sidebar shows the "Verification" link to teachers and admins.

### Reusable additions

- `VerificationStatus::releasesSection()`: which statuses mean the student has left.
- `App\Services\EnrollmentUpdater`: saves a whole enrollment (`update()`), changes only a status (`changeStatus()`), clears sections and writes the audit log. `statusChangeProblem()` is the one place that decides whether a status change is allowed, and the edit form and `changeStatus()` both ask it.
- `App\Exceptions\StatusChangeNotAllowed`: thrown by `changeStatus()` when the change is not allowed.
- `App\Support\EnrollmentOptions`: the choice lists for the form, in one place for both the page and the validation.
- `AuditLog` model and factory, for the new table.

## 3. Routes

All routes are defined in `routes/verification.php`, required from `routes/web.php`, under `auth` + `role:admin,teacher`.

| Method | URI                               | Name                  | Action                    |
| ------ | --------------------------------- | --------------------- | ------------------------- |
| GET    | `/verification`                   | `verification.index`  | The list                  |
| GET    | `/verification/{enrollment}/edit` | `verification.edit`   | The edit form             |
| PUT    | `/verification/{enrollment}`      | `verification.update` | Save the whole enrollment |

The list accepts the query parameters `status`, `grade`, `school_year`, `sex`, `q`, `sort`, `dir` and `page`.

## 4. Allowed Status Changes

Agreed with the team for this slice. A student can always be saved without changing their status.

| From ↓ / To →       | Processing | Verified | Rejected | Withdrawn | Transferred In | Transferred Out | Dropped |
| ------------------- | ---------- | -------- | -------- | --------- | -------------- | --------------- | ------- |
| **Processing**      | –          | ✓        | ✓        | ✓         | ✓              |                 | ✓       |
| **Verified**        | ✓          | –        |          | ✓         |                | ✓               | ✓       |
| **Rejected**        | ✓          |          | –        | ✓         |                |                 |         |
| **Withdrawn**       | ✓          |          |          | –         |                |                 |         |
| **Transferred In**  | ✓          | ✓        |          | ✓         | –              | ✓               | ✓       |
| **Transferred Out** | ✓          |          |          |           |                | –               |         |
| **Dropped**         | ✓          |          |          |           |                |                 | –       |

Three paths were added to the first draft that was in the code: Verified to Processing (undo a mistaken verification), Processing to Transferred In (so the screen can set it at all) and Transferred In to Processing (so it is never a dead end). The table lives in `VerificationStatus::allowedTransitions()`, and a unit test spells it out in full, so changing it means changing that test on purpose. Whether a given person may make a given change is decided in one place, `EnrollmentUpdater::statusChangeProblem()`, which both the edit form and `changeStatus()` use, so they always give the same answer and the same message.

### Other decisions the team made

- **Pending tab:** the old list had a separate Pending tab (for blank or unknown statuses). There are now seven tabs, and blank or unknown statuses count as Processing.
- **Who can change a status:** admins only. Teachers can still open the page and edit the other details.
- **Audit log table:** added in this slice, on behalf of Lane A.
- **Leaving school:** Withdrawn, Dropped and Transferred Out clear the section.

## 5. Differences From the Old App

Behaviour that matches the old app: teachers and admins can both open the page; the same fields are edited; one save writes every group in a transaction; missing child records are created and existing ones updated; search covers name and LRN; the list sorts by any column.

These behaviours are intentionally different:

| Situation                                       | Old app                                                             | New app                                                         | Reason                                    |
| ----------------------------------------------- | ------------------------------------------------------------------- | --------------------------------------------------------------- | ----------------------------------------- |
| Changing a status                               | Any status to any other; an invalid one silently ignored            | Only the agreed paths; an invalid or disallowed one is an error | The checklist and the team decision       |
| Who can change a status                         | Teachers and admins                                                 | Admins only                                                     | The team decision                         |
| The Pending tab                                 | Eight tabs, including Pending                                       | Seven tabs; blank counts as Processing                          | The team decision                         |
| Loading the list                                | Loaded every enrollment and filtered in the browser, with no paging | Filtered, sorted and paged on the server, 25 per page           | Scales as enrollments grow                |
| Tab counts                                      | Fixed totals for everything                                         | Follow the other filters                                        | Counts that match what you are looking at |
| Blank fields on save                            | Skipped, so a field could never be cleared                          | Cleared                                                         | A blank is a real value                   |
| Checking values                                 | Almost none                                                         | Lengths, formats and choices are validated                      | The checklist                             |
| A student who leaves                            | Kept their section                                                  | Loses it                                                        | The team decision                         |
| A grade or year that no longer fits the section | Nothing happened                                                    | The section is cleared and logged                               | Keeps sections consistent                 |
| Recording who changed a status                  | Not recorded                                                        | Recorded in the audit log                                       | The checklist                             |
| Lists such as medical conditions                | Joined into one comma-separated string                              | Stored as lists                                                 | The Slice 1 schema                        |
| Editing                                         | A pop-up on the list page, loaded in the background                 | A separate edit page                                            | Simpler, and the URL can be shared        |
| The response after saving                       | A JSON message                                                      | Back to the edit page with a message                            | The Inertia way                           |

## 6. Database

One migration was added: `2026_11_27_000000_create_audit_logs_table.php`.

`audit_logs`:

- `id`
- `user_id`: nullable, linked to `users`, set to null if the account is deleted.
- `enrollment_id`: nullable, linked to `enrollments`, set to null if the enrollment is deleted.
- `event`: `enrollment.status_changed` or `enrollment.section_cleared`.
- `old_value`, `new_value`: the status before and after (or the cleared section's name).
- `meta`: JSON with the student's name, the actor's name and email, and the cleared section where there is one.
- `created_at`: set once. A log entry is never edited, so there is no `updated_at`.
- Indexes on `(enrollment_id, created_at)` and on `event`.

Everything else uses the Slice 1 tables: the students, enrollments, address, parents, medical and special-needs records, and the three lookup tables (mother tongue, religion, indigenous group). A student has at most one enrollment per school year, which the database already enforces and the form checks first.

## 7. Important Files

### New

- `app/Http/Controllers/VerificationController.php`
- `app/Http/Requests/Verification/UpdateEnrollmentRequest.php`
- `app/Services/EnrollmentUpdater.php`
- `app/Support/EnrollmentOptions.php`
- `app/Exceptions/StatusChangeNotAllowed.php`
- `app/Models/AuditLog.php` and `database/factories/AuditLogFactory.php`
- `database/migrations/2026_11_27_000000_create_audit_logs_table.php`
- `routes/verification.php`
- `resources/js/pages/verification/Index.vue` and `Edit.vue`
- `tests/Feature/Verification/` (`VerificationListTest.php`, `VerificationUpdateTest.php`, `VerificationStatusChangeTest.php`, `ChangeStatusTest.php` and the shared `Helpers.php`)
- `tests/Unit/VerificationTransitionsTest.php`

### Modified

- `app/Enums/VerificationStatus.php` (the agreed transitions and `releasesSection()`)
- `routes/web.php` (one line requiring `routes/verification.php`)
- `resources/js/components/AppSidebar.vue` (the "Verification" link for teachers and admins)

### Page data

- `verification/Index`: `enrollments` (each with `id`, `name`, `lrn`, `sex`, `birth_date`, `grade_label`, `school_year`, `section` and `status`), `pagination`, `filters`, `statuses` (each with its count), `total`, `grades`, `sexes` and `schoolYears`.
- `verification/Edit`: `enrollment` (with `values` for each of the six groups), `canChangeStatus`, `statusOptions` (the current status plus the ones it can move to, for admins only), `choices`, `grades`, `sexes`, `lookups` and `history`.

## 8. Tests

75 test functions, which run as about 202 cases because several use datasets.

| File                                     | Tests | Cases | What is checked                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| ---------------------------------------- | ----- | ----- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `VerificationListTest.php`               | 16    | 29    | Access. The row contents. Default sort. Status tab counts and filtering. Counts following the other filters. Grade, school year and sex filters. Search by part of a name, in any order, and by LRN. Wildcards ignored. Unknown values ignored. Every column in both directions. Every grade level in school order, Kindergarten first, and the grade-order constant matching the enum. Paging.                                                                                                                               |
| `VerificationUpdateTest.php`             | 20    | 40    | The edit page's data for every group. Teachers get no status choices. Empty values for missing records. Old values offered as choices. Admins and teachers saving details. Clearing fields. Lists. Required fields. Bad values. A real mother tongue. One enrollment per school year. Existing records updated, missing ones created, empty groups not created, groups not sent left alone. Lists, dates and yes/no answers. Choices that are not on the list. Old values saved back. Nothing saved when any part is invalid. |
| `VerificationStatusChangeTest.php`       | 23    | 69    | Teachers cannot change a status. Every agreed change works (one case each). Every other change is refused (one case each), with a message listing what is allowed. Same or blank status. Unknown status. A failed change saves nothing. Leaving clears the section. Other changes keep it. A grade or school-year change clears a section that no longer fits. The audit log: who, what and when; one entry per change; the recent-changes panel; entries outliving a deleted account or enrollment.                          |
| `ChangeStatusTest.php`                   | 11    | 53    | `changeStatus()` on its own: every agreed change works and is logged; every other change is refused with what is allowed and nothing changes; only an admin can use it; the same status does nothing; leaving clears the section and the log says which; other changes keep it; the log names the student and the person; the reason text for each case; the edit form and `changeStatus()` give the same message for the same request; both leave the same kind of log entry.                                                |
| `VerificationTransitionsTest.php` (unit) | 5     | 11    | The allowed-changes table spelled out in full. The three added paths. No status is listed as a move to itself. Every other status can go back to Processing. Which statuses release a section.                                                                                                                                                                                                                                                                                                                                |

## 9. Verification Results

| Check                   | Result                                                                       |
| ----------------------- | ---------------------------------------------------------------------------- |
| `php artisan migrate`   | _not yet recorded_                                                           |
| Slice 4 tests           | _not yet recorded_ (expected about 202)                                      |
| Full test suite         | _not yet recorded_ (expected about 473 with Slices 2, 5, 6, 7 and 8 applied) |
| `npm run build`         | _not yet recorded_                                                           |
| `npm run types:check`   | _not yet recorded_                                                           |
| PHPStan (Slice 4 files) | _not yet recorded_                                                           |
| Pint (Slice 4 files)    | _not yet recorded_                                                           |

### Manual click-through (as admin and as teacher)

- _not yet recorded_: the list as a teacher and as an admin; tabs and counts; filters; search; sorting; paging.
- _not yet recorded_: the edit form as a teacher (status shown as text, details save).
- _not yet recorded_: the edit form as an admin (change a status along an allowed path, see the section cleared when the student leaves, see the entry in "Recent changes").

## 10. Design Decisions

- **Teachers edit details but not status.** This follows the team's decision. It is enforced on the server, not just hidden in the form.
- **The tab counts follow the filters.** The old counts were fixed totals. These add up to what you are looking at.
- **A section stays cleared.** If a student returns to Processing after leaving, they are not put back in their old section.
- **A grade or school-year change clears an unsuitable section** and logs it, so no one ends up in a section for the wrong grade or year.
- **A group that is sent replaces that group.** The form always sends everything, so nothing is lost by accident.
- **Old stored values are never dropped by an edit.** They show as extra choices and are accepted.
- **Editing is a page, not a pop-up.** It is simpler and can be linked to.
- **The audit log covers status changes and section clearing,** as the checklist asks, not every field edit.

## 11. Open Items and Notes for Other Lanes

- **Lane B (tracking): the sectioning `review` action goes around the status rules.** Slice 9's `PUT /admin/sectioning/{enrollment}/review`, in `SectioningController`, sets a student to Verified or Rejected directly. It writes no audit entry and keeps its own copy of the rules. It should call `EnrollmentUpdater::changeStatus()` from this slice instead. That applies the agreed rules, clears the section when a student leaves, and writes the same audit entry as the edit form. A call looks like this:

    ```php
    try {
        $result = $updater->changeStatus($enrollment, VerificationStatus::from($status), $user);
    } catch (StatusChangeNotAllowed $exception) {
        Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

        return back();
    }
    ```

    `$result['status_changed']` is false when the student already had that status, so the toast should say so instead of reporting a change. Lane B's slice should be built after Slice 4 merges, or stacked on it.

- **Lane A (tracking): the `audit_logs` migration is in this slice.** Slice 1 did not create an audit table, and the team agreed it would be added here as an overlook from Lane A. The migration, model and factory are in this PR, so Lane A should review the table design before it merges: the columns, the nullable links set to null on delete, and the indexes. A later change to its shape needs a new migration. The migration's own comment records this.
- **School year helpers (tidy-up for later).** Lane A's `App\Support\SchoolYear` checks the format and normalizes old spellings. The `App\Rules\SchoolYear` validation rule (Slice 8) adds the consecutive-years check, and `SectionRequest` (Slice 5) still has its own copy of that check. They do not clash. A later clean-up could make the rule use the helper for the format check, and make `SectionRequest` use the rule.
- **Parity check.** Unlike Slices 5 to 8, the old verification page can run against the old database dump, because its tables exist there. This is the one slice where a real side-by-side is possible. Compare the status counts, search, sorting, and editing and saving each group, using the differences in section 5.
- **What teachers see.** Teachers see every enrollment on this page, as in the old app. Slices 9 and 10 limit a teacher's other views to their own sections. Confirm with the school that this page should stay open to all.
- **Checklist.** Tick the Slice 4 boxes when the PR is merged.
- **Shared files.** `AppSidebar.vue` and `routes/web.php` are shared with the other slices, so expect small merge conflicts.

## 12. Final Status

Slice 4's implementation is complete and covered by about 202 automated test cases. Once the checks in section 9 pass, the following will be verified:

- Teachers and admins can open the list and edit an enrollment. Only admins can change a status.
- The list's tabs, counts, filters, search, sorting and paging.
- One Save writes every group in one transaction, with blank values clearing fields.
- Only the agreed status changes are allowed, and a leaving student loses their section.
- Every status change is recorded in the audit log and shown in the recent changes.

**Remaining delivery steps:** run the checks, click through as both roles, parity check, pull request (stacked on `slice-8-assignments`), tell Lane A about the audit table, review and merge.

---

_End of Slice 4 documentation report._
