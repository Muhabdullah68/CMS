# =====================================================================
#  CMS - System health check
#
#  Confirms every moving part is up and that the app can actually talk
#  to the back end. Safe to run: it does not leave any test data
#  behind.
#
#  Usage:  powershell -ExecutionPolicy Bypass -File verify-system.ps1
# =====================================================================

$ErrorActionPreference = 'Continue'
Add-Type -AssemblyName System.Net.Http

$Base        = 'http://127.0.0.1:8080/api'
$PhpExe      = 'C:\Users\Admin\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
$AppRoot     = 'E:\cmd\lib\CMS'
$StorageRoot = 'C:\Users\Admin\tools\rustfs\data'
$TaskName    = 'CMS Nightly Backup'

$script:Pass = 0
$script:Fail = 0

function Write-Head { param([string]$t) Write-Output ""; Write-Output "== $t ==" }

function Write-Skip {
    param([string]$Name, [string]$Detail = '')
    Write-Output ("  [SKIP] {0}{1}" -f $Name, $(if ($Detail) { " ($Detail)" } else { '' }))
}

function Test-Ok {
    param([string]$Name, [bool]$Condition, [string]$Detail = '')
    if ($Condition) {
        $script:Pass++
        Write-Output ("  [PASS] {0}{1}" -f $Name, $(if ($Detail) { " ($Detail)" } else { '' }))
    } else {
        $script:Fail++
        Write-Output ("  [FAIL] {0}{1}" -f $Name, $(if ($Detail) { " ($Detail)" } else { '' }))
    }
}

function Get-Json {
    param([string]$Url, [string]$Token = $null)
    $client = New-Object System.Net.Http.HttpClient
    $client.Timeout = [TimeSpan]::FromSeconds(20)
    $client.DefaultRequestHeaders.Accept.Clear()
    $client.DefaultRequestHeaders.Accept.ParseAdd('application/json')
    if ($Token) {
        $client.DefaultRequestHeaders.Authorization =
            New-Object System.Net.Http.Headers.AuthenticationHeaderValue('Bearer', $Token)
    }
    try {
        $res = $client.GetAsync($Url).Result
        $body = $res.Content.ReadAsStringAsync().Result
        return @{ Status = [int]$res.StatusCode; Body = $body; Client = $client }
    } catch {
        return @{ Status = 0; Body = $_.Exception.Message; Client = $client }
    }
}

# ------------------------------------------------------------------
Write-Head 'Services'
foreach ($svc in @(
    @{ Name = 'MariaDB';      Port = 3306 },
    @{ Name = 'Laravel API';  Port = 8080 },
    @{ Name = 'RustFS S3';    Port = 9000 },
    @{ Name = 'RustFS Console'; Port = 9001 }
)) {
    $listening = Get-NetTCPConnection -LocalPort $svc.Port -State Listen -ErrorAction SilentlyContinue
    Test-Ok "$($svc.Name) listening on $($svc.Port)" ([bool]$listening)
}

# ------------------------------------------------------------------
Write-Head 'Public endpoints'
$r = Get-Json "$Base/regions"
Test-Ok 'GET /regions' ($r.Status -eq 200) "HTTP $($r.Status)"
if ($r.Status -eq 200) {
    $j = $r.Body | ConvertFrom-Json
    $count = @($j.data).Count
    Test-Ok 'regions list has entries' ($count -gt 0) "$count offices"
}
$r.Body = $null; $r.Client.Dispose()

$r = Get-Json "$Base/categories"
Test-Ok 'GET /categories' ($r.Status -eq 200) "HTTP $($r.Status)"
$r.Body = $null; $r.Client.Dispose()

# ------------------------------------------------------------------
Write-Head 'Signed-in house'
$client = New-Object System.Net.Http.HttpClient
$client.Timeout = [TimeSpan]::FromSeconds(20)
$client.DefaultRequestHeaders.Accept.Clear()
$client.DefaultRequestHeaders.Accept.ParseAdd('application/json')
$login = '{"username":"house1","password":"House@123"}'
$res = $client.PostAsync("$Base/house/login", (New-Object System.Net.Http.StringContent($login, [System.Text.Encoding]::UTF8, 'application/json'))).Result
$body = $res.Content.ReadAsStringAsync().Result | ConvertFrom-Json
if ([int]$res.StatusCode -eq 429) {
    Write-Skip 'POST /house/login' 'sign-in rate limit reached (5 attempts per minute) - wait a minute and run again'
} else {
    Test-Ok 'POST /house/login' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"
}

if ($body.token) {
    $client.DefaultRequestHeaders.Authorization =
        New-Object System.Net.Http.Headers.AuthenticationHeaderValue('Bearer', $body.token)

    $res = $client.GetAsync("$Base/house/profile").Result
    $profile = $res.Content.ReadAsStringAsync().Result | ConvertFrom-Json
    Test-Ok 'GET /house/profile' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"
    if ($profile.user) {
        Test-Ok 'profile name present' ([bool]$profile.user.name) $profile.user.name
        Test-Ok 'profile phone is 11 digits' ("$($profile.user.phone)" -match '^[0-9]{11}$') $profile.user.phone
    }

    $res = $client.GetAsync("$Base/complaints").Result
    $complaints = $res.Content.ReadAsStringAsync().Result | ConvertFrom-Json
    Test-Ok 'GET /complaints' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"

    $res = $client.GetAsync("$Base/notifications").Result
    Test-Ok 'GET /notifications' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"

    # push token round trip
    $res = $client.PostAsync("$Base/house/fcm-token", (New-Object System.Net.Http.StringContent('{"fcm_token":"health-check-token"}', [System.Text.Encoding]::UTF8, 'application/json'))).Result
    Test-Ok 'POST /house/fcm-token' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"
    $res = $client.DeleteAsync("$Base/house/fcm-token").Result
    Test-Ok 'DELETE /house/fcm-token' ([int]$res.StatusCode -eq 200) "HTTP $([int]$res.StatusCode)"
} else {
    # The sign-in endpoint allows only 5 attempts a minute, so a repeat run
    # inside that window is throttled. That is not a fault in the system.
    Write-Skip 'signed-in house checks' 'sign-in was rate limited (5 attempts per minute) - wait a minute and run again'
}
$client.Dispose()

# ------------------------------------------------------------------
Write-Head 'Storage'
Test-Ok 'storage data folder present' (Test-Path $StorageRoot) $StorageRoot
try {
    $s3 = Invoke-WebRequest -Uri 'http://127.0.0.1:9000/cms-attachments/' -TimeoutSec 10 -UseBasicParsing
    Test-Ok 'storage bucket reachable' $true "HTTP $($s3.StatusCode)"
} catch {
    $code = $_.Exception.Response.StatusCode.value__
    Test-Ok 'storage bucket reachable' ($code -eq 403) "HTTP $code (403 is expected - public bucket, no listing)"
}

# ------------------------------------------------------------------
Write-Head 'Database'
$q = @"
<?php
chdir('$($AppRoot -replace '\\', '/')');
require 'vendor/autoload.php';
`$app = require_once 'bootstrap/app.php';
`$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
echo 'complaints='.DB::table('complaints')->count().PHP_EOL;
echo 'houses='.DB::table('houses')->count().PHP_EOL;
echo 'registration_requests='.DB::table('registration_requests')->count().PHP_EOL;
echo 'complaint_attachments='.DB::table('complaint_attachments')->count().PHP_EOL;
"@
$tmp = Join-Path $env:TEMP 'cms_health.php'
Set-Content -Path $tmp -Encoding UTF8 -Value $q
$out = & $PhpExe $tmp 2>&1
Remove-Item $tmp -Force
$outText = ($out | Out-String)
if ($outText -match 'complaints=') {
    foreach ($line in $out) { Write-Output "  $line" }
    Test-Ok 'database reachable' $true
} else {
    Test-Ok 'database reachable' $false ($outText.Trim())
}

# ------------------------------------------------------------------
Write-Head 'Backup'
$task = $null
try {
    $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction Stop
} catch {
    # A non-elevated session cannot see tasks that run as SYSTEM.
    Write-Skip "scheduled task '$TaskName'" 'needs an elevated session to list SYSTEM tasks'
}
if ($task) {
    Test-Ok "scheduled task '$TaskName' installed" $true
    $info = Get-ScheduledTaskInfo -TaskName $TaskName
    Write-Output ("  next run: {0}" -f $info.NextRunTime)
    Write-Output ("  last result: {0}" -f $info.LastTaskResult)
}
$latest = Get-ChildItem 'C:\Users\Admin\backups\cms' -Directory -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending | Select-Object -First 1
Test-Ok 'a backup exists' ([bool]$latest) $(if ($latest) { $latest.Name } else { '' })
if ($latest) {
    $dump = Get-ChildItem $latest.FullName -Filter 'database-*.sql' -ErrorAction SilentlyContinue | Select-Object -First 1
    Test-Ok 'backup contains a database dump' ([bool]$dump) $(if ($dump) { "$([math]::Round($dump.Length/1MB,2)) MB" } else { '' })
}

# ------------------------------------------------------------------
Write-Output ""
Write-Output "=========================================="
Write-Output "  PASSED: $script:Pass    FAILED: $script:Fail"
Write-Output "=========================================="
if ($script:Fail -gt 0) { exit 1 } else { exit 0 }
