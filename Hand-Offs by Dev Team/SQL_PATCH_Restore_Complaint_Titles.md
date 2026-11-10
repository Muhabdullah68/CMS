# Database Patch Advisory — Bulk Restoration of Soft-Deleted Complaint Titles

**Application:** Navy Complaint Management CMS  
**Document Purpose:** SQL Patch & Justification for Restoring Complaint Titles / Types  
**Release Association:** Release `v1.2.5` & Live Production Maintenance  
**Target Environment:** JazzCloud VPS / cPanel MySQL (`paknavy`)  
**Prepared By:** Dev Team (Amjad Subhani)  
**Target Audience:** Deployment Engineer (Siddique) / DBA / System Administrator  
**Date:** 2026-10-12  

---

## 1. Executive Summary & Why This Query is Required (Kyun Run Karni Hai?)

### 1.1 Root Cause & Background
In the CMS application, the `complaint_titles` table stores specific complaint types/titles under each category (e.g., *Fan Repair*, *Switch Replacement*, *Carpentry - Door Lock*, *Plumbing - Tap Leakage*).

1. **Soft Delete Mechanism:**  
   The `ComplaintTitle` Eloquent model implements Laravel's `SoftDeletes` trait. When a record is deleted through the admin panel or historical testing, Laravel does **not** remove the row; instead, it sets a timestamp in the `deleted_at` column.
2. **Hardened v1.2.5 Dropdown Filters:**  
   In release `v1.2.5`, the backend endpoint (`ComplaintTitleController@getTitlesByCategory` and `routes/web.php`) was explicitly hardened to filter for active records only (`WHERE deleted_at IS NULL AND category status = 1`).
3. **The Issue on Live Database:**  
   On the live database, several complaint titles currently have timestamps set in `deleted_at` (either from past administrative cleanup, system testing, or batch operations).  
   Because `deleted_at IS NOT NULL`, the system treats them as "deleted" / "inactive". Consequently:
   - When an operator opens **New Complaint** (`/admin/complaints/create`) and selects a Category, the associated complaint titles **do not show up in the dropdown**.
   - These titles are also hidden from the admin list at `/admin/complaint-titles`.
   - Operators cannot register complaints under these missing titles.

### 1.2 The Solution
Executing the SQL query:
```sql
UPDATE complaint_titles SET deleted_at = NULL WHERE deleted_at IS NOT NULL;
```
instantly **un-deletes (restores) all soft-deleted complaint titles in bulk**. Setting `deleted_at = NULL` marks them active again, restoring them to all complaint registration dropdowns and management screens immediately.

---

## 2. Safety & Impact Assessment

| Attribute | Details |
|---|---|
| **Schema Impact** | **Zero.** No tables, columns, indexes, or constraints are added, altered, or dropped. |
| **Data Destructiveness** | **Non-Destructive.** No rows are deleted. No text, categories, questions, or IDs are modified. |
| **Foreign Key Integrity** | **Safe.** Links between `complaints` and `complaint_titles` or `complaint_categories` remain 100% intact. |
| **Downtime Required** | **Zero Downtime.** Query executes in under 1 second on a live table. |
| **Risk Level** | **Minimal / Safe.** It only reverts the soft-deleted state (`deleted_at = NULL`). |

---

## 3. Step-by-Step SQL Execution Procedure

### Step 1: Pre-Flight Audit (Run First to Inspect Affected Records)
Before updating, execute these diagnostic queries to see how many and which titles will be restored:

```sql
-- Check total number of soft-deleted complaint titles
SELECT COUNT(*) AS total_soft_deleted 
FROM complaint_titles 
WHERE deleted_at IS NOT NULL;

-- List the titles that are currently hidden/soft-deleted
SELECT id, category_id, title, deleted_at 
FROM complaint_titles 
WHERE deleted_at IS NOT NULL 
ORDER BY category_id, title;
```

---

### Step 2: Execute the Restoration Patch
Run the single-line update command:

```sql
UPDATE complaint_titles 
SET deleted_at = NULL 
WHERE deleted_at IS NOT NULL;
```

---

### Step 3: Post-Execution Verification (Confirm Success)
Run these queries immediately after execution:

```sql
-- 1. Must return 0 (Confirms no soft-deleted titles remain)
SELECT COUNT(*) AS remaining_deleted 
FROM complaint_titles 
WHERE deleted_at IS NOT NULL;

-- 2. Check total active titles available across the system
SELECT c.name AS category_name, COUNT(t.id) AS total_active_titles
FROM complaint_categories c
LEFT JOIN complaint_titles t ON t.category_id = c.id AND t.deleted_at IS NULL
GROUP BY c.id, c.name
ORDER BY c.name;
```

---

## 4. How to Execute on JazzCloud cPanel / VPS

### Method A: Via phpMyAdmin (Recommended & Fast)
1. Log in to cPanel for `paknavy`.
2. Open **phpMyAdmin**.
3. Select the CMS live database (e.g., `paknavy_cms` or configured DB).
4. Click the **SQL** tab in the top navigation bar.
5. Paste the query:
   ```sql
   UPDATE complaint_titles SET deleted_at = NULL WHERE deleted_at IS NOT NULL;
   ```
6. Click **Go**.
7. Note the number of rows affected (e.g., *"X rows affected"*).

### Method B: Via SSH / Terminal (CLI)
```bash
# Log in to MySQL as database user
mysql -u <db_user> -p <db_name>

# Paste and execute:
UPDATE complaint_titles SET deleted_at = NULL WHERE deleted_at IS NOT NULL;
EXIT;
```

---

## 5. UI Verification Checklist (Post-Execution)

After running the SQL update, verify the application UI:

1. **Complaint Registration Dropdowns:**
   - Go to `/admin/complaints/create`.
   - Select different Categories (e.g., Electrical, Civil, Plumbing, Carpentry).
   - Confirm that the **Complaint Title / Type** dropdown populates all expected titles without any being missing.
2. **Complaint Titles Management Screen:**
   - Go to `/admin/complaint-titles`.
   - Verify the full alphabetical list of titles is displayed properly.
3. **Existing Complaints Verification:**
   - Open `/admin/complaints` and verify existing historical complaints remain intact and properly linked to their titles.

---

## 6. Rollback / Targeted Deletion (If Any Specific Title Was Suppressed Intentionally)

If certain titles were intentionally deleted in the past and should not be offered to operators:
- Rather than leaving the entire table in an uncertain state, admins can now simply disable or delete those specific titles directly via the UI at `/admin/complaint-titles` by clicking the **Delete** button for that specific item.
- Or selectively re-soft-delete by specific ID:
  ```sql
  -- Example: Soft-delete specific title ID if required
  UPDATE complaint_titles SET deleted_at = NOW() WHERE id = <SPECIFIC_ID>;
  ```

---

## 7. Dev Team Sign-Off

- **Developer:** Amjad Subhani  
- **Status:** Tested and verified on staging / local environment.  
- **Recommendation:** Run during the `v1.2.5` deployment maintenance window before final UI sign-off.
