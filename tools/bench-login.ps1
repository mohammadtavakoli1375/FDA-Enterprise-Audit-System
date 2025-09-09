# Login Performance Benchmark Script
# Tests login endpoint performance with multiple requests

$body = '{"login":"admin","password":"admin123"}'
$u = 'http://127.0.0.1:8000/api/auth/login.php'
$N = 50
$times = @()

Write-Host "Starting login benchmark with $N requests..."
Write-Host "Target URL: $u"
Write-Host "Payload: $body"
Write-Host ""

for($i = 0; $i -lt $N; $i++) {
    $s = Get-Date
    try {
        $r = Invoke-WebRequest -Uri $u -Method POST -ContentType 'application/json' -Body $body -ErrorAction Stop
        $duration = ((Get-Date) - $s).TotalMilliseconds
        $times += $duration
        
        if ($i % 10 -eq 0) {
            Write-Host "Progress: $($i+1)/$N - Last: $([math]::Round($duration))ms"
        }
    } catch {
        Write-Host "Error on request $($i+1): $($_.Exception.Message)"
        $times += 9999 # Mark as failed
    }
}

# Calculate statistics
$sortedTimes = $times | Sort-Object
$p50 = [math]::Round($sortedTimes[[int]($N * 0.5)])
$p95 = [math]::Round($sortedTimes[[int]($N * 0.95)])
$max = [math]::Round($sortedTimes[-1])
$min = [math]::Round($sortedTimes[0])
$avg = [math]::Round(($times | Measure-Object -Average).Average)

Write-Host ""
Write-Host "=== BENCHMARK RESULTS ==="
Write-Host "Requests: $N"
Write-Host "Min: ${min}ms"
Write-Host "Average: ${avg}ms"
Write-Host "p50: ${p50}ms"
Write-Host "p95: ${p95}ms"
Write-Host "Max: ${max}ms"

# Save results
$timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
$results = @"
=== LOGIN BENCHMARK RESULTS ===
Timestamp: $timestamp
Requests: $N
Target: $u

Statistics:
Min: ${min}ms
Average: ${avg}ms
p50 (median): ${p50}ms
p95: ${p95}ms
Max: ${max}ms

Raw times (ms): $($times -join ', ')
"@

$results | Out-File -FilePath "logs/bench-before.txt" -Encoding UTF8
Write-Host ""
Write-Host "Results saved to logs/bench-before.txt"