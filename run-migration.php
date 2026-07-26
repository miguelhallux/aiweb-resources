<?php
/**
 * One-off migration runner.
 * Runs sql/2026-07-26_add_hosting_deploy_category.sql against the live database.
 * DELETE THIS FILE after running it once!
 */

$db_host = 'localhost';
$db_name = 'dbbchz9zbyxwni';
$db_user = 'ulhzlol3cv6fy';
$db_pass = 'Hallux@Makenzo.123';

$sqlFile = __DIR__ . '/sql/2026-07-26_add_hosting_deploy_category.sql';

$output = [];
$errors = [];
$success = false;
$ran = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_migration'])) {
    $ran = true;
    try {
        if (!file_exists($sqlFile)) {
            throw new Exception("SQL file not found: $sqlFile");
        }

        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = file_get_contents($sqlFile);
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        $count = 0;
        foreach ($statements as $statement) {
            if ($statement === '' || preg_match('/^--/', $statement)) {
                continue;
            }
            $pdo->exec($statement);
            $count++;
        }

        $output[] = "✓ Executed $count SQL statement(s) successfully!";
        $output[] = "✓ 'Hosting & Deploy' category and example resources are now in the database.";
        $success = true;
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Run Migration - Aiweb Prompts</title>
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
        h1 { font-size: 26px; color: #0b1220; margin-bottom: 10px; }
        .subtitle { color: #64748b; margin-bottom: 30px; }
        .output { background: #f8fafc; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .output p { font-family: 'Courier New', monospace; font-size: 13px; margin: 8px 0; color: #334155; }
        .error { color: #ef4444; background: #fee; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning strong { display: block; margin-bottom: 10px; color: #92400e; }
        .btn {
            display: inline-block;
            background: #0b1220;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 9999px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Run Migration</h1>
        <p class="subtitle">sql/2026-07-26_add_hosting_deploy_category.sql</p>

        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($output)): ?>
            <div class="output">
                <?php foreach ($output as $line): ?>
                    <p><?php echo htmlspecialchars($line); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!$ran): ?>
            <p style="color:#334155;margin-bottom:20px;">
                Clicking the button below will run the SQL migration against the live database.
                It is safe to run more than once (it won't create duplicates).
            </p>
            <form method="POST">
                <button type="submit" name="run_migration" value="1" class="btn">Run Migration</button>
            </form>
        <?php endif; ?>

        <div class="warning">
            <strong>⚠️ IMPORTANT SECURITY NOTICE</strong>
            <p>Delete this file (<code>run-migration.php</code>) from the server right after you're done — it can write to the database and must not stay online.</p>
        </div>

        <?php if ($success): ?>
            <a href="resources.php" class="btn" style="background:#64748b;">View Resources Page →</a>
        <?php endif; ?>
    </div>
</body>
</html>
