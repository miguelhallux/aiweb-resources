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

// Configuração padrão de similaridade
$similarity_threshold = isset($_POST['similarity_threshold']) ? (int)$_POST['similarity_threshold'] : 90;

// ============================================
// FUNÇÕES DE SIMILARIDADE OTIMIZADAS
// ============================================

/**
 * Calcula a similaridade entre dois textos usando similar_text
 * Retorna percentagem de 0 a 100
 */
function calculateSimilarity($text1, $text2) {
    $text1 = mb_strtolower(trim($text1));
    $text2 = mb_strtolower(trim($text2));
    
    if (empty($text1) || empty($text2)) {
        return 0;
    }
    
    // Otimização: se os textos são idênticos, retornar 100% imediatamente
    if ($text1 === $text2) {
        return 100;
    }
    
    // Otimização: se a diferença de tamanho é muito grande, provavelmente não são similares
    $len1 = strlen($text1);
    $len2 = strlen($text2);
    $lenDiff = abs($len1 - $len2);
    
    if ($lenDiff > max($len1, $len2) * 0.5) {
        return 0;
    }
    
    similar_text($text1, $text2, $percent);
    return round($percent, 2);
}

/**
 * Calcula similaridade baseada apenas na descrição
 */
function calculateCombinedSimilarity($prompt1, $prompt2) {
    return calculateSimilarity($prompt1['description'], $prompt2['description']);
}

/**
 * Conta o tamanho total de texto (título + descrição)
 */
function getTotalTextLength($prompt) {
    return strlen($prompt['title']) + strlen($prompt['description']);
}

/**
 * Extrai URLs de imagens de um prompt
 */
function extractImages($prompt) {
    $images = [];
    
    // Imagem principal
    if (!empty($prompt['image_url'])) {
        $images[] = $prompt['image_url'];
    }
    
    // Galeria de imagens
    if (!empty($prompt['gallery_images'])) {
        $gallery = json_decode($prompt['gallery_images'], true);
        if (is_array($gallery)) {
            $images = array_merge($images, $gallery);
        }
    }
    
    return array_unique(array_filter($images));
}

// ============================================
// PROCESSAR AÇÕES
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ==================== MESCLAR PROMPTS ====================
    if (isset($_POST['merge_prompts'])) {
        $master_id = (int)$_POST['master_id'];
        $duplicate_ids_raw = $_POST['duplicate_ids'] ?? [];
        
        // Remover o master_id da lista de duplicados
        $duplicate_ids = array_filter($duplicate_ids_raw, function($id) use ($master_id) {
            return (int)$id !== $master_id;
        });
        
        if ($master_id > 0 && !empty($duplicate_ids)) {
            try {
                $db->beginTransaction();
                
                // Buscar prompt master
                $stmt = $db->prepare("SELECT * FROM prompts WHERE id = ?");
                $stmt->execute([$master_id]);
                $master = $stmt->fetch();
                
                if (!$master) {
                    throw new Exception("Prompt master não encontrado!");
                }
                
                // Coletar todas as imagens de TODOS os prompts (incluindo master)
                $all_images = extractImages($master);
                $users_affected = [];
                
                // Coletar imagens de todos os prompts duplicados e preparar dados
                foreach ($duplicate_ids as $dup_id) {
                    $dup_id = (int)$dup_id;
                    
                    // Buscar duplicado
                    $stmt = $db->prepare("SELECT * FROM prompts WHERE id = ?");
                    $stmt->execute([$dup_id]);
                    $duplicate = $stmt->fetch();
                    
                    if ($duplicate) {
                        // Coletar imagens do duplicado
                        $dup_images = extractImages($duplicate);
                        $all_images = array_merge($all_images, $dup_images);
                        
                        // Guardar info do utilizador afetado
                        if ($duplicate['user_id'] != $master['user_id']) {
                            $users_affected[] = [
                                'user_id' => $duplicate['user_id'],
                                'original_prompt_id' => $duplicate['id'],
                                'original_title' => $duplicate['title']
                            ];
                        }
                        
                        // CRIAR RELAÇÃO DE PROMPT PARTILHADO
                        // Verificar se já existe esta relação
                        $stmt = $db->prepare("
                            SELECT id FROM user_shared_prompts 
                            WHERE user_id = ? AND master_prompt_id = ?
                        ");
                        $stmt->execute([$duplicate['user_id'], $master_id]);
                        
                        if (!$stmt->fetch()) {
                            // Criar nova relação
                            $stmt = $db->prepare("
                                INSERT INTO user_shared_prompts 
                                (user_id, master_prompt_id, original_prompt_id, original_title) 
                                VALUES (?, ?, ?, ?)
                            ");
                            $stmt->execute([
                                $duplicate['user_id'],
                                $master_id,
                                $duplicate['id'],
                                $duplicate['title']
                            ]);
                        }
                        
                        // AGORA SIM eliminar o duplicado
                        $stmt = $db->prepare("DELETE FROM prompts WHERE id = ?");
                        $stmt->execute([$dup_id]);
                    }
                }
                
                // Remover duplicatas de imagens
                $all_images = array_unique($all_images);
                
                // Separar imagem principal das imagens da galeria
                $main_image = $master['image_url'];
                $gallery_images = array_values(array_filter($all_images, function($img) use ($main_image) {
                    return $img !== $main_image;
                }));
                
                // Atualizar prompt master com todas as imagens
                $stmt = $db->prepare("UPDATE prompts SET gallery_images = ? WHERE id = ?");
                $stmt->execute([json_encode($gallery_images), $master_id]);
                
                $db->commit();
                
                $total_merged = count($duplicate_ids);
                $total_users_affected = count($users_affected);
                
                $success = "✓ Sucesso! Prompt #$master_id mantido como master (User #{$master['user_id']}). ";
                $success .= "Eliminados $total_merged prompts duplicados. ";
                $success .= "Total de " . count($all_images) . " imagens preservadas. ";
                
                if ($total_users_affected > 0) {
                    $success .= "<br><strong>📤 $total_users_affected utilizador(es) diferente(s) agora partilham este prompt</strong> e continuarão a vê-lo nos seus perfis como 'Prompt Partilhado'.";
                }
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Erro ao mesclar: " . $e->getMessage();
            }
        } else {
            $error = $master_id > 0 && empty($duplicate_ids) ? "Nenhum duplicado para mesclar!" : "Dados inválidos para mesclagem!";
        }
    }
}

// ============================================
// ESCANEAR DUPLICADOS - VERSÃO OTIMIZADA
// ============================================

$duplicates_groups = [];
$scan_category = isset($_POST['scan_category']) ? (int)$_POST['scan_category'] : 0;
$scan_started = false;
$total_prompts = 0;
$scan_error = '';
$scan_time = 0;

if (isset($_POST['scan_duplicates']) || isset($_POST['similarity_threshold'])) {
    $scan_started = true;
    $start_time = microtime(true);
    
    try {
        set_time_limit(600); // 10 minutos
        
        // OTIMIZAÇÃO 1: Buscar apenas campos necessários e apenas aprovados
        if ($scan_category > 0) {
            $stmt = $db->prepare("
                SELECT id, title, description, image_url, gallery_images, is_premium 
                FROM prompts 
                WHERE category_id = ? AND status = 'approved' 
                ORDER BY id
            ");
            $stmt->execute([$scan_category]);
        } else {
            $stmt = $db->query("
                SELECT id, title, description, image_url, gallery_images, is_premium 
                FROM prompts 
                WHERE status = 'approved' 
                ORDER BY category_id, id
            ");
        }
        
        $prompts = $stmt->fetchAll();
        $total_prompts = count($prompts);
        
        if ($total_prompts > 1000) {
            $error = "⚠️ Atenção: {$total_prompts} prompts para analisar. Recomenda-se selecionar uma categoria específica.";
        }
        
        // OTIMIZAÇÃO 2: Usar hash para identificar duplicados exatos primeiro
        $hash_groups = [];
        foreach ($prompts as $prompt) {
            $hash = md5(mb_strtolower(trim($prompt['description'])));
            if (!isset($hash_groups[$hash])) {
                $hash_groups[$hash] = [];
            }
            $hash_groups[$hash][] = $prompt;
        }
        
        // Adicionar grupos com duplicados exatos
        foreach ($hash_groups as $hash => $group) {
            if (count($group) > 1) {
                usort($group, function($a, $b) {
                    return getTotalTextLength($b) - getTotalTextLength($a);
                });
                $duplicates_groups[] = $group;
            }
        }
        
        // OTIMIZAÇÃO 3: Para similaridade < 100%, processar em batches menores
        if ($similarity_threshold < 100 && $total_prompts <= 500) {
            $processed = [];
            
            // Processar apenas prompts que não foram encontrados como duplicados exatos
            $remaining_prompts = [];
            foreach ($prompts as $p) {
                $hash = md5(mb_strtolower(trim($p['description'])));
                if (count($hash_groups[$hash]) == 1) {
                    $remaining_prompts[] = $p;
                }
            }
            
            // Comparar prompts restantes
            for ($i = 0; $i < count($remaining_prompts); $i++) {
                if (in_array($remaining_prompts[$i]['id'], $processed)) continue;
                
                $duplicates = [$remaining_prompts[$i]];
                
                for ($j = $i + 1; $j < count($remaining_prompts); $j++) {
                    if (in_array($remaining_prompts[$j]['id'], $processed)) continue;
                    
                    $similarity = calculateCombinedSimilarity($remaining_prompts[$i], $remaining_prompts[$j]);
                    
                    if ($similarity >= $similarity_threshold) {
                        $duplicates[] = $remaining_prompts[$j];
                        $processed[] = $remaining_prompts[$j]['id'];
                    }
                }
                
                if (count($duplicates) > 1) {
                    usort($duplicates, function($a, $b) {
                        return getTotalTextLength($b) - getTotalTextLength($a);
                    });
                    
                    $duplicates_groups[] = $duplicates;
                    $processed[] = $remaining_prompts[$i]['id'];
                }
            }
        } elseif ($similarity_threshold < 100 && $total_prompts > 500) {
            $error = "⚠️ Para mais de 500 prompts, apenas duplicados exatos (100%) são detectados. Seleciona uma categoria específica para usar similaridade < 100%.";
        }
        
        $scan_time = round(microtime(true) - $start_time, 2);
        
    } catch (Exception $e) {
        $scan_error = "Erro ao escanear: " . $e->getMessage();
        error_log("Duplicate scan error: " . $e->getMessage());
    }
}

// Buscar categorias
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$pageTitle = 'Duplicate Prompts Manager';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .scanner-card {
            background: white;
            border-radius: 20px;
            padding: 32px;
            border: 1px solid #e0e8f0;
            margin-bottom: 24px;
        }
        
        .scanner-card h2 {
            font-size: 22px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .scanner-card p {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 24px;
        }
        
        .scan-form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 16px;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8f0;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .slider-container {
            width: 100%;
        }
        
        .slider-value {
            display: inline-block;
            background: #0b1220;
            color: white;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        input[type="range"] {
            width: 100%;
            height: 8px;
            border-radius: 5px;
            background: #e0e8f0;
            outline: none;
            -webkit-appearance: none;
        }
        
        input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #0b1220;
            cursor: pointer;
        }
        
        input[type="range"]::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #0b1220;
            cursor: pointer;
        }
        
        .btn-scan {
            background: #0b1220;
            color: white;
            padding: 12px 32px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
        }
        
        .btn-scan:hover {
            background: #1e293b;
        }
        
        .btn-scan:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }
        
        .duplicate-group {
            background: white;
            border-radius: 20px;
            padding: 32px;
            border: 2px solid #fbbf24;
            margin-bottom: 24px;
        }
        
        .group-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #fef3c7;
        }
        
        .group-title {
            font-size: 18px;
            font-weight: 800;
            color: #0b1220;
        }
        
        .group-badge {
            background: #fbbf24;
            color: #78350f;
            padding: 6px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }
        
        .prompts-grid {
            display: grid;
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .prompt-item {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            border: 2px solid transparent;
            transition: all 0.2s;
        }
        
        .prompt-item.master {
            border-color: #10b981;
            background: #f0fdf4;
        }
        
        .prompt-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        
        .prompt-id {
            background: #0b1220;
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        
        .prompt-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
        }
        
        .badge-master {
            background: #10b981;
            color: white;
        }
        
        .badge-premium {
            background: #fbbf24;
            color: #78350f;
        }
        
        .badge-chars {
            background: #3b82f6;
            color: white;
        }
        
        .badge-images {
            background: #8b5cf6;
            color: white;
        }
        
        .prompt-title {
            font-size: 15px;
            font-weight: 700;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .prompt-description {
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
            margin-bottom: 12px;
            max-height: 60px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .prompt-images {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .prompt-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #e0e8f0;
        }
        
        .merge-actions {
            display: flex;
            gap: 12px;
            padding-top: 20px;
            border-top: 2px solid #fef3c7;
        }
        
        .btn-merge {
            flex: 1;
            background: #10b981;
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
        }
        
        .btn-merge:hover {
            background: #059669;
        }
        
        .btn-skip {
            background: #e0e8f0;
            color: #64748b;
            padding: 12px 24px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 14px;
            cursor: pointer;
        }
        
        .btn-skip:hover {
            background: #cbd5e1;
        }
        
        .no-duplicates {
            background: #f0fdf4;
            border: 2px solid #86efac;
            border-radius: 20px;
            padding: 48px;
            text-align: center;
        }
        
        .no-duplicates-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }
        
        .no-duplicates h3 {
            font-size: 22px;
            font-weight: 800;
            color: #0b1220;
            margin-bottom: 8px;
        }
        
        .no-duplicates p {
            font-size: 14px;
            color: #64748b;
        }
        
        .stats-bar {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            justify-content: space-around;
            margin-bottom: 24px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #0b1220;
        }
        
        .stat-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .loading-message {
            margin-top: 20px;
            padding: 16px;
            background: #fef3c7;
            border-radius: 12px;
            text-align: center;
            font-weight: 600;
            color: #78350f;
            display: none;
        }
        
        .info-box {
            background: #f0f9ff;
            border: 2px solid #bae6fd;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .info-box strong {
            color: #0c4a6e;
        }
        
        @media (max-width: 768px) {
            .scan-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="topbar">
            <h1>🔍 Gestor de Prompts Duplicados</h1>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($scan_error): ?>
            <div class="alert alert-error"><?php echo $scan_error; ?></div>
        <?php endif; ?>
        
        <!-- Info Box -->
        <div class="info-box">
            <strong>💡 Dica de Performance:</strong> Para bases de dados grandes (>500 prompts), recomenda-se:
            <ul style="margin: 8px 0 0 20px; font-size: 13px;">
                <li>Escanear por <strong>categoria específica</strong> em vez de "Todas"</li>
                <li>Usar <strong>100% de similaridade</strong> para duplicados exatos (muito mais rápido)</li>
                <li>Similaridade < 100% funciona melhor com menos de 500 prompts</li>
            </ul>
        </div>
        
        <!-- Scanner -->
        <div class="scanner-card">
            <h2>🎯 Escanear Duplicados</h2>
            <p>Configura a sensibilidade da deteção e escolhe a categoria a analisar. <strong>Nota:</strong> A comparação foca-se apenas no conteúdo dos prompts (descrição), ignorando os títulos.</p>
            
            <form method="POST" class="scan-form" id="scanForm">
                <div class="form-group">
                    <label>Categoria:</label>
                    <select name="scan_category">
                        <option value="0" <?php echo $scan_category == 0 ? 'selected' : ''; ?>>Todas as Categorias</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $scan_category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Similaridade Mínima:</label>
                    <div class="slider-container">
                        <span class="slider-value" id="sliderValue"><?php echo $similarity_threshold; ?>%</span>
                        <input type="range" name="similarity_threshold" min="70" max="100" value="<?php echo $similarity_threshold; ?>" id="similaritySlider">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button type="submit" name="scan_duplicates" class="btn-scan" id="scanBtn">🔍 Escanear</button>
                </div>
            </form>
            
            <div class="loading-message" id="loadingMessage">
                ⏳ A escanear prompts... Isto pode demorar alguns segundos.
            </div>
        </div>
        
        <?php if ($scan_started && $total_prompts > 0): ?>
            <div style="background: #f0f9ff; border: 2px solid #bfdbfe; border-radius: 12px; padding: 16px; margin-bottom: 24px; text-align: center;">
                <strong>📊 Analisados <?php echo $total_prompts; ?> prompts em <?php echo $scan_time; ?>s</strong>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_POST['scan_duplicates']) || isset($_POST['similarity_threshold'])): ?>
            
            <?php if (empty($duplicates_groups)): ?>
                <!-- Nenhum duplicado encontrado -->
                <div class="no-duplicates">
                    <div class="no-duplicates-icon">✨</div>
                    <h3>Nenhum Duplicado Encontrado!</h3>
                    <p>Com <?php echo $similarity_threshold; ?>% de similaridade, não foram encontrados prompts duplicados<?php echo $scan_category > 0 ? ' nesta categoria' : ''; ?>.</p>
                </div>
            <?php else: ?>
                <!-- Estatísticas -->
                <div class="stats-bar">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count($duplicates_groups); ?></div>
                        <div class="stat-label">Grupos</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo array_sum(array_map('count', $duplicates_groups)); ?></div>
                        <div class="stat-label">Prompts Duplicados</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $similarity_threshold; ?>%</div>
                        <div class="stat-label">Similaridade</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $scan_time; ?>s</div>
                        <div class="stat-label">Tempo de Scan</div>
                    </div>
                </div>
                
                <!-- Grupos de Duplicados -->
                <?php foreach ($duplicates_groups as $index => $group): ?>
                    <div class="duplicate-group">
                        <div class="group-header">
                            <div class="group-title">
                                📦 Grupo #<?php echo $index + 1; ?>
                            </div>
                            <div class="group-badge">
                                <?php echo count($group); ?> Prompts Similares
                            </div>
                        </div>
                        
                        <form method="POST" onsubmit="return confirm('Confirmas a mesclagem destes prompts? O prompt master selecionado irá receber todas as imagens e os duplicados serão eliminados.')">
                            
                            <div class="prompts-grid">
                                <?php foreach ($group as $i => $prompt): ?>
                                    <?php
                                    $is_default_master = $i === 0;
                                    $images = extractImages($prompt);
                                    $text_length = getTotalTextLength($prompt);
                                    ?>
                                    
                                    <div class="prompt-item" id="prompt-<?php echo $prompt['id']; ?>">
                                        <div class="prompt-header">
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin: 0;">
                                                    <input 
                                                        type="radio" 
                                                        name="master_id" 
                                                        value="<?php echo $prompt['id']; ?>" 
                                                        <?php echo $is_default_master ? 'checked' : ''; ?>
                                                        style="width: 20px; height: 20px; cursor: pointer;"
                                                        onchange="updateMasterSelection(<?php echo $prompt['id']; ?>)"
                                                    >
                                                    <span class="prompt-id">#<?php echo $prompt['id']; ?></span>
                                                </label>
                                            </div>
                                            <div class="prompt-badges">
                                                <span class="badge badge-master master-badge-<?php echo $prompt['id']; ?>" style="<?php echo !$is_default_master ? 'display: none;' : ''; ?>">
                                                    ✓ MASTER
                                                </span>
                                                <?php if ($is_default_master): ?>
                                                    <span class="badge" style="background: #60a5fa; color: white;">Mais Texto</span>
                                                <?php endif; ?>
                                                <?php if ($prompt['is_premium']): ?>
                                                    <span class="badge badge-premium">⭐ Premium</span>
                                                <?php endif; ?>
                                                <span class="badge badge-chars"><?php echo $text_length; ?> chars</span>
                                                <span class="badge badge-images"><?php echo count($images); ?> 🖼️</span>
                                                <span class="badge" style="background: #a78bfa; color: white;" title="User ID">
                                                    👤 User #<?php echo $prompt['user_id']; ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="prompt-title"><?php echo htmlspecialchars($prompt['title']); ?></div>
                                        <div class="prompt-description"><?php echo htmlspecialchars(substr($prompt['description'], 0, 200)); ?>...</div>
                                        
                                        <?php if (!empty($images)): ?>
                                            <div class="prompt-images">
                                                <?php foreach (array_slice($images, 0, 6) as $img): ?>
                                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="Preview" class="prompt-image">
                                                <?php endforeach; ?>
                                                <?php if (count($images) > 6): ?>
                                                    <div class="prompt-image" style="background: #e0e8f0; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; color: #64748b;">
                                                        +<?php echo count($images) - 6; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Sempre enviar todos os IDs, menos o master selecionado será removido via JS -->
                                    <input type="hidden" name="duplicate_ids[]" value="<?php echo $prompt['id']; ?>" class="duplicate-input-<?php echo $prompt['id']; ?>">
                                <?php endforeach; ?>
                            </div>
                            
                            <div style="background: #ecfdf5; border: 2px solid #6ee7b7; border-radius: 12px; padding: 16px; margin-bottom: 20px; font-size: 13px; color: #065f46;">
                                <strong>✨ Sistema de Prompts Partilhados:</strong><br>
                                • O prompt master selecionado será mantido no perfil do seu criador original<br>
                                • Os outros utilizadores <strong>NÃO perdem o prompt</strong> - eles passam a partilhar o prompt master<br>
                                • No perfil deles aparecerá como <strong>"Prompt Partilhado"</strong> com badge especial<br>
                                • Todas as imagens de todos os prompts são preservadas no master<br>
                                • Qualquer edição no master reflete-se para todos os utilizadores
                            </div>
                            
                            <div class="merge-actions">
                                <button type="submit" name="merge_prompts" class="btn-merge">
                                    ✓ Mesclar Tudo no Prompt Master Selecionado
                                </button>
                                <button type="button" class="btn-skip" onclick="this.closest('.duplicate-group').style.display='none'">
                                    Ignorar Grupo
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>
    
    <script>
        // Atualizar valor do slider em tempo real
        const slider = document.getElementById('similaritySlider');
        const sliderValue = document.getElementById('sliderValue');
        
        slider.addEventListener('input', function() {
            sliderValue.textContent = this.value + '%';
        });
        
        // Mostrar loading ao submeter
        const scanForm = document.getElementById('scanForm');
        const scanBtn = document.getElementById('scanBtn');
        const loadingMsg = document.getElementById('loadingMessage');
        
        scanForm.addEventListener('submit', function() {
            scanBtn.disabled = true;
            scanBtn.innerHTML = '⏳ A escanear...';
            loadingMsg.style.display = 'block';
        });
        
        // Função para atualizar seleção do master
        function updateMasterSelection(selectedId) {
            // Encontrar o formulário pai
            const form = document.querySelector(`input[name="master_id"][value="${selectedId}"]`).closest('form');
            
            // Remover classe master de todos os prompts deste grupo
            form.querySelectorAll('.prompt-item').forEach(item => {
                item.classList.remove('master');
            });
            
            // Esconder todos os badges master
            form.querySelectorAll('[class*="master-badge-"]').forEach(badge => {
                badge.style.display = 'none';
            });
            
            // Adicionar classe master ao prompt selecionado
            const selectedPrompt = form.querySelector(`#prompt-${selectedId}`);
            if (selectedPrompt) {
                selectedPrompt.classList.add('master');
            }
            
            // Mostrar badge master do selecionado
            const masterBadge = form.querySelector(`.master-badge-${selectedId}`);
            if (masterBadge) {
                masterBadge.style.display = 'inline-block';
            }
            
            // Atualizar texto do botão de merge
            const mergeBtn = form.querySelector('.btn-merge');
            if (mergeBtn) {
                mergeBtn.innerHTML = `✓ Mesclar Tudo no Prompt Master (#${selectedId})`;
            }
        }
    </script>
</body>
</html>