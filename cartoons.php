<?php 
$page = 'cartoons';
require_once '_load_config.php';

$db = getDB();

try {
    $stmt = $db->prepare("
        SELECT 
            p.*,
            u.username,
            c.name as category_name,
            GROUP_CONCAT(DISTINCT CONCAT(t.tag_type, ':', t.tag_value) SEPARATOR '|') as all_tags,
            TIMESTAMPDIFF(SECOND, p.created_at, p.updated_at) as seconds_diff,
            IF(TIMESTAMPDIFF(SECOND, p.created_at, p.updated_at) > 5 AND TIMESTAMPDIFF(DAY, p.updated_at, NOW()) <= 7, 1, 0) as is_recently_updated,
            IF(TIMESTAMPDIFF(DAY, p.created_at, NOW()) <= 7, 1, 0) as is_new,
            CASE 
                WHEN p.is_premium = 1 THEN 'premium'
                WHEN TIMESTAMPDIFF(SECOND, p.created_at, p.updated_at) > 5 
                     AND TIMESTAMPDIFF(DAY, p.updated_at, NOW()) <= 7 THEN 'updated'
                WHEN TIMESTAMPDIFF(DAY, p.created_at, NOW()) <= 7 THEN 'new'
                ELSE NULL
            END as badge_type,
            CASE 
                WHEN TIMESTAMPDIFF(DAY, p.created_at, NOW()) <= 7 THEN 1
                WHEN TIMESTAMPDIFF(SECOND, p.created_at, p.updated_at) > 5 
                     AND TIMESTAMPDIFF(DAY, p.updated_at, NOW()) <= 7 THEN 2
                WHEN p.is_premium = 1 THEN 3
                ELSE 4
            END as badge_priority
        FROM prompts p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN prompt_tags pt ON p.id = pt.prompt_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        WHERE c.slug = 'cartoons' AND p.status = 'approved'
        GROUP BY p.id
        ORDER BY badge_priority ASC, p.updated_at DESC
    ");
    $stmt->execute();
    $prompts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = 'cartoons'");
    $stmt->execute();
    $category_id = $stmt->fetchColumn();
    
    $stmt = $db->prepare("
        SELECT DISTINCT tag_type, tag_value
        FROM tags
        WHERE category_id = ?
        ORDER BY tag_type, tag_value
    ");
    $stmt->execute([$category_id]);
    $available_tags = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $tags_by_type = [];
    foreach ($available_tags as $tag) {
        $tags_by_type[$tag['tag_type']][] = $tag['tag_value'];
    }
    
} catch (Exception $e) {
    $prompts = [];
    $tags_by_type = [];
    error_log("Error loading cartoons: " . $e->getMessage());
}

$hasPrompts = count($prompts) > 0;

$tag_labels = [
    'animation_styles' => 'Animation Styles',
    'character_types' => 'Character Types',
    'art_style' => 'Art Style',
    'mood_tone' => 'Mood & Tone'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartoons — Aiweb Prompts</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;650;700;750;800;850&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="images.css">
    <style>
        /* OVERRIDE COMPLETO - NÃO USAR NADA DO images.css PARA GALLERY */
        .gallery {
            display: grid !important;
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 24px !important;
            column-count: unset !important;
        }

        @media (max-width: 1400px) {
            .gallery {
                grid-template-columns: repeat(3, 1fr) !important;
            }
        }

        @media (max-width: 1024px) {
            .gallery {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 20px !important;
            }
        }

        @media (max-width: 640px) {
            .gallery {
                grid-template-columns: 1fr !important;
            }
        }

        .gallery-item {
            position: relative !important;
            border-radius: 28px !important;
            overflow: hidden !important;
            height: 360px !important;
            background: #e5e7eb !important;
            cursor: pointer !important;
            transition: transform 0.3s ease !important;
            break-inside: unset !important;
            page-break-inside: unset !important;
            display: block !important;
            width: 100% !important;
            margin-bottom: 0 !important;
        }

        .gallery-item:hover {
            transform: translateY(-4px) !important;
        }

        .gallery-item-image {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block !important;
            background: #e5e7eb !important;
            min-height: unset !important;
        }

        /* Switch Premium */
        .switch-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #e0e8f0;
            transition: 0.3s;
            border-radius: 9999px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #10b981;
        }
        
        input:checked + .slider:before {
            transform: translateX(22px);
        }
        
        .switch-label {
            font-size: 14px;
            font-weight: 600;
            color: #0b1220;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="page">
        <div class="badge">CARTOON GALLERY</div>
        <h1 class="h1">Explore vibrant cartoon and animated art styles.</h1>
        <p class="lead">Discover cartoon prompts from classic animation to modern digital art.</p>

        <?php if (!$hasPrompts): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 24px; margin: 40px 0;">
                <h3 style="font-size: 24px; color: #0b1220; margin-bottom: 12px;">📭 No cartoons yet</h3>
                <p style="color: #64748b; margin-bottom: 20px;">Import your CSV to see prompts here!</p>
                <p style="color: #94a3b8; font-size: 14px;">Total in database: <?php echo count($prompts); ?></p>
            </div>
        <?php else: ?>
            <div class="filterCard">
                <div class="filterTop">
                    <div class="filterBadge">REFINE GALLERY</div>
                    <h2 class="filterTitle">Filter cartoons by style and mood</h2>
                    <p class="filterSub">Total: <?php echo count($prompts); ?> prompts</p>
                </div>

                <div class="searchWrap">
                    <svg class="searchIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.35-4.35"></path>
                    </svg>
                    <input type="text" class="searchInput" placeholder="Search titles, creators, or prompts" id="searchInput">
                </div>

                <div class="chipRow">
                    <div class="chip is-active" data-filter="time" data-value="all">All time</div>
                    <div class="chip" data-filter="time" data-value="24h">Last 24 hours</div>
                    <div class="chip" data-filter="time" data-value="7d">Last 7 days</div>
                    <div class="chip" data-filter="time" data-value="30d">Last 30 days</div>
                    <div class="chip" data-filter="time" data-value="90d">Last 90 days</div>
                </div>

                <div class="switch-row">
                    <label class="switch">
                        <input type="checkbox" id="premiumSwitch" checked>
                        <span class="slider"></span>
                    </label>
                    <label for="premiumSwitch" class="switch-label" style="cursor: pointer;">
                        <svg style="width:16px;height:16px;display:inline;vertical-align:middle;margin-right:4px;" viewBox="0 0 24 24" fill="currentColor">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                        Show Premium Prompts
                    </label>
                </div>

                <?php if (!empty($tags_by_type)): ?>
                <div class="groups">
                    <?php foreach ($tags_by_type as $type => $tags): ?>
                    <div class="group">
                        <h3 class="groupTitle"><?php echo isset($tag_labels[$type]) ? $tag_labels[$type] : ucwords(str_replace('_', ' ', $type)); ?></h3>
                        <div class="tagWrap">
                            <?php foreach ($tags as $tag_value): ?>
                            <div class="tag" data-tag="<?php echo htmlspecialchars($tag_value); ?>">
                                <?php echo ucwords(str_replace('-', ' ', $tag_value)); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="gallery-results">
                <div class="gallery" id="gallery"></div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>

    <?php if ($hasPrompts): ?>
    <script>
        var galleryItems = [
            <?php foreach ($prompts as $index => $prompt): 
                $tags = [];
                if (!empty($prompt['all_tags'])) {
                    $tag_pairs = explode('|', $prompt['all_tags']);
                    foreach ($tag_pairs as $pair) {
                        $parts = explode(':', $pair);
                        if (count($parts) === 2) {
                            $tags[] = strtolower(trim($parts[1]));
                        }
                    }
                }
                
                $created = strtotime($prompt['created_at']);
                $now = time();
                $diff = $now - $created;
                if ($diff < 86400) $timeCategory = '24h';
                elseif ($diff < 604800) $timeCategory = '7d';
                elseif ($diff < 2592000) $timeCategory = '30d';
                elseif ($diff < 7776000) $timeCategory = '90d';
                else $timeCategory = 'all';
            ?>
            {
                id: <?php echo $prompt['id']; ?>,
                title: <?php echo json_encode($prompt['title'], JSON_HEX_QUOT | JSON_HEX_TAG); ?>,
                description: <?php echo json_encode($prompt['description'], JSON_HEX_QUOT | JSON_HEX_TAG); ?>,
                image: <?php echo json_encode($prompt['image_url']); ?>,
                likes: "<?php echo $prompt['likes_count']; ?>",
                creator: <?php echo json_encode($prompt['username'] ?? 'Admin'); ?>,
                premium: <?php echo $prompt['is_premium'] ? 'true' : 'false'; ?>,
                tags: <?php echo json_encode($tags); ?>,
                time: "<?php echo $timeCategory; ?>",
                badgeType: <?php echo json_encode($prompt['badge_type']); ?>,
                badgePriority: <?php echo $prompt['badge_priority']; ?>
            }<?php if ($index < count($prompts) - 1) echo ','; ?>
            <?php endforeach; ?>
        ];
    </script>
    <script src="cartoons-gallery.js"></script>
    <?php endif; ?>
</body>
</html>