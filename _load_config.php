<?php
// ============================================
// _LOAD_CONFIG.PHP - VERSÃO ATUALIZADA
// Usa o db_connection.php que já existe!
// ✅ NOVO: Donos podem editar os próprios prompts
// ============================================

// Include database connection (já tem $db via getDB())
if (file_exists(__DIR__ . '/includes/db_connection.php')) {
    require_once __DIR__ . '/includes/db_connection.php';
}

// Fallback: Se db_connection.php não carregar $db, criar manualmente
if (!function_exists('getDB')) {
    function getDB() {
        global $db;
        
        if ($db === null) {
            try {
                $db = new PDO(
                    "mysql:host=localhost;dbname=dbbchz9zbyxwni;charset=utf8mb4",
                    "ulhzlol3cv6fy",
                    "Hallux@Makenzo.123",
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (PDOException $e) {
                die("Database connection failed: " . $e->getMessage());
            }
        }
        
        return $db;
    }
}

// Initialize database connection
$db = getDB();

// Config loader
if (!defined('CONFIG_LOADED')) {
    if (file_exists(__DIR__ . '/config.php')) {
        require_once __DIR__ . '/config.php';
    } else {
        // Fallback definitions
        if (!defined('BASE_URL')) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $scriptPath = $_SERVER['SCRIPT_NAME'];
            $path = str_replace(basename($scriptPath), '', $scriptPath);
            $path = rtrim($path, '/');
            define('BASE_URL', $protocol . '://' . $host . $path);
        }
        
        define('CONFIG_LOADED', true);
    }
}

// ================================================================================
// UTILITY FUNCTIONS
// ================================================================================

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() { 
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('getCurrentUser')) {
    function getCurrentUser() { 
        global $db;
        if (!isset($_SESSION['user_id'])) return null;
        
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('getCurrentUserId')) {
    function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
}

if (!function_exists('clean')) {
    function clean($data) {
        if (is_array($data)) {
            return array_map('clean', $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
}

// ================================================================================
// AUTH HELPERS - Sistema de Roles
// ================================================================================

function hasRole($role) {
    if (!isLoggedIn()) return false;
    
    $db = getDB();
    $userId = getCurrentUserId();
    
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $user && $user['role'] === $role;
}

function isAdmin() {
    return hasRole('admin');
}

function isUser() {
    return hasRole('user');
}

function getUserRole() {
    if (!isLoggedIn()) return 'guest';
    
    $db = getDB();
    $userId = getCurrentUserId();
    
    $stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $user ? $user['role'] : 'guest';
}

// ================================================================================
// PERMISSION FUNCTIONS - VERSÃO 2.0
// ✅ ATUALIZADO: Donos podem editar os próprios prompts!
// ================================================================================

/**
 * Verifica se pode fazer upload para galeria
 * - Admin pode sempre
 * - Dono do prompt pode adicionar fotos ✅
 */
function canUploadGallery() {
    global $prompt;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin pode sempre
    if (isAdmin()) {
        return true;
    }
    
    // ✅ Dono do prompt pode adicionar fotos
    if (isset($prompt)) {
        $user_id = getCurrentUserId();
        return (int)$prompt['user_id'] === (int)$user_id;
    }
    
    return false;
}

/**
 * Verifica se pode editar prompt (título, descrição, AI models)
 * - Admin pode sempre
 * - Dono pode editar o próprio prompt ✅ NOVO!
 */
function canEditPrompt() {
    global $prompt;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin pode sempre
    if (isAdmin()) {
        return true;
    }
    
    // ✅ NOVO: Dono pode editar título e descrição
    if (isset($prompt)) {
        $user_id = getCurrentUserId();
        return (int)$prompt['user_id'] === (int)$user_id;
    }
    
    return false;
}

/**
 * Verifica se pode editar AI models
 * - Admin pode sempre
 * - Dono pode editar os AI models do próprio prompt ✅
 */
function canEditAiModels() {
    global $prompt;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin pode sempre
    if (isAdmin()) {
        return true;
    }
    
    // ✅ Dono pode editar AI models
    if (isset($prompt)) {
        $user_id = getCurrentUserId();
        return (int)$prompt['user_id'] === (int)$user_id;
    }
    
    return false;
}

/**
 * Verifica se pode editar imagem principal
 * - Apenas admin (imagem principal é mais sensível)
 */
function canEditMainImage() {
    return isAdmin();
}

/**
 * Verifica se pode apagar prompt
 * - Apenas admin (apagar é irreversível)
 */
function canDeletePrompt() {
    return isAdmin();
}

/**
 * Verifica se pode mudar categoria
 * - Apenas admin (categoria afeta tags e organização)
 */
function canChangeCategory() {
    return isAdmin();
}

/**
 * Verifica se pode editar tags
 * - Apenas admin (tags são complexas e afetam sistema)
 */
function canEditTags() {
    return isAdmin();
}

/**
 * Verifica se pode marcar como premium
 * - Apenas admin
 */
function canMarkPremium() {
    return isAdmin();
}

// ================================================================================
// AI MODEL HELPERS
// ================================================================================

function getAiModelLink($model) {
    $links = [
        'nanobanana' => 'https://gemini.google.com/app',
        'copilot' => 'https://copilot.microsoft.com/',
        'midjourney' => 'https://www.midjourney.com/',
        'chatgpt' => 'https://chatgpt.com/images',
        'grok' => 'https://grok.com/imagine',
        'firefly' => 'https://firefly.adobe.com/',
        'flux' => 'https://playground.bfl.ai/image/generate'
    ];
    return $links[$model] ?? '#';
}

function getAiModelName($model) {
    $names = [
        'nanobanana' => 'Nanobanana',
        'copilot' => 'Copilot',
        'midjourney' => 'Midjourney',
        'chatgpt' => 'ChatGPT',
        'grok' => 'Grok',
        'firefly' => 'Firefly',
        'flux' => 'Flux'
    ];
    return $names[$model] ?? ucfirst($model);
}

function renderAiModelBadge($model) {
    $link = getAiModelLink($model);
    $name = getAiModelName($model);
    $icons = [
        'nanobanana' => 'nano',
        'copilot' => 'win',
        'midjourney' => 'art',
        'chatgpt' => 'chat',
        'grok' => 'bolt',
        'firefly' => 'fire',
        'flux' => 'atom'
    ];
    $icon = $icons[$model] ?? '';
    
    return sprintf(
        '<a href="%s" target="_blank" rel="noopener" class="ai-model-badge" title="%s"><span class="ai-icon">%s</span> %s</a>',
        htmlspecialchars($link),
        htmlspecialchars($name),
        $icon,
        htmlspecialchars($name)
    );
}

// ================================================================================
// CHANGELOG
// ================================================================================
/**
 * VERSÃO 2.0 - 10 Jan 2025
 * -------------------------
 * ✅ canUploadGallery() - Donos podem adicionar fotos à galeria
 * ✅ canEditPrompt() - Donos podem editar título e descrição
 * ✅ canEditAiModels() - Donos podem editar AI models
 * ✅ canEditTags() - Nova função (apenas admin)
 * ✅ canMarkPremium() - Nova função (apenas admin)
 * 
 * PERMISSÕES:
 * -----------
 * Admin: Tudo ✅
 * Dono: Editar título, descrição, AI models, adicionar fotos ✅
 * Outros: Apenas visualizar ❌
 */
?>