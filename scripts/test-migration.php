<?php
/**
 * Test script for database migration
 * Tests PostgreSQL connection and basic operations
 */

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/utils/db.php';

class MigrationTest {
    private $results = [];
    
    public function runAllTests() {
        echo "\n=== FDA Audit System - Database Migration Test ===\n\n";
        
        $this->testDatabaseConnection();
        $this->testRedisConnection();
        $this->testTableExists();
        $this->testBasicOperations();
        $this->testCacheOperations();
        $this->testTransactions();
        
        $this->printResults();
    }
    
    private function testDatabaseConnection() {
        echo "Testing PostgreSQL connection...\n";
        
        try {
            Database::init();
            $info = Database::getConnectionInfo();
            
            $this->results['db_connection'] = [
                'status' => 'PASS',
                'message' => 'PostgreSQL connected successfully',
                'details' => $info
            ];
            
            echo "✓ PostgreSQL connection: PASS\n";
            echo "  Driver: {$info['driver']}\n";
            echo "  Version: {$info['version']}\n\n";
            
        } catch (Exception $e) {
            $this->results['db_connection'] = [
                'status' => 'FAIL',
                'message' => 'PostgreSQL connection failed',
                'error' => $e->getMessage()
            ];
            
            echo "✗ PostgreSQL connection: FAIL\n";
            echo "  Error: {$e->getMessage()}\n\n";
        }
    }
    
    private function testRedisConnection() {
        echo "Testing Redis connection...\n";
        
        try {
            $redis = getRedisConnection();
            $redis->ping();
            
            $this->results['redis_connection'] = [
                'status' => 'PASS',
                'message' => 'Redis connected successfully'
            ];
            
            echo "✓ Redis connection: PASS\n\n";
            
        } catch (Exception $e) {
            $this->results['redis_connection'] = [
                'status' => 'FAIL',
                'message' => 'Redis connection failed',
                'error' => $e->getMessage()
            ];
            
            echo "✗ Redis connection: FAIL\n";
            echo "  Error: {$e->getMessage()}\n\n";
        }
    }
    
    private function testTableExists() {
        echo "Testing table existence...\n";
        
        $tables = ['users', 'pharmacies', 'inspections', 'complaints', 'violations'];
        $allExist = true;
        
        foreach ($tables as $table) {
            try {
                $exists = Database::tableExists($table);
                
                if ($exists) {
                    echo "✓ Table '{$table}': EXISTS\n";
                } else {
                    echo "✗ Table '{$table}': NOT FOUND\n";
                    $allExist = false;
                }
                
            } catch (Exception $e) {
                echo "✗ Table '{$table}': ERROR - {$e->getMessage()}\n";
                $allExist = false;
            }
        }
        
        $this->results['table_existence'] = [
            'status' => $allExist ? 'PASS' : 'FAIL',
            'message' => $allExist ? 'All tables exist' : 'Some tables missing'
        ];
        
        echo "\n";
    }
    
    private function testBasicOperations() {
        echo "Testing basic CRUD operations...\n";
        
        try {
            // Test Insert
            $testUser = [
                'id' => 'test-user-' . uniqid(),
                'username' => 'test_user_' . time(),
                'email' => 'test' . time() . '@example.com',
                'first_name' => 'Test',
                'last_name' => 'User',
                'password' => password_hash('test123', PASSWORD_DEFAULT),
                'role' => 'citizen',
                'status' => 'active'
            ];
            
            $inserted = Database::insert('users', $testUser);
            echo "✓ Insert operation: PASS\n";
            
            // Test Find
            $found = Database::find('users', $inserted['id']);
            if ($found && $found['username'] === $testUser['username']) {
                echo "✓ Find operation: PASS\n";
            } else {
                throw new Exception('Find operation failed');
            }
            
            // Test Update
            $updated = Database::update('users', $inserted['id'], [
                'first_name' => 'Updated Test'
            ]);
            
            if ($updated && $updated['first_name'] === 'Updated Test') {
                echo "✓ Update operation: PASS\n";
            } else {
                throw new Exception('Update operation failed');
            }
            
            // Test Where
            $whereResults = Database::where('users', ['username' => $testUser['username']]);
            if (!empty($whereResults)) {
                echo "✓ Where operation: PASS\n";
            } else {
                throw new Exception('Where operation failed');
            }
            
            // Test Count
            $count = Database::count('users');
            if ($count > 0) {
                echo "✓ Count operation: PASS (Total users: {$count})\n";
            } else {
                throw new Exception('Count operation failed');
            }
            
            // Test Delete
            $deleted = Database::delete('users', $inserted['id']);
            if ($deleted) {
                echo "✓ Delete operation: PASS\n";
            } else {
                throw new Exception('Delete operation failed');
            }
            
            $this->results['crud_operations'] = [
                'status' => 'PASS',
                'message' => 'All CRUD operations successful'
            ];
            
        } catch (Exception $e) {
            $this->results['crud_operations'] = [
                'status' => 'FAIL',
                'message' => 'CRUD operations failed',
                'error' => $e->getMessage()
            ];
            
            echo "✗ CRUD operations: FAIL\n";
            echo "  Error: {$e->getMessage()}\n";
        }
        
        echo "\n";
    }
    
    private function testCacheOperations() {
        echo "Testing cache operations...\n";
        
        try {
            $redis = getRedisConnection();
            
            // Test cache set/get
            $testKey = 'test_cache_' . time();
            $testValue = json_encode(['test' => 'data', 'timestamp' => time()]);
            
            $redis->setex($testKey, 60, $testValue);
            $retrieved = $redis->get($testKey);
            
            if ($retrieved === $testValue) {
                echo "✓ Cache set/get: PASS\n";
            } else {
                throw new Exception('Cache set/get failed');
            }
            
            // Test cache delete
            $redis->del($testKey);
            $deleted = $redis->get($testKey);
            
            if ($deleted === false) {
                echo "✓ Cache delete: PASS\n";
            } else {
                throw new Exception('Cache delete failed');
            }
            
            $this->results['cache_operations'] = [
                'status' => 'PASS',
                'message' => 'Cache operations successful'
            ];
            
        } catch (Exception $e) {
            $this->results['cache_operations'] = [
                'status' => 'FAIL',
                'message' => 'Cache operations failed',
                'error' => $e->getMessage()
            ];
            
            echo "✗ Cache operations: FAIL\n";
            echo "  Error: {$e->getMessage()}\n";
        }
        
        echo "\n";
    }
    
    private function testTransactions() {
        echo "Testing transaction operations...\n";
        
        try {
            $result = executeTransaction(function() {
                // Insert test data
                $testUser1 = [
                    'id' => 'tx-test-1-' . uniqid(),
                    'username' => 'tx_user_1_' . time(),
                    'email' => 'tx1' . time() . '@example.com',
                    'first_name' => 'Transaction',
                    'last_name' => 'Test1',
                    'password' => password_hash('test123', PASSWORD_DEFAULT),
                    'role' => 'citizen',
                    'status' => 'active'
                ];
                
                $testUser2 = [
                    'id' => 'tx-test-2-' . uniqid(),
                    'username' => 'tx_user_2_' . time(),
                    'email' => 'tx2' . time() . '@example.com',
                    'first_name' => 'Transaction',
                    'last_name' => 'Test2',
                    'password' => password_hash('test123', PASSWORD_DEFAULT),
                    'role' => 'citizen',
                    'status' => 'active'
                ];
                
                $user1 = Database::insert('users', $testUser1);
                $user2 = Database::insert('users', $testUser2);
                
                // Clean up
                Database::delete('users', $user1['id']);
                Database::delete('users', $user2['id']);
                
                return true;
            });
            
            if ($result) {
                echo "✓ Transaction operations: PASS\n";
                
                $this->results['transactions'] = [
                    'status' => 'PASS',
                    'message' => 'Transaction operations successful'
                ];
            } else {
                throw new Exception('Transaction returned false');
            }
            
        } catch (Exception $e) {
            $this->results['transactions'] = [
                'status' => 'FAIL',
                'message' => 'Transaction operations failed',
                'error' => $e->getMessage()
            ];
            
            echo "✗ Transaction operations: FAIL\n";
            echo "  Error: {$e->getMessage()}\n";
        }
        
        echo "\n";
    }
    
    private function printResults() {
        echo "\n=== Test Results Summary ===\n\n";
        
        $totalTests = count($this->results);
        $passedTests = 0;
        
        foreach ($this->results as $testName => $result) {
            $status = $result['status'];
            $message = $result['message'];
            
            if ($status === 'PASS') {
                $passedTests++;
                echo "✓ {$testName}: {$message}\n";
            } else {
                echo "✗ {$testName}: {$message}\n";
                if (isset($result['error'])) {
                    echo "  Error: {$result['error']}\n";
                }
            }
        }
        
        echo "\n";
        echo "Tests Passed: {$passedTests}/{$totalTests}\n";
        
        if ($passedTests === $totalTests) {
            echo "\n🎉 All tests passed! Database migration is ready.\n";
        } else {
            echo "\n⚠️  Some tests failed. Please check the configuration.\n";
        }
        
        echo "\n";
    }
}

// Run tests if script is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $test = new MigrationTest();
    $test->runAllTests();
}

?>