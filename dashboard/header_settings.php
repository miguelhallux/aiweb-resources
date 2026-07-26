<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

// Check admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php?redirect=dashboard');
    exit;
}

$is_admin = ($_SESSION['is_admin'] ?? 0) == 1 || ($_SESSION['role'] ?? '') === 'admin';
if (!$is_admin) {
    header('Location: ../index.php');
    exit;
}

$db = getDB();
$success = '';
$error = '';

// ============================================
// CARREGAR HEADERS DISPONÍVEIS DA BD
// ============================================
$available_headers = [];
$current_header = null;

try {
    // Buscar todos os headers
    $stmt = $db->query("SELECT page_key, logo_text, is_active FROM page_headers ORDER BY page_key");
    $available_headers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Header selecionado
    $selected_header_key = $_GET['header'] ?? 'prompts';
    
    // Carregar dados do header selecionado
    $stmt = $db->prepare("SELECT * FROM page_headers WHERE page_key = ? LIMIT 1");
    $stmt->execute([$selected_header_key]);
    $current_header = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Tabela page_headers ainda não existe
    $error = "Tabela 'page_headers' não encontrada. Por favor execute o SQL de instalação.";
}

// ============================================
// PROCESSAR SALVAMENTO (HEADER)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['save_header']) && $current_header) {
        try {
            $nav_items = [];
            if (isset($_POST['nav_label']) && is_array($_POST['nav_label'])) {
                foreach ($_POST['nav_label'] as $index => $label) {
                    if (!empty($label)) {
                        $item = [
                            'label' => $label,
                            'url' => $_POST['nav_url'][$index] ?? '',
                            'page_id' => $_POST['nav_page_id'][$index] ?? ''
                        ];
                        
                        if (!empty($_POST['nav_badge'][$index])) {
                            $item['badge'] = $_POST['nav_badge'][$index];
                        }
                        
                        $nav_items[] = $item;
                    }
                }
            }
            
            $stmt = $db->prepare("
                UPDATE page_headers SET
                    logo_text = ?,
                    nav_items = ?,
                    cta_text = ?,
                    cta_url = ?,
                    banner_enabled = ?,
                    banner_text = ?
                WHERE page_key = ?
            ");
            
            $stmt->execute([
                $_POST['header_logo_text'] ?? '',
                json_encode($nav_items),
                $_POST['header_cta_text'] ?? '',
                $_POST['header_cta_url'] ?? '',
                isset($_POST['banner_enabled']) ? 1 : 0,
                $_POST['banner_text'] ?? '',
                $selected_header_key
            ]);
            
            $success = '✓ Header saved successfully!';
            // Redireciona para evitar reenvio do formulário
            header("Location: header_settings.php?success=" . urlencode($success) . "&header=" . $selected_header_key);
            exit;
            
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Header Configuration';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .settings-section { background: white; border-radius: 20px; padding: 32px; margin-bottom: 24px; border: 2px solid #e0e8f0; }
        .section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid #f7fafc; }
        .section-title { display: flex; align-items: center; gap: 12px; }
        .section-icon { font-size: 24px; }
        .section-title h2 { font-size: 20px; font-weight: 800; color: #0b1220; margin: 0; }
        .header-selector { display: flex; align-items: center; gap: 12px; }
        .header-selector label { font-size: 13px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .header-selector select { padding: 10px 16px; border: 2px solid #e0e8f0; border-radius: 12px; font-size: 14px; font-weight: 600; color: #0b1220; cursor: pointer; background: white; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 700; color: #0b1220; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input { width: 100%; padding: 12px 16px; border: 2px solid #e0e8f0; border-radius: 12px; font-size: 14px; font-weight: 500; transition: all 0.2s; }
        .form-input:focus { outline: none; border-color: #0b1220; box-shadow: 0 0 0 3px rgba(11, 18, 32, 0.1); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .checkbox-label { display: flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 600; }
        .checkbox-label input { width: 20px; height: 20px; cursor: pointer; }
        .repeater-item { background: #f7fafc; border: 2px solid #e0e8f0; border-radius: 12px; padding: 20px; margin-bottom: 12px; }
        .repeater-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .btn-remove { background: #ef4444; color: white; border: none; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; }
        .btn-add { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 12px; }
        .btn-save { background: #0b1220; color: white; border: none; padding: 16px 32px; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; width: 100%; margin-top: 16px; }
        .btn-save:hover { background: #1e293b; }
        .help-text { font-size: 12px; color: #64748b; margin-top: 4px; }
        .no-headers-message { padding: 32px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>⚙️ Header Settings</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- HEADER SETTINGS (BD) -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-title">
                    <span class="section-icon">📱</span>
                    <h2>Header Configuration (Database)</h2>
                </div>
                
                <?php if (!empty($available_headers)): ?>
                <div class="header-selector">
                    <label>Select Header:</label>
                    <select onchange="window.location.href='header_settings.php?header=' + this.value">
                        <?php foreach ($available_headers as $header): ?>
                            <option value="<?php echo htmlspecialchars($header['page_key']); ?>" 
                                    <?php echo $header['page_key'] === $selected_header_key ? 'selected' : ''; ?>>
                                <?php echo strtoupper($header['page_key']); ?> 
                                <?php echo $header['is_active'] ? '✓' : '○'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($current_header): ?>
                <form method="POST">
                    <input type="hidden" name="header_key" value="<?php echo $selected_header_key; ?>">
                    
                    <!-- Logo (readonly - usa logo.png) -->
                    <div class="form-group">
                        <label class="form-label">Logo Image</label>
                        <input type="text" class="form-input" value="logo.png" readonly style="background: #f7fafc;">
                        <p class="help-text">Logo file: /logo.png (configured globally)</p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Logo Text (Fallback)</label>
                        <input type="text" name="header_logo_text" class="form-input" value="<?php echo htmlspecialchars($current_header['logo_text']); ?>">
                        <p class="help-text">Displayed if logo image fails to load</p>
                    </div>
                    
                    <!-- Nav Items -->
                    <div class="form-group">
                        <label class="form-label">Navigation Items</label>
                        <div id="navItems">
                            <?php 
                            $nav_items = json_decode($current_header['nav_items'], true) ?? [];
                            foreach ($nav_items as $index => $item): 
                            ?>
                            <div class="repeater-item">
                                <div class="repeater-header">
                                    <span style="font-weight: 700;"><?php echo htmlspecialchars($item['label']); ?></span>
                                    <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                                </div>
                                <div class="form-grid">
                                    <input type="text" name="nav_label[]" class="form-input" placeholder="Label" value="<?php echo htmlspecialchars($item['label']); ?>">
                                    <input type="text" name="nav_url[]" class="form-input" placeholder="URL" value="<?php echo htmlspecialchars($item['url']); ?>">
                                </div>
                                <div class="form-grid" style="margin-top: 12px;">
                                    <input type="text" name="nav_page_id[]" class="form-input" placeholder="Page ID (for active state)" value="<?php echo htmlspecialchars($item['page_id'] ?? ''); ?>">
                                    <input type="text" name="nav_badge[]" class="form-input" placeholder="Badge (ex: New)" value="<?php echo htmlspecialchars($item['badge'] ?? ''); ?>">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn-add" onclick="addNavItem()">+ Add Nav Item</button>
                    </div>
                    
                    <!-- CTA -->
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">CTA Button Text</label>
                            <input type="text" name="header_cta_text" class="form-input" value="<?php echo htmlspecialchars($current_header['cta_text']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">CTA Button URL</label>
                            <input type="text" name="header_cta_url" class="form-input" value="<?php echo htmlspecialchars($current_header['cta_url']); ?>">
                        </div>
                    </div>
                    
                    <!-- Banner -->
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="banner_enabled" <?php echo $current_header['banner_enabled'] ? 'checked' : ''; ?>>
                            <span>Enable Top Banner</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Banner Text</label>
                        <input type="text" name="banner_text" class="form-input" value="<?php echo htmlspecialchars($current_header['banner_text'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" name="save_header" class="btn-save">💾 Save Header Settings</button>
                </form>
            <?php else: ?>
                <div class="no-headers-message">
                    <p>⚠️ Sistema de headers dinâmicos não instalado ou página não encontrada.</p>
                    <p style="margin-top: 12px;">Execute o ficheiro SQL <code>update_db_headers.sql</code> na base de dados.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function addNavItem() {
            const container = document.getElementById('navItems');
            const item = document.createElement('div');
            item.className = 'repeater-item';
            item.innerHTML = `
                <div class="repeater-header">
                    <span style="font-weight: 700;">New Item</span>
                    <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                </div>
                <div class="form-grid">
                    <input type="text" name="nav_label[]" class="form-input" placeholder="Label">
                    <input type="text" name="nav_url[]" class="form-input" placeholder="URL">
                </div>
                <div class="form-grid" style="margin-top: 12px;">
                    <input type="text" name="nav_page_id[]" class="form-input" placeholder="Page ID">
                    <input type="text" name="nav_badge[]" class="form-input" placeholder="Badge">
                </div>
            `;
            container.appendChild(item);
        }
    </script>
</body>
</html>