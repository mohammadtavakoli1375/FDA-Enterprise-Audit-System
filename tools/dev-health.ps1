# Dev Health Check Script
# Tests login, SSE handshake via proxy

Write-Host "FDA Dev Health Check" -ForegroundColor Cyan
Write-Host "========================" -ForegroundColor Cyan
Write-Host ""

$logFile = "logs\dev-health.log"
$timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"

# Create logs directory if not exists
if (!(Test-Path "logs")) {
    New-Item -ItemType Directory -Path "logs" -Force | Out-Null
}

# Initialize log
"[$timestamp] Starting dev health check" | Out-File -FilePath $logFile -Encoding UTF8

try {
    # Test 1: Login
    Write-Host "Testing login..." -ForegroundColor Yellow
    $loginBody = @{
        login = "admin"
        password = "admin123"
    } | ConvertTo-Json
    
    $loginResponse = Invoke-WebRequest -UseBasicParsing -Uri 'http://localhost:3000/api/auth/login.php' `
        -Method POST -ContentType 'application/json' -Body $loginBody `
        -SessionVariable sess -TimeoutSec 30
    
    Write-Host "Login Status: $($loginResponse.StatusCode)" -ForegroundColor Green
    "[$timestamp] Login Status: $($loginResponse.StatusCode)" | Out-File -FilePath $logFile -Append -Encoding UTF8
    
    # Test 2: SSE Handshake
    Write-Host "Testing SSE handshake..." -ForegroundColor Yellow
    
    $sseResponse = Invoke-WebRequest -UseBasicParsing -Uri 'http://localhost:3000/api/v2/citizen/notifications/sse.php' `
        -WebSession $sess -Headers @{ 'Accept'='text/event-stream' } -TimeoutSec 3
    
    Write-Host "SSE Status: $($sseResponse.StatusCode)" -ForegroundColor Green
    "[$timestamp] SSE Status: $($sseResponse.StatusCode)" | Out-File -FilePath $logFile -Append -Encoding UTF8
    
    # Check content type
    $contentType = $sseResponse.Headers['Content-Type']
    if ($contentType -match "text/event-stream") {
        Write-Host "SSE Content-Type: $contentType" -ForegroundColor Green
        "[$timestamp] SSE Content-Type: $contentType" | Out-File -FilePath $logFile -Append -Encoding UTF8
    } else {
        Write-Host "Unexpected Content-Type: $contentType" -ForegroundColor Yellow
        "[$timestamp] WARNING: Unexpected Content-Type: $contentType" | Out-File -FilePath $logFile -Append -Encoding UTF8
    }
    
    Write-Host ""
    Write-Host "All tests passed!" -ForegroundColor Green
    "[$timestamp] All tests passed successfully" | Out-File -FilePath $logFile -Append -Encoding UTF8
    
} catch {
    Write-Host "Health check failed: $($_.Exception.Message)" -ForegroundColor Red
    "[$timestamp] ERROR: $($_.Exception.Message)" | Out-File -FilePath $logFile -Append -Encoding UTF8
    exit 1
}

Write-Host ""
Write-Host "Log saved to: $logFile" -ForegroundColor Cyan