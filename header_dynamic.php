<?php
/**
 * HEADER DINÂMICO - Carrega configuração da BD
 * 
 * Usage:
 * $page = 'index'; // ou 'prompts', 'music', 'tools', 'resources'
 * include 'header_dynamic.php';
 */

if (!isset($page)) {
    $page = 'index'; // Default
}

// Carregar configuração do header da BD
$db = getDB();
$stmt = $db->prepare("SELECT * FROM page_headers WHERE page_key = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$page]);
$header_config = $stmt->fetch(PDO::FETCH_ASSOC);

// Fallback se não existir na BD
if (!$header_config) {
    $header_config = [
        'logo_text' => 'Aiweb',
        'logo_image_url' => null,
        'nav_items' => json_encode([
            ['label' => 'Home', 'url' => 'index.php', 'page_id' => 'home']
        ]),
        'cta_text' => 'Get Started',
        'cta_url' => 'register.php',
        'cta_style' => 'primary',
        'banner_enabled' => 0,
        'header_bg_color' => '#FFFFFF',
        'header_text_color' => '#111827',
        'is_sticky' => 1,
        'has_blur' => 1
    ];
}

// Parse JSON nav items
$nav_items = json_decode($header_config['nav_items'], true) ?? [];

// Detectar página atual para marcar como ativa
$current_page = $_SERVER['PHP_SELF'];
$current_page = basename($current_page, '.php');
?>

<style>
/* ============================================
   HEADER DINÂMICO STYLES
   ============================================ */
.dynamic-header {
    background: <?php echo $header_config['header_bg_color']; ?>;
    color: <?php echo $header_config['header_text_color']; ?>;
    border-bottom: 1px solid rgba(0,0,0,.06);
    padding: 16px 0;
    <?php if ($header_config['is_sticky']): ?>
    position: sticky;
    top: 0;
    z-index: 1000;
    <?php endif; ?>
    <?php if ($header_config['has_blur']): ?>
    backdrop-filter: blur(10px);
    background: <?php echo $header_config['header_bg_color']; ?>e6; /* 90% opacity */
    <?php endif; ?>
    transition: all 0.2s ease;
}

.header-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.header-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.02em;
}

.header-logo img {
    height: 32px;
    width: auto;
}

.header-nav {
    display: flex;
    gap: 4px;
    align-items: center;
    flex: 1;
    justify-content: center;
}

.nav-item {
    padding: 8px 16px;
    text-decoration: none;
    color: rgba(<?php echo $header_config['header_text_color'] === '#FFFFFF' ? '255,255,255' : '17,24,39'; ?>,.7);
    font-weight: 600;
    font-size: 14px;
    border-radius: 8px;
    transition: all 0.18s ease;
    position: relative;
    white-space: nowrap;
}

.nav-item:hover {
    color: <?php echo $header_config['header_text_color']; ?>;
    background: rgba(0,0,0,.04);
}

.nav-item.active {
    color: <?php echo $header_config['header_text_color']; ?>;
    background: rgba(0,0,0,.08);
}

.nav-item-badge {
    position: absolute;
    top: -4px;
    right: 4px;
    background: #10b981;
    color: white;
    font-size: 9px;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 700;
    letter-spacing: 0.3px;
}

.header-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.header-cta {
    padding: 10px 20px;
    border-radius: 999px;
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.header-cta.primary {
    background: #0B1220;
    color: white;
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}

.header-cta.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,.15);
}

.header-cta.secondary {
    background: transparent;
    color: <?php echo $header_config['header_text_color']; ?>;
    border: 1px solid rgba(0,0,0,.1);
}

.header-cta.secondary:hover {
    background: rgba(0,0,0,.04);
}

.header-cta.outline {
    background: transparent;
    color: <?php echo $header_config['header_text_color']; ?>;
    border: 1px solid currentColor;
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(0,0,0,.08);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.user-avatar:hover {
    transform: scale(1.05);
    background: rgba(0,0,0,.12);
}

/* Banner no topo */
.top-banner {
    background: <?php echo $header_config['banner_bg_color'] ?? '#0B1220'; ?>;
    color: white;
    padding: 10px 0;
    text-align: center;
    font-size: 13px;
    font-weight: 500;
}

.top-banner a {
    color: white;
    text-decoration: underline;
    margin-left: 8px;
    font-weight: 600;
}

.top-banner a:hover {
    opacity: 0.8;
}

/* Mobile Menu Toggle */
.mobile-menu-toggle {
    display: none;
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: <?php echo $header_config['header_text_color']; ?>;
}

@media (max-width: 768px) {
    .header-container {
        padding: 0 20px;
    }
    
    .header-nav {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: <?php echo $header_config['header_bg_color']; ?>;
        flex-direction: column;
        gap: 0;
        padding: 16px;
        border-top: 1px solid rgba(0,0,0,.06);
        box-shadow: 0 8px 24px rgba(0,0,0,.08);
    }
    
    .header-nav.active {
        display: flex;
    }
    
    .nav-item {
        width: 100%;
        text-align: left;
        padding: 12px 16px;
    }
    
    .mobile-menu-toggle {
        display: block;
    }
    
    .header-actions {
        gap: 12px;
    }
    
    .header-cta {
        display: none;
    }
}
</style>

<!-- Top Banner (se ativo) -->
<?php if ($header_config['banner_enabled']): ?>
<div class="top-banner">
    <?php echo htmlspecialchars($header_config['banner_text']); ?>
    <?php if ($header_config['banner_link_text']): ?>
        <a href="<?php echo htmlspecialchars($header_config['banner_link_url']); ?>">
            <?php echo htmlspecialchars($header_config['banner_link_text']); ?>
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Header -->
<header class="dynamic-header">
    <div class="header-container">
        <!-- Logo -->
        <a href="index.php" class="header-logo">
            <?php if ($header_config['logo_image_url']): ?>
                <img src="<?php echo htmlspecialchars($header_config['logo_image_url']); ?>" alt="<?php echo htmlspecialchars($header_config['logo_text']); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($header_config['logo_text']); ?>
            <?php endif; ?>
        </a>
        
        <!-- Navigation -->
        <nav class="header-nav" id="headerNav">
            <?php foreach ($nav_items as $item): ?>
                <a href="<?php echo htmlspecialchars($item['url']); ?>" 
                   class="nav-item <?php echo ($item['page_id'] ?? '') === $current_page ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($item['label']); ?>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="nav-item-badge"><?php echo htmlspecialchars($item['badge']); ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        
        <!-- Actions -->
        <div class="header-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- User Menu -->
                <div class="user-menu">
                    <a href="dashboard" class="nav-item" style="padding: 8px 12px;">Dashboard</a>
                    <a href="profile.php" class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                    </a>
                </div>
            <?php else: ?>
                <!-- Guest Actions -->
                <a href="login.php" class="nav-item" style="padding: 8px 12px;">Sign In</a>
                <a href="<?php echo htmlspecialchars($header_config['cta_url']); ?>" 
                   class="header-cta <?php echo htmlspecialchars($header_config['cta_style']); ?>">
                    <?php echo htmlspecialchars($header_config['cta_text']); ?>
                </a>
            <?php endif; ?>
            
            <!-- Mobile Menu Toggle -->
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
        </div>
    </div>
</header>

<script>
function toggleMobileMenu() {
    const nav = document.getElementById('headerNav');
    nav.classList.toggle('active');
}

// Close mobile menu quando clicar fora
document.addEventListener('click', function(event) {
    const nav = document.getElementById('headerNav');
    const toggle = document.querySelector('.mobile-menu-toggle');
    
    if (!nav.contains(event.target) && !toggle.contains(event.target)) {
        nav.classList.remove('active');
    }
});
</script>