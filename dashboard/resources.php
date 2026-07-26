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

// ============================================================================
// POST HANDLERS
// ============================================================================

// ADD CATEGORY
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $icon = trim($_POST['icon']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9 ]/', '', $name)));
    
    try {
        $stmt = $db->prepare("INSERT INTO resource_categories (name, slug, icon) VALUES (?, ?, ?)");
        $stmt->execute([$name, $slug, $icon]);
        $success = "✓ Category '$name' created!";
        header("Location: resources.php?success=" . urlencode($success));
        exit;
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// UPDATE CATEGORY
if (isset($_POST['update_category'])) {
    $id = (int)$_POST['category_id'];
    $name = trim($_POST['name']);
    $icon = trim($_POST['icon']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    try {
        $stmt = $db->prepare("UPDATE resource_categories SET name = ?, icon = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $icon, $is_active, $id]);
        $success = "✓ Category updated!";
        header("Location: resources.php?success=" . urlencode($success));
        exit;
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// DELETE CATEGORY
if (isset($_POST['delete_category'])) {
    $id = (int)$_POST['category_id'];
    
    try {
        $db->prepare("DELETE FROM resource_categories WHERE id = ?")->execute([$id]);
        $success = "✓ Category deleted!";
        header("Location: resources.php?success=" . urlencode($success));
        exit;
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// ADD TAG (GLOBAL - sem category_id)
if (isset($_POST['add_tag'])) {
    $name = trim($_POST['tag_name']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9 ]/', '', $name)));
    
    try {
        // Verificar se já existe
        $stmt = $db->prepare("SELECT id FROM resource_tags WHERE slug = ?");
        $stmt->execute([$slug]);
        
        if ($stmt->fetch()) {
            $error = "⚠️ Tag '$name' already exists!";
        } else {
            $stmt = $db->prepare("INSERT INTO resource_tags (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            $success = "✓ Tag '$name' created!";
            header("Location: resources.php?success=" . urlencode($success));
            exit;
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// DELETE TAG
if (isset($_POST['delete_tag'])) {
    $id = (int)$_POST['tag_id'];
    
    try {
        $db->prepare("DELETE FROM resource_tags WHERE id = ?")->execute([$id]);
        $success = "✓ Tag deleted!";
        header("Location: resources.php?success=" . urlencode($success));
        exit;
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Processar mensagem de sucesso via GET
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Load data
$categories = $db->query("SELECT * FROM resource_categories ORDER BY display_order, name")->fetchAll(PDO::FETCH_ASSOC);

// Load all tags (global)
$all_tags = $db->query("SELECT * FROM resource_tags ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Resources Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/resources_dashboard.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>🚀 Resources Management</h1>
            <a href="resource_items.php" class="resources-link">
                <span>📝</span> Manage Resource Items
            </a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab active" onclick="switchTab('categories')">📁 Categories</button>
            <button class="tab" onclick="switchTab('tags')">🏷️ Global Tags</button>
        </div>
        
        <!-- CATEGORIES TAB -->
        <div class="tab-content active" id="categories">
            <div class="card">
                <h3 style="margin-bottom: 20px;">Add New Category</h3>
                <form method="POST" class="form-inline">
                    <div class="form-group">
                        <label>Category Name</label>
                        <input type="text" name="name" required placeholder="e.g. Image Generation">
                    </div>
                    <div class="form-group" style="flex: 0 0 100px;">
                        <label>Icon</label>
                        <input type="text" name="icon" required placeholder="🎨" maxlength="4">
                    </div>
                    <button type="submit" name="add_category" class="btn btn-primary" style="margin-top: 22px;">Add Category</button>
                </form>
            </div>
            
            <div style="margin-top: 32px;">
                <?php if (empty($categories)): ?>
                    <div class="card" style="text-align: center; padding: 60px 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">📁</div>
                        <h3>No categories yet</h3>
                        <p style="color: #64748b;">Create your first category above!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <div class="category-card">
                            <div class="category-header">
                                <div class="category-title">
                                    <span class="category-icon"><?php echo $cat['icon']; ?></span>
                                    <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                    <?php if (!$cat['is_active']): ?>
                                        <span class="badge" style="background: #ef4444; color: white; padding: 4px 10px; border-radius: 6px; font-size: 11px;">Inactive</span>
                                    <?php endif; ?>
                                </div>
                                <div class="btn-group">
                                    <button onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($cat['icon'], ENT_QUOTES); ?>', <?php echo $cat['is_active']; ?>)" class="btn btn-sm">Edit</button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this category and all its resources?')">
                                        <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" name="delete_category" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                            
                            <div style="padding: 12px; background: #f7fafc; border-radius: 8px;">
                                <strong>Slug:</strong> <?php echo $cat['slug']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- TAGS TAB (GLOBAL) -->
        <div class="tab-content" id="tags">
            <div class="card">
                <h3 style="margin-bottom: 20px;">Add New Global Tag</h3>
                <p style="color: #64748b; margin-bottom: 20px;">Tags are global and can be used across all categories.</p>
                
                <form method="POST" class="form-inline">
                    <div class="form-group">
                        <label>Tag Name</label>
                        <input type="text" name="tag_name" required placeholder="e.g. Professional">
                    </div>
                    <button type="submit" name="add_tag" class="btn btn-primary" style="margin-top: 22px;">Add Tag</button>
                </form>
            </div>
            
            <div style="margin-top: 32px;">
                <?php if (empty($all_tags)): ?>
                    <div class="card" style="text-align: center; padding: 60px 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">🏷️</div>
                        <h3>No tags yet</h3>
                        <p style="color: #64748b;">Create your first tag above!</p>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <h3 style="margin-bottom: 20px;">All Global Tags (<?php echo count($all_tags); ?>)</h3>
                        <div class="tags-grid">
                            <?php foreach ($all_tags as $tag): ?>
                                <div class="tag-item">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="tag-name"><?php echo htmlspecialchars($tag['name']); ?></span>
                                        <?php if ($tag['usage_count'] > 0): ?>
                                            <span style="font-size: 11px; color: #64748b;">(<?php echo $tag['usage_count']; ?> uses)</span>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this tag?')">
                                        <input type="hidden" name="tag_id" value="<?php echo $tag['id']; ?>">
                                        <button type="submit" name="delete_tag" class="btn btn-sm btn-danger" style="padding: 4px 8px; font-size: 11px;">✕</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div class="modal" id="editModal">
        <div class="modal-box">
            <h2 style="margin-bottom: 24px;">Edit Category</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="category_id" id="edit_category_id">
                
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" id="edit_name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label>Icon</label>
                    <input type="text" name="icon" id="edit_icon" class="form-input" required maxlength="4">
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="is_active" id="edit_is_active" checked>
                        <span>Active</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" name="update_category" class="btn btn-primary" style="flex: 1;">Update Category</button>
                    <button type="button" onclick="closeEditModal()" class="btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function switchTab(tabName) {
            // Update tabs
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Update content
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
        }
        
        function editCategory(id, name, icon, isActive) {
            document.getElementById('edit_category_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_icon').value = icon;
            document.getElementById('edit_is_active').checked = isActive == 1;
            document.getElementById('editModal').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }
        
        // Close modal on background click
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
    </script>
    
    <style>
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
            align-items: center;
            justify-content: center;
        }
        
        .modal-box {
            background: white;
            border-radius: 20px;
            padding: 32px;
            max-width: 500px;
            width: 100%;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</body>
</html>