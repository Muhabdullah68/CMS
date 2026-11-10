# Deployment Team to Dev: Follow-up to the v1.2.5 Post-Deploy Note

**From:** Deployment Team (Siddique)
**To:** Amjad (Dev Team)
**Release:** `v1.2.5`, live since 2026-10-12
**Date:** 2026-10-13
**Read with:** `POST-DEPLOY_NOTE_v1.2.5 by Deployment Team.md` (items 1 to 6)

The client reported two faults after the deploy. Both are fixed on production with manual SQL, and the client has confirmed both. Neither statement is in a hand-off, so production now differs from the repo's migrations. This note records what was run and what we need from the next release.

---

## 7. SQL run on production outside a release

| When | Statement | Result |
|---|---|---|
| 12 Oct 2026 | `UPDATE complaint_titles SET deleted_at = NULL WHERE deleted_at IS NOT NULL;` | 24 rows restored |
| 12/13 Oct 2026 | ``ALTER TABLE `complaint_feedbacks` ADD COLUMN IF NOT EXISTS `submitted_by` VARCHAR(255) NULL;`` | Column added |
| Planned | Rating list change and backfill, see item 9 | Not run yet |

A list of the 24 restored rows (id, title, `deleted_at`) was exported before the update and is kept on our side.

## 8. Complaint types printing "N/A"

**What happened.** 24 complaint types were soft-deleted, 21 of them on 2026-10-02 within twenty minutes. `Complaint::complaintTitle()` is a plain `belongsTo`, so every complaint linked to one of them showed "N/A" on the list and the print slip. Before v1.2.5 the registration dropdown still offered the deleted types, so operators kept choosing them. The management screen showed 128 types while the table held 152.

**Scale.** 20 of the 24 types are in use, on 1,233 complaints. The largest are Toilet Shower (257), Welding Work (241), Socket (174), Waste Pipe (129) and Water Air Lock (118).

**Requests**

1. Add `withTrashed()` to `Complaint::complaintTitle()`, the same treatment v1.2.5 gave the `Spare` relations. A deleted type would then leave the dropdown while old complaints keep their type name. Until this ships, deleting any type that is in use brings the "N/A" back.
2. The v1.2.5 hand-off said "Database change: None" and the data patch arrived separately after the deploy. Any SQL the release depends on, including data repair, belongs in section 3 of the hand-off.
3. `WELDING WORK` now exists twice under category 1: id 23 (restored, 241 complaints) and id 150 (active). Please advise how to merge them. We have not touched either.

Four restored types have no complaints and are safe for the client to delete: ids 113 (`WATER`), 134 (`Round Block`), 135 (`15502`) and 22 (`Shelf / Rack`).

## 9. Feedback returning 500

**Error in `laravel.log`:** `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'submitted_by'` on insert into `complaint_feedbacks`.

**Cause.** The `ComplaintFeedback` model and two write paths use `submitted_by`: `Frontend\HomeController::submitFeedback()` and the feedback endpoint in `Api\ComplaintApiController`. The only migration for the table, `2025_11_02_000000_create_complaint_feedbacks_table.php`, does not create that column and no later migration adds it. The public form and the mobile app endpoint therefore failed on every submission. The code is identical in `v1.2.4`, so this was not introduced by `v1.2.5`.

**Fixed** by adding the column (item 7).

**Still mismatched between the code and the table**

| Point | Table on production | Code in `v1.2.5` | Effect today |
|---|---|---|---|
| Rating values | `enum('excellent','good','average','poor')` on `overall_rating` and the four sub-rating columns | Validates `excellent, good, satisfied, fair, poor` in the public form, the API and the admin form | `satisfied` and `fair` are stored as an empty string with no error |
| `client_id` | `NOT NULL`, no default | Never set, not in `$fillable` | Stored as `0` |
| `'strict' => false` in `config/database.php` | | | This is why neither point raises an error |

`rating_score` is stored correctly (3 and 2) and the model accessors fall back to it, so the feedback screens and the API show the right label. Two places read the text column and miss these rows:

- `Admin\DashboardController`, the `good_feedback` and `bad_feedback` sums. A 3-star or 2-star feedback is counted in `total_feedback` and in neither group.
- The rating filter on the admin feedback list.

**Planned on production.** Two values appended to the end of each list, so existing rows are not touched, then a backfill of the text label from the score.

```sql
ALTER TABLE `complaint_feedbacks`
  MODIFY `overall_rating`     ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `service_quality`    ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `response_time`      ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `resolution_quality` ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `staff_behavior`     ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL;

UPDATE `complaint_feedbacks` SET `overall_rating` = 'satisfied' WHERE `overall_rating` = '' AND `rating_score` = 3;
UPDATE `complaint_feedbacks` SET `overall_rating` = 'fair'      WHERE `overall_rating` = '' AND `rating_score` = 2;
```

**Requests**

1. Ship a migration in the next release so the repo matches production: `submitted_by`, the two extra rating values, and a decision on `client_id` (nullable, or dropped if it is unused).
2. Put the same change in the hand-off as idempotent manual SQL. We apply SQL through phpMyAdmin and do not run `artisan migrate` on this server.
3. Please tell us if you see a problem with the planned SQL above before we run it.

**Current columns of `complaint_feedbacks` on production**

| Column | Type | Null | Default |
|---|---|---|---|
| `id` | bigint unsigned, primary key | No | auto increment |
| `complaint_id` | bigint unsigned, indexed | No | |
| `client_id` | bigint unsigned | No | |
| `entered_by` | bigint unsigned | Yes | NULL |
| `house_id` | bigint unsigned | Yes | NULL |
| `overall_rating` | enum('excellent','good','average','poor') | Yes | NULL |
| `rating_score` | int | Yes | NULL |
| `service_quality` | enum('excellent','good','average','poor') | Yes | NULL |
| `response_time` | enum('excellent','good','average','poor') | Yes | NULL |
| `resolution_quality` | enum('excellent','good','average','poor') | Yes | NULL |
| `staff_behavior` | enum('excellent','good','average','poor') | Yes | NULL |
| `comments` | text | Yes | NULL |
| `remarks` | text | Yes | NULL |
| `feedback_date` | timestamp | Yes | NULL |
| `entered_at` | timestamp | No | current_timestamp() |
| `created_at` | timestamp | Yes | NULL |
| `updated_at` | timestamp | Yes | NULL |
| `deleted_at` | timestamp | Yes | NULL |
| `submitted_by` | varchar(255) | Yes | NULL |

## 10. Open on our side

The client could not find complaint types in a file downloaded with the DB Backup button. We have not verified this yet. We will check that a downloaded file ends with the `-- Dump completed` line and contains `complaint_titles`, and report the result. It relates to item 6 of the first note.
