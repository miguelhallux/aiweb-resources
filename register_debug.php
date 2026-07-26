<?php
// SHOW ALL ERRORS
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!-- Debug: Starting register_debug.php -->\n";

// Try to load config
try {
    require_once '_load_config.php';
    echo "<!-- Debug: Config loaded -->\n";
} catch (Exception $e) {
    die("Config error: " . $e->getMessage());
}

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Handle registration
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<!-- Debug: POST received -->\n";
    
    $username = clean($_POST['username'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $full_name = clean($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']);
    
    echo "<!-- Debug: Data: user=$username, email=$email -->\n";
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!$terms) {
        $error = 'You must agree to the Terms of Service';
    } else {
        try {
            echo "<!-- Debug: Getting DB connection -->\n";
            $db = getDB();
            
            echo "<!-- Debug: Checking username -->\n";
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            
            if ($stmt->fetch()) {
                $error = 'Username already taken';
            } else {
                echo "<!-- Debug: Checking email -->\n";
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $error = 'Email already registered';
                } else {
                    echo "<!-- Debug: Creating user -->\n";
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $db->prepare("
                        INSERT INTO users (username, email, password, full_name, role) 
                        VALUES (?, ?, ?, ?, 'user')
                    ");
                    
                    if ($stmt->execute([$username, $email, $hashed_password, $full_name])) {
                        $user_id = $db->lastInsertId();
                        echo "<!-- Debug: User created with ID: $user_id -->\n";
                        
                        // Auto login
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['username'] = $username;
                        $_SESSION['email'] = $email;
                        $_SESSION['role'] = 'user';
                        
                        $success = "Account created! Redirecting...";
                        echo "<!-- Debug: Session set, redirecting -->\n";
                        header('Refresh: 2; url=index.php');
                    } else {
                        $error = 'Registration failed. Please try again.';
                        echo "<!-- Debug: Insert failed -->\n";
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
            echo "<!-- Debug: Exception: " . $e->getMessage() . " -->\n";
        }
    }
}

$pageTitle = 'Create Account - Aiweb Prompts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f7fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 480px;
            padding: 48px 40px;
        }
        h1 { font-size: 28px; color: #0b1220; margin-bottom: 8px; text-align: center; }
        p { color: #64748b; font-size: 14px; text-align: center; margin-bottom: 32px; }
        .error { background: #fee; color: #c00; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 14px; font-weight: 600; color: #0b1220; margin-bottom: 8px; }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #e0e8f0;
            border-radius: 12px;
            font-size: 15px;
        }
        input:focus { outline: none; border-color: #667eea; }
        .btn {
            width: 100%;
            background: #0b1220;
            color: white;
            border: none;
            padding: 16px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 650;
            cursor: pointer;
        }
        .btn:hover { background: #1a2332; }
        .link { text-align: center; margin-top: 16px; color: #64748b; font-size: 14px; }
        .link a { color: #667eea; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Create Account (Debug)</h1>
        <p>Test registration with error display</p>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required minlength="3">
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>Password * (min 6 chars)</label>
                <input type="password" name="password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="terms" required>
                    I agree to Terms of Service
                </label>
            </div>
            
            <button type="submit" class="btn">Create Account</button>
        </form>
        
        <div class="link">
            Already have an account? <a href="login.php">Sign in</a> | 
            <a href="index.php">Home</a>
        </div>
    </div>
</body>
</html>