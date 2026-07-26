<?php
session_start();
require_once '../config.php';

if (!isLoggedIn()) {
    header('Location: ../login.php?redirect=dashboard/import-csv');
    exit;
}

if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();
$message = null;
$error = null;
$imported = 0;
$skipped = 0;
$updated = 0;
$duplicates_found = [];
$preview_mode = false;

// Handle CSV upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $duplicate_action = $_POST['duplicate_action'] ?? 'preview';
    
    try {
        // Get file path
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['csv_file'];
            
            if ($file['size'] > 10 * 1024 * 1024) {
                throw new Exception('File too large (max 10MB)');
            }
            
            // Save to temp
            $temp_file = sys_get_temp_dir() . '/csv_import_' . uniqid() . '.csv';
            move_uploaded_file($file['tmp_name'], $temp_file);
            $_SESSION['csv_temp_file'] = $temp_file;
            $filepath = $temp_file;
            
        } elseif (isset($_SESSION['csv_temp_file']) && file_exists($_SESSION['csv_temp_file'])) {
            $filepath = $_SESSION['csv_temp_file'];
        } else {
            throw new Exception('File not found');
        }
        
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            throw new Exception('Cannot read file');
        }
        
        $header = fgetcsv($handle);
        if (!$header) {
            throw new Exception('Invalid CSV format');
        }
        
        $user_id = getCurrentUserId();
        
        // PREVIEW MODE: Check for duplicates first
        if ($duplicate_action === 'preview') {
            $row_num = 1;
            $total_rows = 0;
            
            while (($row = fgetcsv($handle)) !== false) {
                $row_num++;
                $total_rows++;
                $data = array_combine($header, $row);
                
                if (empty($data['title']) || empty($data['category_slug'])) {
                    continue;
                }
                
                // Get category
                $stmt = $db->prepare("SELECT id, name FROM categories WHERE slug = ?");
                $stmt->execute([$data['category_slug']]);
                $category = $stmt->fetch();
                
                if (!$category) continue;
                
                // Check for duplicate
                $stmt = $db->prepare("
                    SELECT id, title, created_at 
                    FROM prompts 
                    WHERE category_id = ? AND description = ?
                    LIMIT 1
                ");
                $stmt->execute([$category['id'], $data['description']]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $duplicates_found[] = [
                        'title' => $data['title'],
                        'category' => $category['name'],
                        'existing_id' => $existing['id'],
                        'created_at' => $existing['created_at']
                    ];
                }
            }
            
            fclose($handle);
            
            if (count($duplicates_found) > 0) {
                $preview_mode = true;
                $new_count = $total_rows - count($duplicates_found);
            } else {
                // No duplicates - show import button
                $preview_mode = false;
                $message = "✅ No duplicates found! $total_rows prompts ready to import.";
                $ready_to_import = true;
                $_SESSION['ready_to_import'] = true;
                $_SESSION['total_rows'] = $total_rows;
            }
            
        } else {
            // IMPORT MODE
            $row_num = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $row_num++;
                $data = array_combine($header, $row);
                
                if (empty($data['title']) || empty($data['description']) || empty($data['category_slug'])) {
                    $skipped++;
                    continue;
                }
                
                // Handle image URL
                $image_url = '';
                if (!empty($data['image_url'])) {
                    $image_url = $data['image_url'];
                } else {
                    $default_image = 'assets/images/' . $data['category_slug'] . '/img_' . str_replace('-', '_', $data['category_slug']) . '_reference.png';
                    $image_url = BASE_URL . '/' . $default_image;
                }
                
                // Get category
                $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ?");
                $stmt->execute([$data['category_slug']]);
                $category = $stmt->fetch();
                
                if (!$category) {
                    $skipped++;
                    continue;
                }
                
                try {
                    $db->beginTransaction();
                    
                    // Check for existing prompt by description (not title)
                    $stmt = $db->prepare("
                        SELECT id FROM prompts 
                        WHERE category_id = ? AND description = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$category['id'], $data['description']]);
                    $existing = $stmt->fetch();
                    
                    if ($existing && $duplicate_action === 'skip') {
                        // Skip duplicates
                        $db->rollBack();
                        $skipped++;
                        continue;
                        
                    } elseif ($existing && $duplicate_action === 'replace') {
                        // UPDATE existing prompt
                        $prompt_id = $existing['id'];
                        
                        $stmt = $db->prepare("
                            UPDATE prompts SET
                                description = ?,
                                image_url = ?,
                                ai_model = ?,
                                is_premium = ?
                            WHERE id = ?
                        ");
                        
                        $stmt->execute([
                            $data['description'],
                            $image_url,
                            $data['ai_model'] ?? null,
                            isset($data['is_premium']) && ($data['is_premium'] === '1' || $data['is_premium'] === 'True') ? 1 : 0,
                            $prompt_id
                        ]);
                        
                        // Delete old tags
                        $stmt = $db->prepare("DELETE FROM prompt_tags WHERE prompt_id = ?");
                        $stmt->execute([$prompt_id]);
                        
                        $updated++;
                        
                    } else {
                        // INSERT new prompt
                        $stmt = $db->prepare("
                            INSERT INTO prompts (
                                user_id, category_id, title, description, image_url, ai_model, 
                                is_premium, status
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')
                        ");
                        
                        $stmt->execute([
                            $user_id,
                            $category['id'],
                            $data['title'],
                            $data['description'],
                            $image_url,
                            $data['ai_model'] ?? null,
                            isset($data['is_premium']) && ($data['is_premium'] === '1' || $data['is_premium'] === 'True') ? 1 : 0
                        ]);
                        
                        $prompt_id = $db->lastInsertId();
                        $imported++;
                    }
                    
                    // Import tags (for both new and updated prompts)
                    if (!empty($data['tags'])) {
                        $tag_items = explode('|', $data['tags']);
                        
                        foreach ($tag_items as $item) {
                            $item = trim($item);
                            if (empty($item)) continue;
                            
                            // Verifica se tem formato "tipo:valor"
                            if (strpos($item, ':') !== false) {
                                // FORMATO COM TIPO: "subject:people"
                                $parts = explode(':', $item, 2);
                                $tag_type = trim($parts[0]);
                                $tag_value = trim($parts[1]);
                                
                                // Find tag by type AND value
                                $stmt = $db->prepare("
                                    SELECT id FROM tags 
                                    WHERE category_id = ? AND tag_type = ? AND tag_value = ?
                                ");
                                $stmt->execute([$category['id'], $tag_type, $tag_value]);
                                $tag = $stmt->fetch();
                                
                            } else {
                                // FORMATO SEM TIPO: "people"
                                // Busca a tag apenas pelo valor
                                $tag_value = $item;
                                
                                // Find tag by value only (ignores tag_type)
                                $stmt = $db->prepare("
                                    SELECT id FROM tags 
                                    WHERE category_id = ? AND tag_value = ?
                                    LIMIT 1
                                ");
                                $stmt->execute([$category['id'], $tag_value]);
                                $tag = $stmt->fetch();
                            }
                            
                            // If tag exists, link to prompt
                            if ($tag) {
                                $stmt = $db->prepare("
                                    INSERT IGNORE INTO prompt_tags (prompt_id, tag_id) 
                                    VALUES (?, ?)
                                ");
                                $stmt->execute([$prompt_id, $tag['id']]);
                            }
                        }
                    }
                    
                    $db->commit();
                    
                } catch (PDOException $e) {
                    $db->rollBack();
                    $skipped++;
                    error_log("Import error row $row_num: " . $e->getMessage());
                }
            }
            
            fclose($handle);
            
            if ($duplicate_action === 'replace') {
                $message = "✅ Import complete! New: $imported | Updated: $updated | Skipped: $skipped";
            } else {
                $message = "✅ Import complete! Imported: $imported | Skipped: $skipped";
            }
            
            // Limpar sessão após import
            if (isset($_SESSION['csv_temp_file'])) {
                @unlink($_SESSION['csv_temp_file']);
                unset($_SESSION['csv_temp_file']);
            }
            unset($_SESSION['ready_to_import']);
            unset($_SESSION['total_rows']);
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Import CSV - Dashboard';

// Check session for ready to import state
$ready_to_import = $_SESSION['ready_to_import'] ?? false;
$total_rows = $_SESSION['total_rows'] ?? 0;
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
        .upload-card {
            background: white;
            border-radius: 16px;
            padding: 48px;
            border: 2px dashed #e0e8f0;
            text-align: center;
            margin-bottom: 24px;
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .upload-card:hover,
        .upload-card.dragover {
            border-color: #0b1220;
            background: #f7fafc;
        }
        
        .upload-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 20px;
        }
        
        .upload-title {
            font-size: 24px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .upload-subtitle {
            color: #64748b;
            margin-bottom: 24px;
            font-size: 15px;
        }
        
        #csv_file {
            display: none;
        }
        
        .btn-choose {
            background: #0b1220;
            color: white;
            padding: 14px 32px;
            border-radius: 9999px;
            border: none;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
        }
        
        .btn-choose:hover {
            background: #1a2332;
        }
        
        .file-selected {
            margin-top: 20px;
            padding: 16px 20px;
            background: #d1fae5;
            border-radius: 12px;
            color: #065f46;
            font-weight: 700;
            display: none;
        }
        
        .btn-upload {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 16px 48px;
            border-radius: 9999px;
            border: none;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            margin-top: 24px;
        }
        
        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-weight: 600;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .alert-error {
            background: #fee;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde047;
        }
        
        .duplicates-panel {
            background: white;
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 24px;
            border: 2px solid #fbbf24;
        }
        
        .duplicates-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .duplicates-icon {
            width: 64px;
            height: 64px;
            background: #fef3c7;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }
        
        .duplicates-info h2 {
            font-size: 24px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 4px;
        }
        
        .duplicates-info p {
            color: #92400e;
            font-size: 14px;
        }
        
        .duplicate-list {
            max-height: 300px;
            overflow-y: auto;
            background: #fffbeb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .duplicate-item {
            padding: 12px;
            background: white;
            border-radius: 8px;
            margin-bottom: 8px;
            border-left: 3px solid #f59e0b;
        }
        
        .duplicate-title {
            font-weight: 700;
            color: #0b1220;
            font-size: 14px;
        }
        
        .duplicate-meta {
            font-size: 12px;
            color: #64748b;
            margin-top: 4px;
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .btn-action {
            padding: 16px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-skip {
            background: #f1f5f9;
            color: #0b1220;
        }
        
        .btn-skip:hover {
            background: #e2e8f0;
        }
        
        .btn-replace {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }
        
        .btn-replace:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(245, 158, 11, 0.4);
        }
    </style>
</head>
<body>
    <?php 
    $pending_count = $db->query("SELECT COUNT(*) FROM prompts WHERE status = 'pending'")->fetchColumn();
    include 'sidebar.php'; 
    ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>Import CSV</h1>
            <a href="index.php" class="btn-primary">← Back to Dashboard</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">✓ <?php echo htmlspecialchars($message); ?></div>
            
            <?php if ($ready_to_import): ?>
            <!-- Ready to import - no duplicates -->
            <div style="text-align: center; margin: 40px 0;">
                <div style="background: white; border-radius: 16px; padding: 48px; display: inline-block; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                    <div style="font-size: 64px; margin-bottom: 20px;">🚀</div>
                    <h2 style="font-size: 28px; font-weight: 800; color: #0b1220; margin-bottom: 12px;">Ready to Import!</h2>
                    <p style="color: #64748b; font-size: 16px; margin-bottom: 32px;">
                        All <?php echo $total_rows; ?> prompts will be imported to the database
                    </p>
                    
                    <form method="POST" style="display: inline-block;">
                        <input type="hidden" name="duplicate_action" value="skip">
                        <button type="submit" class="btn-upload" style="margin: 0; font-size: 18px; padding: 18px 56px;">
                            🚀 Import All <?php echo $total_rows; ?> Prompts
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">✗ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($preview_mode && count($duplicates_found) > 0): ?>
            <div class="duplicates-panel">
                <div class="duplicates-header">
                    <div class="duplicates-icon">⚠️</div>
                    <div class="duplicates-info">
                        <h2>Duplicates Found!</h2>
                        <p>Found <?php echo count($duplicates_found); ?> duplicate prompts. <?php echo $new_count ?? 0; ?> are new.</p>
                    </div>
                </div>
                
                <div class="duplicate-list">
                    <?php foreach (array_slice($duplicates_found, 0, 10) as $dup): ?>
                        <div class="duplicate-item">
                            <div class="duplicate-title"><?php echo htmlspecialchars($dup['title']); ?></div>
                            <div class="duplicate-meta">
                                <?php echo $dup['category']; ?> • 
                                Created: <?php echo date('Y-m-d', strtotime($dup['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($duplicates_found) > 10): ?>
                        <div style="text-align: center; padding: 12px; color: #64748b; font-size: 13px;">
                            + <?php echo count($duplicates_found) - 10; ?> more duplicates...
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="POST">
                    <div class="action-buttons">
                        <button type="submit" name="duplicate_action" value="skip" class="btn-action btn-skip">
                            ⏭️ Skip Duplicates<br>
                            <small style="font-weight: 400; font-size: 12px;">Import only <?php echo $new_count ?? 0; ?> new prompts</small>
                        </button>
                        
                        <button type="submit" name="duplicate_action" value="replace" class="btn-action btn-replace">
                            🔄 Replace Duplicates<br>
                            <small style="font-weight: 400; font-size: 12px;">Update <?php echo count($duplicates_found); ?> existing + import <?php echo $new_count ?? 0; ?> new</small>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="duplicate_action" value="preview">
                
                <div class="upload-card" id="uploadZone" onclick="document.getElementById('csv_file').click()">
                    <div class="upload-icon">📤</div>
                    <div class="upload-title">Upload CSV File</div>
                    <div class="upload-subtitle">We'll check for duplicates before importing</div>
                    <button type="button" class="btn-choose" onclick="event.stopPropagation(); document.getElementById('csv_file').click()">
                        Choose File
                    </button>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                    <div id="fileSelected" class="file-selected"></div>
                </div>
                
                <div style="text-align: center;">
                    <button type="submit" class="btn-upload" id="submitBtn" style="display:none;">
                        🔍 Check for Duplicates
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        const fileInput = document.getElementById('csv_file');
        const uploadZone = document.getElementById('uploadZone');
        const fileSelected = document.getElementById('fileSelected');
        const submitBtn = document.getElementById('submitBtn');
        
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (this.files.length > 0) {
                    fileSelected.textContent = '✓ Selected: ' + this.files[0].name;
                    fileSelected.style.display = 'block';
                    submitBtn.style.display = 'inline-block';
                }
            });
        }
        
        if (uploadZone) {
            uploadZone.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.classList.add('dragover');
            });
            
            uploadZone.addEventListener('dragleave', function() {
                this.classList.remove('dragover');
            });
            
            uploadZone.addEventListener('drop', function(e) {
                e.preventDefault();
                this.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0 && fileInput) {
                    fileInput.files = files;
                    fileSelected.textContent = '✓ Selected: ' + files[0].name;
                    fileSelected.style.display = 'block';
                    submitBtn.style.display = 'inline-block';
                }
            });
        }
    </script>
</body>
</html>