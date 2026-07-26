<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

$resource_id = $_POST['resource_id'] ?? 0;

if (!$resource_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid resource ID']);
    exit;
}

$db = getDB();
$user_id = $_SESSION['user_id'] ?? null;
$session_id = session_id();
$ip_address = $_SERVER['REMOTE_ADDR'];

try {
    // Check if already liked
    $stmt = $db->prepare("
        SELECT id FROM resource_likes 
        WHERE resource_id = ? 
        AND (user_id = ? OR session_id = ?)
    ");
    $stmt->execute([$resource_id, $user_id, $session_id]);
    $existing_like = $stmt->fetch();
    
    if ($existing_like) {
        // Unlike
        $db->prepare("DELETE FROM resource_likes WHERE id = ?")->execute([$existing_like['id']]);
        $db->prepare("UPDATE resources SET likes_count = likes_count - 1 WHERE id = ?")->execute([$resource_id]);
        $liked = false;
    } else {
        // Like
        $stmt = $db->prepare("INSERT INTO resource_likes (resource_id, user_id, session_id, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$resource_id, $user_id, $session_id, $ip_address]);
        $db->prepare("UPDATE resources SET likes_count = likes_count + 1 WHERE id = ?")->execute([$resource_id]);
        $liked = true;
    }
    
    // Get updated count
    $stmt = $db->prepare("SELECT likes_count FROM resources WHERE id = ?");
    $stmt->execute([$resource_id]);
    $likes_count = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'liked' => $liked,
        'likes_count' => $likes_count
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}