# =====================================================================
#  CMS - Restore from a backup
#
#  Restores the database, the media storage and the application code
#  from a backup folder produced by backup.ps1.
#
#  Usage:
#    powershell -ExecutionPolicy Bypass -File restore.ps1
#    powershell -ExecutionPolicy Bypass -File restore.ps1 -Backup <folder>
#    powershell -ExecutionPolicy Bypass -File restore.ps1 -Backup <folder> -Only database
#
#  WARNING: this overwrites the live database and application code.
#            Take a fresh backup first, and stop MariaDB/Laravel/RustFS
#            before running the full restore.
# =====================================================================

param(
    [string]$Backup,
    [ValidateSet('all', 'database', 'storage', 'app')]
    [string]$Only = 'all',
    [switch]$SkipDatabase
)

$ErrorActionPreference = 'Stop'

$BackupRoot   = 'C:\Users\Admin\backups\cms'
$MariaBin     = 'C:\Users\Admin\tools\mariadb-11.4.13-winx64\bin'
$DbName       = 'cms_prod_clone'
$DbUser       = 'root'
$DbPassword   = ''
$DbHost       = '127.0.0.1'
$DbPort       = '3306'
$AppRoot      = 'E:\cmd\lib\CMS'
$StorageRoot  = 'C:\Users\Admin\tools\rustfs\data'

function Write-Step { param([string]$m) Write-Output "==> $m" }

# ---- pick the backup ------------------------------------------------
if (-not $Backup) {
    $latest = Get-ChildItem $BackupRoot -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -match '^\d{8}-\d{6}$' } |
        Sort-Object Name -Descending | Select-Object -First 1
    if (-not $latest) { throw "No backups found in $BackupRoot" }
    $Backup = $latest.FullName
}
if (-not (Test-Path $Backup)) { throw "Backup folder not found: $Backup" }
Write-Step "Using backup: $Backup"

# ---- database -------------------------------------------------------
if ($Only -in @('all', 'database') -and -not $SkipDatabase) {
    $dump = Get-ChildItem $Backup -Filter 'database-*.sql' -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $dump) { throw "No database dump found in $Backup" }

    Write-Step "Restoring database '$DbName' from $($dump.Name)"
    $env:MYSQL_PWD = $DbPassword
    $mysql = Join-Path $MariaBin 'mysql.exe'
    $sql = Get-Content $dump.FullName -Raw

    # -e "CREATE DATABASE IF NOT EXISTS ..." then restore into it.
    & $mysql "--host=$DbHost" "--port=$DbPort" "--user=$DbUser" `
        '-e' "DROP DATABASE IF EXISTS ``$DbName``; CREATE DATABASE ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) { throw "Could not recreate the database." }

    & $mysql "--host=$DbHost" "--port=$DbPort" "--user=$DbUser" $DbName -e "source $($dump.FullName)"
    $env:MYSQL_PWD = $null
    if ($LASTEXITCODE -ne 0) { throw "Database restore failed." }
    Write-Step "Database restored."
}

# ---- storage --------------------------------------------------------
if ($Only -in @('all', 'storage')) {
    $zip = Join-Path $Backup 'storage.zip'
    if (Test-Path $zip) {
        Write-Step "Restoring media storage to $StorageRoot"
        $staging = Join-Path $env:TEMP "cms_restore_$([guid]::NewGuid().ToString('N'))"
        New-Item -ItemType Directory -Path $staging -Force | Out-Null
        Expand-Archive -Path $zip -DestinationPath $staging -Force
        Get-ChildItem -LiteralPath $staging -Force | ForEach-Object {
            Copy-Item -LiteralPath $_.FullName -Destination $StorageRoot -Recurse -Force
        }
        Remove-Item $staging -Recurse -Force
        Write-Step "Storage restored."
    } else {
        Write-Step "No storage.zip in this backup - skipped."
    }
}

# ---- application ----------------------------------------------------
if ($Only -in @('all', 'app')) {
    $zip = Join-Path $Backup 'app.zip'
    if (Test-Path $zip) {
        Write-Step "Restoring application code to $AppRoot"
        $staging = Join-Path $env:TEMP "cms_restore_app_$([guid]::NewGuid().ToString('N'))"
        New-Item -ItemType Directory -Path $staging -Force | Out-Null
        Expand-Archive -Path $zip -DestinationPath $staging -Force
        foreach ($item in Get-ChildItem $staging -Force) {
            $dest = Join-Path $AppRoot $item.Name
            if ($item.PSIsContainer) {
                if (Test-Path $dest) { Remove-Item $dest -Recurse -Force }
                Copy-Item -LiteralPath $item.FullName -Destination $dest -Recurse -Force
            } else {
                Copy-Item -LiteralPath $item.FullName -Destination $dest -Force
            }
        }
        Remove-Item $staging -Recurse -Force
        Write-Step "Application restored. Run 'composer install' and 'php artisan storage:link'."
    } else {
        Write-Step "No app.zip in this backup - skipped."
    }
}

Write-Step "Restore finished."
