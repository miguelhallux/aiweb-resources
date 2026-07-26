<?php
/**
 * resource_tags_autocomplete.php
 * API para autocomplete de tags (busca e cria se não existir)
 */

require_once '../config.php';
header('Content-Type: application/json');

$db = getDB();
$query = $_GET['q'] ?? '';

if (empty($query)) {
    echo json_encode(['tags' => []]);
    exit;
}

try {
    // Buscar tags existentes que começam com a query
    $stmt = $db->prepare("
        SELECT id, name, slug, usage_count 
        FROM resource_tags 
        WHERE name LIKE ? 
        ORDER BY usage_count DESC, name ASC 
        LIMIT 10
    ");
    $stmt->execute([$query . '%']);
    $tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['tags' => $tags]);
    
} catch (Exception $e) {
    echo json_encode(['tags' => [], 'error' => $e->getMessage()]);
}