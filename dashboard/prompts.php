<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config.php';

// FIX: Check admin usando 'role' EM VEZ de 'is_admin'
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?redirect=dashboard');
    exit;
}

// Check admin - suporta ambos formatos
$is_admin = ($_SESSION['is_admin'] ?? 0) == 1 || ($_SESSION['role'] ?? '') === 'admin';
if (!$is_admin) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve']) && isset($_POST['prompt_id'])) {
        try {
            $stmt = $db->prepare("UPDATE prompts SET status = 'approved' WHERE id = ?");
            $stmt->execute([$_POST['prompt_id']]);
            header("Location: prompts.php?msg=approved");
            exit;
        } catch (Exception $e) {
            $error = 'Error approving prompt: ' . $e->getMessage();
        }
    } elseif (isset($_POST['reject']) && isset($_POST['prompt_id'])) {
        try {
            $stmt = $db->prepare("UPDATE prompts SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$_POST['prompt_id']]);
            header("Location: prompts.php?msg=rejected");
            exit;
        } catch (Exception $e) {
            $error = 'Error rejecting prompt: ' . $e->getMessage();
        }
    } elseif (isset($_POST['delete']) && isset($_POST['prompt_id'])) {
        try {
            $stmt = $db->prepare("DELETE FROM prompts WHERE id = ?");
            $stmt->execute([$_POST['prompt_id']]);
            header("Location: prompts.php?msg=deleted");
            exit;
        } catch (Exception $e) {
            $error = 'Error deleting prompt: ' . $e->getMessage();
        }
    }
}

// Success messages
$message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'approved') $message = '✓ Prompt approved successfully!';
    if ($_GET['msg'] === 'rejected') $message = '✓ Prompt rejected successfully!';
    if ($_GET['msg'] === 'deleted') $message = '✓ Prompt deleted successfully!';
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? 'all';

// Build query
$where = [];
$params = [];

if ($filter === 'pending') {
    $where[] = "p.status = 'pending'";
} elseif ($filter === 'approved') {
    $where[] = "p.status = 'approved'";
} elseif ($filter === 'rejected') {
    $where[] = "p.status = 'rejected'";
}

if ($category_filter !== 'all') {
    $where[] = "c.slug = ?";
    $params[] = $category_filter;
}

if ($search) {
    $where[] = "(p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get prompts
$query = "
    SELECT p.*, u.username, c.name as category_name, c.slug as category_slug
    FROM prompts p
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN categories c ON p.category_id = c.id
    $where_sql
    ORDER BY p.created_at DESC
";

$stmt = $db->prepare($query);
$stmt->execute($params);
$prompts = $stmt->fetchAll();

// Get counts
$pending_count = $db->query("SELECT COUNT(*) as count FROM prompts WHERE status = 'pending'")->fetch()['count'];
$approved_count = $db->query("SELECT COUNT(*) as count FROM prompts WHERE status = 'approved'")->fetch()['count'];
$rejected_count = $db->query("SELECT COUNT(*) as count FROM prompts WHERE status = 'rejected'")->fetch()['count'];
$total_count = $db->query("SELECT COUNT(*) as count FROM prompts")->fetch()['count'];

// Get categories for filter
$categories = $db->query("SELECT id, name, slug FROM categories ORDER BY name")->fetchAll();

$pageTitle = 'Manage Prompts - Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
    /* SELECT MODERNO */
    .select-wrapper {
        position: relative;
    }
    
    .select-wrapper::after {
        content: '▼';
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
        font-size: 11px;
        color: #64748b;
    }
    
    .select-wrapper select {
        padding: 12px 40px 12px 16px;
        border: 2px solid #e0e8f0;
        border-radius: 12px;
        font-weight: 650;
        font-size: 14px;
        cursor: pointer;
        background: white;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        color: #0b1220;
        transition: all 0.2s;
        min-width: 180px;
    }
    
    .select-wrapper select:hover {
        border-color: #cbd5e1;
        background: #f7fafc;
    }
    
    .select-wrapper select:focus {
        outline: none;
        border-color: #0b1220;
        box-shadow: 0 0 0 3px rgba(11, 18, 32, 0.1);
    }
    
    /* BOTÃO DELETE VERMELHO */
    .btn-delete {
        background: #ef4444;
        color: white;
    }
    
    .btn-delete:hover {
        background: #dc2626;
    }

    /* IMAGENS AJUSTADAS - MAIOR E MOSTRANDO COMPLETA */
    .prompt-card {
        display: block !important;
    }

    .prompt-header {
        display: flex !important;
        gap: 24px !important;
        align-items: flex-start !important;
    }

    .prompt-image {
        width: 320px !important;
        height: auto !important;
        min-height: 200px !important;
        max-height: 400px !important;
        object-fit: contain !important;
        border-radius: 16px !important;
        background: #f0f0f0 !important;
        flex-shrink: 0 !important;
    }

    .prompt-info {
        flex: 1 !important;
        min-width: 0 !important;
    }

    @media (max-width: 1024px) {
        .prompt-header {
            flex-direction: column !important;
        }

        .prompt-image {
            width: 100% !important;
            max-width: 400px !important;
        }
    }
</style>
</head>
<body>
    <?php 
    include 'sidebar.php'; 
    ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <h1>Manage Prompts</h1>
            <a href="index.php" class="btn-primary">← Back to Dashboard</a>
        </div>
        
        <?php if (isset($message) && $message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="filters">
            <a href="?filter=all&category=<?php echo $category_filter; ?>" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                All (<?php echo $total_count; ?>)
            </a>
            <a href="?filter=pending&category=<?php echo $category_filter; ?>" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                Pending (<?php echo $pending_count; ?>)
            </a>
            <a href="?filter=approved&category=<?php echo $category_filter; ?>" class="filter-btn <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                Approved (<?php echo $approved_count; ?>)
            </a>
            <a href="?filter=rejected&category=<?php echo $category_filter; ?>" class="filter-btn <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                Rejected (<?php echo $rejected_count; ?>)
            </a>
            
            <div style="margin-left: auto; display: flex; gap: 12px;">
                <div class="select-wrapper">
                    <select id="categoryFilter" onchange="window.location.href='?filter=<?php echo $filter; ?>&category=' + this.value">
                        <option value="all" <?php echo $category_filter === 'all' ? 'selected' : ''; ?>>📁 All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['slug']; ?>" <?php echo $category_filter === $cat['slug'] ? 'selected' : ''; ?>>
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <form method="GET" class="search-box">
                    <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category_filter); ?>">
                    <input type="text" name="search" placeholder="🔍 Search prompts..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>
        
        <!-- Prompts List -->
        <?php if (empty($prompts)): ?>
            <div class="empty-state">
                <span class="empty-icon">📭</span>
                <h3>No prompts found</h3>
                <p>Try adjusting your filters</p>
            </div>
        <?php else: ?>
            <?php foreach ($prompts as $prompt): ?>
                <div class="prompt-card">
                    <div class="prompt-header">
                        <?php 
                        $img_src = $prompt['image_url'];
                        // Se não tem imagem, usa referência da categoria
                        if (empty($img_src) || !filter_var($img_src, FILTER_VALIDATE_URL)) {
                            $img_src = '../assets/images/' . $prompt['category_slug'] . '/img_' . str_replace('-', '_', $prompt['category_slug']) . '_reference.png';
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($img_src); ?>" 
                             alt="<?php echo htmlspecialchars($prompt['title']); ?>"
                             class="prompt-image"
                             onerror="this.src='../assets/images/<?php echo $prompt['category_slug']; ?>/img_<?php echo str_replace('-', '_', $prompt['category_slug']); ?>_reference.png'">
                        
                        <div class="prompt-info">
                            <div class="prompt-title"><?php echo htmlspecialchars($prompt['title']); ?></div>
                            
                            <div class="prompt-meta">
                                <span>📁 <?php echo htmlspecialchars($prompt['category_name']); ?></span>
                                <span>👤 <?php echo htmlspecialchars($prompt['username'] ?: 'Unknown'); ?></span>
                                <span>📅 <?php echo date('M d, Y', strtotime($prompt['created_at'])); ?></span>
                                <span class="status-badge status-<?php echo $prompt['status']; ?>">
                                    <?php echo ucfirst($prompt['status']); ?>
                                </span>
                            </div>
                            
                            <div class="prompt-description">
                                <?php echo nl2br(htmlspecialchars(substr($prompt['description'], 0, 200))); ?>
                                <?php if (strlen($prompt['description']) > 200): ?>...<?php endif; ?>
                            </div>
                            
                            <?php if ($prompt['animation_styles'] || $prompt['character_types'] || $prompt['art_style'] || $prompt['mood_tone']): ?>
                                <div class="prompt-tags">
                                    <?php 
                                    $all_tags = [];
                                    if ($prompt['animation_styles']) $all_tags = array_merge($all_tags, explode(',', $prompt['animation_styles']));
                                    if ($prompt['character_types']) $all_tags = array_merge($all_tags, explode(',', $prompt['character_types']));
                                    if ($prompt['art_style']) $all_tags = array_merge($all_tags, explode(',', $prompt['art_style']));
                                    if ($prompt['mood_tone']) $all_tags = array_merge($all_tags, explode(',', $prompt['mood_tone']));
                                    
                                    foreach (array_slice($all_tags, 0, 5) as $tag): ?>
                                        <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="prompt-actions">
                                <?php if ($prompt['status'] === 'pending'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="prompt_id" value="<?php echo $prompt['id']; ?>">
                                        <button type="submit" name="approve" class="btn-approve">✓ Approve</button>
                                    </form>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="prompt_id" value="<?php echo $prompt['id']; ?>">
                                        <button type="submit" name="reject" class="btn-reject">✗ Reject</button>
                                    </form>
                                <?php endif; ?>
                                
                                <a href="../detail.php?id=<?php echo $prompt['id']; ?>" class="btn-edit" target="_blank">👁️ View</a>
                                
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this prompt permanently?')">
                                    <input type="hidden" name="prompt_id" value="<?php echo $prompt['id']; ?>">
                                    <button type="submit" name="delete" class="btn-delete">🗑️ Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>