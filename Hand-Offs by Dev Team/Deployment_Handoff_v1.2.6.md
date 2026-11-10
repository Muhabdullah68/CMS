# CMS App — Official Release & Deployment Handoff

**Application:** Navy Complaint Management CMS  
**Repository:** `https://github.com/nexertech/CMS.git`  
**Release Tag:** `v1.2.6`  
**Target Branch:** `deploy`  
**Previous Live Tag:** `v1.2.5`  
**Developer:** Amjad Subhani  
**Deployment Engineer:** Siddique / Deployment Team  
**Date:** 2026-10-28  

---

## 1. The 3 Mandatory Answers (fill these first)

| Question | Answer |
|---|---|
| **1. Release Tag?** | **`v1.2.6`** *(Immutable tag pushed to the `deploy` branch)* |
| **2. Database Change Classification?** | **None** *(No schema or table migrations required for this release)* |
| **3. Primary Page(s) to Test First?** | 1. `/login` (Verify standard login works seamlessly)<br>2. `/admin/dashboard` & `/dashboard` (Verify charts, tables, and statistics render properly)<br>3. `/admin/complaints` & `/admin/complaints/create` (Verify complaint forms and dropdowns submit without error) |

---

## 2. What Changed (Summary for Deployment Engineer)

Release `v1.2.6` is an **Urgent Security Patch & Dependency Hardening Release** addressing recent core PHP vulnerabilities (**PHP2Shell - CVE-2026-109618 & CVE-2026-109619**) as well as upgrading project dependencies with clean security audit verification.

### Key Changes:

1. **Framework & Package Security Patches (`composer.lock`, `vendor/`)**:
   - Upgraded Symfony underlying packages (`symfony/yaml`, `symfony/routing`, `symfony/http-kernel`, `symfony/http-foundation`, etc.) patching potential recursion, route requirement bypass, and ReDoS vulnerabilities.
   - Verified with `composer audit`: **Zero (0) security vulnerability advisories found**.

2. **Complaints Excel & PDF Export Optimization (High Volume Scalability)**:
   - Fixed memory exhaustion (`memory_limit`) and 30s timeout issues when exporting high volumes of complaints on the live server.
   - Replaced unconstrained `$query->get()` and eager-loaded `logs.actionBy` with action-constrained chunking (`chunk(300)`) and raised runtime boundaries (`512M` / `300s`).
   - Implemented direct native CSV streaming (`response()->streamDownload()`) with UTF-8 BOM encoding for seamless Excel opening.
   - Updated Dashboard modal "Export to Excel" (when clicking cards/boxes) to stream directly to the client without memory limits or browser freezes.

3. **Server-Level PHP Engine Patching Instructions**:
   - EasyApache 4 PHP update protocol provided for the VPS system administrator to secure the core PHP runtime (`/opt/cpanel/ea-php82/root/usr/bin/php`) against unauthenticated Remote Code Execution (RCE) flaws.

4. **Production Asset Recompilation (`public/build/`)**:
   - Built with `npm run build` and committed to guarantee asset integrity without requiring npm/node on the live server.

---

## 3. Database Change — pick ONE, never both

- [x] **None** — No schema or data changes. Skip database execution steps.

---

## 4. Build & Asset Confirmation (Server Needs No Composer / NPM)

- [x] `public/build/` compiled with `npm run build`
- [x] `vendor/` included with optimized autoloader (`composer install --no-dev --optimize-autoloader`)
- [x] `composer.lock` updated with zero security advisories
- [x] New `.env` variable introduced? **No**

---

## 5. Live Server Execution Steps

> **CRITICAL ARCHITECTURE REMINDERS:**  
> 1. Run all commands as user **`paknavy`** (NEVER as root, NEVER with sudo).  
> 2. Live directory is **`/home/paknavy/public_html`** (NEVER touch `/home/paknavy/CMS`).  
> 3. PHP Binary path is strictly **`/opt/cpanel/ea-php82/root/usr/bin/php`**.  

### Step A: Server-Level PHP Engine Update (Run by VPS Root / Server Admin)

Before or immediately after swapping code, update the core PHP package on the JazzCloud VPS:

```bash
# As root on the VPS terminal:
yum update ea-php82* -y
# (If running AlmaLinux/Rocky Linux: dnf update ea-php82* -y)

# Restart Apache web service
systemctl restart httpd

# Verify PHP version
/opt/cpanel/ea-php82/root/usr/bin/php -v
```

---

### Step B: Application Deployment (Standard Atomic Swap as `paknavy`)

```bash
# 1. Clear old staging/rollback leftovers
cd /home/paknavy
rm -rf public_html_new public_html_old

# 2. Create dated safety backup
cp -r public_html public_html_backup_$(date +%F)

# 3. Clone tagged release into staging
git clone --branch v1.2.6 https://github.com/nexertech/CMS.git public_html_new
cd /home/paknavy/public_html_new

# 4. Copy live-only files & restore security .htaccess
cp /home/paknavy/public_html/.env .env
rm -rf storage
cp -r /home/paknavy/public_html/storage ./
cp /home/paknavy/deploy-assets/app-root-htaccess.txt /home/paknavy/public_html_new/.htaccess

# 5. Fix permissions
chmod -R 775 storage bootstrap/cache
chown -R paknavy:paknavy storage bootstrap/cache

# 6. Atomic Folder Swap (Instant zero-downtime cutover)
cd /home/paknavy
mv public_html public_html_old
mv public_html_new public_html

# 7. Clear & Rebuild Caches (ALWAYS run AFTER swap inside live public_html)
cd /home/paknavy/public_html
/opt/cpanel/ea-php82/root/usr/bin/php artisan config:clear
/opt/cpanel/ea-php82/root/usr/bin/php artisan route:clear
/opt/cpanel/ea-php82/root/usr/bin/php artisan view:clear
/opt/cpanel/ea-php82/root/usr/bin/php artisan cache:clear

/opt/cpanel/ea-php82/root/usr/bin/php artisan config:cache
/opt/cpanel/ea-php82/root/usr/bin/php artisan route:cache
/opt/cpanel/ea-php82/root/usr/bin/php artisan view:cache

# 8. Update live version tracking
echo "v1.2.6" > /home/paknavy/current-live-version.txt
```

---

## 6. Post-Deployment Verification Checklist

- [ ] Web application loads smoothly on domain (No HTTP 500 error)
- [ ] Admin & staff login works without issue (`/login`)
- [ ] Dashboard charts and summaries render correctly (`/admin/dashboard` & `/dashboard`)
- [ ] Complaints list and complaint creation forms load cleanly (`/admin/complaints`)
- [ ] Uploads and attachments render properly (images/documents)
- [ ] Security check: Root directory indexing is disabled; `/.env` and `/.git` return 403 Forbidden
- [ ] Version tracking file confirmed: `cat /home/paknavy/current-live-version.txt` outputs `v1.2.6`

---

## 7. Fast Rollback Procedure (If Ever Needed)

Because there are **no database changes** in this release, rollback is an instant folder swap:

```bash
cd /home/paknavy
mv public_html public_html_failed
mv public_html_old public_html

cd /home/paknavy/public_html
/opt/cpanel/ea-php82/root/usr/bin/php artisan config:cache
/opt/cpanel/ea-php82/root/usr/bin/php artisan route:cache
/opt/cpanel/ea-php82/root/usr/bin/php artisan view:cache

echo "v1.2.5" > /home/paknavy/current-live-version.txt
```
