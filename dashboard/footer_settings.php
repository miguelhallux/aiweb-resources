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

$success = '';
$error = '';

// ============================================
// FOOTER CONFIG (JSON) - Sistema Antigo
// ============================================
$config_file = __DIR__ . '/../config/header_footer_config.json';
$config_dir = dirname($config_file);

if (!file_exists($config_dir)) {
    mkdir($config_dir, 0755, true);
}

$default_footer = [
    'footer' => [
        'logo_text' => 'Aiweb.pt',
        'logo_path' => 'assets/images/logo_white.png',
        'tagline' => 'Discover, share, and create amazing AI prompts.',
        'social_links' => [
            ['name' => 'Twitter', 'url' => '#', 'icon' => 'twitter']
        ],
        'columns' => [
            [
                'title' => 'Features',
                'links' => [
                    ['label' => 'Photo Art', 'url' => 'photo-art.php']
                ]
            ]
        ],
        'copyright' => '© 2025 Aiweb.pt. All rights reserved.'
    ]
];

if (file_exists($config_file)) {
    $footer_config = json_decode(file_get_contents($config_file), true);
} else {
    $footer_config = $default_footer;
    file_put_contents($config_file, json_encode($footer_config, JSON_PRETTY_PRINT));
}

// ============================================
// PROCESSAR SALVAMENTO (FOOTER)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Salvar Footer (JSON)
    if (isset($_POST['save_footer'])) {
        try {
            $new_footer = [
                'footer' => [
                    'logo_text' => $_POST['footer_logo_text'] ?? '',
                    'logo_path' => $_POST['footer_logo_path'] ?? '',
                    'tagline' => $_POST['footer_tagline'] ?? '',
                    'social_links' => [],
                    'columns' => [],
                    'copyright' => $_POST['footer_copyright'] ?? ''
                ]
            ];
            
            // Social links
            if (isset($_POST['social_name']) && is_array($_POST['social_name'])) {
                foreach ($_POST['social_name'] as $index => $name) {
                    if (!empty($name)) {
                        $new_footer['footer']['social_links'][] = [
                            'name' => $name,
                            'url' => $_POST['social_url'][$index] ?? '',
                            'icon' => $_POST['social_icon'][$index] ?? ''
                        ];
                    }
                }
            }
            
            // Colunas
            if (isset($_POST['column_title']) && is_array($_POST['column_title'])) {
                foreach ($_POST['column_title'] as $col_index => $title) {
                    if (!empty($title)) {
                        $column = ['title' => $title, 'links' => []];
                        
                        $label_key = 'column_' . $col_index . '_label';
                        $url_key = 'column_' . $col_index . '_url';
                        
                        if (isset($_POST[$label_key]) && is_array($_POST[$label_key])) {
                            foreach ($_POST[$label_key] as $link_index => $label) {
                                if (!empty($label)) {
                                    $link = [
                                        'label' => $label,
                                        'url' => $_POST[$url_key][$link_index] ?? ''
                                    ];
                                    
                                    $external_key = 'column_' . $col_index . '_external_' . $link_index;
                                    if (isset($_POST[$external_key])) {
                                        $link['external'] = true;
                                    }
                                    
                                    $column['links'][] = $link;
                                }
                            }
                        }
                        
                        $new_footer['footer']['columns'][] = $column;
                    }
                }
            }
            
            if (file_put_contents($config_file, json_encode($new_footer, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $footer_config = $new_footer;
                $success = '✓ Footer saved successfully!';
                header("Location: footer_settings.php?success=" . urlencode($success));
                exit;
            }
            
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Footer Settings';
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
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 700; color: #0b1220; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-input, .form-textarea { width: 100%; padding: 12px 16px; border: 2px solid #e0e8f0; border-radius: 12px; font-size: 14px; font-weight: 500; transition: all 0.2s; }
        .form-input:focus, .form-textarea:focus { outline: none; border-color: #0b1220; box-shadow: 0 0 0 3px rgba(11, 18, 32, 0.1); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .repeater-item { background: #f7fafc; border: 2px solid #e0e8f0; border-radius: 12px; padding: 20px; margin-bottom: 12px; }
        .repeater-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .btn-remove { background: #ef4444; color: white; border: none; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; }
        .btn-add { background: #10b981; color: white; border: none; padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 12px; }
        .btn-save { background: #0b1220; color: white; border: none; padding: 16px 32px; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; width: 100%; margin-top: 16px; }
        .btn-save:hover { background: #1e293b; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>⚙️ Footer Settings</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- FOOTER SETTINGS (JSON - igual para todos) -->
        <div class="settings-section">
            <div class="section-header">
                <div class="section-title">
                    <span class="section-icon">🦶</span>
                    <h2>Footer Configuration (Global)</h2>
                </div>
            </div>
            
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Logo Text</label>
                        <input type="text" name="footer_logo_text" class="form-input" value="<?php echo htmlspecialchars($footer_config['footer']['logo_text']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Logo Path</label>
                        <input type="text" name="footer_logo_path" class="form-input" value="<?php echo htmlspecialchars($footer_config['footer']['logo_path']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tagline</label>
                    <textarea name="footer_tagline" class="form-textarea"><?php echo htmlspecialchars($footer_config['footer']['tagline']); ?></textarea>
                </div>
                
                <!-- Social Links -->
                <div class="form-group">
                    <label class="form-label">Social Links</label>
                    <div id="socialLinks">
                        <?php foreach ($footer_config['footer']['social_links'] as $social): ?>
                        <div class="repeater-item">
                            <div class="repeater-header">
                                <span style="font-weight: 700;"><?php echo htmlspecialchars($social['name']); ?></span>
                                <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                            </div>
                            <div class="form-grid">
                                <input type="text" name="social_name[]" class="form-input" value="<?php echo htmlspecialchars($social['name']); ?>">
                                <input type="url" name="social_url[]" class="form-input" value="<?php echo htmlspecialchars($social['url']); ?>">
                            </div>
                            <input type="text" name="social_icon[]" class="form-input" value="<?php echo htmlspecialchars($social['icon']); ?>" style="margin-top: 12px;" placeholder="Icon">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn-add" onclick="addSocialLink()">+ Add Social</button>
                </div>
                
                <!-- Footer Columns -->
                <div class="form-group">
                    <label class="form-label">Footer Columns</label>
                    <div id="footerColumns">
                        <?php foreach ($footer_config['footer']['columns'] as $col_index => $column): ?>
                        <div class="repeater-item" style="background: #fafbfc;">
                            <div class="repeater-header">
                                <span style="font-weight: 700;">📂 <?php echo htmlspecialchars($column['title']); ?></span>
                                <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                            </div>
                            <input type="text" name="column_title[]" class="form-input" value="<?php echo htmlspecialchars($column['title']); ?>" placeholder="Column Title" style="margin-bottom: 16px;">
                            
                            <div style="background: white; border: 2px solid #e0e8f0; border-radius: 12px; padding: 16px;">
                                <div id="column-<?php echo $col_index; ?>">
                                    <?php foreach ($column['links'] as $link_index => $link): ?>
                                    <div style="display: grid; grid-template-columns: 2fr 3fr auto auto; gap: 8px; margin-bottom: 8px;">
                                        <input type="text" name="column_<?php echo $col_index; ?>_label[]" class="form-input" value="<?php echo htmlspecialchars($link['label']); ?>" style="padding: 10px;">
                                        <input type="text" name="column_<?php echo $col_index; ?>_url[]" class="form-input" value="<?php echo htmlspecialchars($link['url']); ?>" style="padding: 10px;">
                                        <label style="display: flex; align-items: center; gap: 6px; font-size: 11px;">
                                            <input type="checkbox" name="column_<?php echo $col_index; ?>_external_<?php echo $link_index; ?>" <?php echo !empty($link['external']) ? 'checked' : ''; ?>>
                                            External
                                        </label>
                                        <button type="button" class="btn-remove" style="padding: 6px 10px;" onclick="this.parentElement.remove()">✕</button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn-add" style="width: 100%; margin-top: 8px;" onclick="addColumnLink(<?php echo $col_index; ?>)">+ Add Link</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn-add" onclick="addFooterColumn()">+ Add Column</button>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Copyright</label>
                    <input type="text" name="footer_copyright" class="form-input" value="<?php echo htmlspecialchars($footer_config['footer']['copyright']); ?>">
                </div>
                
                <button type="submit" name="save_footer" class="btn-save">💾 Save Footer Settings</button>
            </form>
        </div>
    </div>
    
    <script>
        let columnCount = <?php echo count($footer_config['footer']['columns']); ?>;
        
        function addSocialLink() {
            const container = document.getElementById('socialLinks');
            const item = document.createElement('div');
            item.className = 'repeater-item';
            item.innerHTML = `
                <div class="repeater-header">
                    <span style="font-weight: 700;">New Social</span>
                    <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                </div>
                <div class="form-grid">
                    <input type="text" name="social_name[]" class="form-input" placeholder="Name">
                    <input type="url" name="social_url[]" class="form-input" placeholder="URL">
                </div>
                <input type="text" name="social_icon[]" class="form-input" placeholder="Icon" style="margin-top: 12px;">
            `;
            container.appendChild(item);
        }
        
        function addFooterColumn() {
            const container = document.getElementById('footerColumns');
            const colIndex = columnCount++;
            const item = document.createElement('div');
            item.className = 'repeater-item';
            item.style.background = '#fafbfc';
            item.innerHTML = `
                <div class="repeater-header">
                    <span style="font-weight: 700;">📂 New Column</span>
                    <button type="button" class="btn-remove" onclick="this.closest('.repeater-item').remove()">Remove</button>
                </div>
                <input type="text" name="column_title[]" class="form-input" placeholder="Column Title" style="margin-bottom: 16px;">
                <div style="background: white; border: 2px solid #e0e8f0; border-radius: 12px; padding: 16px;">
                    <div id="column-${colIndex}"></div>
                    <button type="button" class="btn-add" style="width: 100%; margin-top: 8px;" onclick="addColumnLink(${colIndex})">+ Add Link</button>
                </div>
            `;
            container.appendChild(item);
        }
        
        function addColumnLink(colIndex) {
            const container = document.getElementById('column-' + colIndex);
            const linkCount = container.children.length;
            const link = document.createElement('div');
            link.style.cssText = 'display: grid; grid-template-columns: 2fr 3fr auto auto; gap: 8px; margin-bottom: 8px;';
            link.innerHTML = `
                <input type="text" name="column_${colIndex}_label[]" class="form-input" placeholder="Label" style="padding: 10px;">
                <input type="text" name="column_${colIndex}_url[]" class="form-input" placeholder="URL" style="padding: 10px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 11px;">
                    <input type="checkbox" name="column_${colIndex}_external_${linkCount}">
                    External
                </label>
                <button type="button" class="btn-remove" style="padding: 6px 10px;" onclick="this.remove()">✕</button>
            `;
            container.appendChild(link);
        }
    </script>
</body>
</html>