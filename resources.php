<?php
$page = 'resources';
require_once '_load_config.php';

$db = getDB();

// Load categories
$categories = $db->query("
    SELECT * FROM resource_categories 
    WHERE is_active = 1 
    ORDER BY display_order, name
")->fetchAll(PDO::FETCH_ASSOC);

// Load resources
$resources = $db->query("
    SELECT r.*, c.name as category_name, c.slug as category_slug, c.icon as category_icon
    FROM resources r
    LEFT JOIN resource_categories c ON r.category_id = c.id
    WHERE r.is_active = 1
    ORDER BY r.ranking, r.name
")->fetchAll(PDO::FETCH_ASSOC);

// Load tags for each resource
foreach ($resources as &$resource) {
    $stmt = $db->prepare("
        SELECT rt.name, rt.color 
        FROM resource_resource_tags rrt
        LEFT JOIN resource_tags rt ON rrt.tag_id = rt.id
        WHERE rrt.resource_id = ?
    ");
    $stmt->execute([$resource['id']]);
    $resource['tags'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <link rel="stylesheet" href="styles.css">
    <style>
        .resources-hero {
            background: linear-gradient(135deg, #0b1220 0%, #1e293b 100%);
            padding: 80px 28px;
            text-align: center;
            color: white;
            margin-bottom: 60px;
        }
        
        .resources-hero h1 {
            font-size: 52px;
            font-weight: 900;
            letter-spacing: -0.03em;
            margin: 0 0 20px;
            background: linear-gradient(135deg, #fff 0%, #94a3b8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .resources-hero p {
            font-size: 20px;
            color: #cbd5e1;
            margin: 0;
            font-weight: 500;
        }
        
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
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 900;
            color: #78350f;
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.4);
            border: 3px solid white;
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
        }
        
        .resource-actions {
            display: flex;
            gap: 12px;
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
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="resources-hero">
        <h1>🚀 AI Resources Library</h1>
        <p>Discover the best AI tools and platforms for your creative projects</p>
    </div>
    
    <div class="filters-bar">
        <button class="filter-btn active" data-filter="all">All Resources</button>
        <?php foreach ($categories as $cat): ?>
            <button class="filter-btn" data-filter="<?php echo htmlspecialchars($cat['name']); ?>">
                <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
            </button>
        <?php endforeach; ?>
    </div>
    
    <div class="resources-grid">
        <?php foreach ($resources as $resource): ?>
        <div class="resource-card" data-category="<?php echo htmlspecialchars($resource['category_name']); ?>">
            <?php if ($resource['image_url']): ?>
                <img src="<?php echo htmlspecialchars($resource['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($resource['name']); ?>" 
                     class="resource-image"
                     loading="lazy">
            <?php else: ?>
                <div class="resource-image" style="display: flex; align-items: center; justify-content: center; font-size: 64px; background: #f7fafc;">
                    <?php echo $resource['category_icon']; ?>
                </div>
            <?php endif; ?>
            
            <span class="ranking-badge <?php echo $resource['ranking'] <= 3 ? 'top-3' : ''; ?>">
                #<?php echo $resource['ranking']; ?>
            </span>
            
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
                        <span class="resource-tag">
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
    
    <?php include 'footer.php'; ?>
    
    <script>
        // Filtros
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Update active button
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        const cards = document.querySelectorAll('.resource-card');
        
        // Mostrar/ocultar badges baseado no filtro
        const showBadges = filter !== 'all';
        
        cards.forEach(card => {
            const badge = card.querySelector('.ranking-badge');
            
            if (filter === 'all' || card.dataset.category === filter) {
                card.style.display = 'block';
                card.style.animation = 'fadeIn 0.5s ease';
                
                // Mostrar/ocultar badge
                if (badge) {
                    badge.style.display = showBadges ? 'flex' : 'none';
                }
            } else {
                card.style.display = 'none';
            }
        });
        
        // Ocultar todos os badges no load se "All" estiver ativo
        if (filter === 'all') {
            document.querySelectorAll('.ranking-badge').forEach(b => b.style.display = 'none');
        }
    });
});

// Ocultar badges no load (All está ativo por default)
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.ranking-badge').forEach(badge => {
        badge.style.display = 'none';
    });
});
        
        // Like functionality
        function toggleLike(id, btn) {
            const countEl = btn.querySelector('.like-count');
            let count = parseInt(countEl.textContent);
            
            // Toggle liked state
            const wasLiked = btn.classList.contains('liked');
            btn.classList.toggle('liked');
            
            // Update count
            if (btn.classList.contains('liked')) {
                count++;
                btn.querySelector('.like-icon').style.animation = 'heartBeat 0.3s';
            } else {
                count--;
            }
            
            countEl.textContent = count;
            
            // Remove animation após completar
            setTimeout(() => {
                btn.querySelector('.like-icon').style.animation = '';
            }, 300);
            
            // Save to backend
            fetch('like_resource.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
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
                // Revert on error
                if (wasLiked) {
                    btn.classList.add('liked');
                    countEl.textContent = count + 1;
                } else {
                    btn.classList.remove('liked');
                    countEl.textContent = count - 1;
                }
            });
        }
        
        // Check if user has liked resources on page load
        document.addEventListener('DOMContentLoaded', function() {
            fetch('get_user_likes.php')
                .then(r => r.json())
                .then(data => {
                    data.liked_resources.forEach(id => {
                        const btn = document.querySelector(`[data-resource-id="${id}"]`);
                        if (btn) btn.classList.add('liked');
                    });
                });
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