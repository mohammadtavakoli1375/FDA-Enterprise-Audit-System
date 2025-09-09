# Dev Server Startup Script
# Starts PHP built-in server on port 8000

$ErrorActionPreference = "Stop"

Write-Host "🚀 Starting PHP dev server..." -ForegroundColor Cyan

# Check if port 8000 is already in use
$existingProcess = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue | Where-Object { $_.LocalPort -eq 8000 }

if ($existingProcess) {
    $process = Get-Process -Id $existingProcess.OwningProcess -ErrorAction SilentlyContinue
    Write-Host "⚠️  Port 8000 is already in use by: $($process.ProcessName) (PID: $($existingProcess.OwningProcess))" -ForegroundColor Yellow
    Write-Host "✅ PHP dev server already running on http://127.0.0.1:8000" -ForegroundColor Green
    exit 0
}

# Start PHP server
try {
    $process = Start-Process -NoNewWindow -FilePath "php" -ArgumentList "-S 127.0.0.1:8000 -t D:\FDA" -PassThru
    
    # Wait a moment for server to start
    Start-Sleep -Seconds 2
    
    # Verify server is running
    $verification = Get-NetTCPConnection -State Listen -ErrorAction SilentlyContinue | Where-Object { $_.LocalPort -eq 8000 }
    
    if ($verification) {
        Write-Host "✅ PHP dev server started successfully on http://127.0.0.1:8000" -ForegroundColor Green
        Write-Host "📊 Process ID: $($process.Id)" -ForegroundColor Yellow
    } else {
        Write-Host "❌ Failed to start PHP dev server" -ForegroundColor Red
        exit 1
    }
    
} catch {
    Write-Host "❌ Error starting PHP server: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}