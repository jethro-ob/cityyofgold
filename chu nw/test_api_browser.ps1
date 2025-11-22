$response = Invoke-WebRequest -Uri "http://localhost/chu%20nw/api/registration_counts.php" -Method Get
Write-Output "Response Status: $($response.StatusCode)"
Write-Output "Response Headers: $($response.Headers | ConvertTo-Json)"
Write-Output "Response Content: $($response.Content)"

try {
    $data = $response.Content | ConvertFrom-Json
    Write-Output "Parsed JSON: $($data | ConvertTo-Json -Depth 3)"
} catch {
    Write-Output "Failed to parse JSON: $($_.Exception.Message)"
}