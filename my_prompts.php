<?php 
require_once '_load_config.php';
$page = 'my-prompts';

// Verificar se o utilizador está autenticado
if (!isLoggedIn()) {
    header('Location: login.php?redirect=my_prompts');
    exit;
}

$user_id = getCurrentUserId();
$db = getDB();

// Buscar info do utilizador
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// ============================================
// PROCESSAR AÇÕES
// ============================================
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Eliminar prompt próprio
    if (isset($_POST['delete_prompt'])) {
        $prompt_id = (int)$_POST['prompt_id'];
        
        try {
            // Verificar se o prompt pertence ao utilizador
            $stmt = $db->prepare("SELECT * FROM prompts WHERE id = ? AND user_id = ?");
            $stmt->execute([$prompt_id, $user_id]);
            $prompt = $stmt->fetch();
            
            if ($prompt) {
                $stmt = $db->prepare("DELETE FROM prompts WHERE id = ?");
                $stmt->execute([$prompt_id]);
                $success = "Prompt eliminado com sucesso!";
            } else {
                $error = "Prompt não encontrado ou não tens permissão.";
            }
        } catch (Exception $e) {
            $error = "Erro ao eliminar: " . $e->getMessage();
        }
    }
    
    // Deixar de partilhar prompt
    if (isset($_POST['unshare_prompt'])) {
        $master_prompt_id = (int)$_POST['master_prompt_id'];
        
        try {
            $stmt = $db->prepare("DELETE FROM user_shared_prompts WHERE user_id = ? AND master_prompt_id = ?");
            $stmt->execute([$user_id, $master_prompt_id]);
            $success = "Deixaste de partilhar este prompt.";
        } catch (Exception $e) {
            $error = "Erro: " . $e->getMessage();
        }
    }
}

// ============================================
// BUSCAR PROMPTS PRÓPRIOS
// ============================================
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name,
           'own' as prompt_type
    FROM prompts p
    INNER JOIN categories c ON p.category_id = c.id
    WHERE p.user_id = ? AND p.status = 'approved'
    ORDER BY p.created_at DESC
");
$stmt->execute([$user_id]);
$own_prompts = $stmt->fetchAll();

// ============================================
// BUSCAR PROMPTS PARTILHADOS
// ============================================
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name,
           usp.original_title,
           usp.original_prompt_id,
           usp.created_at as shared_at,
           'shared' as prompt_type
    FROM user_shared_prompts usp
    INNER JOIN prompts p ON usp.master_prompt_id = p.id
    INNER JOIN categories c ON p.category_id = c.id
    WHERE usp.user_id = ? AND p.status = 'approved'
    ORDER BY usp.created_at DESC
");
$stmt->execute([$user_id]);
$shared_prompts = $stmt->fetchAll();

// ============================================
// ESTATÍSTICAS
// ============================================
$total_own = count($own_prompts);
$total_shared = count($shared_prompts);
$total_prompts = $total_own + $total_shared;

// Total de likes
$total_likes = 0;
foreach ($own_prompts as $p) {
    $total_likes += $p['likes_count'];
}

// Média de palavras
$total_words = 0;
foreach ($own_prompts as $p) {
    $total_words += str_word_count($p['description']);
}
$avg_words = $total_own > 0 ? round($total_words / $total_own) : 0;

// Última atualização
$last_update = !empty($own_prompts) ? date('d M Y', strtotime($own_prompts[0]['created_at'])) : '—';

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Prompts - <?php echo htmlspecialchars($user['name'] ?? 'User'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Reset para esta página */
        .container {
            max-width: 1200px !important;
            margin: 0 auto !important;
            padding: 60px 24px !important;
        }
        
        body {
            background: #f8fafc !important;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 24px;
        }
        
        /* Header */
        .welcome-section {
            background: white;
            border-radius: 24px;
            padding: 48px;
            margin-bottom: 32px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        
        .welcome-label {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 12px;
        }
        
        .welcome-title {
            font-size: 36px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
            line-height: 1.2;
        }
        
        .welcome-subtitle {
            font-size: 16px;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 32px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .stat-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 24px;
        }
        
        .stat-value {
            font-size: 40px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 14px 28px;
            border-radius: 12px;
            border: none;
            font-weight: 650;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #0f172a;
            color: white;
        }
        
        .btn-primary:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: white;
            color: #0f172a;
            border: 2px solid #e2e8f0;
        }
        
        .btn-secondary:hover {
            border-color: #0f172a;
        }
        
        .update-info {
            font-size: 13px;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Library Section */
        .library-section {
            background: white;
            border-radius: 24px;
            padding: 48px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        
        .library-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .library-title {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
        }
        
        .library-subtitle {
            font-size: 14px;
            color: #64748b;
            margin-top: 4px;
        }
        
        .library-tabs {
            display: flex;
            gap: 8px;
            background: #f8fafc;
            padding: 4px;
            border-radius: 12px;
        }
        
        .tab-btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            background: transparent;
            font-weight: 650;
            font-size: 14px;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .tab-btn.active {
            background: white;
            color: #0f172a;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .library-meta {
            display: flex;
            gap: 24px;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        /* Prompts Grid */
        .prompts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }
        
        .prompt-card {
            background: #f8fafc;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
        }
        
        .prompt-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
            border-color: #e2e8f0;
        }
        
        .prompt-card.shared {
            background: linear-gradient(135deg, #fefce8 0%, #fef3c7 100%);
        }
        
        .prompt-image-wrapper {
            position: relative;
            width: 100%;
            height: 280px;
            overflow: hidden;
            background: #e2e8f0;
        }
        
        .prompt-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .prompt-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .prompt-badge.own {
            background: rgba(15, 23, 42, 0.9);
            color: white;
        }
        
        .prompt-badge.shared {
            background: rgba(251, 191, 36, 0.95);
            color: #78350f;
        }
        
        .prompt-actions {
            position: absolute;
            top: 12px;
            left: 12px;
            display: flex;
            gap: 8px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        
        .prompt-card:hover .prompt-actions {
            opacity: 1;
        }
        
        .action-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s;
            backdrop-filter: blur(10px);
        }
        
        .action-icon.view {
            background: rgba(15, 23, 42, 0.9);
            color: white;
        }
        
        .action-icon.delete {
            background: rgba(239, 68, 68, 0.95);
            color: white;
        }
        
        .action-icon:hover {
            transform: scale(1.1);
        }
        
        .prompt-content {
            padding: 24px;
        }
        
        .prompt-category {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .prompt-title {
            font-size: 18px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .prompt-description {
            font-size: 14px;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 16px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .shared-info-badge {
            background: #fbbf24;
            color: #78350f;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .prompt-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .prompt-stats {
            display: flex;
            gap: 16px;
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }
        
        .prompt-date {
            font-size: 12px;
            color: #94a3b8;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 24px;
        }
        
        .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-title {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 8px;
        }
        
        .empty-text {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 24px;
        }
        
        /* Alerts */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 32px;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 12px;
        }
        
        .modal-text {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 24px;
            line-height: 1.6;
        }
        
        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .prompts-grid {
                grid-template-columns: 1fr;
            }
            
            .library-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="container">
        
        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="alert alert-success">✓ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">⚠ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-label">WELCOME BACK</div>
            <h1 class="welcome-title">Keep inspiring the gallery</h1>
            <p class="welcome-subtitle">Share your first prompt to teach the community how you unlock cinematic frames.</p>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_prompts; ?></div>
                    <div class="stat-label">Prompts shared</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_likes; ?></div>
                    <div class="stat-label">Total likes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $avg_words; ?> words</div>
                    <div class="stat-label">Avg prompt length</div>
                </div>
            </div>
            
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div class="action-buttons">
                    <a href="submit.php" class="btn btn-primary">Share a new prompt</a>
                    <a href="index.php" class="btn btn-secondary">Explore community feed</a>
                </div>
                <div class="update-info">LAST UPDATE • <?php echo $last_update; ?></div>
            </div>
        </div>
        
        <!-- Library Section -->
        <div class="library-section">
            <div class="library-header">
                <div>
                    <h2 class="library-title">Prompt library</h2>
                    <p class="library-subtitle">
                        <?php if ($total_prompts > 0): ?>
                            Manage and organize your prompts collection
                        <?php else: ?>
                            You have not published any prompts yet. Upload your first artwork to get started.
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($total_prompts > 0): ?>
                <div class="library-tabs">
                    <button class="tab-btn active" onclick="filterPrompts('recent')">Recently updated</button>
                    <button class="tab-btn" onclick="filterPrompts('liked')">Most liked</button>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($total_prompts > 0): ?>
                <div class="library-meta">
                    <span>Prompts • <?php echo $total_prompts; ?></span>
                    <span>Avg length • <?php echo $avg_words; ?> words</span>
                    <span>Total likes • <?php echo $total_likes; ?></span>
                    <span>Last update • <?php echo $last_update; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($total_prompts === 0): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-icon">📝</div>
                    <h3 class="empty-title">You haven't shared any prompts yet</h3>
                    <p class="empty-text">Upload your first artwork on the submit page and it will appear here for quick edits and collaboration.</p>
                    <a href="submit.php" class="btn btn-primary">Share your first prompt</a>
                </div>
            <?php else: ?>
                <!-- Prompts Grid -->
                <div class="prompts-grid" id="promptsGrid">
                    <?php 
                    $all_prompts = array_merge($own_prompts, $shared_prompts);
                    usort($all_prompts, function($a, $b) {
                        $date_a = isset($a['shared_at']) ? $a['shared_at'] : $a['created_at'];
                        $date_b = isset($b['shared_at']) ? $b['shared_at'] : $b['created_at'];
                        return strtotime($date_b) - strtotime($date_a);
                    });
                    
                    foreach ($all_prompts as $prompt): 
                        $is_shared = isset($prompt['shared_at']);
                    ?>
                        <div class="prompt-card <?php echo $is_shared ? 'shared' : ''; ?>" data-likes="<?php echo $prompt['likes_count']; ?>">
                            <div class="prompt-image-wrapper">
                                <img src="<?php echo htmlspecialchars($prompt['image_url']); ?>" alt="<?php echo htmlspecialchars($prompt['title']); ?>" class="prompt-image">
                                
                                <span class="prompt-badge <?php echo $is_shared ? 'shared' : 'own'; ?>">
                                    <?php echo $is_shared ? '🤝 Shared' : '✨ Your prompt'; ?>
                                </span>
                                
                                <div class="prompt-actions">
                                    <a href="detail.php?id=<?php echo $prompt['id']; ?>" class="action-icon view" title="View">👁️</a>
                                    <?php if (!$is_shared): ?>
                                        <button class="action-icon delete" onclick="confirmDelete(<?php echo $prompt['id']; ?>, '<?php echo htmlspecialchars(addslashes($prompt['title'])); ?>')" title="Delete">🗑️</button>
                                    <?php else: ?>
                                        <button class="action-icon delete" onclick="confirmUnshare(<?php echo $prompt['id']; ?>, '<?php echo htmlspecialchars(addslashes($prompt['title'])); ?>')" title="Stop Sharing">🔗</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="prompt-content">
                                <?php if ($is_shared): ?>
                                    <div class="shared-info-badge">
                                        🤝 Shared prompt - Merged with others
                                    </div>
                                <?php endif; ?>
                                
                                <div class="prompt-category"><?php echo htmlspecialchars($prompt['category_name']); ?></div>
                                <h3 class="prompt-title"><?php echo htmlspecialchars($prompt['title']); ?></h3>
                                <p class="prompt-description"><?php echo htmlspecialchars($prompt['description']); ?></p>
                                
                                <div class="prompt-meta">
                                    <div class="prompt-stats">
                                        <span>❤️ <?php echo $prompt['likes_count']; ?></span>
                                        <span>👁️ <?php echo $prompt['views_count']; ?></span>
                                    </div>
                                    <span class="prompt-date">
                                        <?php 
                                        $date = $is_shared ? $prompt['shared_at'] : $prompt['created_at'];
                                        echo date('d M Y', strtotime($date)); 
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal de Confirmação Delete -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <h3 class="modal-title">Delete prompt?</h3>
            <p class="modal-text" id="deleteModalText"></p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="prompt_id" id="deletePromptId">
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" name="delete_prompt" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal de Confirmação Unshare -->
    <div class="modal" id="unshareModal">
        <div class="modal-content">
            <h3 class="modal-title">Stop sharing this prompt?</h3>
            <p class="modal-text" id="unshareModalText"></p>
            <form method="POST" id="unshareForm">
                <input type="hidden" name="master_prompt_id" id="unsharePromptId">
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('unshareModal')">Cancel</button>
                    <button type="submit" name="unshare_prompt" class="btn btn-danger">Stop sharing</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function confirmDelete(promptId, promptTitle) {
            document.getElementById('deletePromptId').value = promptId;
            document.getElementById('deleteModalText').textContent = 
                `Are you sure you want to delete "${promptTitle}"? This action cannot be undone.`;
            document.getElementById('deleteModal').classList.add('active');
        }
        
        function confirmUnshare(promptId, promptTitle) {
            document.getElementById('unsharePromptId').value = promptId;
            document.getElementById('unshareModalText').textContent = 
                `Do you want to stop sharing "${promptTitle}"? It will be removed from your library.`;
            document.getElementById('unshareModal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function filterPrompts(type) {
            const grid = document.getElementById('promptsGrid');
            const cards = Array.from(grid.children);
            
            // Update active tab
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            if (type === 'liked') {
                // Sort by likes (descending)
                cards.sort((a, b) => {
                    return parseInt(b.dataset.likes) - parseInt(a.dataset.likes);
                });
            } else {
                // Sort by recent (already in correct order from PHP)
                cards.sort((a, b) => {
                    return Array.from(grid.children).indexOf(a) - Array.from(grid.children).indexOf(b);
                });
            }
            
            // Re-append in new order with animation
            cards.forEach((card, index) => {
                card.style.animation = 'none';
                setTimeout(() => {
                    grid.appendChild(card);
                    card.style.animation = `fadeIn 0.3s ease ${index * 0.05}s both`;
                }, 10);
            });
        }
        
        // Close modals on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
        
        // Animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
    
    <?php include 'footer.php'; ?>
</body>
</html>