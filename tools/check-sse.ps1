# SSE Health Check Script
# Tests if SSE endpoint is working properly

param(
    [string]$BaseUrl = "http://127.0.0.1:8000",
    [int]$TimeoutSeconds = 5
)

Write-Host "🔍 Checking SSE endpoint health..." -ForegroundColor Cyan
Write-Host "Base URL: $BaseUrl"
Write-Host "Timeout: ${TimeoutSeconds}s"
Write-Host ""

# First, try to login to get a valid token
try {
    $loginBody = @{
        login = "admin"
        password = "admin123"
    } | ConvertTo-Json
    
    Write-Host "🔐 Attempting login..." -ForegroundColor Yellow
    
    $loginResponse = Invoke-WebRequest -Uri "$BaseUrl/api/auth/login.php" `
        -Method POST `
        -ContentType "application/json" `
        -Body $loginBody `
        -SessionVariable session `
        -TimeoutSec $TimeoutSeconds
    
    if ($loginResponse.StatusCode -ne 200) {
        Write-Host "❌ Login failed with status: $($loginResponse.StatusCode)" -ForegroundColor Red
        Write-Host "SSE_STATUS=FAIL" -ForegroundColor Red
        exit 1
    }
    
    Write-Host "✅ Login successful" -ForegroundColor Green
    
} catch {
    Write-Host "❌ Login failed: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host "SSE_STATUS=FAIL" -ForegroundColor Red
    exit 1
}

# Now test SSE endpoint
try {
    Write-Host "📡 Testing SSE endpoint..." -ForegroundColor Yellow
    
    # Test SSE endpoint with a shorter timeout
    $sseResponse = Invoke-WebRequest -Uri "$BaseUrl/api/v2/citizen/notifications/sse.php" `
        -WebSession $session `
        -TimeoutSec 2
    
    if ($sseResponse.StatusCode -eq 200) {
        Write-Host "✅ SSE endpoint responded with 200" -ForegroundColor Green
        
        # Check content type
        $contentType = $sseResponse.Headers['Content-Type']
        if ($contentType -match "text/event-stream") {
            Write-Host "✅ Correct SSE content type detected" -ForegroundColor Green
            Write-Host "SSE_STATUS=OK" -ForegroundColor Green
            exit 0
        } else {
            Write-Host "⚠️  Wrong content type: $contentType" -ForegroundColor Yellow
            Write-Host "SSE_STATUS=FAIL" -ForegroundColor Red
            exit 1
        }
    } else {
        Write-Host "❌ SSE endpoint returned status: $($sseResponse.StatusCode)" -ForegroundColor Red
        Write-Host "SSE_STATUS=FAIL" -ForegroundColor Red
        exit 1
    }
    
} catch {
    $errorMsg = $_.Exception.Message
    $statusCode = "Unknown"
    
    if ($_.Exception.Response) {
        $statusCode = $_.Exception.Response.StatusCode.value__
    }
    
    Write-Host "❌ SSE test failed: $errorMsg (Status: $statusCode)" -ForegroundColor Red
    
    # Check if it's an auth error
    if ($statusCode -eq 401 -or $errorMsg -match "AUTH|TOKEN") {
        Write-Host "🔐 Authentication error detected" -ForegroundColor Yellow
    }
    
    Write-Host "SSE_STATUS=FAIL" -ForegroundColor Red
    exit 1
}