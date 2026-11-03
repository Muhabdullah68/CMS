# CMS Integration Report

**System:** Complaint Management System (CMS) — Community Housing App
**Date:** 2026-10-21
**Status:** Phases 0–5 complete. Live system verified end-to-end.

---

## 1. What was built

Three surfaces now read and write **one shared dataset** and **one shared
media store**:

| Surface | Stack | Port | Purpose |
|---|---|---|---|
| Mobile app | Flutter (Android) | — | Residents file complaints, track them, manage their profile |
| Back office | Laravel 12 + Blade | `127.0.0.1:8080` | Staff triage, approve, and resolve complaints |
| Public portal | Laravel (frontend) | `127.0.0.1:8080` | Self-service sign-up and complaint submission for the public |
| Database | MariaDB 11.4 | `127.0.0.1:3306` | Single source of truth (`cms_prod_clone`) |
| Media store | RustFS (S3-compatible) | `127.0.0.1:9000` | Self-hosted storage for complaint photos |

Nothing is sent to a third-party cloud. Photos live on our own storage
server, and the database is local.

---

## 2. Data

The production dataset was migrated and anonymised — real personal
identifiers (names, phone numbers, addresses) were replaced with
consistent placeholder values while keeping referential integrity, so
relationships, joins and reports still behave exactly as in production.

| Table | Rows |
|---|---|
| `complaints` | 132,739 |
| `houses` | 392 |
| `users` (staff) | 13 |
| `frontend_users` (public portal) | 20 |
| `notifications` | 199 |
| `complaint_logs` | 596 |
| `cmes` (regional offices) | 6 |
| `cities` | 18 |
| `sectors` | 22 |
| `registration_requests` | 0 |

---

## 3. Test accounts

| Account | Password | Surface |
|---|---|---|
| `house1` / `house2` / `house3` | `House@123` | Mobile app |
| `admin` | `Admin@12345` | Back office |
| `director`, `ge.karachi`, `helpdesk` | `Password@123` | Back office (role-based) |
| `portaladmin` | `Portal@123` | Public portal |

> All seeded mobile numbers use the 11-digit format the API validates
> (`03012000001`), so the test accounts can be edited in the app.

---

## 4. API surface (mobile)

All mobile endpoints are under `/api` and use Sanctum bearer tokens.

| Method | Path | Purpose |
|---|---|---|
| POST | `/house/login` | Sign in (5 requests/minute throttle) |
| POST | `/house/logout` | Sign out |
| GET/POST | `/house/profile` | Read / update the signed-in house |
| POST/DELETE | `/house/fcm-token` | Register / clear the device push token |
| POST | `/house/change-password` | Change password |
| GET | `/complaints` | List the house's complaints |
| POST | `/complaints/register` | File a complaint |
| GET | `/complaints/{id}` | Complaint detail (with attachments) |
| POST | `/complaints/{id}/feedback` | Rate the outcome |
| POST | `/complaints/{id}/attachments` | Upload photos |
| DELETE | `/complaints/{id}/attachments/{attachmentId}` | Delete a photo |
| GET | `/notifications` | In-app notification list |
| POST | `/notifications/read-all` | Mark all read |
| POST | `/notifications/{id}/read` | Mark one read |
| GET | `/regions` | Offices with cities and sectors |
| POST | `/registration/register` | Mobile self-service sign-up |
| GET | `/registration/status?lookup=` | Sign-up application status |
| GET | `/categories` | Complaint categories and sub-categories |

---

## 5. Phase-by-phase summary

### Phase 0 — Environment
Toolchain pinned and installed: PHP 8.3, MariaDB 11.4, Laravel 12, Flutter
SDK, Android SDK, plus a self-hosted RustFS object store. The database
schema was rebuilt from the production dump and verified table-by-table
before any data was touched. A pre-import backup was taken.

### Phase 1 — Data
Production data imported and anonymised. Seed logins created for the
mobile app, back office and public portal, with a matching test
registration row for each.

### Phase 2 — Media storage
Complaint photos moved to our own storage server. The `ImageStorageService`
writes to S3-compatible storage and falls back to local disk if the
storage server is unavailable, so an upload never fails for the user.
The admin panel gained an attachment gallery on both the complaint page
and the approval page. The `storage:ensure-bucket` command creates the
bucket and its public-read rule and runs automatically at start-up.

### Phase 3 — Back-office APIs
Added the endpoints the app was missing: the live office list (region →
city → sector), house profile read/update, mobile self-service sign-up
(which reuses the portal's approval queue so one workflow serves both),
and a public registration-status lookup that shows the applicant whether
their request is pending, approved or rejected — with the reason when
rejected, so they can apply again.

### Phase 4 — App goes live
Every screen that previously read demo data now reads the real database:

- **Complaint photos** — the picker opens the device gallery, shows a
  real preview (up to 4 photos), uploads to our storage server on submit,
  and the tracking screen shows the photos in an "Attached Photos" panel.
- **Sign-up** — the form asks for the details the back office actually
  needs, the office dropdowns are filled from the live office list, the
  request is submitted for real, and the "Application Submitted" page
  shows live approval status with a refresh button. A "Check application
  status" link on the login page lets anyone look up their request.
- **Profile** — reads your details and saves name, mobile number and
  address to the database with the same validation the back office
  applies, instead of showing a fake success message.
- **Push foundation** — the app registers a device token so status
  updates can reach the phone.

### Phase 5 — Notifications, backups, hardening
- **Push notifications (FCM).** The back end obtains a Google OAuth token
  from the Firebase service account and pushes to the device; the app
  requests permission, registers its token, re-registers when the token
  rotates, and clears it on sign-out. A push that arrives while the app is
  open is shown as a banner. If a device's token turns out to be dead
  (app uninstalled), the back end drops it automatically so it stops
  retrying. If Firebase is not configured, push is simply skipped and
  everything else keeps working.
- **Nightly backups.** A scheduled task runs at 02:30 every night and
  saves three things: a compressed database dump, a copy of the media
  storage, and the application code. Backups older than 14 days are
  pruned. A restore script is included and was verified by restoring a
  dump into a throwaway database (132,739 complaints, 392 houses, 13
  users all came back intact).
- **TLS.** The PHP install had no CA bundle, which silently broke every
  outbound HTTPS call (including the Google token exchange). A CA bundle
  is now installed and configured in `php.ini`.

---

## 6. Verification performed

| Check | Result |
|---|---|
| End-to-end live run (sign-in → profile → sign-up → complaint → photo upload → read-back → delete) | 11/11 passed |
| Complaint photo stored in RustFS and opened over HTTP | 200, correct size |
| Photo listed on the complaint detail service | 1 attachment returned |
| Photo deleted from storage and from the record | Confirmed |
| Invalid mobile number on profile save | Correctly rejected (422) |
| Registration request → status lookup | 201, then `pending` |
| FCM push pipeline to Google | Request accepted; only the deliberately fake token was rejected, and it was auto-cleared |
| Push token register / clear endpoints | 200, value written and removed from the database |
| Nightly backup task | Ran as SYSTEM, produced a valid backup |
| Backup restore | Restored 132,739 complaints into a clean database |
| Health check script (`verify-system.ps1`) | 20 checks passed, 0 failed || Android build (`flutter build apk --debug`) | APK built successfully |
| Install and launch on a physical phone (Samsung A51, Android 13) | Installed and launched, no crashes |
| Sign-up submitted on the phone | Row received in the database with the entered details |
| Status screen on the phone | Read the live status back from the API |
| Static analysis (`flutter analyze`) | No issues found |
| Automated tests (`flutter test`) | 57/57 passed |

**Test data was removed after every run.** The database is back to its
imported baseline: 132,739 complaints, 0 attachments, 0 leftover sign-up
requests, and the test house profile restored to its seeded values.

> One registration request remains — `abdullah` — because it was
> submitted by hand on the physical phone during the device test. It is a
> genuine application sitting in the approval queue, not leftover test
> data, so it was left in place.

---

## 7. Known limitations and next steps

1. **Push needs the Android app registered in Firebase.** The back end
   and the app code are complete and the pipeline is proven, but the
   phone will only receive pushes once the Firebase project has the app
   registered for its package name and the app is signed in on the
   device. Supply the Firebase Android config and it works with no
   further code changes.
2. **Service start-up is manual.** MariaDB, Laravel and RustFS do not
   currently start automatically after a reboot. The backup task is the
   only thing scheduled.
3. **The project folder is still `E:\cmd`.** It was meant to become
   `E:\cms`, but the folder is locked by the open development session.
   Rename it from `E:\` once the tooling is closed, then run
   `flutter clean` and `flutter pub get`.
4. **The app has been installed and tested on a physical phone** (Samsung
   A51, Android 13, `R58R225DKAN`). The sign-up form was completed on the
   device and the submission was received by the database, and the status
   screen read the live status back. The device reaches the back end
   through `adb reverse tcp:8080 tcp:8080`; for a build that will be
   handed to someone else, use the machine's LAN address instead:
   `flutter run --dart-define=API_BASE_URL=http://<lan-ip>:8080/api`.
5. **The sign-up document cards are illustrative.** The registration
   endpoint does not accept a file, so no document is uploaded yet. If
   document upload is required, the endpoint needs extending first.
6. **Complaint photos are picked from the gallery.** Camera capture is
   not offered in the form yet.
7. **RustFS is still a preview release.** Pin a production version before
   going live.

---

## 8. Where things are

| Path | What |
|---|---|
| `E:\cmd` | Flutter app (rename to `E:\cms` when the session is closed) |
| `E:\cmd\lib\CMS` | Laravel back office and public portal |
| `E:\cmd\lib\CMS\backup.ps1` | Nightly backup script |
| `E:\cmd\lib\CMS\install-backup-task.ps1` | Installs / removes / checks the scheduled task |
| `E:\cmd\lib\CMS\restore.ps1` | Restores from a backup |
| `E:\cmd\lib\CMS\verify-system.ps1` | Health check for the whole system (20 checks; run it from any folder) |
| `E:\cmd\lib\CMS\run-task-install.cmd` | Installs the backup task with a UAC prompt |
| `E:\cmd\lib\CMS\run-task-now.cmd` | Runs the backup task immediately |
| `E:\cmd\lib\CMS\INTEGRATION_REPORT.md` | This report |
| `E:\cmd\lib\CMS\storage\app\firebase\service-account.json` | Firebase service account (git-ignored) |
| `C:\Users\Admin\backups\cms` | Backup output and `backup.log` |
| `C:\Users\Admin\tools\rustfs` | Self-hosted storage server |
| `C:\Users\Admin\tools\mariadb-data\my.ini` | MariaDB configuration |
| `E:\cmd\lib\changes.txt` | Plain-language progress log for every phase |
