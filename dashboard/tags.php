<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

session_start();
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
$message = '';
$error = '';

// Get all categories
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get selected category
$selected_category_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$selected_category = null;

if ($selected_category_id > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$selected_category_id]);
    $selected_category = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Create new tag
    if (isset($_POST['create_tag'])) {
        try {
            $category_id = (int)$_POST['category_id'];
            $tag_type = trim($_POST['tag_type']);
            $tag_value = strtolower(trim(str_replace(' ', '-', $_POST['tag_value'])));
            $tag_label = trim($_POST['tag_label']);
            
            if (empty($tag_value) || empty($tag_label) || $category_id === 0 || empty($tag_type)) {
                $error = 'All fields are required';
            } else {
                // Check if tag already exists for this category
                $stmt = $db->prepare("SELECT COUNT(*) FROM tags WHERE category_id = ? AND tag_type = ? AND tag_value = ?");
                $stmt->execute([$category_id, $tag_type, $tag_value]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error = 'Tag already exists in this category!';
                } else {
                    $stmt = $db->prepare("INSERT INTO tags (category_id, tag_type, tag_value, tag_label) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$category_id, $tag_type, $tag_value, $tag_label]);
                    $message = '✓ Tag created successfully!';
                    header("Location: tags.php?cat=$category_id");
                    exit;
                }
            }
        } catch (Exception $e) {
            $error = 'Error creating tag: ' . $e->getMessage();
        }
    }
    
    // Update tag
    if (isset($_POST['update_tag'])) {
        try {
            $tag_id = (int)$_POST['tag_id'];
            $tag_value = strtolower(trim(str_replace(' ', '-', $_POST['tag_value'])));
            $tag_label = trim($_POST['tag_label']);
            
            $stmt = $db->prepare("UPDATE tags SET tag_value = ?, tag_label = ? WHERE id = ?");
            $stmt->execute([$tag_value, $tag_label, $tag_id]);
            $message = '✓ Tag updated successfully!';
            
            // Get category_id to redirect
            $stmt = $db->prepare("SELECT category_id FROM tags WHERE id = ?");
            $stmt->execute([$tag_id]);
            $cat_id = $stmt->fetchColumn();
            header("Location: tags.php?cat=$cat_id");
            exit;
        } catch (Exception $e) {
            $error = 'Error updating tag: ' . $e->getMessage();
        }
    }
    
    // Delete tag
    if (isset($_POST['delete_tag'])) {
        try {
            $tag_id = (int)$_POST['tag_id'];
            
            // Get category_id before deleting
            $stmt = $db->prepare("SELECT category_id FROM tags WHERE id = ?");
            $stmt->execute([$tag_id]);
            $cat_id = $stmt->fetchColumn();
            
            $stmt = $db->prepare("DELETE FROM tags WHERE id = ?");
            $stmt->execute([$tag_id]);
            $message = '✓ Tag deleted successfully!';
            header("Location: tags.php?cat=$cat_id");
            exit;
        } catch (Exception $e) {
            $error = 'Error deleting tag: ' . $e->getMessage();
        }
    }
}

// Get all tags grouped by type FOR SELECTED CATEGORY
$all_tags = [];
$tag_types_in_use = [];
if ($selected_category_id > 0) {
    $stmt = $db->prepare("SELECT DISTINCT tag_type FROM tags WHERE category_id = ? ORDER BY tag_type");
    $stmt->execute([$selected_category_id]);
    $tag_types_in_use = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tag_types_in_use as $type) {
        $stmt = $db->prepare("SELECT * FROM tags WHERE category_id = ? AND tag_type = ? ORDER BY tag_label");
        $stmt->execute([$selected_category_id, $type]);
        $all_tags[$type] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get total count for selected category
$total_tags = 0;
if ($selected_category_id > 0) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM tags WHERE category_id = ?");
    $stmt->execute([$selected_category_id]);
    $total_tags = $stmt->fetchColumn();
}

// Format tag type for display
function formatTagType($type) {
    $formatted = str_replace('_', ' ', $type);
    return ucwords($formatted);
}

$pageTitle = 'Manage Tags - Dashboard';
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
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .total-count {
            font-size: 14px;
            color: #64748b;
            font-weight: 600;
        }
        
        .add-tag-btn {
            background: #0b1220;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .add-tag-btn:hover {
            background: #050a15;
            transform: translateY(-2px);
        }
        
        .add-tag-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        /* CATEGORY SELECTOR */
        .category-selector {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 32px;
        }
        
        .select-wrapper {
            position: relative;
            max-width: 400px;
        }
        
        .select-wrapper::after {
            content: '▼';
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            font-size: 12px;
            color: #64748b;
        }
        
        .select-wrapper select {
            width: 100%;
            padding: 16px 50px 16px 20px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-weight: 650;
            font-size: 16px;
            cursor: pointer;
            background: white;
            appearance: none;
            color: #0b1220;
            transition: all 0.2s;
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
        
        /* TAG GROUPS */
        .tag-group {
            background: white;
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .tag-group-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .tag-group-title {
            font-size: 18px;
            font-weight: 800;
            color: #0b1220;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .tag-count-badge {
            background: #f7fafc;
            color: #64748b;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
        }
        
        .btn-add-to-group {
            background: #0b1220;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 650;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-add-to-group:hover {
            background: #050a15;
            transform: translateY(-1px);
        }
        
        .tags-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
        }
        
        .tag-item {
            background: #f7fafc;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }
        
        .tag-item:hover {
            border-color: #cbd5e1;
            background: white;
        }
        
        .tag-info {
            flex: 1;
        }
        
        .tag-label {
            font-weight: 700;
            font-size: 15px;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .tag-value {
            font-family: monospace;
            font-size: 12px;
            color: #64748b;
            background: white;
            padding: 2px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        
        .tag-actions {
            display: flex;
            gap: 6px;
        }
        
        .btn-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s;
        }
        
        .btn-edit-icon {
            background: #e0e8f0;
            color: #0b1220;
        }
        
        .btn-edit-icon:hover {
            background: #0b1220;
            color: white;
            transform: scale(1.1);
        }
        
        .btn-delete-icon {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .btn-delete-icon:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.1);
        }
        
        /* MODAL */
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
            border-radius: 24px;
            padding: 32px;
            max-width: 500px;
            width: 100%;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 28px;
            color: #64748b;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close-btn:hover {
            background: #f7fafc;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #0b1220;
            box-shadow: 0 0 0 3px rgba(11,18,32,0.1);
        }
        
        .help-text {
            font-size: 13px;
            color: #64748b;
            margin-top: 6px;
        }
        
        .btn-primary {
            background: #0b1220;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            width: 100%;
            margin-top: 8px;
        }
        
        .btn-primary:hover {
            background: #050a15;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        
        .empty-state h3 {
            font-size: 20px;
            color: #64748b;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>Manage Tags</h1>
            <a href="index.php" class="btn-primary" style="width:auto;margin:0">← Dashboard</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Category Selector -->
        <div class="category-selector">
            <h3 style="margin-bottom: 16px; font-size: 18px; font-weight: 800;">📁 Select Category</h3>
            <div class="select-wrapper">
                <select id="categorySelect" onchange="window.location.href='?cat=' + this.value">
                    <option value="">Choose a category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $selected_category_id == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <?php if ($selected_category_id === 0): ?>
            <div class="empty-state">
                <h3>Select a category above to manage its tags</h3>
                <p>Choose a category from the dropdown to view and manage its tags.</p>
            </div>
        <?php else: ?>
            
            <div class="header-actions">
                <div class="total-count">
                    🏷️ <strong><?php echo $total_tags; ?></strong> tags in <?php echo htmlspecialchars($selected_category['name']); ?>
                </div>
                <button class="add-tag-btn" onclick="openCreateModal('')">
                    ➕ Create New Tag Group
                </button>
            </div>
            
            <!-- TAG GROUPS -->
            <?php if (empty($all_tags)): ?>
                <div class="empty-state">
                    <h3>No tags yet in this category</h3>
                    <p>Click "Add Tag" below to create the first tag group for <?php echo htmlspecialchars($selected_category['name']); ?>.</p>
                    <button class="add-tag-btn" onclick="openCreateModal('')" style="margin:20px auto;display:block">
                        ➕ Add First Tag
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($all_tags as $type => $tags): ?>
                    <div class="tag-group">
                        <div class="tag-group-header">
                            <div class="tag-group-title">
                                <?php echo formatTagType($type); ?>
                            </div>
                            <div style="display:flex;gap:12px;align-items:center">
                                <span class="tag-count-badge"><?php echo count($tags); ?> tags</span>
                                <button class="btn-add-to-group" onclick="openCreateModal('<?php echo $type; ?>')">
                                    ➕ Add Tag
                                </button>
                            </div>
                        </div>
                        
                        <div class="tags-list">
                            <?php foreach ($tags as $tag): ?>
                                <div class="tag-item">
                                    <div class="tag-info">
                                        <div class="tag-label"><?php echo htmlspecialchars($tag['tag_label']); ?></div>
                                        <div class="tag-value"><?php echo htmlspecialchars($tag['tag_value']); ?></div>
                                    </div>
                                    <div class="tag-actions">
                                        <button class="btn-icon btn-edit-icon" 
                                                onclick="openEditModal(<?php echo htmlspecialchars(json_encode($tag)); ?>)"
                                                title="Edit">
                                            ✏️
                                        </button>
                                        <form method="POST" style="margin:0;display:inline" 
                                              onsubmit="return confirm('Delete this tag?')">
                                            <input type="hidden" name="delete_tag" value="1">
                                            <input type="hidden" name="tag_id" value="<?php echo $tag['id']; ?>">
                                            <button type="submit" class="btn-icon btn-delete-icon" title="Delete">
                                                🗑️
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <!-- CREATE MODAL -->
    <div class="modal" id="createModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>➕ Create New Tag</h3>
                <button class="close-btn" onclick="closeModal('createModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="create_tag" value="1">
                <input type="hidden" name="category_id" value="<?php echo $selected_category_id; ?>">
                
                <div class="form-group">
                    <label>Tag Group *</label>
                    <div class="select-wrapper">
                        <select id="tag_type_select" onchange="toggleNewGroupInput()" required>
                            <option value="">Select existing group...</option>
                            <?php foreach ($tag_types_in_use as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>">
                                    <?php echo formatTagType($type); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__new__">➕ Create New Group</option>
                        </select>
                    </div>
                </div>
                
                <!-- Hidden input for existing group -->
                <input type="hidden" name="tag_type" id="tag_type_hidden">
                
                <!-- New group input (hidden by default) -->
                <div class="form-group" id="new_group_input" style="display:none">
                    <label>New Group Name *</label>
                    <input type="text" id="new_tag_type" placeholder="e.g., camera_angles">
                    <div class="help-text">Use lowercase with underscores (e.g., photography_styles)</div>
                </div>
                
                <div class="form-group">
                    <label>Display Label *</label>
                    <input type="text" name="tag_label" required placeholder="e.g., Portrait">
                    <div class="help-text">How the tag appears to users</div>
                </div>
                
                <div class="form-group">
                    <label>Internal Value *</label>
                    <input type="text" name="tag_value" required placeholder="e.g., portrait">
                    <div class="help-text">Lowercase, use hyphens. Auto-formatted from spaces.</div>
                </div>
                
                <button type="submit" class="btn-primary">Create Tag</button>
            </form>
        </div>
    </div>
    
    <!-- EDIT MODAL -->
    <div class="modal" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>✏️ Edit Tag</h3>
                <button class="close-btn" onclick="closeModal('editModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_tag" value="1">
                <input type="hidden" name="tag_id" id="edit_id">
                
                <div class="form-group">
                    <label>Display Label *</label>
                    <input type="text" name="tag_label" id="edit_label" required>
                    <div class="help-text">How the tag appears to users</div>
                </div>
                
                <div class="form-group">
                    <label>Internal Value *</label>
                    <input type="text" name="tag_value" id="edit_value" required>
                    <div class="help-text">Lowercase, use hyphens</div>
                </div>
                
                <button type="submit" class="btn-primary">Save Changes</button>
            </form>
        </div>
    </div>
    
    <script>
        function toggleNewGroupInput() {
            const select = document.getElementById('tag_type_select');
            const newGroupInput = document.getElementById('new_group_input');
            const newTagTypeInput = document.getElementById('new_tag_type');
            const hiddenInput = document.getElementById('tag_type_hidden');
            
            if (select.value === '__new__') {
                newGroupInput.style.display = 'block';
                newTagTypeInput.required = true;
                hiddenInput.value = '';
            } else {
                newGroupInput.style.display = 'none';
                newTagTypeInput.required = false;
                hiddenInput.value = select.value;
            }
        }
        
        function openCreateModal(tagType) {
            const select = document.getElementById('tag_type_select');
            const modal = document.getElementById('createModal');
            
            if (tagType) {
                // Pre-select the group
                select.value = tagType;
                toggleNewGroupInput();
                
                // Disable select (can't change group)
                select.disabled = true;
            } else {
                // Reset to allow selection
                select.disabled = false;
                select.value = '';
                toggleNewGroupInput();
            }
            
            openModal('createModal');
        }
        
        // Update hidden input before form submit
        document.querySelector('#createModal form').addEventListener('submit', function(e) {
            const select = document.getElementById('tag_type_select');
            const newTagTypeInput = document.getElementById('new_tag_type');
            const hiddenInput = document.getElementById('tag_type_hidden');
            
            if (select.value === '__new__') {
                // Use new group name
                const newGroupName = newTagTypeInput.value.toLowerCase().replace(/\s+/g, '_');
                hiddenInput.value = newGroupName;
            } else {
                // Use selected existing group
                hiddenInput.value = select.value;
            }
            
            // Validate
            if (!hiddenInput.value) {
                e.preventDefault();
                alert('Please select a tag group or create a new one');
                return false;
            }
        });
        
        function openModal(id) {
            document.getElementById(id).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            document.body.style.overflow = '';
            
            // Reset form
            if (id === 'createModal') {
                const select = document.getElementById('tag_type_select');
                select.disabled = false;
                select.value = '';
                document.getElementById('new_group_input').style.display = 'none';
                document.getElementById('new_tag_type').value = '';
            }
        }
        
        function openEditModal(tag) {
            document.getElementById('edit_id').value = tag.id;
            document.getElementById('edit_label').value = tag.tag_label;
            document.getElementById('edit_value').value = tag.tag_value;
            openModal('editModal');
        }
        
        // Close modal on background click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal(modal.id);
                }
            });
        });
    </script>
</body>
</html>