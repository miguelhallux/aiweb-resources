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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Create new category
    if (isset($_POST['create_category'])) {
        try {
            $name = trim($_POST['name']);
            $slug = trim($_POST['slug']);
            $description = trim($_POST['description']);
            
            if (empty($name) || empty($slug)) {
                $error = 'Name and slug are required';
            } else {
                $stmt = $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                $stmt->execute([$name, $slug, $description]);
                $message = '✓ Category created successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error creating category: ' . $e->getMessage();
        }
    }
    
    // Update category
    if (isset($_POST['update_category'])) {
        try {
            $category_id = (int)$_POST['category_id'];
            $name = trim($_POST['name']);
            $slug = trim($_POST['slug']);
            $description = trim($_POST['description']);
            
            $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $description, $category_id]);
            $message = '✓ Category updated successfully!';
        } catch (Exception $e) {
            $error = 'Error updating category: ' . $e->getMessage();
        }
    }
    
    // Delete category
    if (isset($_POST['delete_category'])) {
        try {
            $category_id = (int)$_POST['category_id'];
            
            // Check if has prompts
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM prompts WHERE category_id = ?");
            $stmt->execute([$category_id]);
            $count = $stmt->fetch()['count'];
            
            if ($count > 0) {
                $error = "Cannot delete category with {$count} prompts. Move or delete prompts first.";
            } else {
                $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$category_id]);
                $message = '✓ Category deleted successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error deleting category: ' . $e->getMessage();
        }
    }
}

// Get all categories with prompt counts
$categories = $db->query("
    SELECT c.*, 
           COUNT(p.id) as prompt_count,
           SUM(CASE WHEN p.status = 'approved' THEN 1 ELSE 0 END) as approved_count
    FROM categories c
    LEFT JOIN prompts p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Categories - Dashboard';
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
        .categories-grid {
            display: grid;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .category-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 20px;
            align-items: start;
            transition: all 0.2s;
        }
        
        .category-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .category-info h3 {
            font-size: 20px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .category-slug {
            font-family: monospace;
            font-size: 14px;
            color: #64748b;
            background: #f7fafc;
            padding: 4px 12px;
            border-radius: 6px;
            display: inline-block;
            margin-bottom: 12px;
        }
        
        .category-description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 16px;
        }
        
        .category-stats {
            display: flex;
            gap: 20px;
            font-size: 14px;
        }
        
        .stat {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #64748b;
        }
        
        .stat strong {
            color: #0b1220;
            font-weight: 700;
        }
        
        .category-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .btn-edit, .btn-delete {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            white-space: nowrap;
        }
        
        .btn-edit {
            background: #f7fafc;
            color: #0b1220;
            border: 2px solid #e0e8f0;
        }
        
        .btn-edit:hover {
            background: #0b1220;
            color: white;
            border-color: #0b1220;
        }
        
        .btn-delete {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #fca5a5;
        }
        
        .btn-delete:hover {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }
        
        .add-category-btn {
            background: #0b1220;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 30px;
        }
        
        .add-category-btn:hover {
            background: #050a15;
            transform: translateY(-2px);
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
            max-width: 600px;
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
        
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input:focus, .form-group textarea:focus {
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
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>Manage Categories</h1>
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
        
        <button class="add-category-btn" onclick="openModal('createModal')">
            ➕ Add New Category
        </button>
        
        <div class="categories-grid">
            <?php foreach ($categories as $cat): ?>
                <div class="category-card">
                    <div class="category-info">
                        <h3><?php echo htmlspecialchars($cat['name']); ?></h3>
                        <div class="category-slug">/<?php echo htmlspecialchars($cat['slug']); ?></div>
                        <?php if ($cat['description']): ?>
                            <div class="category-description">
                                <?php echo htmlspecialchars($cat['description']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="category-stats">
                            <div class="stat">
                                📊 <strong><?php echo $cat['prompt_count']; ?></strong> prompts
                            </div>
                            <div class="stat">
                                ✓ <strong><?php echo $cat['approved_count']; ?></strong> approved
                            </div>
                        </div>
                    </div>
                    
                    <div class="category-actions">
                        <button class="btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($cat)); ?>)">
                            ✏️ Edit
                        </button>
                        <form method="POST" style="margin:0" onsubmit="return confirm('Delete this category?')">
                            <input type="hidden" name="delete_category" value="1">
                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                            <button type="submit" class="btn-delete">🗑️ Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- CREATE MODAL -->
    <div class="modal" id="createModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>➕ Create New Category</h3>
                <button class="close-btn" onclick="closeModal('createModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="create_category" value="1">
                
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Photography">
                </div>
                
                <div class="form-group">
                    <label>URL Slug *</label>
                    <input type="text" name="slug" required placeholder="e.g., photo">
                    <div class="help-text">Lowercase, no spaces. Used in URLs: /photo.php</div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Brief description of this category..."></textarea>
                </div>
                
                <button type="submit" class="btn-primary">Create Category</button>
            </form>
        </div>
    </div>
    
    <!-- EDIT MODAL -->
    <div class="modal" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>✏️ Edit Category</h3>
                <button class="close-btn" onclick="closeModal('editModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_category" value="1">
                <input type="hidden" name="category_id" id="edit_id">
                
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                
                <div class="form-group">
                    <label>URL Slug *</label>
                    <input type="text" name="slug" id="edit_slug" required>
                    <div class="help-text">Lowercase, no spaces. Used in URLs</div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_description"></textarea>
                </div>
                
                <button type="submit" class="btn-primary">Save Changes</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
            document.body.style.overflow = '';
        }
        
        function openEditModal(cat) {
            document.getElementById('edit_id').value = cat.id;
            document.getElementById('edit_name').value = cat.name;
            document.getElementById('edit_slug').value = cat.slug;
            document.getElementById('edit_description').value = cat.description || '';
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