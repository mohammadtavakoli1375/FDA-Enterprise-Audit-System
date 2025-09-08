<?php
/**
 * Complete database setup script
 * Sets up PostgreSQL database, runs migrations, and migrates existing data
 */

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/utils/db.php';

class DatabaseSetup {
    private $migrationPath;
    private $backupPath;
    
    public function __construct() {
        $this->migrationPath = __DIR__ . '/../database/migrations/';
        $this->backupPath = __DIR__ . '/../database/backups/';
        
        // Create backup directory if it doesn't exist
        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }
    
    public function run($options = []) {
        echo "\n=== FDA Audit System - Database Setup ===\n\n";
        
        $skipBackup = $options['skip-backup'] ?? false;
        $skipMigration = $options['skip-migration'] ?? false;
        $dryRun = $options['dry-run'] ?? false;
        
        if ($dryRun) {
            echo "🔍 DRY RUN MODE - No actual changes will be made\n\n";
        }
        
        try {
            // Step 1: Test connections
            $this->testConnections();
            
            // Step 2: Backup existing JSON data
            if (!$skipBackup) {
                $this->backupJsonData();
            }
            
            // Step 3: Run database migrations
            if (!$skipMigration) {
                $this->runMigrations($dryRun);
            }
            
            // Step 4: Migrate existing data
            $this->migrateExistingData($dryRun);
            
            // Step 5: Verify migration
            $this->verifyMigration();
            
            echo "\n🎉 Database setup completed successfully!\n\n";
            
        } catch (Exception $e) {
            echo "\n❌ Database setup failed: {$e->getMessage()}\n\n";
            throw $e;
        }
    }
    
    private function testConnections() {
        echo "Testing database connections...\n";
        
        // Test PostgreSQL
        try {
            Database::init();
            $info = Database::getConnectionInfo();
            echo "✓ PostgreSQL connected (Version: {$info['version']})\n";
        } catch (Exception $e) {
            throw new Exception("PostgreSQL connection failed: {$e->getMessage()}");
        }
        
        // Test Redis
        try {
            $redis = getRedisConnection();
            $redis->ping();
            echo "✓ Redis connected\n";
        } catch (Exception $e) {
            throw new Exception("Redis connection failed: {$e->getMessage()}");
        }
        
        echo "\n";
    }
    
    private function backupJsonData() {
        echo "Backing up existing JSON data...\n";
        
        $jsonFiles = [
            'users.json',
            'pharmacies.json',
            'inspections.json',
            'complaints.json',
            'violations.json',
            'alerts.json'
        ];
        
        $backupDir = $this->backupPath . 'json_backup_' . date('Y-m-d_H-i-s') . '/';
        
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        foreach ($jsonFiles as $file) {
            $sourcePath = __DIR__ . '/../database/' . $file;
            $backupPath = $backupDir . $file;
            
            if (file_exists($sourcePath)) {
                if (copy($sourcePath, $backupPath)) {
                    echo "✓ Backed up {$file}\n";
                } else {
                    echo "⚠️  Failed to backup {$file}\n";
                }
            } else {
                echo "ℹ️  {$file} not found, skipping\n";
            }
        }
        
        echo "📁 Backup saved to: {$backupDir}\n\n";
    }
    
    private function runMigrations($dryRun = false) {
        echo "Running database migrations...\n";
        
        $migrationFiles = glob($this->migrationPath . '*.sql');
        sort($migrationFiles);
        
        if (empty($migrationFiles)) {
            echo "⚠️  No migration files found\n\n";
            return;
        }
        
        foreach ($migrationFiles as $file) {
            $filename = basename($file);
            echo "Running migration: {$filename}\n";
            
            if ($dryRun) {
                echo "  [DRY RUN] Would execute: {$filename}\n";
                continue;
            }
            
            try {
                $sql = file_get_contents($file);
                
                if (empty($sql)) {
                    echo "  ⚠️  Empty migration file: {$filename}\n";
                    continue;
                }
                
                // Execute migration in transaction
                executeTransaction(function() use ($sql) {
                    $pdo = getDbConnection();
                    $pdo->exec($sql);
                });
                
                echo "  ✓ Migration completed: {$filename}\n";
                
            } catch (Exception $e) {
                throw new Exception("Migration failed ({$filename}): {$e->getMessage()}");
            }
        }
        
        echo "\n";
    }
    
    private function migrateExistingData($dryRun = false) {
        echo "Migrating existing JSON data to PostgreSQL...\n";
        
        if ($dryRun) {
            echo "[DRY RUN] Would migrate JSON data to PostgreSQL\n\n";
            return;
        }
        
        // Include migration script
        require_once __DIR__ . '/migrate-data.php';
        
        try {
            $migrator = new DataMigrator();
            $result = $migrator->migrate([
                'dry_run' => false,
                'batch_size' => 100,
                'create_backup' => true
            ]);
            
            if ($result['success']) {
                echo "✓ Data migration completed\n";
                echo "  Migrated records: {$result['total_migrated']}\n";
                echo "  Processing time: {$result['processing_time']}s\n";
            } else {
                throw new Exception("Data migration failed: {$result['error']}");
            }
            
        } catch (Exception $e) {
            throw new Exception("Data migration error: {$e->getMessage()}");
        }
        
        echo "\n";
    }
    
    private function verifyMigration() {
        echo "Verifying migration results...\n";
        
        $tables = ['users', 'pharmacies', 'inspections', 'complaints', 'violations'];
        $totalRecords = 0;
        
        foreach ($tables as $table) {
            try {
                if (Database::tableExists($table)) {
                    $count = Database::count($table);
                    $totalRecords += $count;
                    echo "✓ Table '{$table}': {$count} records\n";
                } else {
                    echo "✗ Table '{$table}': NOT FOUND\n";
                }
            } catch (Exception $e) {
                echo "✗ Table '{$table}': ERROR - {$e->getMessage()}\n";
            }
        }
        
        echo "\nTotal migrated records: {$totalRecords}\n";
        
        // Test basic operations
        try {
            $testUser = [
                'id' => 'verify-test-' . uniqid(),
                'username' => 'verify_test_' . time(),
                'email' => 'verify' . time() . '@example.com',
                'first_name' => 'Verify',
                'last_name' => 'Test',
                'password' => password_hash('test123', PASSWORD_DEFAULT),
                'role' => 'citizen',
                'status' => 'active'
            ];
            
            $inserted = Database::insert('users', $testUser);
            $found = Database::find('users', $inserted['id']);
            Database::delete('users', $inserted['id']);
            
            if ($found && $found['username'] === $testUser['username']) {
                echo "✓ Basic operations test: PASSED\n";
            } else {
                echo "✗ Basic operations test: FAILED\n";
            }
            
        } catch (Exception $e) {
            echo "✗ Basic operations test: ERROR - {$e->getMessage()}\n";
        }
        
        echo "\n";
    }
    
    public function rollback($backupTimestamp = null) {
        echo "\n=== Rolling back database changes ===\n\n";
        
        try {
            // Find backup directory
            if ($backupTimestamp) {
                $backupDir = $this->backupPath . 'json_backup_' . $backupTimestamp . '/';
            } else {
                // Find latest backup
                $backupDirs = glob($this->backupPath . 'json_backup_*/');
                if (empty($backupDirs)) {
                    throw new Exception('No backup directories found');
                }
                rsort($backupDirs);
                $backupDir = $backupDirs[0];
            }
            
            if (!is_dir($backupDir)) {
                throw new Exception("Backup directory not found: {$backupDir}");
            }
            
            echo "Restoring from backup: {$backupDir}\n";
            
            // Clear PostgreSQL tables
            $tables = ['users', 'pharmacies', 'inspections', 'complaints', 'violations', 'alerts'];
            
            foreach ($tables as $table) {
                if (Database::tableExists($table)) {
                    Database::query("TRUNCATE TABLE {$table} CASCADE");
                    echo "✓ Cleared table: {$table}\n";
                }
            }
            
            // Restore JSON files
            $jsonFiles = glob($backupDir . '*.json');
            
            foreach ($jsonFiles as $backupFile) {
                $filename = basename($backupFile);
                $targetPath = __DIR__ . '/../database/' . $filename;
                
                if (copy($backupFile, $targetPath)) {
                    echo "✓ Restored: {$filename}\n";
                } else {
                    echo "✗ Failed to restore: {$filename}\n";
                }
            }
            
            echo "\n🔄 Rollback completed successfully!\n\n";
            
        } catch (Exception $e) {
            echo "\n❌ Rollback failed: {$e->getMessage()}\n\n";
            throw $e;
        }
    }
}

// Command line interface
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $options = [];
    
    // Parse command line arguments
    for ($i = 1; $i < $argc; $i++) {
        switch ($argv[$i]) {
            case '--skip-backup':
                $options['skip-backup'] = true;
                break;
            case '--skip-migration':
                $options['skip-migration'] = true;
                break;
            case '--dry-run':
                $options['dry-run'] = true;
                break;
            case '--rollback':
                $options['rollback'] = true;
                $options['backup-timestamp'] = $argv[$i + 1] ?? null;
                break;
            case '--help':
                echo "\nFDA Audit System - Database Setup\n\n";
                echo "Usage: php setup-database.php [options]\n\n";
                echo "Options:\n";
                echo "  --skip-backup     Skip JSON data backup\n";
                echo "  --skip-migration  Skip running SQL migrations\n";
                echo "  --dry-run         Show what would be done without making changes\n";
                echo "  --rollback [timestamp]  Rollback to previous state\n";
                echo "  --help            Show this help message\n\n";
                exit(0);
        }
    }
    
    $setup = new DatabaseSetup();
    
    if (isset($options['rollback'])) {
        $setup->rollback($options['backup-timestamp']);
    } else {
        $setup->run($options);
    }
}

?>