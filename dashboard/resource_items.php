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

// Selected category filter
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// ============================================================================
// POST HANDLERS
// ============================================================================

// ADD RESOURCE
if (isset($_POST['add_resource'])) {
    $category_id = (int)$_POST['category_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $site_url = trim($_POST['site_url']);
    $ranking = (int)$_POST['ranking'];
    $tags = $_POST['tags'] ?? [];
    
    // Handle image upload
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        
        if (in_array($file['type'], $allowed)) {
            $cloud_name = "dqfd9fctj";
            $upload_preset = "app_config";
            $api_url = "https://api.cloudinary.com/v1_1/$cloud_name/image/upload";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $api_url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'file' => new CURLFile($file['tmp_name']),
                'upload_preset' => $upload_preset
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            
            $response = curl_exec($ch);
            $result = json_decode($response, true);
            curl_close($ch);
            
            if (isset($result['secure_url'])) {
                $image_url = $result['secure_url'];
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }
    
    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("INSERT INTO resources (category_id, name, description, image_url, site_url, ranking) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $name, $description, $image_url, $site_url, $ranking]);
        
        $resource_id = $db->lastInsertId();
        
        // Add tags
        if (!empty($tags)) {
            $stmt = $db->prepare("INSERT INTO resource_resource_tags (resource_id, tag_id) VALUES (?, ?)");
            foreach ($tags as $tag_id) {
                $stmt->execute([$resource_id, $tag_id]);
            }
        }
        
        $db->commit();
        $success = "✓ Resource '$name' created!";
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// UPDATE RESOURCE
if (isset($_POST['update_resource'])) {
    $id = (int)$_POST['resource_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $site_url = trim($_POST['site_url']);
    $ranking = (int)$_POST['ranking'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $tags = $_POST['tags'] ?? [];
    
    // Handle image upload
    $image_url = $_POST['current_image_url'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        
        if (in_array($file['type'], $allowed)) {
            $cloud_name = "dqfd9fctj";
            $upload_preset = "app_config";
            $api_url = "https://api.cloudinary.com/v1_1/$cloud_name/image/upload";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $api_url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'file' => new CURLFile($file['tmp_name']),
                'upload_preset' => $upload_preset
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            
            $response = curl_exec($ch);
            $result = json_decode($response, true);
            curl_close($ch);
            
            if (isset($result['secure_url'])) {
                $image_url = $result['secure_url'];
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }
    
    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("UPDATE resources SET name = ?, description = ?, image_url = ?, site_url = ?, ranking = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $description, $image_url, $site_url, $ranking, $is_active, $id]);
        
        // Update tags
        $db->prepare("DELETE FROM resource_resource_tags WHERE resource_id = ?")->execute([$id]);
        
        if (!empty($tags)) {
            $stmt = $db->prepare("INSERT INTO resource_resource_tags (resource_id, tag_id) VALUES (?, ?)");
            foreach ($tags as $tag_id) {
                $stmt->execute([$id, $tag_id]);
            }
        }
        
        $db->commit();
        $success = "✓ Resource updated!";
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// DELETE RESOURCE
if (isset($_POST['delete_resource'])) {
    $id = (int)$_POST['resource_id'];
    
    try {
        $db->prepare("DELETE FROM resources WHERE id = ?")->execute([$id]);
        $success = "✓ Resource deleted!";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Load data
$categories = $db->query("SELECT * FROM resource_categories ORDER BY display_order, name")->fetchAll(PDO::FETCH_ASSOC);

// Load resources (filtered by category if selected)
$query = "SELECT r.*, c.name as category_name, c.icon as category_icon 
          FROM resources r 
          LEFT JOIN resource_categories c ON r.category_id = c.id";
if ($selected_category > 0) {
    $query .= " WHERE r.category_id = $selected_category";
}
$query .= " ORDER BY r.ranking, r.name";
$resources = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Resource Items';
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
            <h1>📝 Manage Resource Items</h1>
            <div style="display: flex; gap: 12px;">
                <a href="resources.php" class="btn">← Back to Categories</a>
                <button onclick="openAddModal()" class="btn btn-primary">+ Add Resource</button>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Category Filters -->
        <div class="filters">
            <a href="resource_items.php" class="filter-btn <?php echo $selected_category === 0 ? 'active' : ''; ?>">All Categories</a>
            <?php foreach ($categories as $cat): ?>
                <a href="resource_items.php?category=<?php echo $cat['id']; ?>" 
                   class="filter-btn <?php echo $selected_category === $cat['id'] ? 'active' : ''; ?>">
                    <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <!-- Resources Grid -->
        <?php if (empty($resources)): ?>
            <div class="card" style="text-align: center; padding: 60px 20px;">
                <div style="font-size: 64px; margin-bottom: 20px;">📭</div>
                <h3>No resources yet</h3>
                <p style="color: #64748b;">Click "Add Resource" to create your first one!</p>
            </div>
        <?php else: ?>
            <div class="resource-grid">
                <?php foreach ($resources as $resource): ?>
                    <div class="resource-card">
                        <?php if ($resource['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($resource['image_url']); ?>" class="resource-image" alt="<?php echo htmlspecialchars($resource['name']); ?>">
                        <?php else: ?>
                            <div class="resource-image" style="display: flex; align-items: center; justify-content: center; font-size: 48px;">
                                <?php echo $resource['category_icon']; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="resource-body">
                            <div class="resource-title"><?php echo htmlspecialchars($resource['name']); ?></div>
                            <div class="resource-desc"><?php echo htmlspecialchars($resource['description']); ?></div>
                            
                            <div class="resource-meta">
                                <span class="resource-badge" style="background: #dbeafe; color: #1e40af;">
                                    <?php echo $resource['category_icon']; ?> <?php echo htmlspecialchars($resource['category_name']); ?>
                                </span>
                                <span class="resource-badge" style="background: #fef3c7; color: #92400e;">
                                    #<?php echo $resource['ranking']; ?>
                                </span>
                                <?php if (!$resource['is_active']): ?>
                                    <span class="resource-badge" style="background: #fee2e2; color: #991b1b;">Inactive</span>
                                <?php endif; ?>
                            </div>
                            
                            <div style="display: flex; gap: 8px;">
                                <button onclick='editResource(<?php echo json_encode($resource); ?>)' class="btn btn-sm">Edit</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this resource?')">
                                    <input type="hidden" name="resource_id" value="<?php echo $resource['id']; ?>">
                                    <button type="submit" name="delete_resource" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add/Edit Modal -->
    <div class="modal" id="resourceModal">
        <div class="modal-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 id="modalTitle">Add Resource</h2>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b;">✕</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="resourceForm">
                <input type="hidden" name="resource_id" id="resource_id">
                <input type="hidden" name="current_image_url" id="current_image_url">
                
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" id="category_id" required onchange="loadCategoryTags(this.value)">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" id="name" required placeholder="e.g. Midjourney">
                </div>
                
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" id="description" required placeholder="Brief description of the resource"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Site URL *</label>
                    <input type="url" name="site_url" id="site_url" required placeholder="https://example.com">
                </div>
                
                <div class="form-group">
                    <label>Ranking (lower = higher priority)</label>
                    <input type="number" name="ranking" id="ranking" value="999" min="1">
                </div>
                
                <div class="form-group">
                    <label>Image (Upload or URL)</label>
                    <input type="file" name="image" accept="image/*">
                    <p style="text-align: center; margin: 12px 0; color: #64748b; font-size: 12px;">OR</p>
                    <input type="url" name="image_url" id="image_url" placeholder="https://example.com/image.jpg">
                </div>
                
                <div class="form-group">
                    <label>Tags</label>
                    <div class="tag-checkboxes" id="tagsContainer">
                        <p style="color: #64748b; font-style: italic;">Select a category first</p>
                    </div>
                </div>
                
                <div class="form-group" id="activeToggle" style="display: none;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="is_active" id="is_active" checked>
                        <span>Active</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" name="add_resource" id="submitBtn" class="btn btn-primary" style="flex: 1;">Add Resource</button>
                    <button type="button" onclick="closeModal()" class="btn">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        const allTags = <?php echo json_encode($db->query("SELECT * FROM resource_tags ORDER BY category_id, name")->fetchAll(PDO::FETCH_ASSOC)); ?>;
        
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Resource';
            document.getElementById('resourceForm').reset();
            document.getElementById('resource_id').value = '';
            document.getElementById('submitBtn').name = 'add_resource';
            document.getElementById('submitBtn').textContent = 'Add Resource';
            document.getElementById('activeToggle').style.display = 'none';
            document.getElementById('tagsContainer').innerHTML = '<p style="color: #64748b; font-style: italic;">Select a category first</p>';
            document.getElementById('resourceModal').classList.add('active');
        }
        
        function editResource(resource) {
            document.getElementById('modalTitle').textContent = 'Edit Resource';
            document.getElementById('resource_id').value = resource.id;
            document.getElementById('category_id').value = resource.category_id;
            document.getElementById('name').value = resource.name;
            document.getElementById('description').value = resource.description;
            document.getElementById('site_url').value = resource.site_url;
            document.getElementById('ranking').value = resource.ranking;
            document.getElementById('image_url').value = resource.image_url || '';
            document.getElementById('current_image_url').value = resource.image_url || '';
            document.getElementById('is_active').checked = resource.is_active == 1;
            document.getElementById('submitBtn').name = 'update_resource';
            document.getElementById('submitBtn').textContent = 'Update Resource';
            document.getElementById('activeToggle').style.display = 'block';
            
            loadCategoryTags(resource.category_id, resource.id);
            document.getElementById('resourceModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('resourceModal').classList.remove('active');
        }
        
        function loadCategoryTags(categoryId, resourceId = null) {
            const container = document.getElementById('tagsContainer');
            
            // CORRECTION: Filter for tags matching category OR global tags (null category_id)
            const tags = allTags.filter(t => t.category_id == categoryId || t.category_id == null);
            
            if (tags.length === 0) {
                container.innerHTML = '<p style="color: #64748b; font-style: italic;">No tags available for this category</p>';
                return;
            }
            
            // Load selected tags if editing
            let selectedTags = [];
            if (resourceId) {
                fetch(`get_resource_tags.php?resource_id=${resourceId}`)
                    .then(r => r.json())
                    .then(data => {
                        selectedTags = data;
                        renderTags();
                    });
            } else {
                renderTags();
            }
            
            function renderTags() {
                container.innerHTML = tags.map(tag => `
                    <label class="tag-checkbox">
                        <input type="checkbox" name="tags[]" value="${tag.id}" ${selectedTags.includes(tag.id) ? 'checked' : ''}>
                        <div class="tag-color-dot" style="background-color: ${tag.color || '#cbd5e1'}"></div>
                        <span style="font-size: 12px; font-weight: 600;">${tag.name} ${tag.category_id == null ? '(Global)' : ''}</span>
                    </label>
                `).join('');
            }
        }
    </script>
</body>
</html>