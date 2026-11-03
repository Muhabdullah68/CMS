# =====================================================================
#  CMS - Identity bridge acceptance test
#
#  Proves the full resident journey works end to end:
#
#    1. The app registers a new resident          (mobile API)
#    2. The request shows up in the admin queue     (admin panel)
#    3. The admin approves it                      (admin panel)
#    4. The resident can now sign in on the app    (mobile API)
#    5. A house identity is created with the right region scope
#    6. The resident files a complaint on the app
#    7. That complaint is visible in the admin list of the correct
#       GE (city) queue
#
#  Everything the test creates is removed again at the end.
#
#  Usage:  powershell -ExecutionPolicy Bypass -File test-identity-bridge.ps1
# =====================================================================

$ErrorActionPreference = 'Continue'
Add-Type -AssemblyName System.Net.Http

$ApiUrl    = 'http://127.0.0.1:8080/api'
$SiteUrl   = 'http://127.0.0.1:8080'
$PhpExe    = 'C:\Users\Admin\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
$AppRoot   = 'E:\cmd\lib\CMS'

$Stamp    = Get-Date -Format 'HHmmss'
$Username = "bridge_$Stamp"
$Password = 'Bridge@Test123'
$Email    = "$Username@example.test"
$Phone    = '0300' + (Get-Random -Minimum 1000000 -Maximum 9999999)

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
    $tmp = Join-Path $env:TEMP 'cms_bridge.php'
    Set-Content -Path $tmp -Encoding UTF8 -Value $script
    $out = & $PhpExe $tmp 2>&1
    Remove-Item $tmp -Force
    return ($out | Out-String).Trim()
}

function Get-Csrf {
    param([string]$Html)
    if ($Html -match 'name="_token"[^>]*value="([^"]+)"') { return $Matches[1] }
    if ($Html -match 'value="([^"]+)"[^>]*name="_token"') { return $Matches[1] }
    return $null
}

function New-JsonClient {
    $client = New-Object System.Net.Http.HttpClient
    $client.Timeout = [TimeSpan]::FromSeconds(30)
    $client.DefaultRequestHeaders.Accept.Clear()
    $client.DefaultRequestHeaders.Accept.ParseAdd('application/json')
    return $client
}

function Post-Json {
    param($Client, [string]$Url, [string]$Json, [string]$Token = $null)
    if ($Token) {
        $Client.DefaultRequestHeaders.Authorization =
            New-Object System.Net.Http.Headers.AuthenticationHeaderValue('Bearer', $Token)
    }
    $content = New-Object System.Net.Http.StringContent($Json, [System.Text.Encoding]::UTF8, 'application/json')
    $res = $Client.PostAsync($Url, $content).Result
    $body = $res.Content.ReadAsStringAsync().Result
    return @{ Status = [int]$res.StatusCode; Body = $body }
}

function New-FormContent {
    param([hashtable]$Fields)
    $pairs = @()
    foreach ($key in $Fields.Keys) {
        $pairs += ([uri]::EscapeDataString($key) + '=' + [uri]::EscapeDataString([string]$Fields[$key]))
    }
    return New-Object System.Net.Http.StringContent(($pairs -join '&'), [System.Text.Encoding]::UTF8, 'application/x-www-form-urlencoded')
}

# ------------------------------------------------------------------
Write-Output "Resident under test: $Username"

Write-Head 'Reference data'
$ref = Invoke-Db @'
$ge = DB::table('users')->where('username', 'ge.karachi')->first();
$geCities = json_decode($ge->city_ids ?? '[]', true) ?: [];
$geSectors = json_decode($ge->sector_ids ?? '[]', true) ?: [];

$city = null;
if ($geCities && $geSectors) {
    // Use the area the GE account is responsible for, so the test can prove
    // the complaint lands in that GE queue and not just in the global list.
    $city = DB::table('cities as c')
        ->whereIn('c.id', $geCities)
        ->where('c.status', 1)
        ->join('sectors as s', 's.city_id', '=', 'c.id')
        ->whereIn('s.id', $geSectors)
        ->where('s.status', 1)
        ->orderBy('c.id')
        ->first(['c.id as city_id', 'c.cme_id as cme_id', 's.id as sector_id']);
}
if (! $city) {
    $city = DB::table('cities as c')
        ->where('c.status', 1)
        ->join('sectors as s', 's.city_id', '=', 'c.id')
        ->where('s.status', 1)
        ->orderBy('c.id')
        ->first(['c.id as city_id', 'c.cme_id as cme_id', 's.id as sector_id']);
}
if ($city) {
    echo 'city_id=' . $city->city_id . PHP_EOL;
    echo 'sector_id=' . $city->sector_id . PHP_EOL;
    echo 'cme_id=' . ($city->cme_id ?? '') . PHP_EOL;
}
'@
$cityId = 0; $sectorId = 0; $cmeId = $null
foreach ($line in ($ref -split "`n")) {
    $line = $line.Trim()
    if ($line -match '^city_id=(\d+)$')   { $cityId = [int]$Matches[1] }
    if ($line -match '^sector_id=(\d+)$') { $sectorId = [int]$Matches[1] }
    if ($line -match '^cme_id=(\d+)$')    { $cmeId = [int]$Matches[1] }
}
Test-Ok 'a city with a sector is available' ($cityId -gt 0 -and $sectorId -gt 0) "city=$cityId sector=$sectorId cme=$cmeId"

$cat = Invoke-Db @'
$cat = DB::table('complaint_categories as c')
    ->where('c.status', 1)
    ->join('complaint_titles as t', 't.category_id', '=', 'c.id')
    ->whereNull('t.deleted_at')
    ->orderBy('c.id')
    ->first(['c.id as cat_id', 't.id as title_id']);
if ($cat) { echo 'cat_id=' . $cat->cat_id . PHP_EOL . 'title_id=' . $cat->title_id . PHP_EOL; }
'@
$catId = 0; $titleId = 0
foreach ($line in ($cat -split "`n")) {
    $line = $line.Trim()
    if ($line -match '^cat_id=(\d+)$')   { $catId = [int]$Matches[1] }
    if ($line -match '^title_id=(\d+)$') { $titleId = [int]$Matches[1] }
}
Test-Ok 'a complaint category is available' ($catId -gt 0 -and $titleId -gt 0) "category=$catId title=$titleId"

# ------------------------------------------------------------------
Write-Head '1. Resident registers from the app'
$apiClient = New-JsonClient
$payloadObj = [ordered]@{
    username = $Username
    name     = 'Bridge Test Resident'
    email    = $Email
    phone    = $Phone
    password = $Password
    password_confirmation = $Password
    city_id  = $cityId
    sector_ids = @($sectorId)
}
if ($cmeId) { $payloadObj['cme_id'] = $cmeId }
$payload = ($payloadObj | ConvertTo-Json -Depth 4)
$r = Post-Json $apiClient "$ApiUrl/registration/register" $payload
Test-Ok 'POST /api/registration/register' ($r.Status -eq 201) "HTTP $($r.Status)"
$regId = 0
if ($r.Status -eq 201) {
    $j = $r.Body | ConvertFrom-Json
    $regId = [int]$j.reference
    Test-Ok 'request starts as pending' ($j.status -eq 'pending') $j.status
} else {
    Write-Output "  body: $($r.Body)"
}

# ------------------------------------------------------------------
Write-Head '2. Admin signs in and sees the request'
$handler = New-Object System.Net.Http.HttpClientHandler
$handler.CookieContainer = New-Object System.Net.CookieContainer
$handler.AllowAutoRedirect = $true
$admin = New-Object System.Net.Http.HttpClient($handler)
$admin.Timeout = [TimeSpan]::FromSeconds(30)

$loginPage = $admin.GetAsync("$SiteUrl/admin/login").Result
$csrf = Get-Csrf ($loginPage.Content.ReadAsStringAsync().Result)
Test-Ok 'admin login form exposes a CSRF token' ([bool]$csrf)

$form = New-FormContent @{ _token = $csrf; username = 'admin'; password = 'Admin@12345' }
$loginRes = $admin.PostAsync("$SiteUrl/admin/login", $form).Result
$loginBody = $loginRes.Content.ReadAsStringAsync().Result
$landed = $loginRes.RequestMessage.RequestUri.AbsolutePath
# The admin must really end up inside the panel. Landing back on the login
# form means the session cookie was dropped, so that is a failure.
$adminOk = ([int]$loginRes.StatusCode -eq 200) -and ($landed -like '/admin*') -and ($landed -notlike '/admin/login*')
Test-Ok 'admin signs in and lands in the admin area' $adminOk "$landed (HTTP $([int]$loginRes.StatusCode))"

$listRes = $admin.GetAsync("$SiteUrl/admin/registration-requests").Result
$listBody = $listRes.Content.ReadAsStringAsync().Result
Test-Ok 'GET /admin/registration-requests' ([int]$listRes.StatusCode -eq 200) "HTTP $([int]$listRes.StatusCode)"
Test-Ok 'the app registration is listed for the admin' ($listBody -match [regex]::Escape($Username)) $Username

# ------------------------------------------------------------------
Write-Head '3. Admin approves the request'
$pageRes = $admin.GetAsync("$SiteUrl/admin/registration-requests/$regId").Result
$pageBody = $pageRes.Content.ReadAsStringAsync().Result
$csrf2 = Get-Csrf $pageBody
if (-not $csrf2) { $csrf2 = Get-Csrf $listBody }
$approveForm = New-FormContent @{ _token = $csrf2 }
$approveRes = $admin.PostAsync("$SiteUrl/admin/registration-requests/$regId/approve", $approveForm).Result
$approveBody = $approveRes.Content.ReadAsStringAsync().Result
Write-Output "  approve -> HTTP $([int]$approveRes.StatusCode) $($approveRes.RequestMessage.RequestUri.AbsolutePath)"

$approvedRow = Invoke-Db @"
`$r = DB::table('registration_requests')->where('id', $regId)->first();
echo 'status=' . (`$r->status ?? 'missing') . PHP_EOL;
echo 'portal_users=' . DB::table('frontend_users')->where('username', '$Username')->count() . PHP_EOL;
"@
Test-Ok 'request marked approved' ($approvedRow -match 'status=approved') ($approvedRow -replace "`n", ' ')
Test-Ok 'a portal identity was created' ($approvedRow -match 'portal_users=1') 'frontend_users row'

# ------------------------------------------------------------------
Write-Head '4. The approved resident signs in on the app'
$loginJson = (@{ username = $Username; password = $Password } | ConvertTo-Json)
$r = Post-Json $apiClient "$ApiUrl/house/login" $loginJson
Test-Ok 'POST /api/house/login' ($r.Status -eq 200) "HTTP $($r.Status)"
$token = $null; $cityFromLogin = 0; $sectorFromLogin = 0
if ($r.Status -eq 200) {
    $j = $r.Body | ConvertFrom-Json
    $token = $j.token
    $cityFromLogin = [int]$j.user.city_id
    $sectorFromLogin = [int]$j.user.sector_id
    Test-Ok 'the app returns a session token' ([bool]$token)
    Test-Ok 'the session carries the chosen city' ($cityFromLogin -eq $cityId) "city=$cityFromLogin"
    Test-Ok 'the session carries the chosen sector' ($sectorFromLogin -eq $sectorId) "sector=$sectorFromLogin"
} else {
    Write-Output "  body: $($r.Body)"
}

$houseRow = Invoke-Db @"
`$h = DB::table('houses')->where('username', '$Username')->first();
echo 'houses=' . DB::table('houses')->where('username', '$Username')->count() . PHP_EOL;
echo 'city_id=' . (`$h->city_id ?? 'none') . PHP_EOL;
echo 'sector_id=' . (`$h->sector_id ?? 'none') . PHP_EOL;
echo 'password_ok=' . (`$h && password_verify('$Password', `$h->password) ? 'yes' : 'no') . PHP_EOL;
"@
Test-Ok 'a house identity was created for the resident' ($houseRow -match 'houses=1') 'houses row'
Test-Ok 'the house is scoped to the chosen city' ($houseRow -match "city_id=$cityId") ''
Test-Ok 'the house is scoped to the chosen sector' ($houseRow -match "sector_id=$sectorId") ''
Test-Ok 'the resident password works on the app account' ($houseRow -match 'password_ok=yes') ($houseRow -replace "`n", ' ')

# ------------------------------------------------------------------
Write-Head '5. The resident files a complaint from the app'
$complaintJson = @{
    category    = $catId
    title       = $titleId
    description = 'Identity bridge acceptance test complaint.'
    priority    = 'normal'
} | ConvertTo-Json
$r = Post-Json $apiClient "$ApiUrl/complaints/register" $complaintJson $token
Test-Ok 'POST /api/complaints/register' ($r.Status -eq 201) "HTTP $($r.Status)"
$ticket = $null; $complaintId = 0
if ($r.Status -eq 201) {
    $j = $r.Body | ConvertFrom-Json
    $ticket = $j.ticket_number
    $complaintId = [int]$j.complaint_id
    Test-Ok 'the complaint gets a real ticket number' ([bool]$ticket) $ticket
} else {
    Write-Output "  body: $($r.Body)"
}

# ------------------------------------------------------------------
Write-Head '6. The complaint reaches the right GE queue'
if ($ticket) {
    # 6a. The complaint must carry the region the resident signed up with.
    $scopeRow = Invoke-Db @"
`$c = DB::table('complaints')->where('id', $complaintId)->first();
echo 'city_id=' . (`$c->city_id ?? 'none') . PHP_EOL;
echo 'sector_id=' . (`$c->sector_id ?? 'none') . PHP_EOL;
"@
    Test-Ok 'the complaint is stored with the resident city' ($scopeRow -match "city_id=$cityId") ''
    Test-Ok 'the complaint is stored with the resident sector' ($scopeRow -match "sector_id=$sectorId") ''

    # 6b. The admin (global access) must find it.
    $compRes = $admin.GetAsync("$SiteUrl/admin/complaints?search=$complaintId").Result
    $compBody = $compRes.Content.ReadAsStringAsync().Result
    Test-Ok 'GET /admin/complaints' ([int]$compRes.StatusCode -eq 200) "HTTP $([int]$compRes.StatusCode)"
    Test-Ok 'the complaint is listed for the admin' ($compBody -match [regex]::Escape([string]$complaintId)) "id=$complaintId"

    # 6c. The GE responsible for that city must find it in their own queue.
    $geHandler = New-Object System.Net.Http.HttpClientHandler
    $geHandler.CookieContainer = New-Object System.Net.CookieContainer
    $geHandler.AllowAutoRedirect = $true
    $ge = New-Object System.Net.Http.HttpClient($geHandler)
    $ge.Timeout = [TimeSpan]::FromSeconds(30)

    $geLoginPage = $ge.GetAsync("$SiteUrl/admin/login").Result
    $geCsrf = Get-Csrf ($geLoginPage.Content.ReadAsStringAsync().Result)
    $geForm = New-FormContent @{ _token = $geCsrf; username = 'ge.karachi'; password = 'Password@123' }
    $geLogin = $ge.PostAsync("$SiteUrl/admin/login", $geForm).Result
    $geLanded = $geLogin.RequestMessage.RequestUri.AbsolutePath
    Test-Ok 'the GE signs in' (($geLanded -like '/admin*') -and ($geLanded -notlike '/admin/login*')) "$geLanded"

    $geComp = $ge.GetAsync("$SiteUrl/admin/complaints?search=$complaintId").Result
    $geBody = $geComp.Content.ReadAsStringAsync().Result
    Test-Ok 'GET /admin/complaints as the GE' ([int]$geComp.StatusCode -eq 200) "HTTP $([int]$geComp.StatusCode)"
    Test-Ok 'the complaint is in the GE queue for that city' ($geBody -match [regex]::Escape([string]$complaintId)) "GE city=$cityId"
}

# ------------------------------------------------------------------
Write-Head 'Cleanup'
$clean = Invoke-Db @"
if ($complaintId) {
    DB::table('complaint_logs')->where('complaint_id', $complaintId)->delete();
    DB::table('complaint_attachments')->where('complaint_id', $complaintId)->delete();
    DB::table('complaints')->where('id', $complaintId)->delete();
    echo 'complaint_deleted=1' . PHP_EOL;
}
`$house = DB::table('houses')->where('username', '$Username')->first();
if (`$house) {
    DB::table('personal_access_tokens')->where('tokenable_id', `$house->id)->where('tokenable_type', 'App\\Models\\House')->delete();
    DB::table('houses')->where('id', `$house->id)->delete();
    echo 'house_deleted=1' . PHP_EOL;
}
DB::table('frontend_users')->where('username', '$Username')->delete();
DB::table('registration_requests')->where('username', '$Username')->delete();
echo 'portal_deleted=1' . PHP_EOL;
"@
Test-Ok 'test data removed' ($clean -match 'complaint_deleted=1' -and $clean -match 'house_deleted=1') ($clean -replace "`n", ' ')

$admin.Dispose()
$apiClient.Dispose()

Write-Output ""
Write-Output "=========================================="
Write-Output "  PASSED: $script:Pass    FAILED: $script:Fail"
Write-Output "=========================================="
if ($script:Fail -gt 0) { exit 1 } else { exit 0 }
