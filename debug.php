<?php
// Enable error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

echo "<h1>Debug - Registration Test</h1>";
echo "<pre>";

// Test 1: Check if config loads
echo "1. Testing config load...\n";
try {
    require_once '_load_config.php';
    echo "✓ Config loaded\n\n";
} catch (Exception $e) {
    echo "✗ Config error: " . $e->getMessage() . "\n\n";
    die();
}

// Test 2: Check database connection
echo "2. Testing database connection...\n";
try {
    if (function_exists('getDB')) {
        $db = getDB();
        echo "✓ Database connected\n\n";
    } else {
        echo "✗ getDB() function not found\n\n";
        
        // Try direct connection
        $db_host = 'localhost';
        $db_name = 'dbbchz9zbyxwni';
        $db_user = 'ulhzlol3cv6fy';
        $db_pass = 'Hallux@Makenzo.123';
        
        $db = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
        echo "✓ Direct DB connection successful\n\n";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n\n";
    die();
}

// Test 3: Check users table
echo "3. Testing users table...\n";
try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✓ Users table exists. Current users: " . $result['count'] . "\n\n";
} catch (Exception $e) {
    echo "✗ Users table error: " . $e->getMessage() . "\n\n";
}

// Test 4: Test insert (simulated)
echo "4. Testing registration simulation...\n";
$test_username = 'testuser_' . time();
$test_email = 'test' . time() . '@test.com';
$test_password = password_hash('test123', PASSWORD_DEFAULT);

try {
    $stmt = $db->prepare("
        INSERT INTO users (username, email, password, full_name, role) 
        VALUES (?, ?, ?, ?, 'user')
    ");
    
    $success = $stmt->execute([$test_username, $test_email, $test_password, 'Test User']);
    
    if ($success) {
        $user_id = $db->lastInsertId();
        echo "✓ Test user created with ID: $user_id\n";
        
        // Delete test user
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        echo "✓ Test user deleted\n\n";
    } else {
        echo "✗ Failed to create test user\n\n";
    }
} catch (Exception $e) {
    echo "✗ Insert error: " . $e->getMessage() . "\n\n";
}

// Test 5: Check register.php file
echo "5. Checking register.php file...\n";
if (file_exists('register.php')) {
    echo "✓ register.php exists\n";
    echo "File size: " . filesize('register.php') . " bytes\n\n";
} else {
    echo "✗ register.php not found\n\n";
}

// Test 6: Check PHP version
echo "6. PHP Environment:\n";
echo "PHP Version: " . phpversion() . "\n";
echo "PDO available: " . (extension_loaded('pdo') ? 'Yes' : 'No') . "\n";
echo "PDO MySQL available: " . (extension_loaded('pdo_mysql') ? 'Yes' : 'No') . "\n";

echo "\n--- All tests completed ---\n";
echo "</pre>";

// Show any error log
if (file_exists(__DIR__ . '/error_log.txt')) {
    echo "<h2>Error Log:</h2>";
    echo "<pre>" . htmlspecialchars(file_get_contents(__DIR__ . '/error_log.txt')) . "</pre>";
}
?>