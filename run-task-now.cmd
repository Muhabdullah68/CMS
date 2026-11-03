@echo off
REM Triggers the CMS backup task on demand (elevated) and waits for it.
powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-ScheduledTask -TaskName 'CMS Nightly Backup'" > "C:\Users\Admin\backups\cms\task-run.out" 2>&1
echo %ERRORLEVEL% > "C:\Users\Admin\backups\cms\task-run.rc"
exit /b
