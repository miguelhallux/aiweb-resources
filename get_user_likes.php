
Copiar

<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$db = getDB();
$user_id = $_SESSION['user_id'] ?? null;
$session_id = session_id();

try {
    $stmt = $db->prepare("
        SELECT resource_id FROM resource_likes 
        WHERE user_id = ? OR session_id = ?
    ");
    $stmt->execute([$user_id, $session_id]);
    $liked_resources = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode(['liked_resources' => $liked_resources]);
    
} catch (Exception $e) {
    echo json_encode(['liked_resources' => []]);
}
