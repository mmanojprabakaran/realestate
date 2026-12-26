# Manual smoke test for the auth API against a running server (php artisan serve --port=8010).
# Requires APP_ENV=local and SMS_DRIVER=log so the OTP is returned as debug_otp.
param([string]$Base = 'http://127.0.0.1:8010/api/v1')

$ErrorActionPreference = 'Stop'
$h = @{ Accept = 'application/json' }
function Call($method, $path, $body = $null, $token = $null) {
    $headers = $h.Clone()
    if ($token) { $headers.Authorization = "Bearer $token" }
    try {
        $r = Invoke-WebRequest -Method $method -Uri "$Base$path" -Headers $headers -ContentType 'application/json' -Body ($(if ($body) { $body | ConvertTo-Json -Depth 5 } else { $null })) -UseBasicParsing
        return @{ status = [int]$r.StatusCode; json = ($r.Content | ConvertFrom-Json) }
    } catch {
        $resp = $_.Exception.Response
        $content = (New-Object System.IO.StreamReader($resp.GetResponseStream())).ReadToEnd()
        return @{ status = [int]$resp.StatusCode; json = ($content | ConvertFrom-Json) }
    }
}
function Check($name, $cond) { if ($cond) { Write-Host "PASS $name" -ForegroundColor Green } else { Write-Host "FAIL $name" -ForegroundColor Red; $script:failed++ } }
$failed = 0
$mobile = '9' + (Get-Random -Minimum 100000000 -Maximum 999999999)
$email = "buyer$mobile@example.com"

$masters = Call GET '/masters'
Check 'masters lists categories' ($masters.status -eq 200 -and $masters.json.data.categories.Count -gt 0)
Check 'masters hides CRM lookups from guests' ($null -eq $masters.json.data.enquiry_sources)
$stateId = ($masters.json.data.states | Where-Object { $_.name -eq 'Tamil Nadu' }).id

$otp = Call POST '/auth/otp/send' @{ identifier = $mobile; purpose = 'REGISTRATION' }
Check 'send registration OTP' ($otp.status -eq 200 -and $otp.json.data.debug_otp)
$again = Call POST '/auth/otp/send' @{ identifier = $mobile; purpose = 'REGISTRATION' }
Check 'OTP resend cooldown enforced' ($again.status -eq 429)

$bad = Call POST '/auth/otp/verify' @{ identifier = $mobile; purpose = 'REGISTRATION'; otp = '000000' }
Check 'wrong OTP rejected' ($bad.status -eq 422)
$ver = Call POST '/auth/otp/verify' @{ identifier = $mobile; purpose = 'REGISTRATION'; otp = $otp.json.data.debug_otp }
Check 'correct OTP verified' ($ver.status -eq 200 -and $ver.json.data.otp_token.Length -eq 64)

$reg = Call POST '/auth/register/buyer' @{ name = 'Test Buyer'; mobile = $mobile; email = $email; password = 'Secret@123'; password_confirmation = 'Secret@123'; city = 'Coimbatore'; state_id = $stateId; otp_token = $ver.json.data.otp_token; terms = $true }
Check 'buyer registered with token' ($reg.status -eq 201 -and $reg.json.data.token)
Check 'mobile marked verified' ($reg.json.data.user.mobile_verified -eq $true)
$reuse = Call POST '/auth/register/buyer' @{ name = 'Other'; mobile = '9876543210'; email = 'x@example.com'; password = 'Secret@123'; password_confirmation = 'Secret@123'; city = 'X'; state_id = $stateId; otp_token = $ver.json.data.otp_token; terms = $true }
Check 'OTP token cannot be reused' ($reuse.status -eq 422)

$adminApp = Call POST '/auth/login' @{ identifier = $email; password = 'Secret@123'; app = 'admin' }
Check 'buyer cannot log into admin app' ($adminApp.status -eq 401)
$login = Call POST '/auth/login' @{ identifier = $mobile; password = 'Secret@123'; device_name = 'smoke' }
Check 'buyer login by mobile' ($login.status -eq 200)
$token = $login.json.data.token
$me = Call GET '/auth/me' $null $token
Check 'me returns buyer profile' ($me.status -eq 200 -and $me.json.data.profile.city -eq 'Coimbatore' -and $null -eq $me.json.data.permissions)
$noauth = Call GET '/auth/me'
Check 'unauthenticated returns 401 JSON' ($noauth.status -eq 401 -and $noauth.json.success -eq $false)

$staff = Call POST '/auth/login' @{ identifier = 'admin@propnest.test'; password = 'Admin@12345'; app = 'admin'; device_name = 'smoke' }
Check 'staff login via admin app' ($staff.status -eq 200 -and $staff.json.data.user.permissions -contains '*')
$staffPortal = Call POST '/auth/login' @{ identifier = 'admin@propnest.test'; password = 'Admin@12345' }
Check 'staff blocked from buyer/seller portal login' ($staffPortal.status -eq 401)

$v = Call POST '/auth/register/seller' @{ name = 'S'; mobile = '123'; email = 'bad'; password = 'weak'; password_confirmation = 'x' }
Check 'validation errors return 422 envelope' ($v.status -eq 422 -and $v.json.errors.mobile -and $v.json.errors.password)

for ($i = 0; $i -lt 5; $i++) { $null = Call POST '/auth/login' @{ identifier = $email; password = 'Wrong@123' } }
$locked = Call POST '/auth/login' @{ identifier = $email; password = 'Secret@123' }
Check 'account locked after repeated failures' ($locked.status -eq 423 -or $locked.status -eq 429)

$out = Call POST '/auth/logout' $null $token
Check 'logout' ($out.status -eq 200)
$after = Call GET '/auth/me' $null $token
Check 'token revoked after logout' ($after.status -eq 401)

Write-Host "`nFailures: $failed"
exit $failed
