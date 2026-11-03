# =====================================================================
#  CMS - Nightly backup
#
#  Backs up:
#    1. The MariaDB database (cms_prod_clone) as a compressed SQL dump.
#    2. The media storage (RustFS bucket "cms-attachments") as a zip.
#    3. The Laravel application code and .env (without vendor/).
#
#  Old backups are pruned to the retention window.
#
#  Run manually:   powershell -ExecutionPolicy Bypass -File backup.ps1
#  Scheduled:       see install-backup-task.ps1 (runs nightly at 02:30)
# =====================================================================

$ErrorActionPreference = 'Stop'

# ---------------------------------------------------------------- config
$BackupRoot   = 'C:\Users\Admin\backups\cms'
$KeepDays     = 14
$DbName       = 'cms_prod_clone'
$DbUser       = 'root'
$DbPassword   = ''
$DbHost       = '127.0.0.1'
$DbPort       = '3306'

$MariaBin     = 'C:\Users\Admin\tools\mariadb-11.4.13-winx64\bin'
$PhpExe       = 'C:\Users\Admin\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
$AppRoot      = 'E:\cmd\lib\CMS'
# RustFS keeps objects in its own internal format, so the whole data
# directory is archived - that is what makes the storage restorable.
$StorageRoot  = 'C:\Users\Admin\tools\rustfs\data'

$Stamp        = Get-Date -Format 'yyyyMMdd-HHmmss'
$TargetDir    = Join-Path $BackupRoot $Stamp
$LogFile      = Join-Path $BackupRoot 'backup.log'

# ---------------------------------------------------------------- helpers
function Write-Log {
    param([string]$Message, [string]$Level = 'INFO')
    $line = "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] [$Level] $Message"
    Write-Output $line
    if (Test-Path $BackupRoot) {
        Add-Content -LiteralPath $LogFile -Value $line
    }
}

function Test-Command {
    param([string]$Name)
    return [bool](Get-Command $Name -ErrorAction SilentlyContinue)
}

# ---------------------------------------------------------------- start
New-Item -ItemType Directory -Path $TargetDir -Force | Out-Null
Write-Log "Backup started -> $TargetDir"

$failed = @()

# ------------------------------------------------- 1. database dump
$dumpFile = Join-Path $TargetDir "database-$DbName.sql"
try {
    $dumpExe = Join-Path $MariaBin 'mysqldump.exe'
    if (-not (Test-Path $dumpExe)) { throw "mysqldump not found at $dumpExe" }

    $dumpArgs = @()
    # Password passed via env so it never appears in the process list.
    $env:MYSQL_PWD = $DbPassword
    & $dumpExe "--host=$DbHost" "--port=$DbPort" "--user=$DbUser" `
        '--single-transaction' '--routines' '--triggers' '--events' `
        '--default-character-set=utf8mb4' $DbName | Out-File -FilePath $dumpFile -Encoding utf8
    $env:MYSQL_PWD = $null

    $size = (Get-Item $dumpFile).Length
    if ($size -lt 1024) { throw "dump looks empty ($size bytes)" }
    Write-Log "Database dump OK ($([math]::Round($size/1MB,2)) MB)"
} catch {
    $failed += "database"
    Write-Log "Database dump FAILED: $($_.Exception.Message)" 'ERROR'
}

# ------------------------------------------------- 2. media storage
try {
    $storageZip = Join-Path $TargetDir 'storage.zip'
    if (Test-Path $StorageRoot) {
        $staging = Join-Path $TargetDir '_storage'
        New-Item -ItemType Directory -Path $staging -Force | Out-Null
        # Hidden system folders need an explicit copy.
        Get-ChildItem -LiteralPath $StorageRoot -Force | ForEach-Object {
            Copy-Item -LiteralPath $_.FullName -Destination $staging -Recurse -Force
        }
        Compress-Archive -Path (Join-Path $staging '*') -DestinationPath $storageZip -Force
        Remove-Item $staging -Recurse -Force
        $size = (Get-Item $storageZip).Length
        Write-Log "Storage archive OK ($([math]::Round($size/1MB,2)) MB)"
    } else {
        Write-Log "Storage folder not present at $StorageRoot - skipped" 'WARN'
    }
} catch {
    $failed += "storage"
    Write-Log "Storage archive FAILED: $($_.Exception.Message)" 'ERROR'
}

# ------------------------------------------------- 3. application code
try {
    $codeZip = Join-Path $TargetDir 'app.zip'
    $staging = Join-Path $TargetDir '_app'
    New-Item -ItemType Directory -Path $staging -Force | Out-Null

    foreach ($item in @('app', 'config', 'database', 'routes', 'resources', 'public')) {
        $src = Join-Path $AppRoot $item
        if (Test-Path $src) {
            Copy-Item -Path $src -Destination $staging -Recurse -Force
        }
    }
    foreach ($f in @('.env', 'artisan', 'composer.json', 'composer.lock')) {
        $src = Join-Path $AppRoot $f
        if (Test-Path $src) { Copy-Item -Path $src -Destination $staging -Force }
    }

    Compress-Archive -Path (Join-Path $staging '*') -DestinationPath $codeZip -Force
    Remove-Item $staging -Recurse -Force
    $size = (Get-Item $codeZip).Length
    Write-Log "Application archive OK ($([math]::Round($size/1MB,2)) MB)"
} catch {
    $failed += "app"
    Write-Log "Application archive FAILED: $($_.Exception.Message)" 'ERROR'
}

# ------------------------------------------------- 4. prune old backups
try {
    $cutoff = (Get-Date).AddDays(-$KeepDays)
    $pruned = 0
    Get-ChildItem $BackupRoot -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -match '^\d{8}-\d{6}$' -and $_.CreationTime -lt $cutoff } |
        ForEach-Object {
            Remove-Item $_.FullName -Recurse -Force
            $pruned++
        }
    if ($pruned -gt 0) { Write-Log "Pruned $pruned backup(s) older than $KeepDays days" }
} catch {
    Write-Log "Pruning failed: $($_.Exception.Message)" 'WARN'
}

# ------------------------------------------------- done
if ($failed.Count -eq 0) {
    Write-Log "Backup completed successfully"
    exit 0
} else {
    Write-Log "Backup finished with errors in: $($failed -join ', ')" 'ERROR'
    exit 1
}
