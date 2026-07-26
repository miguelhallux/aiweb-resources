<?php
header('Content-Type: application/json');
require_once '_load_config.php';

$db = getDB();
$prompt_id = isset($_POST['prompt_id']) ? (int)$_POST['prompt_id'] : 0;

if ($prompt_id === 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid prompt ID']);
    exit;
}

// Get session/user info
$session_id = session_id();
$user_id = isLoggedIn() ? getCurrentUserId() : null;

try {
    // Check if already liked
    $stmt = $db->prepare("
        SELECT id FROM prompt_interactions 
        WHERE prompt_id = ? 
        AND (user_id = ? OR session_id = ?)
        AND interaction_type = 'like'
    ");
    $stmt->execute([$prompt_id, $user_id, $session_id]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Unlike - remove like
        $stmt = $db->prepare("
            DELETE FROM prompt_interactions 
            WHERE prompt_id = ? 
            AND (user_id = ? OR session_id = ?)
            AND interaction_type = 'like'
        ");
        $stmt->execute([$prompt_id, $user_id, $session_id]);
        $liked = false;
    } else {
        // Like - add like
        $stmt = $db->prepare("
            INSERT INTO prompt_interactions 
            (prompt_id, user_id, session_id, interaction_type, created_at)
            VALUES (?, ?, ?, 'like', NOW())
        ");
        $stmt->execute([$prompt_id, $user_id, $session_id]);
        $liked = true;
    }
    
    // Update counter
    $stmt = $db->prepare("
        UPDATE prompts 
        SET likes_count = (
            SELECT COUNT(*) FROM prompt_interactions 
            WHERE prompt_id = ? AND interaction_type = 'like'
        )
        WHERE id = ?
    ");
    $stmt->execute([$prompt_id, $prompt_id]);
    
    // Get updated count
    $stmt = $db->prepare("SELECT likes_count FROM prompts WHERE id = ?");
    $stmt->execute([$prompt_id]);
    $prompt = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'liked' => $liked,
        'likes_count' => (int)$prompt['likes_count']
    ]);
    
} catch (Exception $e) {
    error_log("Like error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error'
    ]);
}