<#
PowerShell test script: logs in to `api/auth.php` and uploads a file to `api/upload_flyer.php` using the same session.
Usage examples:
  # interactive prompt for credentials
  PS> .\tools\test_upload_flyer.ps1 -BaseUrl 'http://localhost/chu nw' -ProgramId 1 -File 'C:\temp\test.jpg'

  # provide credentials as args
  PS> .\tools\test_upload_flyer.ps1 -BaseUrl 'http://localhost/chu nw' -Username 'admin' -Password 'secret' -ProgramId 1 -File 'C:\temp\test.jpg'

Notes:
- Adjust BaseUrl to match your local site root. If using XAMPP on Windows, a typical BaseUrl is 'http://localhost/chu nw' (ensure spaces are correct in the path).
- The script requires PowerShell 5+ and that the API endpoints accept credentials as JSON on POST to api/auth.php.
- If your auth endpoint expects form-encoded data instead of JSON, modify the login Invoke-RestMethod call accordingly.
#>
param(
    [string]$BaseUrl = 'http://localhost/chu nw',
    [string]$Username = 'admin',
    [string]$Password = 'password',
    [string]$File = 'C:\path\to\test.jpg',
    [int]$ProgramId = 1
)

if (-not (Test-Path $File)) {
    Write-Error "File not found: $File"; exit 2
}

# Create a web session to hold cookies
$ws = New-Object Microsoft.PowerShell.Commands.WebRequestSession

# Login (JSON POST). Adjust if your API expects form data instead.
$loginBody = @{ username = $Username; password = $Password } | ConvertTo-Json
try {
    $login = Invoke-RestMethod -Uri "$BaseUrl/api/auth.php" -Method Post -Body $loginBody -ContentType 'application/json' -WebSession $ws -ErrorAction Stop
    Write-Host "Login response:`n" ($login | ConvertTo-Json -Depth 4)
} catch {
    Write-Error "Login failed: $_"; exit 3
}

# Upload flyer
try {
    $form = @{
        program_id = $ProgramId
        image = Get-Item -Path $File
    }
    $resp = Invoke-WebRequest -Uri "$BaseUrl/api/upload_flyer.php" -Method Post -WebSession $ws -Form $form -ErrorAction Stop
    Write-Host "Upload response status: $($resp.StatusCode)"
    try { Write-Host ($resp.Content | ConvertFrom-Json | ConvertTo-Json -Depth 5) } catch { Write-Host $resp.Content }
} catch {
    Write-Error "Upload failed: $_"; exit 4
}

Write-Host "Done. If upload succeeded, open the site and check Upcoming Events for Program ID $ProgramId."