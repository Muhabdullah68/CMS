@echo off
REM Installs the CMS nightly backup task with elevated rights.
powershell -NoProfile -ExecutionPolicy Bypass -File "E:\cmd\lib\CMS\install-backup-task.ps1" > "C:\Users\Admin\backups\cms\task-install.out" 2>&1
echo %ERRORLEVEL% > "C:\Users\Admin\backups\cms\task-install.rc"
exit /b
