<?php
/**
 * resource_tag_add.php
 * Adiciona uma tag (cria se não existir, retorna existente se já existe)
 */

require_once '../config.php';
header('Content-Type: application/json');

// Check admin
if (!isset($_SESSION['user_id']) || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$db = getDB();
$tag_name = trim($_POST['tag_name'] ?? '');

if (empty($tag_name)) {
    echo json_encode(['success' => false, 'error' => 'Tag name required']);
    exit;
}

try {
    // Criar slug
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9 ]/', '', $tag_name)));
    
    // Verificar se já existe
    $stmt = $db->prepare("SELECT id, name, slug FROM resource_tags WHERE slug = ?");
    $stmt->execute([$slug]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Tag já existe, retornar
        echo json_encode([
            'success' => true,
            'tag' => $existing,
            'message' => 'Tag already exists'
        ]);
    } else {
        // Criar nova tag
        $stmt = $db->prepare("INSERT INTO resource_tags (name, slug) VALUES (?, ?)");
        $stmt->execute([$tag_name, $slug]);
        
        $tag_id = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'tag' => [
                'id' => $tag_id,
                'name' => $tag_name,
                'slug' => $slug
            ],
            'message' => 'Tag created'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}