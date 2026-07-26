<?php
// Carregar configurações editáveis
if (!function_exists('getHeaderConfig')) {
    if (file_exists(__DIR__ . '/config_helper.php')) {
        require_once __DIR__ . '/config_helper.php';
    }
}

// Detectar se estamos em /dashboard/ ou na raiz
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$is_in_dashboard = ($current_dir === 'dashboard' || $current_dir === 'admin');

// Definir caminho base correto
if ($is_in_dashboard) {
    $base_path = '..'; // Estamos em /dashboard/, voltar para raiz
} else {
    $base_path = '.'; // Já estamos na raiz
}

// Tentar carregar config, senão usar fallback
$header_config = function_exists('getHeaderConfig') ? getHeaderConfig() : null;

// Defaults completos
$default_header_config = [
    'logo_text' => 'Aiweb Prompts',
    'logo_path' => 'logo.png',
    'nav_items' => [
        ['label' => 'Home', 'url' => 'index.php', 'page' => 'home'],
        ['label' => 'Photo Art', 'url' => 'photo-art.php', 'page' => 'photo-art'],
        ['label' => 'Cartoons', 'url' => 'cartoons.php', 'page' => 'cartoons'],
        ['label' => 'Ilustration', 'url' => 'ilustration.php', 'page' => 'ilustration'],
        ['label' => 'Digital Art', 'url' => 'digital-art.php', 'page' => 'digital-art'],
        ['label' => 'Logo Art', 'url' => 'logo-art.php', 'page' => 'logos-art'],
        ['label' => 'AD-Creative', 'url' => 'ad-creative.php', 'page' => 'ad-creative'],
        ['label' => 'Videos', 'url' => 'videos.php', 'page' => 'videos']
    ],
    'cta_text' => 'Submit Prompt',
    'cta_url' => 'submit.php',
    'top_bar' => [
        'enabled' => true,
        'text' => '✨ Vixal.art - Create manga, manhwa & comics in seconds.',
        'sponsor_text' => 'SPONSORED',
        'ad_text' => 'Advertise here',
        'ad_url' => '#'
    ]
];

// Se config não existir OU nav_items estiver vazio, usar defaults completos
if (empty($header_config) || empty($header_config['nav_items'])) {
    $header_config = $default_header_config;
} else {
    // Merge com defaults para garantir que todos os campos existem
    $header_config = array_merge($default_header_config, $header_config);
    if (empty($header_config['top_bar'])) {
        $header_config['top_bar'] = $default_header_config['top_bar'];
    }
}

// Ensure config is loaded for auth functions
if (!function_exists('isLoggedIn')) {
    if (file_exists(__DIR__ . '/config.php')) {
        require_once __DIR__ . '/config.php';
    } else {
        // Fallback functions if config not loaded
        function isLoggedIn() { return false; }
        function isAdmin() { return false; }
        function getCurrentUser() { return null; }
        if (!defined('BASE_URL')) {
            define('BASE_URL', '');
        }
    }
}
?>
<!-- Top Ad Bar -->
<?php if (!empty($header_config['top_bar']['enabled'])): ?>
<div class="topbar">
    <span><?php echo htmlspecialchars($header_config['top_bar']['text']); ?></span>
    <span style="margin: 0 12px;"><?php echo htmlspecialchars($header_config['top_bar']['sponsor_text']); ?></span>
    <a href="<?php echo htmlspecialchars($header_config['top_bar']['ad_url']); ?>" style="color: #00d4ff; text-decoration: none;">
        <?php echo htmlspecialchars($header_config['top_bar']['ad_text']); ?>
    </a>
</div>
<?php endif; ?>

<!-- Header Pill -->
<div class="container">
    <header class="header-pill">
        <a href="<?php echo defined('BASE_URL') ? BASE_URL . '/' : ''; ?>index.php" class="logo">
            <img src="<?php echo htmlspecialchars($header_config['logo_path']); ?>" 
                 alt="<?php echo htmlspecialchars($header_config['logo_text']); ?>" 
                 class="logo-img" 
                 style="height: 32px !important; width: auto !important; max-width: 180px !important; object-fit: contain !important;"
                 onerror="this.src='assets/images/logo.png'; this.onerror=function(){this.src='assets/images/logo.svg'};">
        </a>
        <nav class="nav" id="mainNav">
            <?php foreach ($header_config['nav_items'] as $item): ?>
                <a href="<?php echo defined('BASE_URL') ? BASE_URL . '/' : ''; ?><?php echo htmlspecialchars($item['url']); ?>" 
                   class="nav-link <?php echo ($page ?? '') == $item['page'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($item['label']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="header-right">
            <a href="<?php echo htmlspecialchars($header_config['cta_url']); ?>" class="cta">
                <?php echo htmlspecialchars($header_config['cta_text']); ?>
            </a>
            
            <?php if (isLoggedIn()): ?>
                <!-- User logado - mostrar avatar -->
                <div class="user-menu">
                    <button class="user-avatar" id="userMenuBtn">
                        <?php if (getCurrentUser()['avatar']): ?>
                            <img src="<?php echo getCurrentUser()['avatar']; ?>" alt="<?php echo getCurrentUser()['username']; ?>">
                        <?php else: ?>
                            <div class="avatar-placeholder"><?php echo strtoupper(substr(getCurrentUser()['username'], 0, 1)); ?></div>
                        <?php endif; ?>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars(getCurrentUser()['full_name'] ?: getCurrentUser()['username']); ?></div>
                                <div class="user-email"><?php echo htmlspecialchars(getCurrentUser()['email']); ?></div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <?php if (isAdmin()): ?>
                            <a href="<?php echo $base_path; ?>/dashboard/" class="dropdown-item">
                                <span>📊</span> Dashboard
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo $base_path; ?>/profile.php" class="dropdown-item">
                            <span>👤</span> My Profile
                        </a>
                        <a href="<?php echo $base_path; ?>/my_prompts.php" class="dropdown-item">
                            <span>🎨</span> My Prompts
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo $base_path; ?>/logout.php" class="dropdown-item logout">
                            <span>🚪</span> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- User NÃO logado - mostrar ícone de user genérico -->
                <div class="user-menu">
                    <button class="user-avatar" id="guestMenuBtn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </button>
                    <div class="user-dropdown" id="guestDropdown">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-name">Welcome!</div>
                                <div class="user-email">Join Aiweb Prompts</div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo $base_path; ?>/login.php" class="dropdown-item">
                            <span>🔐</span> Sign In
                        </a>
                        <a href="<?php echo $base_path; ?>/register.php" class="dropdown-item">
                            <span>✨</span> Create Account
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <button class="menu-btn" id="menu-btn">☰</button>
        </div>
    </header>
</div>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay">
    <div class="mobile-menu">
        <div class="mobile-menu-header">
            <?php 
            $logoPath = file_exists('assets/images/logo.png') ? 'assets/images/logo.png' : 'assets/images/logo.svg';
            ?>
            <img src="<?php echo $logoPath; ?>" alt="<?php echo htmlspecialchars($header_config['logo_text']); ?>" style="width: 36px; height: 36px; object-fit: contain;">
            <button class="close-menu" id="closeMenu">✕</button>
        </div>
        <nav class="mobile-nav">
            <?php foreach ($header_config['nav_items'] as $item): ?>
                <a href="<?php echo defined('BASE_URL') ? BASE_URL . '/' : ''; ?><?php echo htmlspecialchars($item['url']); ?>" class="mobile-nav-link">
                    <?php echo htmlspecialchars($item['label']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        
        <!-- Botões Premium no Menu Mobile -->
        <div class="mobile-premium-actions">
            <a href="membership.php" class="mobile-btn-premium">✨ Join as a Member</a>
            <a href="premium.php" class="mobile-btn-explore">Explore Premium</a>
        </div>
        
        <a href="<?php echo htmlspecialchars($header_config['cta_url']); ?>" class="mobile-cta">
            <?php echo htmlspecialchars($header_config['cta_text']); ?>
        </a>
    </div>
</div>

<style>
/* Mobile Menu Styles */
.mobile-menu-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.8);
    z-index: 9999;
    display: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.mobile-menu-overlay.active {
    display: block;
    opacity: 1;
}

.mobile-menu {
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 280px;
    background: white;
    padding: 20px;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    overflow-y: auto;
}

.mobile-menu-overlay.active .mobile-menu {
    transform: translateX(0);
}

.mobile-menu-header {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e0e8f0;
    margin-bottom: 20px;
    font-size: 15px;
}

.mobile-menu-header img {
    flex-shrink: 0;
}

.close-menu {
    margin-left: auto;
    background: none;
    border: none;
    font-size: 28px;
    color: #405068;
    cursor: pointer;
    padding: 4px 8px;
    line-height: 1;
}

.mobile-nav {
    display: flex;
    flex-direction: column;
    gap: 4px;
    text-align: center;
}

.mobile-nav-link {
    color: #405068;
    text-decoration: none;
    font-size: 16px;
    font-weight: 500;
    padding: 12px 16px;
    border-radius: 8px;
    transition: all 0.2s ease;
    text-align: center;
}

.mobile-nav-link:hover {
    background: #f7fafc;
    color: #081028;
}

.mobile-premium-actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 24px;
    padding-top: 24px;
    border-top: 1px solid #e0e8f0;
}

.mobile-btn-premium {
    background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
    color: white;
    padding: 14px 28px;
    border-radius: 9999px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    text-align: center;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    transition: all 0.2s ease;
    display: block;
}

.mobile-btn-premium:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
}

.mobile-btn-explore {
    background: rgba(11, 18, 32, 0.08);
    color: #0b1220;
    padding: 14px 28px;
    border-radius: 9999px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    text-align: center;
    border: 1px solid rgba(11, 18, 32, 0.12);
    transition: all 0.2s ease;
    display: block;
}

.mobile-btn-explore:hover {
    background: rgba(11, 18, 32, 0.12);
    transform: translateY(-2px);
}

.mobile-cta {
    width: 100%;
    background: #0e172b;
    color: #fff;
    border: 0;
    border-radius: 9999px;
    padding: 14px 20px;
    font-weight: 650;
    font-size: 14px;
    cursor: pointer;
    margin-top: 20px;
    transition: all 0.2s ease;
    text-decoration: none;
    display: block;
    text-align: center;
}

.mobile-cta:hover {
    background: #050a15;
}

/* User Menu Styles */
.user-menu {
    position: relative;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid #e0e8f0;
    background: #f7fafc;
    cursor: pointer;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    color: #64748b;
}

.user-avatar:hover {
    border-color: #0b1220;
    transform: scale(1.05);
    color: #0b1220;
}

.user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-placeholder {
    font-size: 16px;
    font-weight: 700;
    color: #0b1220;
}

.user-dropdown {
    position: absolute;
    top: calc(100% + 12px);
    right: 0;
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    min-width: 240px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.2s ease;
    z-index: 1000;
}

.user-dropdown.active {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    padding: 16px;
}

.user-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.user-name {
    font-size: 14px;
    font-weight: 650;
    color: #0b1220;
}

.user-email {
    font-size: 12px;
    color: #64748b;
}

.dropdown-divider {
    height: 1px;
    background: #e0e8f0;
    margin: 8px 0;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: #0b1220;
    text-decoration: none;
    font-size: 14px;
    transition: background 0.2s ease;
}

.dropdown-item:hover {
    background: #f7fafc;
}

.dropdown-item.logout {
    color: #ef4444;
}

.dropdown-item.logout:hover {
    background: #fee;
}

.btn-login {
    padding: 10px 20px;
    border-radius: 9999px;
    font-size: 14px;
    font-weight: 650;
    color: #0b1220;
    text-decoration: none;
    border: 1px solid #e0e8f0;
    transition: all 0.2s ease;
    display: inline-block;
}

.btn-login:hover {
    background: #f7fafc;
    border-color: #0b1220;
}
</style>

<script>
// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', function() {
    const menuBtn = document.getElementById('menu-btn');
    const closeBtn = document.getElementById('closeMenu');
    const overlay = document.getElementById('mobileMenuOverlay');
    
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close on overlay click
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    
    // User Menu Dropdown
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    const guestMenuBtn = document.getElementById('guestMenuBtn');
    const guestDropdown = document.getElementById('guestDropdown');
    
    // Logged in user menu
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('active');
        });
        
        document.addEventListener('click', function(e) {
            if (!userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.remove('active');
            }
        });
    }
    
    // Guest user menu
    if (guestMenuBtn && guestDropdown) {
        guestMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            guestDropdown.classList.toggle('active');
        });
        
        document.addEventListener('click', function(e) {
            if (!guestMenuBtn.contains(e.target) && !guestDropdown.contains(e.target)) {
                guestDropdown.classList.remove('active');
            }
        });
    }
});
</script>