<?php
/**
 * SIMULATE_EDIT.PHP
 * 
 * Simular EXATAMENTE o que o detail.php faz quando edita
 * https://prompts.aiweb.pt/simulate_edit.php?id=4064
 */

session_start();
require_once '_load_config.php';

$prompt_id = $_GET['id'] ?? 4064;
$db = getDB();

// Carregar prompt
$stmt = $db->prepare("SELECT * FROM prompts WHERE id = ?");
$stmt->execute([$prompt_id]);
$prompt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prompt) {
    die('❌ Prompt não encontrado');
}

global $prompt;

$user_id = getCurrentUserId();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Simulate Edit</title>
    <style>
        body { font-family: monospace; padding: 40px; background: #0b1220; color: #e2e8f0; }
        .box { background: #1e293b; padding: 24px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #334155; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        h1 { color: #fee685; }
        h2 { color: #94a3b8; font-size: 18px; }
        pre { background: #0f172a; padding: 16px; border-radius: 8px; overflow-x: auto; border: 1px solid #334155; font-size: 12px; }
        button { background: #10b981; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: bold; margin: 8px 4px; }
        button:hover { background: #059669; }
        .btn-danger { background: #ef4444; }
        .btn-danger:hover { background: #dc2626; }
        input, textarea { width: 100%; padding: 12px; border: 2px solid #334155; border-radius: 8px; background: #0f172a; color: #e2e8f0; font-family: monospace; margin: 8px 0; }
    </style>
</head>
<body>
    <h1>🧪 Simulate Edit - Prompt #<?php echo $prompt_id; ?></h1>
    
    <div class="box">
        <h2>📊 Current State</h2>
        <pre><?php
echo "User ID: " . ($user_id ?? 'NULL') . "\n";
echo "Prompt Owner: " . $prompt['user_id'] . "\n";
echo "Is Owner: " . ($user_id == $prompt['user_id'] ? 'YES' : 'NO') . "\n";
echo "Is Admin: " . (isAdmin() ? 'YES' : 'NO') . "\n";
echo "canEditPrompt(): " . (canEditPrompt() ? 'YES' : 'NO') . "\n";
echo "\n";
echo "Current Title: " . $prompt['title'] . "\n";
echo "Current Description: " . substr($prompt['description'], 0, 100) . "...\n";
echo "Current AI Model: " . $prompt['ai_model'] . "\n";
echo "Current is_premium: " . ($prompt['is_premium'] ? 'YES' : 'NO') . "\n";

// Check prompt_ai_models
$stmt = $db->prepare("SELECT ai_model FROM prompt_ai_models WHERE prompt_id = ?");
$stmt->execute([$prompt_id]);
$models = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "\nAI Models (from prompt_ai_models): " . (empty($models) ? 'NONE' : implode(', ', $models)) . "\n";
        ?></pre>
    </div>
    
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_update'])): ?>
    <div class="box">
        <h2>🔄 Simulation Result</h2>
        <?php
        $log = [];
        $log[] = "=== START SIMULATION ===";
        $log[] = "Time: " . date('Y-m-d H:i:s');
        
        try {
            if (!canEditPrompt()) {
                throw new Exception("User cannot edit this prompt!");
            }
            $log[] = "✓ Permission check passed";
            
            $db->beginTransaction();
            $log[] = "✓ Transaction started";
            
            // Processar AI models
            $ai_models_selected = $_POST['ai_models'] ?? ['nanobanana'];
            $log[] = "✓ AI Models: " . implode(', ', $ai_models_selected);
            
            $ai_model_main = $ai_models_selected[0];
            
            // is_premium
            $is_premium = $prompt['is_premium'];
            if (isAdmin() && isset($_POST['is_premium'])) {
                $is_premium = 1;
            } elseif (isAdmin() && !isset($_POST['is_premium'])) {
                $is_premium = 0;
            }
            $log[] = "✓ is_premium: " . $is_premium;
            
            // UPDATE principal
            $log[] = "\n--- UPDATE prompts ---";
            $stmt = $db->prepare("
                UPDATE prompts SET 
                    title = ?,
                    description = ?,
                    ai_model = ?,
                    is_premium = ?
                WHERE id = ?
            ");
            
            $new_title = $_POST['title'];
            $new_description = $_POST['description'];
            
            $log[] = "SQL: UPDATE prompts SET title=?, description=?, ai_model=?, is_premium=? WHERE id=?";
            $log[] = "Values: ['$new_title', '...', '$ai_model_main', '$is_premium', '$prompt_id']";
            
            $result = $stmt->execute([
                $new_title,
                $new_description,
                $ai_model_main,
                $is_premium,
                $prompt_id
            ]);
            
            $rows = $stmt->rowCount();
            $log[] = $result ? "✓ UPDATE executed" : "✗ UPDATE failed";
            $log[] = "✓ Rows affected: " . $rows;
            
            if ($rows === 0) {
                $log[] = "⚠️ WARNING: No rows changed (maybe values are identical?)";
            }
            
            // DELETE old AI models
            $log[] = "\n--- DELETE FROM prompt_ai_models ---";
            $stmt = $db->prepare("DELETE FROM prompt_ai_models WHERE prompt_id = ?");
            $stmt->execute([$prompt_id]);
            $deleted = $stmt->rowCount();
            $log[] = "✓ Deleted $deleted old records";
            
            // INSERT new AI models
            $log[] = "\n--- INSERT INTO prompt_ai_models ---";
            $stmt = $db->prepare("INSERT INTO prompt_ai_models (prompt_id, ai_model) VALUES (?, ?)");
            foreach ($ai_models_selected as $model) {
                $stmt->execute([$prompt_id, $model]);
                $log[] = "✓ Inserted: $model";
            }
            
            // COMMIT
            $log[] = "\n--- COMMIT ---";
            $db->commit();
            $log[] = "✓✓✓ COMMIT SUCCESSFUL ✓✓✓";
            
            // Verify
            $log[] = "\n--- VERIFICATION ---";
            $stmt = $db->prepare("SELECT title, description, ai_model FROM prompts WHERE id = ?");
            $stmt->execute([$prompt_id]);
            $updated = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $log[] = "New Title in DB: " . $updated['title'];
            $log[] = "New Description: " . substr($updated['description'], 0, 50) . "...";
            $log[] = "New AI Model: " . $updated['ai_model'];
            
            $stmt = $db->prepare("SELECT ai_model FROM prompt_ai_models WHERE prompt_id = ?");
            $stmt->execute([$prompt_id]);
            $new_models = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $log[] = "AI Models in DB: " . implode(', ', $new_models);
            
            $log[] = "\n=== SUCCESS ===";
            
            echo '<p class="success">✓✓✓ UPDATE SUCCESSFUL ✓✓✓</p>';
            echo '<p><a href="detail.php?id=' . $prompt_id . '" style="color: #fee685;">→ View prompt on detail.php</a></p>';
            echo '<pre>' . implode("\n", $log) . '</pre>';
            
        } catch (Exception $e) {
            $db->rollBack();
            $log[] = "\n=== ERROR ===";
            $log[] = "❌ " . $e->getMessage();
            $log[] = $e->getTraceAsString();
            
            echo '<p class="error">❌ ERROR: ' . $e->getMessage() . '</p>';
            echo '<pre>' . implode("\n", $log) . '</pre>';
        }
        ?>
    </div>
    <?php endif; ?>
    
    <div class="box">
        <h2>✏️ Test Edit Form</h2>
        <form method="POST">
            <input type="hidden" name="test_update" value="1">
            
            <label style="display: block; margin-top: 16px; color: #94a3b8;">Title:</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($prompt['title']); ?> [EDITED <?php echo date('H:i:s'); ?>]" required>
            
            <label style="display: block; margin-top: 16px; color: #94a3b8;">Description:</label>
            <textarea name="description" rows="5" required><?php echo htmlspecialchars($prompt['description']); ?></textarea>
            
            <label style="display: block; margin-top: 16px; color: #94a3b8;">AI Models:</label>
            <div style="background: #0f172a; padding: 16px; border-radius: 8px; margin: 8px 0;">
                <?php
                $available = ['nanobanana', 'copilot', 'midjourney', 'chatgpt', 'grok', 'firefly', 'flux'];
                $current_models = [];
                $stmt = $db->prepare("SELECT ai_model FROM prompt_ai_models WHERE prompt_id = ?");
                $stmt->execute([$prompt_id]);
                $current_models = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                if (empty($current_models) && !empty($prompt['ai_model'])) {
                    $current_models = [$prompt['ai_model']];
                }
                
                foreach ($available as $model):
                    $checked = in_array($model, $current_models) ? 'checked' : '';
                ?>
                    <label style="display: inline-block; margin-right: 20px; color: #e2e8f0;">
                        <input type="checkbox" name="ai_models[]" value="<?php echo $model; ?>" <?php echo $checked; ?>>
                        <?php echo ucfirst($model); ?>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <button type="submit">🧪 Test Update</button>
            <button type="button" onclick="location.reload()" class="btn-danger">🔄 Reset</button>
        </form>
    </div>
    
    <div class="box">
        <h2>💡 Instructions</h2>
        <ol style="line-height: 2;">
            <li>Modify the title/description above</li>
            <li>Select AI models</li>
            <li>Click "Test Update"</li>
            <li>See the simulation log</li>
            <li>If successful, go to <a href="detail.php?id=<?php echo $prompt_id; ?>" style="color: #fee685;">detail.php</a> to verify</li>
        </ol>
        
        <p style="margin-top: 24px; color: #94a3b8;">
            <strong>This simulates EXACTLY what detail.php does when you edit a prompt.</strong><br>
            If this works but detail.php doesn't, then there's something wrong with the detail.php form/POST handler.
        </p>
    </div>
</body>
</html>