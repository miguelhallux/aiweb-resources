<?php
session_start();
require_once '_load_config.php';

header('Content-Type: application/json');

// Verificar se está logado
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'error' => 'You must be logged in to submit prompts'
    ]);
    exit;
}

$user_id = getCurrentUserId();

if (!$user_id) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid user session'
    ]);
    exit;
}

try {
    $db = getDB();
    
    // Validar campos obrigatórios
    if (empty($_POST['title']) || empty($_POST['description']) || empty($_POST['category'])) {
        throw new Exception('Title, description and category are required');
    }
    
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = (int)$_POST['category'];
    $notes = trim($_POST['notes'] ?? '');
    $is_premium = isset($_POST['premium']) ? 1 : 0;
    
    // AI Models
    $ai_models = isset($_POST['ai_models']) && is_array($_POST['ai_models']) 
        ? implode(',', $_POST['ai_models']) 
        : null;
    
    // Image handling
    $image_url = '';
    
    // Option 1: Upload de ficheiro
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/prompts/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('prompt_') . '.' . $file_extension;
        $filepath = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
            $image_url = BASE_URL . '/' . $filepath;
        } else {
            throw new Exception('Failed to upload image');
        }
    }
    // Option 2: URL externa
    elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }
    // Option 3: Imagem default da categoria
    else {
        // Buscar slug da categoria para imagem default
        $stmt = $db->prepare("SELECT slug FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $category = $stmt->fetch();
        
        if ($category) {
            $image_url = BASE_URL . '/assets/images/' . $category['slug'] . '/img_' . str_replace('-', '_', $category['slug']) . '_reference.png';
        }
    }
    
    // Inserir prompt
    $stmt = $db->prepare("
        INSERT INTO prompts (
            user_id, category_id, title, description, image_url, 
            ai_model, is_premium, status, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $category_id,
        $title,
        $description,
        $image_url,
        $ai_models,
        $is_premium
    ]);
    
    $prompt_id = $db->lastInsertId();
    
    // Processar tags do novo sistema
    foreach ($_POST as $key => $value) {
        // Procurar por campos que começam com "tag_"
        if (strpos($key, 'tag_') === 0 && !empty($value)) {
            $tag_type = str_replace('tag_', '', $key);
            $tag_type = str_replace('[]', '', $tag_type);
            
            $tag_values = is_array($value) ? $value : explode(',', $value);
            
            foreach ($tag_values as $tag_label) {
                $tag_label = trim($tag_label);
                if (empty($tag_label)) continue;
                
                // Buscar tag_id
                $stmt = $db->prepare("
                    SELECT id FROM tags 
                    WHERE category_id = ? AND tag_type = ? AND tag_label = ?
                ");
                $stmt->execute([$category_id, $tag_type, $tag_label]);
                $tag = $stmt->fetch();
                
                if ($tag) {
                    // Inserir relação prompt_tags
                    $stmt = $db->prepare("
                        INSERT IGNORE INTO prompt_tags (prompt_id, tag_id, created_at)
                        VALUES (?, ?, NOW())
                    ");
                    $stmt->execute([$prompt_id, $tag['id']]);
                }
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Prompt submitted successfully! It will be reviewed before publishing.',
        'prompt_id' => $prompt_id
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>