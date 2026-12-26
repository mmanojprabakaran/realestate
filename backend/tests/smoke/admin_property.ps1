# Smoke test: staff adds a property with a brand-new seller and publishes it, then edits it.
param(
    [string]$Base = 'http://localhost/realestate/backend/public',
    [string]$Email = 'admin@propnest.test',
    [string]$Password = 'Admin@12345'
)
$ErrorActionPreference = 'Stop'
$pass = 0; $fail = 0
function Check($name, $cond) {
    if ($cond) { Write-Host "PASS $name" -ForegroundColor Green; $script:pass++ } else { Write-Host "FAIL $name" -ForegroundColor Red; $script:fail++ }
}
function Token($html) { [regex]::Match($html, 'name="_token" value="([^"]+)"').Groups[1].Value }

$s = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$login = Invoke-WebRequest -UseBasicParsing "$Base/admin/login" -WebSession $s
$r = Invoke-WebRequest -UseBasicParsing "$Base/admin/login" -Method Post -WebSession $s -Body @{ _token = (Token $login.Content); identifier = $Email; password = $Password } -MaximumRedirection 5
Check 'admin login' ($r.Content -match 'Dashboard')

$form = Invoke-WebRequest -UseBasicParsing "$Base/admin/properties/create" -WebSession $s
Check 'create form loads' ($form.StatusCode -eq 200 -and $form.Content -match 'Who is selling this property')

$ids = @{}
$ids.state_id = [regex]::Match($form.Content, 'name="state_id"[\s\S]*?<option value="(\d+)"').Groups[1].Value
$typeMatch = [regex]::Match($form.Content, 'option value="(\d+)" data-category="(\d+)" data-land="1" data-building="0"')
$typeId = $typeMatch.Groups[1].Value
$ids.category_id = $typeMatch.Groups[2].Value
Check 'form asks land or house' ($form.Content -match 'What are you listing')

$mobile = '9' + (Get-Random -Minimum 100000000 -Maximum 999999999)
$title = "Smoke Test Plot $([guid]::NewGuid().ToString('N').Substring(0, 8))"
$body = @{
    _token = (Token $form.Content); seller_mode = 'new'; seller_name = 'Smoke Seller'; seller_mobile = $mobile; seller_city = 'Coimbatore'
    contact_person = 'Smoke Seller'; relationship = 'OWNER'; contact_mobile = $mobile; preferred_contact_time = 'ANYTIME'
    listing_type = 'SALE'; title = $title; category_id = $ids.category_id; type_id = $typeId
    state_id = $ids.state_id; city_name = 'Coimbatore'; locality_name = 'Periyanaickenpalayam'
    land_area = '4'; land_area_unit = 'CENT'; facing = 'EAST'; dtcp_approval = 'YES'; cmda_approval = 'NA'; rera_approval = 'NA'
    expected_price = '1100000'; price_type = 'TOTAL'; is_negotiable = '1'; authorization_confirmed = '1'; submit_action = 'publish'
}
$r = Invoke-WebRequest -UseBasicParsing "$Base/admin/properties" -Method Post -WebSession $s -Body $body -MaximumRedirection 5
Check 'store redirects to review page' ($r.Content -match 'created and published')
$code = [regex]::Match($r.Content, 'RE-\d+').Value
Check "property code returned ($code)" ($code -ne '')

$list = Invoke-WebRequest -UseBasicParsing "$Base/properties?q=$([uri]::EscapeDataString($title))"
Check 'listed on public website' ($list.Content -match [regex]::Escape($title))
Check 'seller mobile NOT on public page' (-not ($list.Content -match $mobile))

$sellers = Invoke-WebRequest -UseBasicParsing "$Base/admin/sellers" -WebSession $s
Check 'new seller account created' ($sellers.Content -match $mobile)

$editUrl = [regex]::Match($r.Content, "$([regex]::Escape($Base))/admin/properties/(\d+)/edit").Value
$edit = Invoke-WebRequest -UseBasicParsing $editUrl -WebSession $s
Check 'edit form loads' ($edit.StatusCode -eq 200 -and $edit.Content -match [regex]::Escape($title))

$dup = $body.Clone(); $dup._token = (Token $edit.Content)
$r = Invoke-WebRequest -UseBasicParsing "$Base/admin/properties" -Method Post -WebSession $s -Body $dup -MaximumRedirection 5
Check 'duplicate seller mobile rejected' ($r.Content -match 'already been taken')

Write-Host "`n$pass passed, $fail failed"
exit $fail
