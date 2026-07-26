<?php
header('Content-Type: application/json');
require_once '_load_config.php';

$db = getDB();
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 3;

try {
    if ($category === 'all') {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM prompts p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'approved'
            ORDER BY p.updated_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
    } else {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM prompts p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'approved' AND c.slug = ?
            ORDER BY p.updated_at DESC
            LIMIT ?
        ");
        $stmt->execute([$category, $limit]);
    }
    
    $prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'prompts' => $prompts
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}