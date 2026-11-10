# Dev Team → Deployment Team: Response to v1.2.5 Post-Deploy Follow-up Note

**From:** Amjad (Dev Team)  
**To:** Siddique / Deployment Team  
**Re:** Response to `POST-DEPLOY_FOLLOWUP_v1.2.5 by Deployment Team.md`  
**Related Release:** `v1.2.5` & Next Patch Release (`v1.2.6`)  
**Date:** 2026-10-13  

---

## 1. Executive Summary

Thank you Siddique for the swift response, detailed root cause analysis, and production stabilization following the `v1.2.5` deployment.

We acknowledge and fully support all manual SQL operations run on production. All requested code changes, database migrations, and SQL merge scripts have been prepared and tested.

Below are the detailed responses, approvals, and instructions for each item raised in your follow-up note.

---

## 2. Response to Item 8: Complaint Types Printing "N/A"

### 2.1 Code Fix Implemented (`withTrashed()` on `complaintTitle`)
In `app/Models/Complaint.php`, we have added `->withTrashed()` to the `complaintTitle` relation:
```php
public function complaintTitle(): BelongsTo
{
    return $this->belongsTo(ComplaintTitle::class, 'complaint_title_id', 'id')->withTrashed();
}
```
**Effect:** Historical complaints will now permanently retain and display their original title name on lists and thermal print slips, even if a complaint title is archived or soft-deleted in the future.

---

### 2.2 Merging Duplicate `WELDING WORK` (Category 1: id 23 vs id 150)
On production, `WELDING WORK` currently exists under two IDs:
- **`id = 23`** (Original restored record, linked to 241 historical complaints)
- **`id = 150`** (Newer active record created as duplicate)

To cleanly merge them into the canonical record (`id = 23`), please execute the following SQL in phpMyAdmin:

```sql
-- Step 1: Re-point any complaints assigned to duplicate id 150 to original id 23
UPDATE complaints 
SET complaint_title_id = 23 
WHERE complaint_title_id = 150;

-- Step 2: Remove the redundant duplicate record
DELETE FROM complaint_titles 
WHERE id = 150;
```
*Note: Since id 23 is already active (`deleted_at IS NULL`), it will remain the single, canonical `WELDING WORK` title for both past complaints and future dropdown selections.*

---

### 2.3 Confirmation on 4 Unused Restored Types
We confirm that the following 4 restored titles have zero associated complaints and can safely be deleted or disabled by the client/admin through `/admin/complaint-titles`:
- `id: 113` (`WATER`)
- `id: 134` (`Round Block`)
- `id: 135` (`15502`)
- `id: 22` (`Shelf / Rack`)

---

## 3. Response to Item 9: Feedback 500 Error & Rating ENUMs

### 3.1 Approval of Planned Production SQL
**Your proposed SQL is 100% APPROVED and safe to run immediately.** 

To also resolve the `client_id` strict-mode mismatch in the same step, we recommend running this combined script:

```sql
-- 1. Extend ENUM values to include 'satisfied' and 'fair'
ALTER TABLE `complaint_feedbacks`
  MODIFY `overall_rating`     ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `service_quality`    ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `response_time`      ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `resolution_quality` ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL,
  MODIFY `staff_behavior`     ENUM('excellent','good','average','poor','satisfied','fair') NULL DEFAULT NULL;

-- 2. Make client_id nullable (prevents strict-mode issues since code does not pass client_id)
ALTER TABLE `complaint_feedbacks` 
  MODIFY `client_id` BIGINT UNSIGNED NULL DEFAULT NULL;

-- 3. Backfill text ratings where empty string was stored but rating_score exists
UPDATE `complaint_feedbacks` SET `overall_rating` = 'satisfied' WHERE (`overall_rating` = '' OR `overall_rating` IS NULL) AND `rating_score` = 3;
UPDATE `complaint_feedbacks` SET `overall_rating` = 'fair'      WHERE (`overall_rating` = '' OR `overall_rating` IS NULL) AND `rating_score` = 2;
```

---

### 3.2 Repository Migration Synchronized
To ensure complete synchronization between the repository and production, the primary migration has been updated in the codebase:
- **Migration:** `database/migrations/2025_11_02_000000_create_complaint_feedbacks_table.php`
- Includes `submitted_by` (`VARCHAR(255) NULL`)
- Modifies all 5 rating ENUM columns to support `good`, `satisfied`, `poor`, `excellent`, `average`, `fair`
- Sets `client_id` to nullable

---

### 3.3 Code Resilience Improvements
In addition to the database patch, we have hardened the application code:
1. **`app/Models/ComplaintFeedback.php`:** Added `client_id` to `$fillable`.
2. **`app/Http/Controllers/Admin/DashboardController.php`:** Updated feedback queries (`good_feedback` / `bad_feedback`) to fallback to `rating_score` if the text rating string is blank.
3. **`app/Http/Controllers/Admin/FeedbackController.php`:** Updated feedback listing filters to seamlessly match on both string ENUMs and numeric rating scores.
4. **`resources/views/admin/feedbacks/create.blade.php` & `edit.blade.php`:** Updated title display from `$complaint->title` to `$complaint->getTitleDisplayAttribute()` so complaint types never display "N/A".
5. **`app/Models/Complaint.php`:** Added `getTitleAttribute()` accessor so any view accessing `$complaint->title` automatically resolves the title from `complaintTitle`.

---

## 4. Response to Item 10: DB Backup Complaint Types Table Name

Regarding the client report that complaint types were not found in the backup file:
- In the CMS database architecture, Complaint Types are stored in the table named **`complaint_titles`** (categorized under `complaint_categories`).
- The `BackupController@download` tool queries `SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'` and exports all tables alphabetically.
- All complaint type records are fully dumped inside the backup under the section:
  ```sql
  -- Table structure for table `complaint_titles`
  ...
  -- Dumping data for table `complaint_titles` (X rows)
  ```
- Please guide the client to search for **`complaint_titles`** in their SQL viewer / text editor rather than `complaint_types`.

---

## 5. Summary of Changes on `Amjad_branch`

| File | Change |
|---|---|
| `app/Models/Complaint.php` | Added `->withTrashed()` to `complaintTitle` & added `getTitleAttribute` accessor |
| `app/Models/ComplaintFeedback.php` | Added `client_id` to `$fillable` |
| `app/Http/Controllers/Admin/DashboardController.php` | Added `rating_score` fallback for good/bad feedback aggregation |
| `app/Http/Controllers/Admin/FeedbackController.php` | Added dual-match on rating string & numeric score in filters |
| `resources/views/admin/feedbacks/create.blade.php` | Fixed title display using `getTitleDisplayAttribute()` |
| `resources/views/admin/feedbacks/edit.blade.php` | Fixed title display using `getTitleDisplayAttribute()` |
| `database/migrations/2025_11_02_000000_create_complaint_feedbacks_table.php` | Schema updated with `submitted_by`, ENUMs, and nullable `client_id` |
| `Hand-Offs by Dev Team/POST-DEPLOY_RESPONSE_v1.2.5.md` | This official response document |
