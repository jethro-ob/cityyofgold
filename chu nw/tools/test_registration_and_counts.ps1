# PowerShell smoke test: post a registration and check registration_counts
# Usage: ./test_registration_and_counts.ps1 -BaseUrl 'http://localhost/chu nw'
param(
    [string]$BaseUrl = 'http://localhost/chu nw'
)

function Post-Registration {
    param($payload)
    $json = $payload | ConvertTo-Json
    try {
        $res = Invoke-RestMethod -Uri "$BaseUrl/api/registrations.php" -Method Post -Body $json -ContentType 'application/json'
        return @{ ok = $true; data = $res }
    } catch {
        return @{ ok = $false; error = $_.Exception.Response.StatusCode.Value__ ; message = $_.Exception.Message }
    }
}

function Get-Counts {
    try {
        $res = Invoke-RestMethod -Uri "$BaseUrl/api/registration_counts.php" -Method Get
        return @{ ok = $true; data = $res }
    } catch {
        return @{ ok = $false; error = $_.Exception.Message }
    }
}

Write-Host "Running registration smoke test against $BaseUrl"
$testEmail = "smoketest+$(Get-Random)@example.com"
$payload = @{ name = 'Smoke Tester'; email = $testEmail; phone = ''; location = 'TestCity'; attendees = 1 }

$post = Post-Registration -payload $payload
if ($post.ok) {
    Write-Host "POST success:" -ForegroundColor Green
    $post.data | ConvertTo-Json -Depth 5 | Write-Host
} else {
    Write-Host "POST failed:" -ForegroundColor Red
    $post | ConvertTo-Json -Depth 5 | Write-Host
    Exit 2
}

Start-Sleep -Seconds 1
$counts = Get-Counts
if ($counts.ok) {
    Write-Host "Counts:" -ForegroundColor Green
    $counts.data | ConvertTo-Json -Depth 5 | Write-Host
    Exit 0
} else {
    Write-Host "Counts fetch failed:" -ForegroundColor Red
    $counts | ConvertTo-Json -Depth 5 | Write-Host
    Exit 3
}
