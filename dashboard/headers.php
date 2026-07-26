<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

// Check admin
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
$success = '';
$error = '';

// POST HANDLERS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update Header
    if (isset($_POST['update_header'])) {
        $id = (int)$_POST['header_id'];
        $logo_text = trim($_POST['logo_text']);
        $cta_text = trim($_POST['cta_text']);
        $cta_url = trim($_POST['cta_url']);
        $cta_style = $_POST['cta_style'];
        $banner_enabled = isset($_POST['banner_enabled']) ? 1 : 0;
        $banner_text = trim($_POST['banner_text'] ?? '');
        $is_sticky = isset($_POST['is_sticky']) ? 1 : 0;
        $has_blur = isset($_POST['has_blur']) ? 1 : 0;
        
        // Build nav items JSON
        $nav_items = [];
        if (isset($_POST['nav_label']) && is_array($_POST['nav_label'])) {
            foreach ($_POST['nav_label'] as $index => $label) {
                if (!empty($label)) {
                    $item = [
                        'label' => $label,
                        'url' => $_POST['nav_url'][$index] ?? '',
                        'page_id' => $_POST['nav_page_id'][$index] ?? ''
                    ];
                    
                    if (!empty($_POST['nav_badge'][$index])) {
                        $item['badge'] = $_POST['nav_badge'][$index];
                    }
                    
                    $nav_items[] = $item;
                }
            }
        }
        
        try {
            $stmt = $db->prepare("
                UPDATE page_headers SET
                    logo_text = ?,
                    nav_items = ?,
                    cta_text = ?,
                    cta_url = ?,
                    cta_style = ?,
                    banner_enabled = ?,
                    banner_text = ?,
                    is_sticky = ?,
                    has_blur = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $logo_text,
                json_encode($nav_items),
                $cta_text,
                $cta_url,
                $cta_style,
                $banner_enabled,
                $banner_text,
                $is_sticky,
                $has_blur,
                $id
            ]);
            
            $success = "✓ Header updated successfully!";
            header("Location: headers.php?success=" . urlencode($success));
            exit;
            
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
    
    // Toggle Active
    if (isset($_POST['toggle_active'])) {
        $id = (int)$_POST['header_id'];
        $db->prepare("UPDATE page_headers SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        header("Location: headers.php");
        exit;
    }
}

// Load headers
$headers = $db->query("SELECT * FROM page_headers ORDER BY page_key")->fetchAll(PDO::FETCH_ASSOC);

// Get specific header for editing
$editing_header = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM page_headers WHERE id = ?");
    $stmt->execute([$edit_id]);
    $editing_header = $stmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = 'Headers Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .headers-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .header-card {
            background: white;
            border: 2px solid #e0e8f0;
            border-radius: 16px;
            padding: 24px;
            transition: all 0.2s;
        }
        
        .header-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,.04);
        }
        
        .header-card.inactive {
            opacity: 0.6;
        }
        
        .header-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .header-key {
            font-size: 18px;
            font-weight: 800;
            color: #0b1220;
        }
        
        .header-status {
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .header-status.active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .header-status.inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .header-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 16px;
            padding: 16px;
            background: #f7fafc;
            border-radius: 12px;
        }
        
        .info-item {
            font-size: 13px;
        }
        
        .info-label {
            color: #64748b;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .info-value {
            color: #0b1220;
            font-weight: 500;
        }
        
        .header-actions {
            display: flex;
            gap: 8px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            padding: 20px;
            overflow-y: auto;
        }
        
        .modal.active {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding-top: 40px;
        }
        
        .modal-box {
            background: white;
            border-radius: 20px;
            padding: 32px;
            max-width: 900px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .nav-items-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .nav-item-row {
            display: grid;
            grid-template-columns: 2fr 2fr 1.5fr 1fr auto;
            gap: 8px;
            align-items: center;
            padding: 12px;
            background: #f7fafc;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>📱 Headers Management</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="headers-grid">
            <?php foreach ($headers as $header): ?>
                <div class="header-card <?php echo $header['is_active'] ? '' : 'inactive'; ?>">
                    <div class="header-title">
                        <span class="header-key"><?php echo strtoupper($header['page_key']); ?></span>
                        <span class="header-status <?php echo $header['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $header['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                    
                    <div class="header-info">
                        <div class="info-item">
                            <div class="info-label">Logo</div>
                            <div class="info-value"><?php echo htmlspecialchars($header['logo_text']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">CTA</div>
                            <div class="info-value"><?php echo htmlspecialchars($header['cta_text']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Nav Items</div>
                            <div class="info-value"><?php echo count(json_decode($header['nav_items'], true) ?? []); ?> links</div>
                        </div>
                    </div>
                    
                    <div class="header-actions">
                        <button onclick="editHeader(<?php echo $header['id']; ?>)" class="btn btn-primary">Edit</button>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="header_id" value="<?php echo $header['id']; ?>">
                            <button type="submit" name="toggle_active" class="btn">
                                <?php echo $header['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <?php if ($editing_header): ?>
    <div class="modal active" id="editModal">
        <div class="modal-box">
            <h2 style="margin-bottom: 24px;">Edit Header: <?php echo strtoupper($editing_header['page_key']); ?></h2>
            
            <form method="POST">
                <input type="hidden" name="header_id" value="<?php echo $editing_header['id']; ?>">
                
                <div class="form-group">
                    <label>Logo Text</label>
                    <input type="text" name="logo_text" class="form-input" value="<?php echo htmlspecialchars($editing_header['logo_text']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Navigation Items</label>
                    <div class="nav-items-list" id="navItemsList">
                        <?php 
                        $nav_items = json_decode($editing_header['nav_items'], true) ?? [];
                        foreach ($nav_items as $index => $item): 
                        ?>
                        <div class="nav-item-row">
                            <input type="text" name="nav_label[]" placeholder="Label" value="<?php echo htmlspecialchars($item['label']); ?>" class="form-input">
                            <input type="text" name="nav_url[]" placeholder="URL" value="<?php echo htmlspecialchars($item['url']); ?>" class="form-input">
                            <input type="text" name="nav_page_id[]" placeholder="Page ID" value="<?php echo htmlspecialchars($item['page_id'] ?? ''); ?>" class="form-input">
                            <input type="text" name="nav_badge[]" placeholder="Badge" value="<?php echo htmlspecialchars($item['badge'] ?? ''); ?>" class="form-input">
                            <button type="button" class="btn btn-danger" onclick="this.closest('.nav-item-row').remove()">✕</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn" onclick="addNavItem()">+ Add Nav Item</button>
                </div>
                
                <div class="form-group">
                    <label>CTA Button Text</label>
                    <input type="text" name="cta_text" class="form-input" value="<?php echo htmlspecialchars($editing_header['cta_text']); ?>">
                </div>
                
                <div class="form-group">
                    <label>CTA Button URL</label>
                    <input type="text" name="cta_url" class="form-input" value="<?php echo htmlspecialchars($editing_header['cta_url']); ?>">
                </div>
                
                <div class="form-group">
                    <label>CTA Style</label>
                    <select name="cta_style" class="form-input">
                        <option value="primary" <?php echo $editing_header['cta_style'] === 'primary' ? 'selected' : ''; ?>>Primary</option>
                        <option value="secondary" <?php echo $editing_header['cta_style'] === 'secondary' ? 'selected' : ''; ?>>Secondary</option>
                        <option value="outline" <?php echo $editing_header['cta_style'] === 'outline' ? 'selected' : ''; ?>>Outline</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="banner_enabled" <?php echo $editing_header['banner_enabled'] ? 'checked' : ''; ?>>
                        Enable Top Banner
                    </label>
                </div>
                
                <div class="form-group">
                    <label>Banner Text</label>
                    <input type="text" name="banner_text" class="form-input" value="<?php echo htmlspecialchars($editing_header['banner_text'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="is_sticky" <?php echo $editing_header['is_sticky'] ? 'checked' : ''; ?>>
                        Sticky Header
                    </label>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="has_blur" <?php echo $editing_header['has_blur'] ? 'checked' : ''; ?>>
                        Blur Effect
                    </label>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" name="update_header" class="btn btn-primary" style="flex: 1;">Update Header</button>
                    <a href="headers.php" class="btn">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        function editHeader(id) {
            window.location.href = 'headers.php?edit=' + id;
        }
        
        function addNavItem() {
            const list = document.getElementById('navItemsList');
            const item = document.createElement('div');
            item.className = 'nav-item-row';
            item.innerHTML = `
                <input type="text" name="nav_label[]" placeholder="Label" class="form-input">
                <input type="text" name="nav_url[]" placeholder="URL" class="form-input">
                <input type="text" name="nav_page_id[]" placeholder="Page ID" class="form-input">
                <input type="text" name="nav_badge[]" placeholder="Badge (optional)" class="form-input">
                <button type="button" class="btn btn-danger" onclick="this.closest('.nav-item-row').remove()">✕</button>
            `;
            list.appendChild(item);
        }
    </script>
</body>
</html>