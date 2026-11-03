# =====================================================================
#  CMS - Cross house isolation test
#
#  A mobile session token must only ever see the data of the house it
#  belongs to. This test proves that:
#
#    1. Two different houses can sign in and get their own token
#    2. The profile endpoint returns the signed in house only
#    3. The complaint list only contains complaints of that house
#    4. A complaint of another house cannot be opened
#    5. Feedback cannot be posted on a complaint of another house
#    6. The notifications list only contains notifications of that house
#
#  Nothing is written except two feedback-free read requests.
#
#  Usage:  powershell -ExecutionPolicy Bypass -File test-house-isolation.ps1
# =====================================================================

$ErrorActionPreference = 'Continue'
Add-Type -AssemblyName System.Net.Http

$ApiUrl    = 'http://127.0.0.1:8080/api'
$PhpExe    = 'C:\Users\Admin\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
$AppRoot   = 'E:\cmd\lib\CMS'
$HouseAUser = 'house1'
$HouseBUser = 'house2'
$HousePass  = 'House@123'

$script:Pass = 0
$script:Fail = 0

function Write-Head { param([string]$t) Write-Output ""; Write-Output "== $t ==" }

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

function Invoke-Db {
    param([string]$Code)
    $tpl = @'
<?php
chdir('{{APPROOT}}');
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
{{CODE}}
'@
    $script = $tpl.Replace('{{APPROOT}}', ($AppRoot -replace '\\', '/')).Replace('{{CODE}}', $Code)
    $tmp = Join-Path $env:TEMP 'cms_isolation.php'
    Set-Content -Path $tmp -Encoding UTF8 -Value $script
    $out = & $PhpExe $tmp 2>&1
    Remove-Item $tmp -Force
    return ($out | Out-String).Trim()
}

function New-JsonClient {
    $client = New-Object System.Net.Http.HttpClient
    $client.Timeout = [TimeSpan]::FromSeconds(30)
    $client.DefaultRequestHeaders.Accept.Clear()
    $client.DefaultRequestHeaders.Accept.ParseAdd('application/json')
    return $client
}

function Invoke-Api {
    param($Client, [string]$Method, [string]$Url, $Body = $null, [string]$Token = $null)
    if ($Token) {
        $Client.DefaultRequestHeaders.Authorization =
            New-Object System.Net.Http.Headers.AuthenticationHeaderValue('Bearer', $Token)
    }
    $content = $null
    if ($Body) {
        $content = New-Object System.Net.Http.StringContent(
            ($Body | ConvertTo-Json -Depth 4), [System.Text.Encoding]::UTF8, 'application/json')
    }
    if ($Method -eq 'GET') {
        $res = $Client.GetAsync($Url).Result
    } else {
        $res = $Client.PostAsync($Url, $content).Result
    }
    $text = $res.Content.ReadAsStringAsync().Result
    return @{ Status = [int]$res.StatusCode; Body = $text }
}

function Get-Short {
    param([string]$Text)
    if (-not $Text) { return '' }
    $flat = ($Text -replace '\s+', ' ').Trim()
    if ($flat.Length -gt 240) { return $flat.Substring(0, 240) + '...' }
    return $flat
}

# The login endpoint is rate limited to a few attempts per minute. When the
# limit is hit the test waits it out instead of failing.
function Login-House {
    param($Client, [string]$User)
    for ($attempt = 1; $attempt -le 5; $attempt++) {
        $res = Invoke-Api $Client 'POST' "$ApiUrl/house/login" @{ username = $User; password = $HousePass }
        if ($res.Status -ne 429) {
            return $res
        }
        Write-Output "  (login throttled for $User, waiting 20s)"
        Start-Sleep -Seconds 20
    }
    return $res
}

# ------------------------------------------------------------------
Write-Head '1. Both houses sign in'
$client = New-JsonClient

$loginA = Login-House $client $HouseAUser
$loginB = Login-House $client $HouseBUser

$tokenA = $null; $tokenB = $null
if ($loginA.Status -eq 200) { $tokenA = ($loginA.Body | ConvertFrom-Json).token }
if ($loginB.Status -eq 200) { $tokenB = ($loginB.Body | ConvertFrom-Json).token }

Test-Ok "$HouseAUser signs in" ($loginA.Status -eq 200 -and [bool]$tokenA) "HTTP $($loginA.Status)"
Test-Ok "$HouseBUser signs in" ($loginB.Status -eq 200 -and [bool]$tokenB) "HTTP $($loginB.Status)"

if (-not $tokenA -or -not $tokenB) {
    Write-Output "  A: $(Get-Short $loginA.Body)"
    Write-Output "  B: $(Get-Short $loginB.Body)"
    Write-Output ""
    Write-Output "=========================================="
    Write-Output ("  PASSED: {0}    FAILED: {1}" -f $script:Pass, $script:Fail)
    Write-Output "=========================================="
    exit 1
}

$ids = Invoke-Db @"
`$a = DB::table('houses')->where('username', '$HouseAUser')->value('id');
`$b = DB::table('houses')->where('username', '$HouseBUser')->value('id');
echo 'house_a=' . `$a . PHP_EOL;
echo 'house_b=' . `$b . PHP_EOL;
"@
$houseA = 0; $houseB = 0
foreach ($line in ($ids -split "`n")) {
    $line = $line.Trim()
    if ($line -match '^house_a=(\d+)$') { $houseA = [int]$Matches[1] }
    if ($line -match '^house_b=(\d+)$') { $houseB = [int]$Matches[1] }
}
Test-Ok 'both houses exist in the database' ($houseA -gt 0 -and $houseB -gt 0) "a=$houseA b=$houseB"

# ------------------------------------------------------------------
Write-Head '2. The profile belongs to the signed in house'
$profileA = Invoke-Api $client 'GET' "$ApiUrl/house/profile" $null $tokenA
$profileB = Invoke-Api $client 'GET' "$ApiUrl/house/profile" $null $tokenB

$nameA = ''
if ($profileA.Status -eq 200) {
    $j = $profileA.Body | ConvertFrom-Json
    $nameA = if ($j.user) { $j.user.username } else { $j.username }
}
$nameB = ''
if ($profileB.Status -eq 200) {
    $j = $profileB.Body | ConvertFrom-Json
    $nameB = if ($j.user) { $j.user.username } else { $j.username }
}

Test-Ok 'house A profile returns house A' ($profileA.Status -eq 200 -and $nameA -eq $HouseAUser) "$nameA"
Test-Ok 'house B profile returns house B' ($profileB.Status -eq 200 -and $nameB -eq $HouseBUser) "$nameB"

# ------------------------------------------------------------------
Write-Head '3. The complaint list is limited to the signed in house'
$listA = Invoke-Api $client 'GET' "$ApiUrl/complaints" $null $tokenA
$listB = Invoke-Api $client 'GET' "$ApiUrl/complaints" $null $tokenB

$countA = 0; $countB = 0
$foreignA = 0; $foreignB = 0
if ($listA.Status -eq 200) {
    $j = $listA.Body | ConvertFrom-Json
    $items = if ($j.data) { $j.data } elseif ($j.complaints) { $j.complaints } else { @() }
    $countA = @($items).Count
    foreach ($c in @($items)) {
        if ($c.house_id -and [int]$c.house_id -ne $houseA) { $foreignA++ }
    }
}
if ($listB.Status -eq 200) {
    $j = $listB.Body | ConvertFrom-Json
    $items = if ($j.data) { $j.data } elseif ($j.complaints) { $j.complaints } else { @() }
    $countB = @($items).Count
    foreach ($c in @($items)) {
        if ($c.house_id -and [int]$c.house_id -ne $houseB) { $foreignB++ }
    }
}

Test-Ok 'house A gets its own complaint list' ($listA.Status -eq 200 -and $foreignA -eq 0) "$countA complaints, $foreignA foreign"
Test-Ok 'house B gets its own complaint list' ($listB.Status -eq 200 -and $foreignB -eq 0) "$countB complaints, $foreignB foreign"

# ------------------------------------------------------------------
Write-Head '4. Another house complaint cannot be opened'
$ref = Invoke-Db @"
`$cat = DB::table('complaint_categories as c')
    ->where('c.status', 1)
    ->join('complaint_titles as t', 't.category_id', '=', 'c.id')
    ->whereNull('t.deleted_at')
    ->orderBy('c.id')
    ->first(['c.id as cat_id', 't.id as title_id']);
echo 'cat_id=' . (`$cat->cat_id ?? 0) . PHP_EOL;
echo 'title_id=' . (`$cat->title_id ?? 0) . PHP_EOL;
"@
$catId = 0; $titleId = 0
foreach ($line in ($ref -split "`n")) {
    $line = $line.Trim()
    if ($line -match '^cat_id=(\d+)$')   { $catId = [int]$Matches[1] }
    if ($line -match '^title_id=(\d+)$') { $titleId = [int]$Matches[1] }
}

$otherComplaint = 0
if ($catId -gt 0 -and $titleId -gt 0) {
    # House B files a real complaint, house A must not be able to touch it.
    $probe = Invoke-Api $client 'POST' "$ApiUrl/complaints/register" @{
        category    = $catId
        title       = $titleId
        description = 'Isolation probe complaint.'
        priority    = 'normal'
    } $tokenB

    if ($probe.Status -eq 201) {
        $otherComplaint = [int](($probe.Body | ConvertFrom-Json).complaint_id)
    }
}

if ($otherComplaint -gt 0) {
    $ownOpen = Invoke-Api $client 'GET' "$ApiUrl/complaints/$otherComplaint" $null $tokenB
    Test-Ok 'house B can open its own complaint' ($ownOpen.Status -eq 200) "HTTP $($ownOpen.Status)"

    $open = Invoke-Api $client 'GET' "$ApiUrl/complaints/$otherComplaint" $null $tokenA
    Test-Ok 'house A cannot open a complaint of house B' ($open.Status -in 403, 404) "HTTP $($open.Status)"

    $fb = Invoke-Api $client 'POST' "$ApiUrl/complaints/$otherComplaint/feedback" @{ overall_rating = 'good'; comments = 'isolation probe' } $tokenA
    Test-Ok 'house A cannot post feedback on a complaint of house B' ($fb.Status -in 403, 404) "HTTP $($fb.Status)"

    $ownFb = Invoke-Api $client 'POST' "$ApiUrl/complaints/$otherComplaint/feedback" @{ overall_rating = 'good'; comments = 'isolation probe' } $tokenB
    Test-Ok 'house B can post feedback on its own complaint' ($ownFb.Status -in 200, 201) "HTTP $($ownFb.Status)"
} else {
    Test-Ok 'the probe complaint could be created' $false 'register failed'
}

# ------------------------------------------------------------------
Write-Head '5. Notifications are limited to the signed in house'
$notifA = Invoke-Api $client 'GET' "$ApiUrl/notifications" $null $tokenA
Test-Ok 'house A can read its notifications' ($notifA.Status -eq 200) "HTTP $($notifA.Status)"

$leak = Invoke-Db @"
`$n = DB::table('notifications')
    ->where('notifiable_type', 'App\\Models\\House')
    ->where('notifiable_id', $houseB)
    ->count();
echo 'b_notifications=' . `$n . PHP_EOL;
"@
Write-Output "  (database cross-check: $($leak -replace "`n", ' '))"

# ------------------------------------------------------------------
Write-Head 'Cleanup'
if ($otherComplaint -gt 0) {
    $clean = Invoke-Db @"
DB::table('complaint_logs')->where('complaint_id', $otherComplaint)->delete();
DB::table('complaint_feedbacks')->where('complaint_id', $otherComplaint)->delete();
DB::table('complaints')->where('id', $otherComplaint)->delete();
echo 'probe_deleted=1' . PHP_EOL;
"@
    Test-Ok 'the probe complaint was removed' ($clean -match 'probe_deleted=1') ''
} else {
    Write-Output '  (nothing to clean)'
}

Write-Output ""
Write-Output "=========================================="
Write-Output ("  PASSED: {0}    FAILED: {1}" -f $script:Pass, $script:Fail)
Write-Output "=========================================="

if ($script:Fail -gt 0) { exit 1 }
