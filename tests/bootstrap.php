<?php

// Test bootstrap file

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load application configuration
require_once __DIR__ . '/../backend/config.php';

// Load test environment
if (file_exists(__DIR__ . '/../.env.test')) {
    $lines = file(__DIR__ . '/../.env.test', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            $_ENV[$name] = $value;
            putenv($name . '=' . $value);
        }
    }
}

// Set test environment
$_ENV['APP_ENV'] = 'test';
$_ENV['TESTING'] = 'true';
$_ENV['RATE_LIMIT_DISABLED'] = 'true';

// Initialize test database connection
try {
    // Create test database if it doesn't exist
    $testDbConfig = [
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'port' => $_ENV['DB_PORT'] ?? '5432',
        'database' => 'postgres', // Connect to default database first
        'username' => $_ENV['DB_USERNAME'] ?? 'fda_user',
        'password' => $_ENV['DB_PASSWORD'] ?? 'fda_password'
    ];
    
    $pdo = new PDO(
        "pgsql:host={$testDbConfig['host']};port={$testDbConfig['port']};dbname={$testDbConfig['database']}",
        $testDbConfig['username'],
        $testDbConfig['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Create test database
    $pdo->exec("CREATE DATABASE fda_test");
    echo "Test database created successfully.\n";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') === false) {
        echo "Warning: Could not create test database: " . $e->getMessage() . "\n";
    }
}

// Test helper functions
function createTestUser($userData = [])
{
    $defaultData = [
        'username' => 'testuser_' . time(),
        'email' => 'test_' . time() . '@example.com',
        'password' => 'TestPass123!',
        'first_name' => 'Test',
        'last_name' => 'User',
        'role' => 'user',
        'status' => 'active'
    ];
    
    return array_merge($defaultData, $userData);
}

function createTestPharmacy($pharmacyData = [])
{
    $defaultData = [
        'name' => 'Test Pharmacy ' . time(),
        'license_number' => 'TEST_' . time(),
        'address' => 'Test Address',
        'phone' => '021-12345678',
        'status' => 'active'
    ];
    
    return array_merge($defaultData, $pharmacyData);
}

function createTestCAPA($capaData = [])
{
    $defaultData = [
        'title' => 'Test CAPA ' . time(),
        'description' => 'Test CAPA description',
        'pharmacy_id' => 'pharmacy_001',
        'priority' => 'medium',
        'status' => 'open',
        'due_date' => date('Y-m-d', strtotime('+30 days'))
    ];
    
    return array_merge($defaultData, $capaData);
}

function cleanupTestData()
{
    // Clean up test data after tests
    try {
        $pdo = new PDO(
            "pgsql:host=localhost;port=5432;dbname=fda_test",
            'fda_user',
            'fda_password',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        // Clean up tables in correct order (respecting foreign keys)
        $tables = [
            'capa_evidence',
            'capa_history',
            'capas',
            'inspection_items',
            'inspections',
            'violations',
            'complaints',
            'pharmacies',
            'users'
        ];
        
        foreach ($tables as $table) {
            $pdo->exec("TRUNCATE TABLE {$table} RESTART IDENTITY CASCADE");
        }
        
        echo "Test data cleaned up successfully.\n";
        
    } catch (PDOException $e) {
        echo "Warning: Could not clean up test data: " . $e->getMessage() . "\n";
    }
}

// Register shutdown function to clean up
register_shutdown_function('cleanupTestData');

// Mock external services for testing
class MockNotificationService
{
    public static function send($type, $recipient, $message)
    {
        // Mock implementation - just log
        error_log("Mock notification sent: {$type} to {$recipient}");
        return true;
    }
}

class MockFileService
{
    public static function upload($file, $destination)
    {
        // Mock file upload
        return [
            'success' => true,
            'path' => '/uploads/mock_' . time() . '.pdf',
            'hash' => hash('sha256', 'mock_file_content')
        ];
    }
}

// Set up test environment variables
putenv('TESTING=true');
putenv('MOCK_EXTERNAL_SERVICES=true');

echo "Test environment initialized successfully.\n";