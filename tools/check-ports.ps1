# Check Ports Script - Checks the status of ports 3000 and 8000

Write-Host "🔍 Checking ports 3000 and 8000..." -ForegroundColor Cyan
Write-Host ""

$connections = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue | Where-Object { $_.LocalPort -in 3000,8000 }

if ($connections) {
    Write-Host "📊 Active listening ports:" -ForegroundColor Green
    $connections | Select-Object LocalAddress,LocalPort,OwningProcess | Format-Table -AutoSize
    
    foreach ($conn in $connections) {
        $process = Get-Process -Id $conn.OwningProcess -ErrorAction SilentlyContinue
        if ($process) {
            Write-Host "Port $($conn.LocalPort): $($process.ProcessName) (PID: $($conn.OwningProcess))" -ForegroundColor Yellow
        }
    }
}
else {
    Write-Host "❌ No processes listening on ports 3000 or 8000" -ForegroundColor Red
}

Write-Host ""
Write-Host "✅ Port check completed" -ForegroundColor Green
