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

// Get categories para os dropdowns
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// ============================================
// PROCESSAR AÇÕES
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ==================== ELIMINAR TODOS OS PROMPTS DE UMA CATEGORIA ====================
    if (isset($_POST['delete_category_prompts'])) {
        $category_id = (int)$_POST['category_id'];
        
        if ($category_id > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM prompts WHERE category_id = ?");
                $stmt->execute([$category_id]);
                $deleted = $stmt->rowCount();
                
                $success = "✓ Eliminados $deleted prompts da categoria!";
            } catch (Exception $e) {
                $error = "Erro ao eliminar: " . $e->getMessage();
            }
        } else {
            $error = "Seleciona uma categoria válida!";
        }
    }
    
    // ==================== UNIFORMIZAR IMAGEM DE REFERÊNCIA ====================
    if (isset($_POST['uniform_image'])) {
        $category_id = (int)$_POST['uniform_category_id'];
        $reference_image = trim($_POST['reference_image']);
        
        if ($category_id > 0 && !empty($reference_image)) {
            try {
                $stmt = $db->prepare("UPDATE prompts SET image_url = ? WHERE category_id = ?");
                $stmt->execute([$reference_image, $category_id]);
                $updated = $stmt->rowCount();
                
                $success = "✓ Atualizados $updated prompts com a nova imagem!";
            } catch (Exception $e) {
                $error = "Erro ao atualizar: " . $e->getMessage();
            }
        } else {
            $error = "Preenche todos os campos!";
        }
    }
    
    // ==================== MARCAR/DESMARCAR TODOS COMO PREMIUM ====================
    if (isset($_POST['toggle_premium'])) {
        $category_id = (int)$_POST['premium_category_id'];
        $premium_value = (int)$_POST['premium_value']; // 0 ou 1
        
        if ($category_id > 0) {
            try {
                $stmt = $db->prepare("UPDATE prompts SET is_premium = ? WHERE category_id = ?");
                $stmt->execute([$premium_value, $category_id]);
                $updated = $stmt->rowCount();
                
                $action = $premium_value ? "marcados como Premium" : "desmarcados de Premium";
                $success = "✓ $updated prompts $action!";
            } catch (Exception $e) {
                $error = "Erro ao atualizar: " . $e->getMessage();
            }
        } else {
            $error = "Seleciona uma categoria válida!";
        }
    }
    
    // ==================== ALTERAR STATUS EM MASSA ====================
    if (isset($_POST['change_status'])) {
        $category_id = (int)$_POST['status_category_id'];
        $new_status = $_POST['new_status'];
        
        if ($category_id > 0 && in_array($new_status, ['pending', 'approved', 'rejected'])) {
            try {
                $stmt = $db->prepare("UPDATE prompts SET status = ? WHERE category_id = ?");
                $stmt->execute([$new_status, $category_id]);
                $updated = $stmt->rowCount();
                
                $success = "✓ $updated prompts alterados para status '$new_status'!";
            } catch (Exception $e) {
                $error = "Erro ao atualizar: " . $e->getMessage();
            }
        } else {
            $error = "Dados inválidos!";
        }
    }
    
    // ==================== LIMPAR CAMPO ESPECÍFICO ====================
    if (isset($_POST['clear_field'])) {
        $category_id = (int)$_POST['clear_category_id'];
        $field_name = $_POST['field_name'];
        
        // Lista de campos permitidos (segurança)
        $allowed_fields = ['animation_styles', 'character_types', 'art_style', 'mood_tone', 'gallery_images'];
        
        if ($category_id > 0 && in_array($field_name, $allowed_fields)) {
            try {
                $stmt = $db->prepare("UPDATE prompts SET $field_name = NULL WHERE category_id = ?");
                $stmt->execute([$category_id]);
                $updated = $stmt->rowCount();
                
                $success = "✓ Campo '$field_name' limpo em $updated prompts!";
            } catch (Exception $e) {
                $error = "Erro ao limpar: " . $e->getMessage();
            }
        } else {
            $error = "Campo inválido!";
        }
    }
}

$pageTitle = 'Settings - Bulk Operations';
$pending_count = $db->query("SELECT COUNT(*) as count FROM prompts WHERE status = 'pending'")->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(480px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }
        
        .setting-card {
            background: white;
            border-radius: 20px;
            padding: 32px;
            border: 1px solid #e0e8f0;
        }
        
        .setting-card h3 {
            font-size: 18px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .setting-card p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .form-group select,
        .form-group input[type="text"],
        .form-group input[type="url"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #0b1220;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-success:hover {
            background: #059669;
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
            width: 100%;
        }
        
        .btn-warning:hover {
            background: #d97706;
        }
        
        .danger-zone {
            border: 2px dashed #fca5a5;
            background: #fef2f2;
        }
        
        .danger-zone h3 {
            color: #dc2626;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .radio-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
        }
        
        .radio-group input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="topbar">
            <h1>⚙️ Settings & Bulk Operations</h1>
        </div>
        
        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Settings Grid -->
        <div class="settings-grid">
            
            <!-- 1. UNIFORMIZAR IMAGEM DE REFERÊNCIA -->
            <div class="setting-card">
                <h3>🖼️ Uniformizar Imagem de Referência</h3>
                <p>Substitui a imagem de TODOS os prompts de uma categoria por uma imagem padrão.</p>
                
                <form method="POST" onsubmit="return confirm('Tens a certeza? Isto vai alterar TODOS os prompts da categoria!')">
                    <div class="form-group">
                        <label>Categoria:</label>
                        <select name="uniform_category_id" required>
                            <option value="">Seleciona categoria...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>URL da Imagem de Referência:</label>
                        <input type="url" name="reference_image" placeholder="https://example.com/image.jpg" required>
                    </div>
                    
                    <button type="submit" name="uniform_image" class="btn-warning">Aplicar Imagem a Todos</button>
                </form>
            </div>
            
            <!-- 2. MARCAR/DESMARCAR PREMIUM -->
            <div class="setting-card">
                <h3>⭐ Gerir Status Premium</h3>
                <p>Marca ou desmarca TODOS os prompts de uma categoria como Premium.</p>
                
                <form method="POST" onsubmit="return confirm('Confirmas esta alteração em massa?')">
                    <div class="form-group">
                        <label>Categoria:</label>
                        <select name="premium_category_id" required>
                            <option value="">Seleciona categoria...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="premium_value" value="1" required>
                            Marcar como Premium
                        </label>
                        <label>
                            <input type="radio" name="premium_value" value="0" required>
                            Desmarcar Premium
                        </label>
                    </div>
                    
                    <button type="submit" name="toggle_premium" class="btn-success">Aplicar Alteração</button>
                </form>
            </div>
            
            <!-- 3. ALTERAR STATUS EM MASSA -->
            <div class="setting-card">
                <h3>✅ Alterar Status em Massa</h3>
                <p>Altera o status (pending/approved/rejected) de TODOS os prompts de uma categoria.</p>
                
                <form method="POST" onsubmit="return confirm('Confirmas esta alteração de status?')">
                    <div class="form-group">
                        <label>Categoria:</label>
                        <select name="status_category_id" required>
                            <option value="">Seleciona categoria...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Novo Status:</label>
                        <select name="new_status" required>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="change_status" class="btn-success">Alterar Status</button>
                </form>
            </div>
            
            <!-- 4. LIMPAR CAMPO ESPECÍFICO -->
            <div class="setting-card">
                <h3>🧹 Limpar Campo Específico</h3>
                <p>Remove o conteúdo de um campo específico em TODOS os prompts de uma categoria.</p>
                
                <form method="POST" onsubmit="return confirm('Tens a certeza? Isto vai limpar o campo selecionado!')">
                    <div class="form-group">
                        <label>Categoria:</label>
                        <select name="clear_category_id" required>
                            <option value="">Seleciona categoria...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Campo a Limpar:</label>
                        <select name="field_name" required>
                            <option value="animation_styles">Animation Styles</option>
                            <option value="character_types">Character Types</option>
                            <option value="art_style">Art Style</option>
                            <option value="mood_tone">Mood & Tone</option>
                            <option value="gallery_images">Gallery Images</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="clear_field" class="btn-warning">Limpar Campo</button>
                </form>
            </div>
            
            <!-- 5. ELIMINAR TODOS OS PROMPTS (DANGER ZONE) -->
            <div class="setting-card danger-zone">
                <h3>🗑️ Eliminar Todos os Prompts</h3>
                <p><strong>⚠️ ATENÇÃO:</strong> Esta ação é PERMANENTE e NÃO pode ser desfeita! Todos os prompts da categoria serão eliminados.</p>
                
                <form method="POST" onsubmit="return confirm('⚠️ ATENÇÃO! Vais eliminar TODOS os prompts desta categoria PERMANENTEMENTE. Tens ABSOLUTA CERTEZA?')">
                    <div class="form-group">
                        <label>Categoria a Eliminar:</label>
                        <select name="category_id" required>
                            <option value="">Seleciona categoria...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="delete_category_prompts" class="btn-danger">⚠️ Eliminar TODOS os Prompts</button>
                </form>
            </div>
            
            <!-- 6. GESTOR DE DUPLICADOS -->
            <div class="setting-card" style="background: linear-gradient(135deg, #fef3c7 0%, #fef9c3 100%); border-color: #fbbf24;">
                <h3>🔍 Gestor de Duplicados</h3>
                <p>Detecta e elimina prompts duplicados automaticamente. Mescla imagens e mantém o melhor conteúdo.</p>
                
                <a href="duplicates_manager.php" style="display: block; margin-top: 16px;">
                    <button type="button" style="
                        width: 100%;
                        background: #0b1220;
                        color: white;
                        padding: 14px 24px;
                        border-radius: 12px;
                        border: none;
                        font-weight: 650;
                        font-size: 14px;
                        cursor: pointer;
                    ">
                        🎯 Abrir Gestor de Duplicados
                    </button>
                </a>
            </div>
            
            <!-- 7. ESTATÍSTICAS RÁPIDAS -->
            <div class="setting-card">
                <h3>📊 Estatísticas por Categoria</h3>
                <p>Resumo rápido de prompts por categoria.</p>
                
                <div style="margin-top: 20px;">
                    <?php
                    $stats_query = $db->query("
                        SELECT c.name, COUNT(p.id) as total, 
                               SUM(CASE WHEN p.is_premium = 1 THEN 1 ELSE 0 END) as premium_count,
                               SUM(CASE WHEN p.status = 'approved' THEN 1 ELSE 0 END) as approved_count
                        FROM categories c
                        LEFT JOIN prompts p ON c.id = p.category_id
                        GROUP BY c.id, c.name
                        ORDER BY total DESC
                    ");
                    
                    while ($stat = $stats_query->fetch()):
                    ?>
                        <div style="padding: 12px; background: #f7fafc; border-radius: 8px; margin-bottom: 8px;">
                            <div style="font-weight: 700; color: #0b1220;"><?php echo $stat['name']; ?></div>
                            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                Total: <?php echo $stat['total']; ?> | 
                                Premium: <?php echo $stat['premium_count']; ?> | 
                                Approved: <?php echo $stat['approved_count']; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
            
        </div>
    </div>
</body>
</html>