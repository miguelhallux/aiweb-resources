<?php
require_once 'config.php';
require_once 'tag_descriptions.php';

header('Content-Type: application/json');

$category_id = $_GET['category_id'] ?? null;

if (!$category_id) {
    echo json_encode(['success' => false, 'error' => 'Category ID required']);
    exit;
}

try {
    $db = getDB();
    
    // Buscar tags da categoria
    $stmt = $db->prepare("
        SELECT tag_type, tag_value, tag_label
        FROM tags
        WHERE category_id = ?
        ORDER BY tag_type, tag_label
    ");
    
    $stmt->execute([$category_id]);
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Agrupar por tag_type
    $grouped = [];
    
    foreach ($tags as $tag) {
        $type = $tag['tag_type'];
        $value = $tag['tag_value'];
        $label = $tag['tag_label'];
        
        if (!isset($grouped[$type])) {
            $grouped[$type] = [];
        }
        
        // Buscar descrição
        $description = getTagDescription($type, $value);
        
        $grouped[$type][] = [
            'value' => $label,
            'description' => $description
        ];
    }
    
    echo json_encode([
        'success' => true,
        'tags' => $grouped
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>