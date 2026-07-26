<?php
// --- CONFIGURAÇÃO DE DEPURAÇÃO (Útil se a página estiver em branco) ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$page = 'resources';

// --- CARREGAMENTO DO CONFIG (Lógica melhorada para Subdomínios) ---
// Tenta carregar da pasta atual. Se não encontrar, tenta da pasta pai (../)
if (file_exists('_load_config.php')) {
    require_once '_load_config.php';
} elseif (file_exists('../_load_config.php')) {
    require_once '../_load_config.php';
} elseif (file_exists('config.php')) {
    require_once 'config.php';
} elseif (file_exists('../config.php')) {
    require_once '../config.php';
} else {
    // Fallback de conexão se nenhum config for encontrado
    function getDB() {
        // AVISO: Configure aqui as credenciais reais se o arquivo não for encontrado
        // return new PDO('mysql:host=localhost;dbname=SEU_DB', 'USER', 'PASS');
        die("Erro: Arquivo de configuração (_load_config.php) não encontrado.");
    }
}

$db = getDB();

// Load categories
$categories = $db->query("
    SELECT * FROM resource_categories 
    WHERE is_active = 1 
    ORDER BY display_order, name
")->fetchAll(PDO::FETCH_ASSOC);

// Load resources
// Note: We use COALESCE(likes_count, 0) to ensure we don't get errors if the column is null
$query = "
    SELECT r.*, 
           c.name as category_name, 
           c.slug as category_slug, 
           c.icon as category_icon,
           COALESCE(r.likes_count, 0) as likes_count
    FROM resources r
    LEFT JOIN resource_categories c ON r.category_id = c.id
    WHERE r.is_active = 1
    ORDER BY r.updated_at DESC, r.ranking, r.name
";

try {
    $resources = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback if likes_count column doesn't exist yet
    $query = "
        SELECT r.*, 
               c.name as category_name, 
               c.slug as category_slug, 
               c.icon as category_icon,
               0 as likes_count
        FROM resources r
        LEFT JOIN resource_categories c ON r.category_id = c.id
        WHERE r.is_active = 1
        ORDER BY r.updated_at DESC, r.ranking, r.name
    ";
    $resources = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

// Load tags for each resource
if (!empty($resources)) {
    // Prepare statement once for efficiency
    $stmt = $db->prepare("
        SELECT rt.name, rt.color 
        FROM resource_resource_tags rrt
        LEFT JOIN resource_tags rt ON rrt.tag_id = rt.id
        WHERE rrt.resource_id = ?
    ");

    foreach ($resources as &$resource) {
        $stmt->execute([$resource['id']]);
        $resource['tags'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'AI Resources Library';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> — Aiweb Prompts</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;900&display=swap" rel="stylesheet">
    
    <!-- NOTA IMPORTANTE PARA SUBDOMÍNIOS: -->
    <!-- Se o styles.css estiver na pasta principal (aiweb.pt), você deve usar o caminho absoluto ou ../ -->
    <!-- Exemplo: <link rel="stylesheet" href="https://aiweb.pt/styles.css"> -->
    <link rel="stylesheet" href="styles.css"> 
    
    <style>
        /* --- DARK HERO WRAPPER (Includes Header) --- */
        .resources-hero {
            /* Dark background for hero content */
            background: linear-gradient(135deg, #0b1220 0%, #1e293b 100%);
            color: white;
            margin-bottom: 60px;
            padding: 0;
        }

        /* HEADER OVERRIDES (WHITE BACKGROUND, DARK TEXT) */
        .resources-hero header,
        .resources-hero .site-header,
        .resources-hero .navbar {
            background-color: #ffffff !important; /* Solid White */
            border-bottom: 1px solid #e5e7eb !important;
            box-shadow: none !important;
        }

        /* Menu links to black */
        .resources-hero header a,
        .resources-hero .nav-link,
        .resources-hero .navbar-brand {
            color: #111111 !important;
        }
        
        /* Adjust for buttons inside header if they exist */
        .resources-hero header .btn {
            border-color: #e5e7eb !important;
            color: #111111 !important;
        }

        /* Hero Content (Text) */
        .hero-content {
            padding: 80px 28px 100px;
            text-align: center;
        }
        
        .hero-content h1 {
            font-size: 52px;
            font-weight: 900;
            letter-spacing: -0.03em;
            margin: 0 0 20px;
            background: linear-gradient(135deg, #fff 0%, #94a3b8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-content p {
            font-size: 20px;
            color: #cbd5e1;
            margin: 0;
            font-weight: 500;
        }
        
        /* --- REST OF PAGE --- */
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 28px;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 28px 80px;
        }
        
        .resource-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            border: 2px solid #e0e8f0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: flex;
            flex-direction: column;
        }
        
        .resource-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(11, 18, 32, 0.12);
            border-color: #0b1220;
        }
        
        .resource-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }
        
        .resource-content {
            padding: 28px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .resource-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        
        .resource-title {
            font-size: 22px;
            font-weight: 800;
            color: #0b1220;
            margin: 0 0 4px;
            letter-spacing: -0.01em;
        }
        
        .resource-category {
            font-size: 12px;
            color: #64748b;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .ranking-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #fee685 0%, #fbbf24 100%);
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 900;
            color: #78350f;
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
            border: 3px solid white;
            z-index: 10;
        }
        
        .ranking-badge.top-3 {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.5);
            animation: pulse-rank 2s ease-in-out infinite;
        }
        
        @keyframes pulse-rank {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .resource-description {
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 20px;
            font-weight: 500;
            flex-grow: 1;
        }
        
        .resource-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .resource-tag {
            background: #f1f5f9;
            color: #334155;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .resource-tag:hover {
            background: #0b1220;
            color: white;
            border-color: #0b1220;
            transform: translateY(-1px);
        }
        
        .resource-actions {
            display: flex;
            gap: 12px;
            margin-top: auto;
        }
        
        .btn-visit {
            flex: 1;
            background: linear-gradient(135deg, #0b1220 0%, #1e293b 100%);
            color: white;
            text-decoration: none;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-visit:hover {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(11, 18, 32, 0.3);
            color: white;
        }
        
        .btn-like {
            background: white;
            border: 2px solid #e0e8f0;
            color: #64748b;
            padding: 14px 20px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-like:hover {
            border-color: #ef4444;
            color: #ef4444;
            transform: translateY(-2px);
        }
        
        .btn-like.liked {
            background: #fee2e2;
            border-color: #ef4444;
            color: #ef4444;
        }
        
        .like-icon {
            font-size: 16px;
        }
        
        .filters-bar {
            display: flex;
            justify-content: center;
            gap: 12px;
            max-width: 1280px;
            margin: 0 auto 40px;
            padding: 0 28px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            background: white;
            border: 2px solid #e0e8f0;
            color: #0b1220;
            padding: 12px 24px;
            border-radius: 9999px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: #0b1220;
            color: white;
            border-color: #0b1220;
        }
        
        /* New: Tag filter active state indicator (optional) */
        .active-tag-indicator {
            display: none; /* hidden by default */
            text-align: center;
            margin-bottom: 20px;
            color: #64748b;
            font-weight: 600;
            font-size: 14px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .hero-content {
                padding: 60px 20px 80px;
            }
            .hero-content h1 {
                font-size: 36px;
            }
            .resources-grid {
                grid-template-columns: 1fr;
                padding: 0 20px 60px;
            }
            .filters-bar {
                padding: 0 20px;
                justify-content: flex-start;
                overflow-x: auto;
                padding-bottom: 10px;
                -webkit-overflow-scrolling: touch;
            }
            .filter-btn {
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    
    <!-- Hero Wrapper that includes Header -->
    <div class="resources-hero">
        <?php 
        // Lógica de Include melhorada para subdomínios
        if (file_exists('header.php')) {
            include 'header.php'; 
        } elseif (file_exists('../header.php')) {
            include '../header.php';
        } else {
            // Fallback header
            echo '<header style="padding: 20px; text-align: center;">Aiweb Prompts</header>';
        }
        ?>
        
        <div class="hero-content">
            <h1>🚀 AI Resources Library</h1>
            <p>Discover the best AI tools and platforms for your creative projects</p>
        </div>
    </div>
    
    <div class="filters-bar">
        <button class="filter-btn active" data-filter="all">All Resources</button>
        <?php foreach ($categories as $cat): ?>
            <button class="filter-btn" data-filter="<?php echo htmlspecialchars($cat['name']); ?>">
                <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
            </button>
        <?php endforeach; ?>
    </div>
    
    <div id="active-tag-display" class="active-tag-indicator">
        Filtered by tag: <span id="current-tag-name" style="color: #0b1220; font-weight: 800;"></span> 
        <button onclick="document.querySelector('.filter-btn[data-filter=\'all\']').click()" style="margin-left:8px; border:none; background:none; text-decoration:underline; cursor:pointer; color:#ef4444;">Clear</button>
    </div>
    
    <div class="resources-grid">
        <?php foreach ($resources as $resource): 
            // Create a comma-separated list of tag names for the data attribute
            $tagNames = !empty($resource['tags']) ? implode(',', array_column($resource['tags'], 'name')) : '';
        ?>
        <div class="resource-card"
             data-category="<?php echo htmlspecialchars($resource['category_name']); ?>"
             data-tags="<?php echo htmlspecialchars($tagNames); ?>"
             data-ranking="<?php echo (int)$resource['ranking']; ?>">
             
            <?php if (!empty($resource['image_url'])): ?>
                <img src="<?php echo htmlspecialchars($resource['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($resource['name']); ?>" 
                     class="resource-image"
                     loading="lazy">
            <?php else: ?>
                <div class="resource-image" style="display: flex; align-items: center; justify-content: center; font-size: 64px; background: #f7fafc; color: #cbd5e1;">
                    <?php echo $resource['category_icon']; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($resource['ranking'] <= 3): ?>
            <span class="ranking-badge <?php echo $resource['ranking'] <= 3 ? 'top-3' : ''; ?>">
                #<?php echo $resource['ranking']; ?>
            </span>
            <?php endif; ?>
            
            <div class="resource-content">
                <div class="resource-header">
                    <div>
                        <h3 class="resource-title"><?php echo htmlspecialchars($resource['name']); ?></h3>
                        <div class="resource-category"><?php echo htmlspecialchars($resource['category_name']); ?></div>
                    </div>
                </div>
                
                <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>
                
                <?php if (!empty($resource['tags'])): ?>
                <div class="resource-tags">
                    <?php foreach ($resource['tags'] as $tag): ?>
                        <span class="resource-tag" 
                              style="border-color: <?php echo htmlspecialchars($tag['color'] ?? '#e2e8f0'); ?>50;"
                              onclick="filterByTag('<?php echo htmlspecialchars(addslashes($tag['name'])); ?>')">
                            <?php echo htmlspecialchars($tag['name']); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="resource-actions">
                    <a href="<?php echo htmlspecialchars($resource['site_url']); ?>" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="btn-visit">
                        Visit Site
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <line x1="10" y1="14" x2="21" y2="3"></line>
                        </svg>
                    </a>
                    <button class="btn-like" onclick="toggleLike(<?php echo $resource['id']; ?>, this)" data-resource-id="<?php echo $resource['id']; ?>">
                        <span class="like-icon">❤️</span>
                        <span class="like-count"><?php echo $resource['likes_count']; ?></span>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php 
    // Include do footer também ajustado
    if (file_exists('footer.php')) {
        include 'footer.php'; 
    } elseif (file_exists('../footer.php')) {
        include '../footer.php';
    }
    ?>
    
    <script>
        // Filters Categories
        const resourcesGrid = document.querySelector('.resources-grid');
        // Capture the page's initial order (most recently added/updated first) so "All Resources" can restore it
        const defaultOrder = Array.from(resourcesGrid.children);

        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                // Hide Tag indicator if clicking categories
                document.getElementById('active-tag-display').style.display = 'none';

                const filter = this.dataset.filter;
                const cards = document.querySelectorAll('.resource-card');

                if (filter === 'all') {
                    // Restore recency order and hide ranking badges (badges are a per-category thing)
                    defaultOrder.forEach(card => resourcesGrid.appendChild(card));
                    cards.forEach(card => {
                        card.style.display = 'flex';
                        card.style.animation = 'fadeIn 0.5s ease';
                        const badge = card.querySelector('.ranking-badge');
                        if (badge) badge.style.display = 'none';
                    });
                } else {
                    // Within the selected category, order by ranking and reveal the badges
                    Array.from(cards)
                        .filter(card => card.dataset.category === filter)
                        .sort((a, b) => (parseInt(a.dataset.ranking) || 999) - (parseInt(b.dataset.ranking) || 999))
                        .forEach(card => resourcesGrid.appendChild(card));

                    cards.forEach(card => {
                        const badge = card.querySelector('.ranking-badge');
                        if (card.dataset.category === filter) {
                            card.style.display = 'flex';
                            card.style.animation = 'fadeIn 0.5s ease';
                            if (badge) badge.style.display = 'flex';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                }
            });
        });

        // Filter by Tag Function
        function filterByTag(tagName) {
            // Remove active state from category buttons to avoid confusion
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            
            // Show Active Tag Indicator
            const indicator = document.getElementById('active-tag-display');
            const tagNameSpan = document.getElementById('current-tag-name');
            indicator.style.display = 'block';
            tagNameSpan.textContent = tagName;

            const cards = document.querySelectorAll('.resource-card');
            
            cards.forEach(card => {
                // Get tags from data attribute (comma separated)
                const cardTags = card.dataset.tags ? card.dataset.tags.split(',') : [];
                const badge = card.querySelector('.ranking-badge');
                
                // Check if the specific tag exists in the card's tag list
                if (cardTags.includes(tagName)) {
                    card.style.display = 'flex';
                    card.style.animation = 'fadeIn 0.5s ease';
                    if (badge) badge.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Scroll slightly to top of grid to show results
            document.querySelector('.filters-bar').scrollIntoView({ behavior: 'smooth' });
        }
        
        // Like functionality
        function toggleLike(id, btn) {
            const countEl = btn.querySelector('.like-count');
            let count = parseInt(countEl.textContent);
            
            const wasLiked = btn.classList.contains('liked');
            btn.classList.toggle('liked');
            
            if (btn.classList.contains('liked')) {
                count++;
                btn.querySelector('.like-icon').style.animation = 'heartBeat 0.3s';
            } else {
                count--;
            }
            
            countEl.textContent = count;
            
            setTimeout(() => {
                btn.querySelector('.like-icon').style.animation = '';
            }, 300);
            
            fetch('like_resource.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'resource_id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    countEl.textContent = data.likes_count;
                    if (data.liked) {
                        btn.classList.add('liked');
                    } else {
                        btn.classList.remove('liked');
                    }
                }
            })
            .catch(error => {
                console.error('Like error:', error);
                // Revert visual change on error
                if (wasLiked) {
                    btn.classList.add('liked');
                    countEl.textContent = count; // Revert count
                } else {
                    btn.classList.remove('liked');
                    countEl.textContent = count; // Revert count
                }
            });
        }
        
        // Check if user has liked resources on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Check if backend script exists before calling to avoid console 404s
            fetch('get_user_likes.php')
                .then(r => {
                    if(r.ok) return r.json();
                    throw new Error('Script not found');
                })
                .then(data => {
                    if (data && data.liked_resources) {
                        data.liked_resources.forEach(id => {
                            const btn = document.querySelector(`[data-resource-id="${id}"]`);
                            if (btn) btn.classList.add('liked');
                        });
                    }
                })
                .catch(e => console.log('Like system not fully connected yet:', e.message));
        });
        
        // Animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes heartBeat {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.3); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>