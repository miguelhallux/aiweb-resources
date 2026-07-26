<?php
/**
 * Test Database Connection
 * DELETE THIS FILE AFTER TESTING!
 */

// Database credentials
$db_host = 'localhost';
$db_name = 'dbbchz9zbyxwni';
$db_user = 'ulhzlol3cv6fy';
$db_pass = 'Hallux@Makenzo.123';

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f7fafc;
            padding: 40px 20px;
        }
        .container {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h1 { font-size: 24px; color: #0b1220; margin-bottom: 20px; }
        .test { 
            padding: 15px; 
            margin: 10px 0; 
            border-radius: 8px;
            font-family: monospace;
        }
        .success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .error { background: #fee; color: #991b1b; border-left: 4px solid #ef4444; }
        .info { background: #f0f9ff; color: #075985; border-left: 4px solid #3b82f6; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Database Connection Test</h1>
        
        <div class="info test">
            <strong>Testing connection to:</strong><br>
            Host: <?php echo htmlspecialchars($db_host); ?><br>
            Database: <?php echo htmlspecialchars($db_name); ?><br>
            User: <?php echo htmlspecialchars($db_user); ?>
        </div>
        
        <?php
        // Test 1: PDO Extension
        echo '<div class="test ' . (extension_loaded('pdo') ? 'success' : 'error') . '">';
        echo extension_loaded('pdo') ? '✓' : '✗';
        echo ' PDO Extension: ';
        echo extension_loaded('pdo') ? 'Available' : 'NOT Available (install php-pdo)';
        echo '</div>';
        
        // Test 2: MySQL PDO Driver
        echo '<div class="test ' . (extension_loaded('pdo_mysql') ? 'success' : 'error') . '">';
        echo extension_loaded('pdo_mysql') ? '✓' : '✗';
        echo ' PDO MySQL Driver: ';
        echo extension_loaded('pdo_mysql') ? 'Available' : 'NOT Available (install php-mysql)';
        echo '</div>';
        
        // Test 3: Database Connection
        try {
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            echo '<div class="test success">';
            echo '✓ Database Connection: <strong>SUCCESS!</strong><br>';
            echo 'Server Version: ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            echo '</div>';
            
            // Test 4: Create Table Permission
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS test_permissions (id INT AUTO_INCREMENT PRIMARY KEY, test VARCHAR(50))");
                echo '<div class="test success">✓ CREATE TABLE Permission: OK</div>';
                
                // Test 5: Insert Permission
                $pdo->exec("INSERT INTO test_permissions (test) VALUES ('test_value')");
                echo '<div class="test success">✓ INSERT Permission: OK</div>';
                
                // Test 6: Select Permission
                $stmt = $pdo->query("SELECT * FROM test_permissions");
                $count = $stmt->rowCount();
                echo '<div class="test success">✓ SELECT Permission: OK (found ' . $count . ' row)</div>';
                
                // Test 7: Delete Permission
                $pdo->exec("DELETE FROM test_permissions WHERE test = 'test_value'");
                echo '<div class="test success">✓ DELETE Permission: OK</div>';
                
                // Cleanup
                $pdo->exec("DROP TABLE test_permissions");
                echo '<div class="test success">✓ DROP TABLE Permission: OK</div>';
                
                echo '<div class="test success" style="margin-top: 20px;">';
                echo '<strong>🎉 ALL TESTS PASSED!</strong><br>';
                echo 'Your database is properly configured.<br>';
                echo 'You can now run <code>install.php</code> to setup the application.';
                echo '</div>';
                
            } catch(PDOException $e) {
                echo '<div class="test error">';
                echo '✗ Database Permissions Error:<br>';
                echo htmlspecialchars($e->getMessage());
                echo '</div>';
            }
            
        } catch(PDOException $e) {
            echo '<div class="test error">';
            echo '✗ Database Connection Failed:<br>';
            echo '<strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '<br>';
            echo '<strong>Code:</strong> ' . $e->getCode() . '<br><br>';
            
            echo '<strong>Common Solutions:</strong><br>';
            echo '1. Check database credentials are correct<br>';
            echo '2. Verify database exists in cPanel<br>';
            echo '3. Ensure user has permissions for this database<br>';
            echo '4. Check if MySQL server is running<br>';
            echo '</div>';
        }
        ?>
        
        <div class="info test" style="margin-top: 20px;">
            <strong>⚠️ IMPORTANT:</strong><br>
            DELETE this test file (<code>test_connection.php</code>) after testing for security reasons!
        </div>
    </div>
</body>
</html>