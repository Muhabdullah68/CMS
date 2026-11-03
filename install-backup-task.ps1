# =====================================================================
#  Installs (or removes) the nightly CMS backup scheduled task.
#
#  Install:  powershell -ExecutionPolicy Bypass -File install-backup-task.ps1
#  Remove:   powershell -ExecutionPolicy Bypass -File install-backup-task.ps1 -Remove
#  Status:   powershell -ExecutionPolicy Bypass -File install-backup-task.ps1 -Status
#
#  The task runs every night at 02:30 and writes to
#  C:\Users\Admin\backups\cms\backup.log
# =====================================================================

param(
    [switch]$Remove,
    [switch]$Status,
    [string]$Time = '02:30'
)

$ErrorActionPreference = 'Stop'

$TaskName    = 'CMS Nightly Backup'
$ScriptPath  = 'E:\cmd\lib\CMS\backup.ps1'
$LogFile     = 'C:\Users\Admin\backups\cms\backup.log'
$BackupRoot  = 'C:\Users\Admin\backups\cms'

if ($Status) {
    $t = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    if ($t) {
        Write-Output "Task '$TaskName' is installed."
        Get-ScheduledTaskInfo -TaskName $TaskName |
            Select-Object LastRunTime, LastTaskResult, NextRunTime | Format-List | Out-String | Write-Output
    } else {
        Write-Output "Task '$TaskName' is not installed."
    }
    exit 0
}

if ($Remove) {
    if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
        Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
        Write-Output "Task '$TaskName' removed."
    } else {
        Write-Output "Task '$TaskName' was not installed."
    }
    exit 0
}

# ---- install --------------------------------------------------------
if (-not (Test-Path $ScriptPath)) { throw "Backup script not found at $ScriptPath" }
New-Item -ItemType Directory -Path $BackupRoot -Force | Out-Null

$action = New-ScheduledTaskAction `
    -Execute 'powershell.exe' `
    -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$ScriptPath`"" `
    -WorkingDirectory (Split-Path $ScriptPath)

# Run as SYSTEM so the backup works even when nobody is signed in.
$principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -RunLevel Highest

$trigger = New-ScheduledTaskTrigger -Daily -At $Time

$settings = New-ScheduledTaskSettingsSet `
    -StartWhenAvailable `
    -DontStopIfGoingOnBatteries `
    -AllowStartIfOnBatteries `
    -ExecutionTimeLimit (New-TimeSpan -Hours 2) `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 15)

Register-ScheduledTask `
    -TaskName $TaskName `
    -Action $action `
    -Trigger $trigger `
    -Principal $principal `
    -Settings $settings `
    -Description 'Nightly backup of the CMS database, media storage and application code.' `
    -Force | Out-Null

Write-Output "Task '$TaskName' installed - runs daily at $Time"
Write-Output "Logs: $LogFile"

Get-ScheduledTaskInfo -TaskName $TaskName |
    Select-Object LastRunTime, LastTaskResult, NextRunTime | Format-List | Out-String | Write-Output
