<?php 
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$page = '';
require_once '_load_config.php';
$db = getDB();
$prompt_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($prompt_id === 0) die('ERROR: No ID');

$success_msg = '';
$error_msg = '';

// ============================================================================
// LOAD PROMPT FIRST (needed for permission checks)
// ============================================================================
$stmt = $db->prepare("
    SELECT p.*, u.username, c.name as category_name, c.slug as category_slug 
    FROM prompts p 
    LEFT JOIN users u ON p.user_id = u.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ?
");
$stmt->execute([$prompt_id]);
$prompt = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$prompt) die('ERROR: Not found');

// Tornar $prompt global para as funções de permissão
global $prompt;

// AI MODEL HELPERS - loaded from _load_config.php

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text);
}

// ============================================================================
// POST HANDLERS
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // DELETE PROMPT (Admin only)
    if (isset($_POST['delete_prompt']) && canDeletePrompt()) {
        try {
            $db->prepare("DELETE FROM prompt_tags WHERE prompt_id = ?")->execute([$prompt_id]);
            $db->prepare("DELETE FROM prompt_interactions WHERE prompt_id = ?")->execute([$prompt_id]);
            $db->prepare("DELETE FROM prompts WHERE id = ?")->execute([$prompt_id]);
            
            header("Location: index.php?msg=prompt_deleted");
            exit;
        } catch (Exception $e) {
            $error_msg = 'Delete failed: ' . $e->getMessage();
        }
    }
    
    // CHANGE CATEGORY (Admin only)
    if (isset($_POST['change_category']) && canChangeCategory()) {
        $new_category_id = (int)$_POST['new_category_id'];
        
        if ($new_category_id > 0) {
            try {
                $stmt = $db->prepare("UPDATE prompts SET category_id = ? WHERE id = ?");
                $stmt->execute([$new_category_id, $prompt_id]);
                
                $db->prepare("DELETE FROM prompt_tags WHERE prompt_id = ?")->execute([$prompt_id]);
                
                header("Location: detail.php?id=$prompt_id&msg=category_changed");
                exit;
            } catch (Exception $e) {
                $error_msg = 'Category change failed: ' . $e->getMessage();
            }
        }
    }
    
    // DELETE GALLERY IMAGE (Admin only)
    if (isset($_POST['delete_gallery_image']) && isAdmin()) {
        $stmt = $db->prepare("SELECT gallery_images FROM prompts WHERE id = ?");
        $stmt->execute([$prompt_id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $gallery_images = !empty($current['gallery_images']) ? json_decode($current['gallery_images'], true) : [];
        $gallery_images = is_array($gallery_images) ? $gallery_images : [];
        $index = (int)$_POST['delete_gallery_image'];
        
        if (isset($gallery_images[$index])) {
            array_splice($gallery_images, $index, 1);
            $stmt = $db->prepare("UPDATE prompts SET gallery_images = ? WHERE id = ?");
            $stmt->execute([json_encode(array_values($gallery_images)), $prompt_id]);
            header("Location: detail.php?id=$prompt_id&msg=deleted");
            exit;
        }
    }
    
    // ADD GALLERY IMAGE (Admin ou User)
    if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === UPLOAD_ERR_OK && canUploadGallery()) {
        $file = $_FILES['gallery_image'];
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
                $stmt = $db->prepare("SELECT gallery_images FROM prompts WHERE id = ?");
                $stmt->execute([$prompt_id]);
                $current = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $gallery_images = !empty($current['gallery_images']) ? json_decode($current['gallery_images'], true) : [];
                $gallery_images = is_array($gallery_images) ? $gallery_images : [];
                $gallery_images[] = $result['secure_url'];
                
                $stmt = $db->prepare("UPDATE prompts SET gallery_images = ? WHERE id = ?");
                $stmt->execute([json_encode($gallery_images), $prompt_id]);
                
                header("Location: detail.php?id=$prompt_id&msg=uploaded");
                exit;
            }
        }
    }
    
    // UPLOAD MAIN IMAGE (Admin only)
    if (isset($_POST['upload_image']) && canEditMainImage()) {
        $new_image_url = '';
        
        if (!empty($_POST['image_url'])) {
            $new_image_url = $_POST['image_url'];
            
            $stmt = $db->prepare("UPDATE prompts SET image_url = ? WHERE id = ?");
            $stmt->execute([$new_image_url, $prompt_id]);
            $success_msg = 'Image URL updated!';
        }
        elseif (isset($_FILES['prompt_image']) && $_FILES['prompt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['prompt_image'];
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
                    $new_image_url = $result['secure_url'];
                    
                    $stmt = $db->prepare("UPDATE prompts SET image_url = ? WHERE id = ?");
                    $stmt->execute([$new_image_url, $prompt_id]);
                    
                    $success_msg = 'Image uploaded to Cloudinary!';
                } else {
                    $error_msg = 'Cloudinary Error: ' . ($result['error']['message'] ?? 'Unknown error');
                }
            } else {
                $error_msg = 'Invalid file type';
            }
        } else {
            $error_msg = 'Please upload a file or provide a URL';
        }
    }
    
    // UPDATE PROMPT (Admin E Donos)
    if (isset($_POST['update_prompt']) && canEditPrompt()) {
        
        // ============ DEBUG LOGGING - INÍCIO ============
        $debug_log = __DIR__ . '/edit_log_' . date('Ymd') . '.txt';
        $log_content = "\n" . str_repeat("=", 70) . "\n";
        $log_content .= "TIMESTAMP: " . date('Y-m-d H:i:s') . "\n";
        $log_content .= "USER ID: " . getCurrentUserId() . "\n";
        $log_content .= "PROMPT ID: " . $prompt_id . "\n";
        $log_content .= "PROMPT OWNER: " . ($prompt['user_id'] ?? 'unknown') . "\n";
        $log_content .= "IS ADMIN: " . (isAdmin() ? 'YES' : 'NO') . "\n";
        $log_content .= "canEditPrompt: " . (canEditPrompt() ? 'YES' : 'NO') . "\n";
        $log_content .= str_repeat("-", 70) . "\n";
        $log_content .= "POST DATA:\n";
        $log_content .= "  Title: " . ($_POST['title'] ?? 'NULL') . "\n";
        $log_content .= "  Description: " . substr($_POST['description'] ?? 'NULL', 0, 50) . "...\n";
        $log_content .= "  AI Models: " . (isset($_POST['ai_models']) ? implode(', ', $_POST['ai_models']) : 'NULL') . "\n";
        $log_content .= "  is_premium: " . (isset($_POST['is_premium']) ? 'YES' : 'NO') . "\n";
        $log_content .= str_repeat("-", 70) . "\n";
        
        file_put_contents($debug_log, $log_content, FILE_APPEND);
        // ============ DEBUG LOGGING - FIM ============
        
        try {
            $db->beginTransaction();
            file_put_contents($debug_log, "✓ Transaction started\n", FILE_APPEND);
            
            // Processar AI models (múltiplos)
            $ai_models_selected = [];
            if (isset($_POST['ai_models']) && is_array($_POST['ai_models']) && !empty($_POST['ai_models'])) {
                $ai_models_selected = $_POST['ai_models'];
                file_put_contents($debug_log, "✓ AI Models found: " . implode(', ', $ai_models_selected) . "\n", FILE_APPEND);
            } else {
                $ai_models_selected = ['nanobanana']; // Default
                file_put_contents($debug_log, "⚠️ No AI models, using default: nanobanana\n", FILE_APPEND);
            }
            
            // Atualizar campo principal (para compatibilidade)
            $ai_model_main = $ai_models_selected[0];
            
            // ✅ IMPORTANTE: Apenas admin pode alterar is_premium
            $is_premium = $prompt['is_premium']; // Manter o valor atual
            if (isAdmin() && isset($_POST['is_premium'])) {
                $is_premium = 1;
            } elseif (isAdmin() && !isset($_POST['is_premium'])) {
                $is_premium = 0;
            }
            
            file_put_contents($debug_log, "✓ About to UPDATE prompts table\n", FILE_APPEND);
            file_put_contents($debug_log, "  New Title: " . $_POST['title'] . "\n", FILE_APPEND);
            file_put_contents($debug_log, "  New AI Model (main): " . $ai_model_main . "\n", FILE_APPEND);
            
            $stmt = $db->prepare("
                UPDATE prompts SET 
                    title = ?,
                    description = ?,
                    ai_model = ?,
                    is_premium = ?
                WHERE id = ?
            ");
            
            $update_result = $stmt->execute([
                $_POST['title'],
                $_POST['description'],
                $ai_model_main,
                $is_premium,
                $prompt_id
            ]);
            
            $rows_affected = $stmt->rowCount();
            file_put_contents($debug_log, "✓ UPDATE executed: " . ($update_result ? 'SUCCESS' : 'FAILED') . "\n", FILE_APPEND);
            file_put_contents($debug_log, "  Rows affected: " . $rows_affected . "\n", FILE_APPEND);
            
            if ($rows_affected === 0) {
                file_put_contents($debug_log, "⚠️ WARNING: No rows were updated (values might be identical)\n", FILE_APPEND);
            }
            
            // Salvar múltiplos AI models
            file_put_contents($debug_log, "\n✓ Deleting old AI models from prompt_ai_models\n", FILE_APPEND);
            $del_stmt = $db->prepare("DELETE FROM prompt_ai_models WHERE prompt_id = ?");
            $del_stmt->execute([$prompt_id]);
            file_put_contents($debug_log, "  Deleted: " . $del_stmt->rowCount() . " records\n", FILE_APPEND);
            
            file_put_contents($debug_log, "✓ Inserting new AI models\n", FILE_APPEND);
            $stmt = $db->prepare("INSERT INTO prompt_ai_models (prompt_id, ai_model) VALUES (?, ?)");
            foreach ($ai_models_selected as $model) {
                $stmt->execute([$prompt_id, $model]);
                file_put_contents($debug_log, "  - Inserted: $model\n", FILE_APPEND);
            }
            
            // ✅ TAGS: Apenas admin pode editar
            if (canEditTags()) {
                file_put_contents($debug_log, "\n✓ Admin - Processing tags\n", FILE_APPEND);
                
                $stmt = $db->prepare("DELETE FROM prompt_tags WHERE prompt_id = ?");
                $stmt->execute([$prompt_id]);
                
                $stmt = $db->prepare("SELECT category_id FROM prompts WHERE id = ?");
                $stmt->execute([$prompt_id]);
                $category_id = $stmt->fetchColumn();
                
                foreach ($_POST as $key => $values) {
                    if (strpos($key, 'tag_') === 0 && is_array($values)) {
                        $tag_type = str_replace('tag_', '', $key);
                        
                        foreach ($values as $tag_value) {
                            $stmt = $db->prepare("
                                SELECT id FROM tags 
                                WHERE category_id = ? AND tag_type = ? AND tag_value = ?
                            ");
                            $stmt->execute([$category_id, $tag_type, $tag_value]);
                            $tag = $stmt->fetch();
                            
                            if ($tag) {
                                $stmt = $db->prepare("
                                    INSERT IGNORE INTO prompt_tags (prompt_id, tag_id) 
                                    VALUES (?, ?)
                                ");
                                $stmt->execute([$prompt_id, $tag['id']]);
                                file_put_contents($debug_log, "  - Tag inserted: $tag_type = $tag_value\n", FILE_APPEND);
                            }
                        }
                    }
                }
            } else {
                file_put_contents($debug_log, "\n⊘ User cannot edit tags - skipping\n", FILE_APPEND);
            }
            
            file_put_contents($debug_log, "\n--- COMMITTING TRANSACTION ---\n", FILE_APPEND);
            $db->commit();
            file_put_contents($debug_log, "✓✓✓ COMMIT SUCCESSFUL ✓✓✓\n", FILE_APPEND);
            file_put_contents($debug_log, "→ Redirecting to: detail.php?id=$prompt_id&msg=updated\n", FILE_APPEND);
            file_put_contents($debug_log, str_repeat("=", 70) . "\n\n", FILE_APPEND);
            
            header("Location: detail.php?id=$prompt_id&msg=updated");
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $error_msg = 'Update failed: ' . $e->getMessage();
            
            // ============ DEBUG: Log do erro ============
            file_put_contents($debug_log, "\n❌❌❌ ERROR ❌❌❌\n", FILE_APPEND);
            file_put_contents($debug_log, $e->getMessage() . "\n", FILE_APPEND);
            file_put_contents($debug_log, $e->getTraceAsString() . "\n", FILE_APPEND);
            file_put_contents($debug_log, str_repeat("=", 70) . "\n\n", FILE_APPEND);
        }
    }
}

// Messages
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'uploaded') $success_msg = '✓ Gallery image uploaded!';
    if ($_GET['msg'] === 'deleted') $success_msg = '✓ Gallery image deleted!';
    if ($_GET['msg'] === 'updated') $success_msg = '✓ Prompt updated successfully!';
    if ($_GET['msg'] === 'category_changed') $success_msg = '✓ Category changed! Add new tags if needed.';
    if ($_GET['msg'] === 'prompt_deleted') $success_msg = '✓ Prompt deleted successfully!';
}

// Load AI models (múltiplos)
$stmt = $db->prepare("SELECT ai_model FROM prompt_ai_models WHERE prompt_id = ? ORDER BY id");
$stmt->execute([$prompt_id]);
$prompt_ai_models = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Fallback: se não tiver na tabela nova, usar o campo antigo
if (empty($prompt_ai_models) && !empty($prompt['ai_model'])) {
    $prompt_ai_models = [$prompt['ai_model']];
}

// Default se vazio
if (empty($prompt_ai_models)) {
    $prompt_ai_models = ['nanobanana'];
}

// Load all categories (for admin)
$all_categories = [];
if (isAdmin()) {
    $stmt = $db->query("SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY display_order");
    $all_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Register view
$session_id = session_id();
$user_id = isLoggedIn() ? getCurrentUserId() : null;

try {
    $stmt = $db->prepare("
        INSERT IGNORE INTO prompt_interactions 
        (prompt_id, user_id, session_id, interaction_type)
        VALUES (?, ?, ?, 'view')
    ");
    $stmt->execute([$prompt_id, $user_id, $session_id]);
    
    $db->prepare("
        UPDATE prompts 
        SET views_count = (
            SELECT COUNT(*) FROM prompt_interactions 
            WHERE prompt_id = ? AND interaction_type = 'view'
        )
        WHERE id = ?
    ")->execute([$prompt_id, $prompt_id]);
} catch (PDOException $e) {
    error_log("View error: " . $e->getMessage());
}

// Check if user liked
$stmt = $db->prepare("
    SELECT id FROM prompt_interactions 
    WHERE prompt_id = ? 
    AND (user_id = ? OR session_id = ?)
    AND interaction_type = 'like'
");
$stmt->execute([$prompt_id, $user_id, $session_id]);
$has_liked = $stmt->fetch() ? true : false;

// Gallery
$gallery = [];
if (!empty($prompt['gallery_images'])) {
    $decoded = json_decode($prompt['gallery_images'], true);
    $gallery = is_array($decoded) ? $decoded : [];
}
array_unshift($gallery, $prompt['image_url']);

// Tags
$stmt = $db->prepare("
    SELECT t.tag_type, t.tag_value
    FROM prompt_tags pt
    JOIN tags t ON pt.tag_id = t.id
    WHERE pt.prompt_id = ?
    ORDER BY t.tag_type, t.tag_value
");
$stmt->execute([$prompt_id]);
$prompt_tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Available tags (for admin edit)
$stmt = $db->prepare("
    SELECT tag_type, tag_value
    FROM tags
    WHERE category_id = ?
    ORDER BY tag_type, tag_value
");
$stmt->execute([$prompt['category_id']]);
$available_tags = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tag_options = [];
foreach ($available_tags as $tag) {
    $tag_options[$tag['tag_type']][] = $tag['tag_value'];
}

$selected_tags = [];
foreach ($prompt_tags as $tag) {
    $selected_tags[$tag['tag_type']][] = $tag['tag_value'];
}

$tags = [];
foreach ($prompt_tags as $tag) {
    $tags[] = $tag['tag_value'];
}
$tags[] = $prompt['category_name'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($prompt['title']); ?> — Aiweb Prompts</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="detail.css">
    <style>
/* Base styles from detail.css */
.admin-btn{position:absolute;top:14px;right:14px;z-index:10;background:rgba(255,255,255,.95);color:#0b1220;border:1px solid rgba(0,0,0,.1);padding:10px 16px;border-radius:9999px;font-size:13px;font-weight:650;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,.1)}
.admin-btn:hover{background:#fff;transform:translateY(-2px)}
.edit-icon{position:absolute;top:14px;right:14px;background:rgba(255,255,255,.95);color:#0b1220;border:1px solid rgba(0,0,0,.1);padding:8px;border-radius:50%;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,.1);width:36px;height:36px;display:flex;align-items:center;justify-content:center}
.edit-icon:hover{background:#fff}
.modal{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.7);z-index:9999;padding:20px;overflow-y:auto}
.modal.active{display:flex;align-items:center;justify-content:center}
.modal-box{background:#fff;border-radius:24px;padding:32px;max-width:600px;width:100%;max-height:90vh;overflow-y:auto}
.modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.modal-header h3{margin:0;font-size:20px;font-weight:800}
.close-btn{background:none;border:none;font-size:24px;color:#64748b;cursor:pointer;padding:4px 8px}
.form-group{margin-bottom:20px}
.form-group label{display:block;font-size:14px;font-weight:650;color:#0b1220;margin-bottom:8px}
.form-group input,.form-group textarea,.form-group select{width:100%;padding:12px 16px;border:1px solid #e0e8f0;border-radius:12px;font-size:14px;font-family:inherit}
.form-group textarea{resize:vertical;min-height:100px}
.form-group input:focus,.form-group textarea:focus,.form-group select:focus{outline:none;border-color:#0b1220;box-shadow:0 0 0 3px rgba(11,18,32,.1)}
.form-group select{cursor:pointer}
.form-group select[multiple]{min-height:120px}
.btn-primary{background:#0b1220;color:#fff;border:none;padding:14px 28px;border-radius:9999px;font-size:14px;font-weight:650;cursor:pointer;width:100%;margin-top:8px}
.btn-primary:hover{background:#050a15}
.alert{padding:12px 16px;border-radius:12px;margin-bottom:20px;font-size:14px}
.alert-success{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7}
.alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}
.drop-zone{border:2px dashed #e0e8f0;border-radius:16px;padding:40px 20px;text-align:center;margin-bottom:20px;cursor:pointer}
.drop-zone:hover{border-color:#0b1220;background:#f7fafc}
.preview-img{width:100%;border-radius:12px;margin-bottom:16px;display:none}
.preview-img.active{display:block}
.checkbox-group{display:flex;align-items:center;gap:8px}
.checkbox-group input{width:auto}
.filename-label{background:#f7fafc;border:1px solid #e0e8f0;padding:12px 16px;border-radius:12px;font-size:12px;color:#64748b;margin-top:16px;text-align:center;font-family:monospace}
.or-divider{text-align:center;margin:20px 0;color:#64748b;font-size:14px;font-weight:600;position:relative}
.or-divider::before,.or-divider::after{content:'';position:absolute;top:50%;width:calc(50% - 30px);height:1px;background:#e0e8f0}
.or-divider::before{left:0}
.or-divider::after{right:0}
.help-text{font-size:12px;color:#64748b;margin-top:4px}
.gallery-main{position:relative;width:100%;border-radius:16px;overflow:hidden;margin-bottom:16px;cursor:pointer}
.gallery-main img{width:100%;height:auto;display:block}
.gallery-thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:12px;margin-top:20px}
.gallery-thumb{position:relative;width:100%;padding-bottom:100%;border-radius:12px;overflow:hidden;cursor:pointer;border:3px solid transparent;transition:all .2s}
.gallery-thumb.active{border-color:#0b1220}
.gallery-thumb:hover{transform:scale(1.05)}
.gallery-thumb img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover}
.add-image-btn{position:relative;width:100%;padding-bottom:100%;border-radius:12px;border:2px dashed #e0e8f0;background:#f7fafc;cursor:pointer;transition:all .2s}
.add-image-btn:hover{border-color:#0b1220;background:#fff}
.add-image-content{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center}
.add-image-content span{font-size:28px;display:block;margin-bottom:4px}
.add-image-content small{font-size:10px;color:#64748b;font-weight:600}
.lightbox{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.95);z-index:99999;align-items:center;justify-content:center;padding:20px}
.lightbox.active{display:flex}
.lightbox img{max-width:90%;max-height:90vh;border-radius:8px}
.lightbox-close{position:absolute;top:20px;right:20px;background:#fff;color:#0b1220;border:none;width:48px;height:48px;border-radius:50%;font-size:24px;cursor:pointer;font-weight:700}
.lightbox-nav{position:absolute;top:50%;transform:translateY(-50%);background:#fff;color:#0b1220;border:none;width:48px;height:48px;border-radius:50%;font-size:24px;cursor:pointer;font-weight:700}
.lightbox-prev{left:20px}
.lightbox-next{right:20px}
.gallery-item{position:relative}
.delete-gallery-btn{position:absolute;top:4px;right:4px;background:rgba(239,68,68,.9);color:#fff;border:none;border-radius:50%;width:28px;height:28px;cursor:pointer;font-weight:700;font-size:16px;z-index:10}
.delete-gallery-btn:hover{background:#dc2626}
.promptText{background:#f7fafc;padding:24px;border-radius:16px;border:1px solid #e0e8f0;line-height:1.7}
.model-badge{background:#f7fafc;padding:8px 14px;border-radius:8px;border:1px solid #e0e8f0;font-size:13px;font-weight:600;color:#0b1220;display:inline-block;margin:4px;transition:all .2s}
.model-badge:hover{background:#e5eaf1;transform:translateY(-1px)}
.gallery-arrow{position:absolute;top:50%;transform:translateY(-50%);background:rgba(11,18,32,.85);color:#fff;border:none;width:48px;height:48px;border-radius:50%;font-size:32px;font-weight:300;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;z-index:10;transition:all .2s;backdrop-filter:blur(10px);opacity:0}
.gallery-main:hover .gallery-arrow{opacity:1}
.gallery-arrow:hover{background:rgba(11,18,32,.95);transform:translateY(-50%) scale(1.1)}
.gallery-arrow-prev{left:16px}
.gallery-arrow-next{right:16px}
.like-btn{background:#f7fafc;border:2px solid #e0e8f0;padding:12px 18px;border-radius:12px;cursor:pointer;display:inline-flex;align-items:center;gap:10px;font-size:15px;font-weight:700;color:#0b1220;transition:all .2s}
.like-btn:hover{background:#fee2e2;border-color:#fca5a5;transform:translateY(-2px)}
.like-btn.liked{background:#fee2e2;border-color:#ef4444}
.like-btn.liked .like-icon{animation:heartBeat .3s}
@keyframes heartBeat{0%,100%{transform:scale(1)}50%{transform:scale(1.3)}}
.like-icon{font-size:18px;display:inline-block}

.checkbox-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-top:12px}
.checkbox-card{position:relative;background:#f7fafc;border:2px solid #e0e8f0;border-radius:12px;padding:12px 16px;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:10px}
.checkbox-card:hover{background:#fff;border-color:#cbd5e1;transform:translateY(-1px);box-shadow:0 2px 8px rgba(0,0,0,.06)}
.checkbox-card.selected{background:linear-gradient(135deg,#10b981 0%,#34d399 100%);border-color:#10b981;color:#fff;box-shadow:0 2px 10px rgba(16,185,129,.2)}
.checkbox-card input[type="checkbox"]{position:absolute;opacity:0;pointer-events:none}
.checkbox-text{flex:1;font-size:13px;font-weight:600;color:#334155;transition:color .2s}
.checkbox-card.selected .checkbox-text{color:#fff}
.checkbox-check{width:20px;height:20px;background:#fff;color:#10b981;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;opacity:0;transform:scale(0);transition:all .2s}
.checkbox-card.selected .checkbox-check{opacity:1;transform:scale(1)}
.like-count{font-weight:700;color:#0b1220}

/* DANGER ZONE */
.danger-zone{background:linear-gradient(135deg,#fef2f2 0%,#fee2e2 100%);border:2px solid #fecaca;border-radius:16px;padding:24px;margin-bottom:28px;box-shadow:0 4px 12px rgba(239,68,68,.1)}
.danger-zone-header{display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:2px dashed #fca5a5}
.danger-zone-icon{font-size:24px;animation:pulse 2s ease-in-out infinite}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.1)}}
.danger-zone-title{font-size:16px;font-weight:800;color:#991b1b;text-transform:uppercase;letter-spacing:.05em;margin:0}
.danger-zone-subtitle{font-size:12px;color:#dc2626;margin-top:8px;margin-bottom:16px;font-weight:500}
.btn-change-category{background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;border:none;padding:14px 20px;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;width:100%;margin-bottom:12px;display:flex;align-items:center;justify-content:center;gap:10px;transition:all .2s;box-shadow:0 4px 12px rgba(245,158,11,.3)}
.btn-change-category:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(245,158,11,.4)}
.btn-delete-prompt{background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%);color:#fff;border:none;padding:14px 20px;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;width:100%;display:flex;align-items:center;justify-content:center;gap:10px;transition:all .2s;box-shadow:0 4px 12px rgba(239,68,68,.3)}
.btn-delete-prompt:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(239,68,68,.4)}
.btn-icon{font-size:18px}
.danger-select{width:100%;padding:14px 16px;border:2px solid #fca5a5;border-radius:12px;font-size:14px;font-weight:600;background:#fff;cursor:pointer;margin-bottom:12px;transition:all .2s}
.danger-select:focus{outline:none;border-color:#f59e0b;box-shadow:0 0 0 3px rgba(245,158,11,.1)}
.danger-select:hover{border-color:#f87171}
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="container">
        <a href="<?php echo ($prompt['category_slug'] ?: 'index') . '.php'; ?>" class="back">← Back to <?php echo $prompt['category_name'] ?: 'Home'; ?></a>
        
        <?php if ($success_msg): ?>
        <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-error"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="detail">
            <div class="left">
                <div class="heroImage" style="position:relative">
                    <?php if (canUploadGallery()): ?>
                    <button class="admin-btn" onclick="openModal('uploadModal')">
                        <?php echo isAdmin() ? '📸 Manage Gallery' : '➕ Add Photo'; ?>
                    </button>
                    <?php endif; ?>
                    
                    <div class="gallery-main">
                        <img id="mainImage" src="<?php echo htmlspecialchars($gallery[0]); ?>" 
                             alt="<?php echo htmlspecialchars($prompt['title']); ?>"
                             onclick="openLightbox(0)"
                             onerror="this.src='assets/images/cartoons/img_cartoon_reference.png'">
                        
                        <?php if (count($gallery) > 1): ?>
                        <button class="gallery-arrow gallery-arrow-prev" onclick="navigateGallery(-1)">‹</button>
                        <button class="gallery-arrow gallery-arrow-next" onclick="navigateGallery(1)">›</button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($gallery) > 1 || canUploadGallery()): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($gallery as $index => $img): ?>
                        <div class="gallery-thumb <?php echo $index === 0 ? 'active' : ''; ?>" 
                             onclick="changeMainImage(<?php echo $index; ?>)">
                            <img src="<?php echo htmlspecialchars($img); ?>" alt="Image <?php echo $index + 1; ?>">
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (canUploadGallery() && count($gallery) < 7): ?>
                        <div class="add-image-btn" onclick="openModal('uploadModal')">
                            <div class="add-image-content">
                                <span>+</span>
                                <small>ADD</small>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="right">
                <div class="stack">
                    <div class="card" style="position:relative">
                        <?php if (canEditPrompt()): ?>
                        <div class="edit-icon" onclick="openModal('editModal')" title="Edit">✏️</div>
                        <?php endif; ?>
                        <div class="badgeDark">PROMPT DETAIL</div>
                        <h1 class="h1"><?php echo htmlspecialchars($prompt['title']); ?></h1>
                        <div class="meta">by <strong><?php echo htmlspecialchars($prompt['username'] ?: 'Admin'); ?></strong></div>
                    </div>
                    
                    <div class="card">
                        <div class="kicker">PROMPT</div>
                        <p class="promptText"><?php echo nl2br(htmlspecialchars($prompt['description'])); ?></p>
                        <button class="btn btnPrimary" onclick="copyToClipboard(<?php echo htmlspecialchars(json_encode($prompt['description'])); ?>)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            Copy Prompt
                        </button>
                    </div>
                    
                    <div class="card">
                        <div class="kicker">STATISTICS</div>
                        <div style="display:flex;gap:16px;margin-top:16px;flex-wrap:wrap">
                            <button class="like-btn <?php echo $has_liked ? 'liked' : ''; ?>" 
                                    onclick="toggleLike(<?php echo $prompt_id; ?>)">
                                <span class="like-icon">❤️</span>
                                <span class="like-count"><?php echo number_format($prompt['likes_count']); ?></span>
                            </button>
                            
                            <div class="like-btn" style="cursor:default;border-style:dashed">
                                <span class="like-icon">👁️</span>
                                <span><?php echo number_format($prompt['views_count']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($prompt_ai_models)): ?>
                    <div class="card">
                        <div class="kicker">AI MODEL<?php echo count($prompt_ai_models) > 1 ? 'S' : ''; ?></div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">
                            <?php foreach ($prompt_ai_models as $model): 
                                $model = strtolower($model);
                                $link = getAiModelLink($model);
                                $name = getAiModelName($model);
                            ?>
                                <?php if ($link): ?>
                                    <a href="<?php echo $link; ?>" target="_blank" rel="noopener" style="text-decoration:none">
                                        <div class="model-badge" style="cursor:pointer">
                                            <?php echo htmlspecialchars($name); ?>
                                        </div>
                                    </a>
                                <?php else: ?>
                                    <div class="model-badge">
                                        <?php echo htmlspecialchars($name); ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($tags): ?>
                    <div class="card">
                        <div class="kicker">TAGS</div>
                        <div class="tags">
                            <?php foreach($tags as $t): ?>
                            <span class="tag"><?php echo htmlspecialchars(ucfirst(str_replace('-', ' ', trim($t)))); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($prompt['is_premium']): ?>
                    <div class="card">
                        <div class="kicker">STATUS</div>
                        <div class="premium-label">⭐ Premium Content</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- SEÇÃO EXTRA PARA CARTOONS -->
        <?php if ($prompt['category_slug'] === 'cartoons'): ?>
        <div style="max-width: 1180px; margin: 60px auto 0; padding: 0 28px;">
            <div style="background: linear-gradient(135deg, #f7fafc 0%, #e5eaf1 100%); border: 2px solid #cbd5e1; border-radius: 32px; padding: 48px; box-shadow: 0 20px 60px rgba(8, 16, 40, 0.08);">
                
                <!-- Header -->
                <div style="text-align: center; margin-bottom: 40px;">
                    <div style="display: inline-flex; align-items: center; padding: 10px 18px; border-radius: 9999px; background: linear-gradient(135deg, #0b1220 0%, #1a2332 100%); color: #fff; font-size: 12px; letter-spacing: 0.16em; text-transform: uppercase; font-weight: 800; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(11, 18, 32, 0.2);">
                        💡 BONUS PROMPTS
                    </div>
                    <h2 style="font-size: 36px; font-weight: 850; letter-spacing: -0.02em; color: #0b1220; margin: 0 0 12px;">Transform Your Mascot</h2>
                    <p style="font-size: 16px; color: #64748b; margin: 0; font-weight: 500;">Professional prompts to expand your character universe</p>
                </div>
                
                <!-- Grid de Cards -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 28px;">
                    
                    <!-- CARD 1 -->
                    <div style="background: #fff; border: 2px solid #e0e8f0; border-radius: 24px; padding: 32px; position: relative;">
                        <div style="position: absolute; top: -14px; left: 28px; width: 42px; height: 42px; background: linear-gradient(135deg, #10b981 0%, #34d399 100%); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">01</div>
                        
                        <h3 style="font-size: 18px; font-weight: 800; color: #0b1220; margin: 8px 0 8px; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 22px;">🎭</span>
                            Multiple Angles & Emotions
                        </h3>
                        
                        <p style="font-size: 13px; color: #64748b; margin: 0 0 20px; font-weight: 500; line-height: 1.6;">Create a 3x3 grid showing your mascot in 9 different expressions and angles</p>
                        
                        <div style="background: #f7fafc; border: 1px solid #e0e8f0; border-radius: 16px; padding: 20px; margin-bottom: 20px; font-size: 13.5px; line-height: 1.7; color: #334155;">
                            <p style="margin: 0 0 8px;"><strong>A 3x3 grid contact sheet showing 9 diverse variations of the character from the image reference.</strong> It is crucial to maintain the exact same 3D stylized render, facial structure, and outfit.</p>
                            
                            <p style="margin: 12px 0 8px;"><strong>The 9 panels should show:</strong></p>
                            <ul style="margin: 12px 0; padding-left: 0; list-style: none;">
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Confident smile, hands on hips, front view
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Surprised expression, wide eyes, high camera angle
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Angry, arms crossed, frowning, low camera angle
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Thoughtful, hand on chin, three-quarter view
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Laughing out loud, head tilted back
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Sad and disappointed, looking down, tearful
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Winking playfully at camera
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Confused, scratching head, tilted head
                                </li>
                                <li style="margin: 8px 0; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Scared, hands raised defensively
                                </li>
                            </ul>
                            
                            <p style="margin: 12px 0 0;"><em style="color: #64748b;">Consistent soft studio lighting across all panels.</em></p>
                        </div>
                        
                        <button onclick="copyExtraPrompt(this, `A 3x3 grid contact sheet showing 9 diverse variations of the character from the image reference. It is crucial to maintain the exact same 3D stylized render, facial structure, and outfit.

The 9 panels should show:
• Confident smile, hands on hips, front view
• Surprised expression, wide eyes, high camera angle looking down
• Angry, arms crossed, frowning, low camera angle looking up
• Thoughtful, hand on chin, looking sideways, three-quarter view
• Laughing out loud, head tilted back
• Sad and disappointed, looking down, tearful
• Winking playfully at camera
• Confused, scratching head, tilted head
• Scared, hands raised defensively

Consistent soft studio lighting across all panels.`)" style="width: 100%; background: linear-gradient(135deg, #0b1220 0%, #1a2332 100%); color: #fff; border: none; border-radius: 12px; padding: 14px 20px; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(11, 18, 32, 0.2); transition: all 0.2s;">
                            📋 Copy Prompt
                        </button>
                    </div>
                    
                    <!-- CARD 2 -->
                    <div style="background: #fff; border: 2px solid #e0e8f0; border-radius: 24px; padding: 32px; position: relative;">
                        <div style="position: absolute; top: -14px; left: 28px; width: 42px; height: 42px; background: linear-gradient(135deg, #10b981 0%, #34d399 100%); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">02</div>
                        
                        <h3 style="font-size: 18px; font-weight: 800; color: #0b1220; margin: 8px 0 8px; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 22px;">🎬</span>
                            Smooth Animation (VEO)
                        </h3>
                        
                        <p style="font-size: 13px; color: #64748b; margin: 0 0 20px; font-weight: 500; line-height: 1.6;">Professional animation prompt for presenter-style mascot videos</p>
                        
                        <div style="background: #f7fafc; border: 1px solid #e0e8f0; border-radius: 16px; padding: 20px; margin-bottom: 20px; font-size: 13.5px; line-height: 1.7; color: #334155;">
                            <p style="margin: 0 0 8px;"><strong>[Upload Reference Image]</strong></p>
                            <p style="margin: 0;">Animate this character maintaining 100% visual consistency and style. Smooth, professional, and natural movement, acting as a presenter mascot. The character should perform simple communication gestures: waving lightly, smiling, and moving head naturally. Clean, balanced digital studio background. Short, dynamic animation suitable for social media and ads. High fidelity, stable motion.</p>
                        </div>
                        
                        <button onclick="copyExtraPrompt(this, `[Upload Reference Image] Animate this character maintaining 100% visual consistency and style. Smooth, professional, and natural movement, acting as a presenter mascot. The character should perform simple communication gestures: waving lightly, smiling, and moving head naturally. Clean, balanced digital studio background. Short, dynamic animation suitable for social media and ads. High fidelity, stable motion.`)" style="width: 100%; background: linear-gradient(135deg, #0b1220 0%, #1a2332 100%); color: #fff; border: none; border-radius: 12px; padding: 14px 20px; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(11, 18, 32, 0.2); transition: all 0.2s;">
                            📋 Copy Prompt
                        </button>
                    </div>
                    
                    <!-- CARD 3 -->
                    <div style="background: #fff; border: 2px solid #e0e8f0; border-radius: 24px; padding: 32px; position: relative;">
                        <div style="position: absolute; top: -14px; left: 28px; width: 42px; height: 42px; background: linear-gradient(135deg, #10b981 0%, #34d399 100%); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">03</div>
                        
                        <h3 style="font-size: 18px; font-weight: 800; color: #0b1220; margin: 8px 0 8px; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 22px;">🗣️</span>
                            Speaking Animation
                        </h3>
                        
                        <p style="font-size: 13px; color: #64748b; margin: 0 0 20px; font-weight: 500; line-height: 1.6;">Make your mascot speak in Portuguese (call to action)</p>
                        
                        <div style="background: #f7fafc; border: 1px solid #e0e8f0; border-radius: 16px; padding: 20px; margin-bottom: 20px; font-size: 13.5px; line-height: 1.7; color: #334155;">
                            <p style="margin: 0 0 8px;"><strong>The character must say in Portuguese (Brazil):</strong></p>
                            <div style="margin: 16px 0;">
                                <input type="text" 
                                       id="speechText" 
                                       placeholder="Digite aqui a frase que o mascote deve falar..."
                                       style="width: 100%; padding: 14px 18px; border: 2px solid #e0e8f0; border-radius: 12px; font-size: 14px; font-weight: 500; background: #fff;">
                            </div>
                            <p style="margin: 8px 0 0; font-size: 12px; color: #94a3b8;"><small>💡 Tip: Keep it short and impactful for better results (max 2-3 sentences)</small></p>
                        </div>
                        
                        <button onclick="copySpeechPrompt(this)" style="width: 100%; background: linear-gradient(135deg, #0b1220 0%, #1a2332 100%); color: #fff; border: none; border-radius: 12px; padding: 14px 20px; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(11, 18, 32, 0.2); transition: all 0.2s;">
                            📋 Copy Prompt with Text
                        </button>
                    </div>
                    
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>
    
    <!-- Lightbox -->
    <div class="lightbox" id="lightbox" onclick="closeLightbox()">
        <button class="lightbox-close" onclick="closeLightbox()">✕</button>
        <button class="lightbox-nav lightbox-prev" onclick="event.stopPropagation(); navigateLightbox(-1)">‹</button>
        <img id="lightboxImage" src="" alt="Lightbox">
        <button class="lightbox-nav lightbox-next" onclick="event.stopPropagation(); navigateLightbox(1)">›</button>
    </div>
    
    <!-- Upload Modal (Admin + Users) -->
    <?php if (canUploadGallery()): ?>
    <div class="modal" id="uploadModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3><?php echo isAdmin() ? 'Manage Gallery' : 'Add Photo to Gallery'; ?></h3>
                <button class="close-btn" onclick="closeModal('uploadModal')">✕</button>
            </div>
            
            <?php if (canEditMainImage()): ?>
            <h4 style="font-size:16px;font-weight:700;margin-bottom:16px">Main Image</h4>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="upload_image" value="1">
                
                <div class="drop-zone" onclick="document.getElementById('fileInput').click()">
                    <div style="font-size:48px;margin-bottom:12px">📸</div>
                    <p style="margin:0;color:#64748b">Click to upload main image</p>
                    <input type="file" id="fileInput" name="prompt_image" accept="image/*" style="display:none" onchange="previewImage(event)">
                </div>
                <img id="preview" class="preview-img">
                
                <div class="or-divider">OR</div>
                
                <div class="form-group">
                    <label>External Image URL</label>
                    <input type="url" name="image_url" id="imageUrl" placeholder="https://example.com/image.jpg">
                </div>
                
                <button type="submit" class="btn-primary">Update Main Image</button>
            </form>
            
            <hr style="margin:32px 0;border:none;border-top:1px solid #e0e8f0">
            <?php endif; ?>
            
            <h4 style="font-size:16px;font-weight:700;margin-bottom:8px">Gallery Images</h4>
            <p style="font-size:13px;color:#64748b;margin-bottom:16px">
                <?php echo count($gallery) - 1; ?> additional images (max 6 total)
                <?php if (!isAdmin()): ?>
                <br><small>✨ Add your photos to showcase different angles!</small>
                <?php endif; ?>
            </p>
            
            <?php if (count($gallery) > 1): ?>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px">
                <?php foreach (array_slice($gallery, 1) as $idx => $img): ?>
                <div class="gallery-item">
                    <img src="<?php echo htmlspecialchars($img); ?>" style="width:100%;border-radius:8px">
                    <?php if (isAdmin()): ?>
                    <form method="POST" style="display:inline">
                        <button type="submit" name="delete_gallery_image" value="<?php echo $idx; ?>" 
                                class="delete-gallery-btn"
                                onclick="return confirm('Delete this image?')">✕</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (count($gallery) < 7): ?>
            <form method="POST" enctype="multipart/form-data">
                <label class="btn-primary" style="cursor:pointer;text-align:center;display:block;margin:0">
                    + Add to Gallery
                    <input type="file" name="gallery_image" accept="image/*" style="display:none" onchange="this.form.submit()">
                </label>
            </form>
            <?php else: ?>
            <p style="text-align:center;color:#64748b;font-size:13px">Maximum gallery images reached (6)</p>
            <?php endif; ?>
            
            <div class="filename-label">Uploads to Cloudinary (auto-optimized)</div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Edit Modal (Admin E Donos) -->
    <?php if (canEditPrompt()): ?>
    <div class="modal" id="editModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Edit Prompt</h3>
                <button class="close-btn" onclick="closeModal('editModal')">✕</button>
            </div>
            <form method="POST">
                
                <!-- DANGER ZONE - APENAS ADMIN -->
                <?php if (isAdmin()): ?>
                <div class="danger-zone">
                    <div class="danger-zone-header">
                        <span class="danger-zone-icon">⚠️</span>
                        <h4 class="danger-zone-title">Danger Zone</h4>
                    </div>
                    <p class="danger-zone-subtitle">⚡ Estas ações são irreversíveis. Tem cuidado!</p>
                    
                    <div class="form-group" style="margin-bottom:12px">
                        <label style="font-size:13px;font-weight:700;color:#991b1b;margin-bottom:8px;display:block">
                            🔄 Change Category
                        </label>
                        <select name="new_category_id" class="danger-select">
                            <option value="">-- Keep Current Category --</option>
                            <?php foreach ($all_categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $cat['id'] == $prompt['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="change_category" class="btn-change-category"
                            onclick="return confirm('🔄 Change category?\n\n⚠️ All tags will be removed!')">
                        <span class="btn-icon">🔄</span>
                        Change Category
                    </button>
                    
                    <button type="submit" name="delete_prompt" class="btn-delete-prompt"
                            onclick="return confirm('🗑️ DELETE this prompt permanently?\n\n⚠️ This action CANNOT be undone!\n\n❌ All images, tags, and likes will be lost.')">
                        <span class="btn-icon">🗑️</span>
                        Delete Prompt Forever
                    </button>
                </div>
                <?php endif; ?>
                
                <!-- INFO BOX PARA UTILIZADOR NORMAL -->
                <?php if (!isAdmin()): ?>
                <div style="background:linear-gradient(135deg,#dbeafe 0%,#bfdbfe 100%);border:2px solid #93c5fd;border-radius:16px;padding:20px;margin-bottom:24px">
                    <h4 style="font-size:14px;font-weight:700;color:#1e40af;margin:0 0 8px;display:flex;align-items:center;gap:8px">
                        ℹ️ What you can edit
                    </h4>
                    <p style="font-size:13px;color:#1e3a8a;margin:0;line-height:1.5">
                        You can update the <strong>title</strong>, <strong>description</strong>, and <strong>AI models</strong> of your prompt. Contact an admin if you need to change other details.
                    </p>
                </div>
                <?php endif; ?>
                
                <input type="hidden" name="update_prompt" value="1">
                
                <!-- TÍTULO - Todos podem editar -->
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($prompt['title']); ?>" required>
                </div>
                
                <!-- DESCRIÇÃO - Todos podem editar -->
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" required><?php echo htmlspecialchars($prompt['description']); ?></textarea>
                </div>
                
                <!-- AI MODELS - Admin E Dono podem editar -->
                <?php if (canEditAiModels()): ?>
                <div class="form-group">
                    <label>🤖 AI Models</label>
                    <p class="help-text" style="margin-bottom:12px">Select all AI models used to generate this image</p>
                    
                    <div class="checkbox-grid">
                        <?php
                        $available_models = [
                            'nanobanana' => 'Nanobanana',
                            'copilot'    => 'Copilot',
                            'midjourney' => 'Midjourney',
                            'chatgpt'    => 'ChatGPT',
                            'grok'       => 'Grok',
                            'firefly'    => 'Firefly',
                            'flux'       => 'Flux'
                        ];
                        
                        $selected_models = $prompt_ai_models;
                        
                        foreach ($available_models as $model => $name):
                            $checked = in_array($model, $selected_models) ? 'checked' : '';
                            $model_id = 'ai_model_' . $model;
                        ?>
                            <label class="checkbox-card <?php echo $checked ? 'selected' : ''; ?>" for="<?php echo $model_id; ?>">
                                <input type="checkbox" 
                                       id="<?php echo $model_id; ?>" 
                                       name="ai_models[]" 
                                       value="<?php echo $model; ?>" 
                                       <?php echo $checked; ?>
                                       onchange="toggleCard(this)">
                                <div class="checkbox-text"><?php echo htmlspecialchars($name); ?></div>
                                <div class="checkbox-check">✓</div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- TAGS - Apenas Admin -->
                <?php if (canEditTags()): ?>
                    <?php foreach ($tag_options as $tag_type => $values): ?>
                    <div class="form-group">
                        <label><?php echo ucfirst(str_replace('_', ' ', $tag_type)); ?></label>
                        
                        <div class="checkbox-grid">
                            <?php foreach ($values as $value): 
                                $checked = isset($selected_tags[$tag_type]) && in_array($value, $selected_tags[$tag_type]) ? 'checked' : '';
                                $tag_id = 'tag_' . $tag_type . '_' . slugify($value);
                            ?>
                                <label class="checkbox-card <?php echo $checked ? 'selected' : ''; ?>" for="<?php echo $tag_id; ?>">
                                    <input type="checkbox" 
                                           id="<?php echo $tag_id; ?>" 
                                           name="tag_<?php echo $tag_type; ?>[]" 
                                           value="<?php echo $value; ?>" 
                                           <?php echo $checked; ?>
                                           onchange="toggleCard(this)">
                                    <div class="checkbox-text"><?php echo ucfirst(str_replace('-', ' ', $value)); ?></div>
                                    <div class="checkbox-check">✓</div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- PREMIUM - Apenas Admin -->
                <?php if (canMarkPremium()): ?>
                <div class="form-group">
                    <label class="checkbox-group">
                        <input type="checkbox" name="is_premium" <?php echo $prompt['is_premium'] ? 'checked' : ''; ?>>
                        <span>Premium Content</span>
                    </label>
                </div>
                <?php endif; ?>
                
                <button type="submit" class="btn-primary">
                    <?php echo isAdmin() ? 'Save All Changes' : 'Save Changes'; ?>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include 'footer.php'; ?>
    
    <script>
    const galleryImages = <?php echo json_encode($gallery); ?>;
    let currentImageIndex = 0;
    
    function changeMainImage(index) {
        currentImageIndex = index;
        document.getElementById('mainImage').src = galleryImages[index];
        document.querySelectorAll('.gallery-thumb').forEach((thumb, i) => {
            thumb.classList.toggle('active', i === index);
        });
    }
    
    function openLightbox(index) {
        currentImageIndex = index;
        document.getElementById('lightboxImage').src = galleryImages[index];
        document.getElementById('lightbox').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeLightbox() {
        document.getElementById('lightbox').classList.remove('active');
        document.body.style.overflow = '';
    }
    
    function navigateLightbox(direction) {
        currentImageIndex += direction;
        if (currentImageIndex < 0) currentImageIndex = galleryImages.length - 1;
        if (currentImageIndex >= galleryImages.length) currentImageIndex = 0;
        
        document.getElementById('lightboxImage').src = galleryImages[currentImageIndex];
        changeMainImage(currentImageIndex);
    }
    
    function navigateGallery(direction) {
        const total = <?php echo count($gallery); ?>;
        currentImageIndex = (currentImageIndex + direction + total) % total;
        changeMainImage(currentImageIndex);
    }
    
    async function toggleLike(promptId) {
        const btn = document.querySelector('.like-btn:not([style*="cursor"])');
        const countEl = btn.querySelector('.like-count');
        
        try {
            const response = await fetch('like.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'prompt_id=' + promptId
            });
            
            const data = await response.json();
            
            if (data.success) {
                btn.classList.toggle('liked', data.liked);
                countEl.textContent = data.likes_count.toLocaleString();
            }
        } catch (error) {
            console.error('Like error:', error);
        }
    }
    
    document.addEventListener('keydown', e => {
        if (document.getElementById('lightbox').classList.contains('active')) {
            if (e.key === 'Escape') closeLightbox();
            if (e.key === 'ArrowLeft') navigateLightbox(-1);
            if (e.key === 'ArrowRight') navigateLightbox(1);
        }
    });
    
    function openModal(id) {
        document.getElementById(id).classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal(id) {
        document.getElementById(id).classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // COPY PROMPT PRINCIPAL - CORRIGIDO
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            // Encontrar o botão que foi clicado
            const btn = event.target.closest('.btnPrimary');
            if (btn) {
                const originalHTML = btn.innerHTML;
                
                // Mudar para verde e "Copied!"
                btn.innerHTML = '✓ Copied!';
                btn.style.background = '#10b981';
                
                // Voltar ao normal após 2 segundos
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.style.background = '';
                }, 2000);
            }
        }).catch(err => {
            console.error('Copy failed:', err);
            alert('Failed to copy. Please try again.');
        });
    }
    
    function previewImage(e) {
        const file = e.target.files[0];
        if (file) {
            document.getElementById('imageUrl').value = '';
            
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById('preview').src = e.target.result;
                document.getElementById('preview').classList.add('active');
            };
            reader.readAsDataURL(file);
        }
    }
    
    const imageUrlEl = document.getElementById('imageUrl');
    if (imageUrlEl) {
        imageUrlEl.addEventListener('input', function() {
            if (this.value) {
                const fileInput = document.getElementById('fileInput');
                if (fileInput) fileInput.value = '';
                const preview = document.getElementById('preview');
                if (preview) preview.classList.remove('active');
            }
        });
    }
    
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', e => {
            if (e.target === modal) {
                closeModal(modal.id);
            }
        });
    });
    
    function toggleCard(checkbox) {
        const card = checkbox.closest('.checkbox-card');
        if (checkbox.checked) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
    }

    // EXTRA PROMPTS - COPY FUNCTIONS (VERSÃO CORRIGIDA)
    function copyExtraPrompt(btn, text) {
        navigator.clipboard.writeText(text).then(() => {
            btn.innerHTML = '✓ Copied!';
            btn.style.background = 'linear-gradient(135deg, #10b981 0%, #34d399 100%)';
            
            setTimeout(() => {
                btn.innerHTML = '📋 Copy Prompt';
                btn.style.background = 'linear-gradient(135deg, #0b1220 0%, #1a2332 100%)';
            }, 2000);
        }).catch(err => {
            console.error('Copy failed:', err);
            alert('Failed to copy. Please try again.');
        });
    }
    
    function copySpeechPrompt(btn) {
        const speechText = document.getElementById('speechText').value.trim();
        
        if (!speechText) {
            alert('⚠️ Please enter the text your mascot should speak!');
            document.getElementById('speechText').focus();
            return;
        }
        
        const fullPrompt = `The character must say in Portuguese (Brazil):
"${speechText}"`;
        
        navigator.clipboard.writeText(fullPrompt).then(() => {
            btn.innerHTML = '✓ Copied!';
            btn.style.background = 'linear-gradient(135deg, #10b981 0%, #34d399 100%)';
            
            setTimeout(() => {
                btn.innerHTML = '📋 Copy Prompt with Text';
                btn.style.background = 'linear-gradient(135deg, #0b1220 0%, #1a2332 100%)';
            }, 2000);
        }).catch(err => {
            console.error('Copy failed:', err);
            alert('Failed to copy. Please try again.');
        });
    }
    </script>
</body>
</html>