<?php
// Carregar configurações editáveis
if (!function_exists('getFooterConfig')) {
    if (file_exists(__DIR__ . '/config_helper.php')) {
        require_once __DIR__ . '/config_helper.php';
    }
}

// Tentar carregar config, senão usar fallback
$footer_config = function_exists('getFooterConfig') ? getFooterConfig() : null;

// Fallback caso não exista config
if (empty($footer_config)) {
    $footer_config = [
        'logo_text' => 'Aiweb.pt',
        'logo_path' => 'assets/images/logo_white.png',
        'tagline' => 'Discover, share, and create amazing AI prompts for images and videos.',
        'social_links' => [
            ['name' => 'Twitter', 'url' => '#', 'icon' => 'twitter'],
            ['name' => 'Instagram', 'url' => '#', 'icon' => 'instagram'],
            ['name' => 'LinkedIn', 'url' => '#', 'icon' => 'linkedin'],
            ['name' => 'Discord', 'url' => '#', 'icon' => 'discord']
        ],
        'columns' => [
            [
                'title' => 'Features',
                'links' => [
                    ['label' => 'Photo Art Prompts', 'url' => 'photo-art.php'],
                    ['label' => 'Cartoon Prompts', 'url' => 'cartoons.php'],
                    ['label' => 'Ilustration', 'url' => 'ilustration.php'],
                    ['label' => 'Digital Art', 'url' => 'digital-art.php'],
                    ['label' => 'Logo Art', 'url' => 'logo-art.php'],
                    ['label' => 'Video Prompts', 'url' => 'videos.php']
                ]
            ],
            [
                'title' => 'Tools',
                'links' => [
                    ['label' => 'Background Remover', 'url' => 'https://picsart.com/background-remover/', 'external' => true],
                    ['label' => 'Image Enhancer', 'url' => 'https://picsart.com/ai-image-enhancer/', 'external' => true]
                ]
            ],
            [
                'title' => 'Resources',
                'links' => [
                    ['label' => 'Blog', 'url' => '#'],
                    ['label' => 'Community', 'url' => '#'],
                    ['label' => 'Tutorials', 'url' => '#'],
                    ['label' => 'FAQ', 'url' => 'faq.php'],
                    ['label' => 'Help Center', 'url' => '#']
                ]
            ],
            [
                'title' => 'Company',
                'links' => [
                    ['label' => 'About Us', 'url' => '#'],
                    ['label' => 'Contact', 'url' => '#'],
                    ['label' => 'Careers', 'url' => '#'],
                    ['label' => 'Privacy Policy', 'url' => 'privacy-policy.php'],
                    ['label' => 'Terms of Service', 'url' => 'terms-of-service.php']
                ]
            ]
        ],
        'copyright' => '© 2025 Aiweb.pt. All rights reserved.',
        'bottom_links' => [
            ['label' => 'Privacy', 'url' => 'privacy-policy.php'],
            ['label' => 'Terms', 'url' => 'terms-of-service.php'],
            ['label' => 'Cookies', 'url' => '#']
        ]
    ];
}

// Função helper para SVG icons
function getSocialIconSVG($icon) {
    $icons = [
        'twitter' => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
        'instagram' => '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>',
        'linkedin' => '<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
        'discord' => '<path d="M20.317 4.37a19.791 19.791 0 00-4.885-1.515.074.074 0 00-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 00-5.487 0 12.64 12.64 0 00-.617-1.25.077.077 0 00-.079-.037A19.736 19.736 0 003.677 4.37a.07.07 0 00-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 00.031.057 19.9 19.9 0 005.993 3.03.078.078 0 00.084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 00-.041-.106 13.107 13.107 0 01-1.872-.892.077.077 0 01-.008-.128 10.2 10.2 0 00.372-.292.074.074 0 01.077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 01.078.01c.12.098.246.198.373.292a.077.077 0 01-.006.127 12.299 12.299 0 01-1.873.892.077.077 0 00-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 00.084.028 19.839 19.839 0 006.002-3.03.077.077 0 00.032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 00-.031-.03zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/>',
        'facebook' => '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>',
        'youtube' => '<path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>',
        'tiktok' => '<path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/>',
        'pinterest' => '<path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.401.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.354-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.607 0 11.985-5.365 11.985-11.987C23.97 5.39 18.592.026 11.985.026L12.017 0z"/>'
    ];
    
    return $icons[$icon] ?? $icons['twitter']; // fallback para twitter
}
?>
<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Logo and Description Column -->
            <div class="footer-col footer-brand">
                <div class="footer-logo">
                    <img src="<?php echo htmlspecialchars($footer_config['logo_path']); ?>" 
                         alt="<?php echo htmlspecialchars($footer_config['logo_text']); ?>" 
                         class="footer-logo-img">
                    <span class="footer-logo-text"><?php echo htmlspecialchars($footer_config['logo_text']); ?></span>
                </div>
                <p class="footer-tagline"><?php echo htmlspecialchars($footer_config['tagline']); ?></p>
                <div class="footer-social">
                    <?php foreach ($footer_config['social_links'] as $social): ?>
                        <a href="<?php echo htmlspecialchars($social['url']); ?>" 
                           class="social-link" 
                           aria-label="<?php echo htmlspecialchars($social['name']); ?>"
                           <?php echo (!empty($social['external']) || strpos($social['url'], 'http') === 0) ? 'target="_blank" rel="noopener"' : ''; ?>>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                <?php echo getSocialIconSVG($social['icon']); ?>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Dynamic Footer Columns -->
            <?php foreach ($footer_config['columns'] as $column): ?>
            <div class="footer-col">
                <h4 class="footer-col-title"><?php echo htmlspecialchars($column['title']); ?></h4>
                <ul class="footer-links">
                    <?php foreach ($column['links'] as $link): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($link['url']); ?>"
                           <?php echo (!empty($link['external']) || strpos($link['url'], 'http') === 0) ? 'target="_blank" rel="noopener"' : ''; ?>>
                            <?php echo htmlspecialchars($link['label']); ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <p class="footer-copyright"><?php echo htmlspecialchars($footer_config['copyright']); ?></p>
            <div class="footer-bottom-links">
                <?php foreach ($footer_config['bottom_links'] as $link): ?>
                    <a href="<?php echo htmlspecialchars($link['url']); ?>">
                        <?php echo htmlspecialchars($link['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</footer>

<style>
/* Footer Styles */
.footer {
    background: #0b1220;
    color: #e2e8f0;
    padding: 60px 0 30px;
    margin-top: 80px;
}

.footer-container {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 28px;
}

.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
    gap: 48px;
    margin-bottom: 48px;
}

.footer-brand {
    max-width: 320px;
}

.footer-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.footer-logo-img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.footer-logo-text {
    font-size: 20px;
    font-weight: 800;
    color: white;
}

.footer-tagline {
    font-size: 14px;
    line-height: 1.6;
    color: #94a3b8;
    margin: 0 0 24px;
}

.footer-social {
    display: flex;
    gap: 12px;
}

.social-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    color: #94a3b8;
    transition: all 0.2s ease;
}

.social-link:hover {
    background: #fee685;
    color: #0b1220;
    transform: translateY(-2px);
}

.footer-col-title {
    font-size: 14px;
    font-weight: 700;
    color: white;
    margin: 0 0 16px;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.footer-links {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.footer-links a {
    font-size: 14px;
    color: #94a3b8;
    text-decoration: none;
    transition: color 0.2s ease;
}

.footer-links a:hover {
    color: white;
}

.footer-bottom {
    padding-top: 32px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.footer-copyright {
    margin: 0;
    font-size: 14px;
    color: #64748b;
}

.footer-bottom-links {
    display: flex;
    gap: 24px;
}

.footer-bottom-links a {
    font-size: 14px;
    color: #64748b;
    text-decoration: none;
    transition: color 0.2s ease;
}

.footer-bottom-links a:hover {
    color: white;
}

@media (max-width: 1024px) {
    .footer-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    
    .footer-brand {
        grid-column: 1 / -1;
        max-width: 100%;
    }
}

@media (max-width: 768px) {
    .footer {
        padding: 40px 0 20px;
    }
    
    .footer-grid {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    
    .footer-bottom {
        flex-direction: column;
        gap: 16px;
        text-align: center;
    }
}
</style>