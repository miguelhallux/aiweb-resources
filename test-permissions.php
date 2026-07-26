<?php
/**
 * TEST_PERMISSIONS.PHP
 * 
 * Colocar na raiz do projeto e aceder via:
 * https://prompts.aiweb.pt/test_permissions.php?id=4064
 * 
 * Fazer login primeiro como utilizador normal!
 */

require_once '_load_config.php';

$prompt_id = $_GET['id'] ?? 0;

if (!$prompt_id) {
    die('❌ Adicionar ?id=4064 no URL');
}

$db = getDB();

// Carregar prompt
$stmt = $db->prepare("SELECT * FROM prompts WHERE id = ?");
$stmt->execute([$prompt_id]);
$prompt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prompt) {
    die('❌ Prompt não encontrado');
}

// Tornar global para as funções
global $prompt;

$user_id = getCurrentUserId();
$is_admin = isAdmin();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Permission Test</title>
    <style>
        body { font-family: monospace; padding: 40px; background: #f7fafc; }
        .box { background: white; padding: 24px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #e0e8f0; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        h1 { color: #0b1220; }
        h2 { color: #475569; font-size: 18px; margin-top: 24px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #e0e8f0; }
        td:first-child { font-weight: bold; width: 200px; }
        .badge { padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; }
        .badge-ok { background: #d1fae5; color: #065f46; }
        .badge-fail { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <h1>🔐 Permission Test - Prompt #<?php echo $prompt_id; ?></h1>
    
    <div class="box">
        <h2>📊 Status Atual</h2>
        <table>
            <tr>
                <td>Logged In:</td>
                <td><?php echo isLoggedIn() ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>'; ?></td>
            </tr>
            <tr>
                <td>User ID:</td>
                <td><?php echo $user_id ?? '<span class="error">NULL</span>'; ?></td>
            </tr>
            <tr>
                <td>Is Admin:</td>
                <td><?php echo $is_admin ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>'; ?></td>
            </tr>
            <tr>
                <td>Prompt Owner:</td>
                <td><?php echo $prompt['user_id']; ?></td>
            </tr>
            <tr>
                <td>Is Owner:</td>
                <td><?php echo ($user_id == $prompt['user_id']) ? '<span class="success">✓ YES</span>' : '<span class="error">✗ NO</span>'; ?></td>
            </tr>
        </table>
    </div>
    
    <div class="box">
        <h2>🔧 Funções de Permissão</h2>
        <table>
            <tr>
                <td>canEditPrompt():</td>
                <td>
                    <?php 
                    if (function_exists('canEditPrompt')) {
                        echo canEditPrompt() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canEditAiModels():</td>
                <td>
                    <?php 
                    if (function_exists('canEditAiModels')) {
                        echo canEditAiModels() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canEditTags():</td>
                <td>
                    <?php 
                    if (function_exists('canEditTags')) {
                        echo canEditTags() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canMarkPremium():</td>
                <td>
                    <?php 
                    if (function_exists('canMarkPremium')) {
                        echo canMarkPremium() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canUploadGallery():</td>
                <td>
                    <?php 
                    if (function_exists('canUploadGallery')) {
                        echo canUploadGallery() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canEditMainImage():</td>
                <td>
                    <?php 
                    if (function_exists('canEditMainImage')) {
                        echo canEditMainImage() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canDeletePrompt():</td>
                <td>
                    <?php 
                    if (function_exists('canDeletePrompt')) {
                        echo canDeletePrompt() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td>canChangeCategory():</td>
                <td>
                    <?php 
                    if (function_exists('canChangeCategory')) {
                        echo canChangeCategory() ? '<span class="badge badge-ok">ALLOWED</span>' : '<span class="badge badge-fail">DENIED</span>';
                    } else {
                        echo '<span class="error">❌ FUNCTION NOT FOUND</span>';
                    }
                    ?>
                </td>
            </tr>
        </table>
    </div>
    
    <div class="box">
        <h2>✅ Diagnóstico</h2>
        <?php
        $issues = [];
        
        if (!isLoggedIn()) {
            $issues[] = '❌ Não estás logado! Faz login primeiro.';
        }
        
        if (!function_exists('canEditAiModels')) {
            $issues[] = '❌ Função canEditAiModels() não existe no _load_config.php';
        }
        
        if (!function_exists('canEditTags')) {
            $issues[] = '⚠️ Função canEditTags() não existe no _load_config.php';
        }
        
        if (!function_exists('canMarkPremium')) {
            $issues[] = '⚠️ Função canMarkPremium() não existe no _load_config.php';
        }
        
        if (isLoggedIn() && $user_id != $prompt['user_id'] && !$is_admin) {
            $issues[] = '❌ Não és o dono deste prompt nem admin!';
        }
        
        if (empty($issues)) {
            echo '<p class="success">✓ Tudo parece correto!</p>';
            echo '<p>Se ainda não consegues editar, o problema pode estar no POST handler do detail.php</p>';
        } else {
            echo '<ul>';
            foreach ($issues as $issue) {
                echo '<li style="margin: 8px 0;">' . $issue . '</li>';
            }
            echo '</ul>';
        }
        ?>
    </div>
    
    <div class="box">
        <h2>📝 Próximos Passos</h2>
        <?php if (!function_exists('canEditAiModels')): ?>
            <p><strong>1. Adicionar ao _load_config.php:</strong></p>
            <pre style="background: #f7fafc; padding: 16px; border-radius: 8px; overflow-x: auto;">
function canEditAiModels() {
    global $prompt;
    
    if (!isLoggedIn()) return false;
    if (isAdmin()) return true;
    
    if (isset($prompt)) {
        $user_id = getCurrentUserId();
        return (int)$prompt['user_id'] === (int)$user_id;
    }
    
    return false;
}</pre>
        <?php else: ?>
            <p class="success">✓ canEditAiModels() existe!</p>
        <?php endif; ?>
        
        <p><strong>2. Verificar detail.php tem:</strong></p>
        <pre style="background: #f7fafc; padding: 16px; border-radius: 8px;">
// Depois de carregar o prompt:
$prompt = $stmt->fetch(PDO::FETCH_ASSOC);
global $prompt; // ← IMPORTANTE!
</pre>
        
        <p><strong>3. Testar:</strong></p>
        <p>Ir para <a href="detail.php?id=<?php echo $prompt_id; ?>">detail.php?id=<?php echo $prompt_id; ?></a> e tentar editar</p>
    </div>
</body>
</html>