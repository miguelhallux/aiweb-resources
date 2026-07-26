<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

// FIX: Check admin usando 'role' EM VEZ de apenas 'is_admin'
// NO session_start() - config.php já faz isso!
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?redirect=dashboard');
    exit;
}

$is_admin = ($_SESSION['is_admin'] ?? 0) == 1 || ($_SESSION['role'] ?? '') === 'admin';
if (!$is_admin) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();

// Get statistics
$stats_query = "SELECT * FROM stats_overview";
$stats = $db->query($stats_query)->fetch();

// Get recent prompts
$recent_prompts = $db->query("
    SELECT p.*, u.username, c.name as category_name 
    FROM prompts p 
    JOIN users u ON p.user_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC 
    LIMIT 10
")->fetchAll();

$pageTitle = 'Dashboard - Aiweb Prompts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <?php 
        // Get pending count for sidebar badge
        $pending_count = $db->query("SELECT COUNT(*) as count FROM prompts WHERE status = 'pending'")->fetch()['count'];
        // Dropdown para escolher header dinâmico
        $available_headers = $db->query("SELECT page_key, logo_text FROM page_headers WHERE is_active = 1 ORDER BY page_key")->fetchAll(PDO::FETCH_ASSOC);
        $selected_header = $_GET['header'] ?? ($_SESSION['dashboard_header'] ?? 'resources');
        if (isset($_GET['header'])) {
            $_SESSION['dashboard_header'] = $_GET['header'];
        }
        $page = $selected_header;
        include '../header_dynamic.php';
        include 'sidebar.php'; 
    ?>
    <div style="background: #f7fafc; padding: 12px 24px; border-bottom: 1px solid #e0e8f0;">
        <form method="get" style="display: inline-block;">
            <label for="header" style="font-weight:600; margin-right:8px;">Choose Header:</label>
            <select name="header" id="header" onchange="this.form.submit()" style="padding:6px 12px; border-radius:8px;">
                <?php foreach ($available_headers as $h): ?>
                    <option value="<?= htmlspecialchars($h['page_key']) ?>" <?= $selected_header === $h['page_key'] ? 'selected' : '' ?>>
                        <?= strtoupper($h['page_key']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="topbar">
            <h1>Dashboard Overview</h1>
            <div class="topbar-actions">
                <span class="user-greeting">Hello, <?php echo htmlspecialchars(getCurrentUser()['username']); ?>!</span>
            </div>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #dbeafe;">📊</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($stats['total_prompts'] ?? 0); ?></div>
                    <div class="stat-label">Total Prompts</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #fef3c7;">⏳</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($stats['pending_prompts'] ?? 0); ?></div>
                    <div class="stat-label">Pending Approval</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #d1fae5;">👥</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #fce7f3;">❤️</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo formatNumber($stats['total_likes'] ?? 0); ?></div>
                    <div class="stat-label">Total Likes</div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <div class="actions-grid">
                <a href="import-csv.php" class="action-card">
                    <span class="action-icon">📤</span>
                    <span class="action-title">Import CSV</span>
                    <span class="action-desc">Bulk upload prompts</span>
                </a>
                
                <a href="prompts.php?filter=pending" class="action-card">
                    <span class="action-icon">✅</span>
                    <span class="action-title">Review Prompts</span>
                    <span class="action-desc">Approve pending submissions</span>
                </a>
                
                <a href="categories.php" class="action-card">
                    <span class="action-icon">📁</span>
                    <span class="action-title">Manage Categories</span>
                    <span class="action-desc">Edit categories & settings</span>
                </a>
                
                <a href="users.php" class="action-card">
                    <span class="action-icon">👥</span>
                    <span class="action-title">Manage Users</span>
                    <span class="action-desc">View & edit users</span>
                </a>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="recent-activity">
            <div class="section-header">
                <h2>Recent Prompts</h2>
                <a href="prompts.php" class="view-all">View All →</a>
            </div>
            
            <?php if (empty($recent_prompts)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    <h3>No prompts yet</h3>
                    <p>Import your CSV file to get started!</p>
                    <a href="import-csv.php" class="btn-primary">Import CSV</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Likes</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_prompts as $prompt): ?>
                                <tr>
                                    <td>
                                        <img src="<?php echo htmlspecialchars($prompt['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($prompt['title']); ?>"
                                             class="table-thumb"
                                             onerror="this.src='../assets/placeholder.jpg'">
                                    </td>
                                    <td>
                                        <div class="table-title"><?php echo htmlspecialchars($prompt['title']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($prompt['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($prompt['username']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $prompt['status']; ?>">
                                            <?php echo ucfirst($prompt['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $prompt['likes_count']; ?></td>
                                    <td><?php echo timeAgo($prompt['created_at']); ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="../detail.php?id=<?php echo $prompt['id']; ?>" class="btn-action" title="View" target="_blank">👁️</a>
                                            <form method="POST" action="prompts.php" style="display:inline" onsubmit="return confirm('Delete this prompt permanently?')">
                                                <input type="hidden" name="prompt_id" value="<?php echo $prompt['id']; ?>">
                                                <button type="submit" name="delete" class="btn-action" title="Delete" style="background:none;border:none;cursor:pointer;font-size:18px">🗑️</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>