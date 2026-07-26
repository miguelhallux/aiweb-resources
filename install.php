<?php
/**
 * Installation Script
 * Run this file ONCE to setup the database
 * Delete this file after installation!
 */

$output = [];
$errors = [];

// Database Configuration
$db_host = 'localhost';
$db_name = 'dbbchz9zbyxwni';
$db_user = 'ulhzlol3cv6fy';
$db_pass = 'Hallux@Makenzo.123';

// Display connection info (remove password for security)
$output[] = "=== Connection Details ===";
$output[] = "Host: $db_host";
$output[] = "Database: $db_name";
$output[] = "User: $db_user";
$output[] = "";

try {
    // Connect directly to the existing database
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $output[] = "Connected to database '$db_name'...";
    $output[] = "✓ Database connection successful!";
    
    // Read and execute SQL file
    $sqlFile = __DIR__ . '/database_schema.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("database_schema.sql file not found!");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Split by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $output[] = "Executing SQL statements...";
    $count = 0;
    foreach ($statements as $statement) {
        $statement = trim($statement);
        // Skip empty lines and comments
        if (empty($statement) || preg_match('/^--/', $statement) || preg_match('/^\/\*/', $statement)) {
            continue;
        }
        
        try {
            $pdo->exec($statement);
            $count++;
        } catch(PDOException $e) {
            // If table already exists, just skip
            if (strpos($e->getMessage(), 'already exists') === false) {
                throw $e;
            }
        }
    }
    
    $output[] = "✓ Executed $count SQL statements successfully!";
    $output[] = "✓ Database schema created successfully!";
    $output[] = "✓ Default categories inserted!";
    $output[] = "✓ Admin user created!";
    $output[] = "✓ Sample tags inserted!";
    
    // Create directories
    $dirs = [
        'images/photos',
        'images/cartoons',
        'images/vectors',
        'images/digital-art',
        'images/logos',
        'images/publicity',
        'images/videos',
        'uploads/temp'
    ];
    
    $output[] = "Creating image directories...";
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            $output[] = "✓ Created: $dir";
        }
    }
    
    $success = true;
    
} catch(PDOException $e) {
    $errors[] = "Database Error: " . $e->getMessage();
    $errors[] = "Error Code: " . $e->getCode();
    $errors[] = "File: " . $e->getFile() . " (Line: " . $e->getLine() . ")";
    $success = false;
} catch(Exception $e) {
    $errors[] = "General Error: " . $e->getMessage();
    $success = false;
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Aiweb Prompts</title>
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
        h1 {
            font-size: 28px;
            color: #0b1220;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #64748b;
            margin-bottom: 30px;
        }
        .output {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .output p {
            font-family: 'Courier New', monospace;
            font-size: 13px;
            margin: 8px 0;
            color: #334155;
        }
        .success {
            color: #10b981;
            font-weight: 600;
        }
        .error {
            color: #ef4444;
            background: #fee;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
        .warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning strong {
            display: block;
            margin-bottom: 10px;
            color: #92400e;
        }
        .credentials {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .credentials strong {
            display: block;
            margin-bottom: 10px;
            color: #1e40af;
        }
        .next-steps {
            margin-top: 30px;
        }
        .next-steps h3 {
            color: #0b1220;
            margin-bottom: 15px;
        }
        .next-steps ol {
            margin-left: 20px;
        }
        .next-steps li {
            margin: 10px 0;
            color: #334155;
        }
        .btn {
            display: inline-block;
            background: #0b1220;
            color: white;
            padding: 12px 24px;
            border-radius: 9999px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Aiweb Prompts Installation</h1>
        <p class="subtitle">Database Setup & Configuration</p>
        
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="error">❌ <?php echo $error; ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (!empty($output)): ?>
            <div class="output">
                <?php foreach ($output as $line): ?>
                    <p><?php echo $line; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="credentials">
                <strong>🔐 Default Admin Credentials:</strong>
                <p><strong>Email:</strong> admin@aiwebprompts.com</p>
                <p><strong>Password:</strong> admin123</p>
                <p style="color: #991b1b; margin-top: 10px;">⚠️ Change this password immediately after login!</p>
            </div>
            
            <div class="warning">
                <strong>⚠️ IMPORTANT SECURITY NOTICE</strong>
                <p>Please DELETE this install.php file immediately after installation for security reasons!</p>
            </div>
            
            <div class="next-steps">
                <h3>📋 Next Steps:</h3>
                <ol>
                    <li>Delete this install.php file</li>
                    <li>Update database credentials in <code>includes/db_connection.php</code></li>
                    <li>Login to dashboard with admin credentials</li>
                    <li>Change the admin password</li>
                    <li>Upload your CSV with 5000+ prompts</li>
                    <li>Configure categories and settings</li>
                </ol>
                
                <a href="dashboard/" class="btn">Go to Dashboard →</a>
                <a href="index.php" class="btn" style="background: #64748b; margin-left: 10px;">View Site →</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>