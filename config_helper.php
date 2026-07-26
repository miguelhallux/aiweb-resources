<?php
/**
 * Helper para carregar configurações do Header & Footer
 * Deve ser incluído no topo do header.php e footer.php
 */

function getHeaderFooterConfig() {
    $config_file = __DIR__ . '/config/header_footer_config.json';
    
    // Default config caso o arquivo não exista
    $default_config = [
        'header' => [
            'logo_text' => 'Aiweb Prompts',
            'logo_path' => 'logo.png',
            'nav_items' => [
                ['label' => 'Home', 'url' => 'index.php', 'page' => 'home'],
                ['label' => 'Photo Art', 'url' => 'photo-art.php', 'page' => 'photo-art'],
                ['label' => 'Cartoons', 'url' => 'cartoons.php', 'page' => 'cartoons']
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
        ],
        'footer' => [
            'logo_text' => 'Aiweb.pt',
            'logo_path' => 'assets/images/logo_white.png',
            'tagline' => 'Discover, share, and create amazing AI prompts for images and videos.',
            'social_links' => [
                ['name' => 'Twitter', 'url' => '#', 'icon' => 'twitter'],
                ['name' => 'Instagram', 'url' => '#', 'icon' => 'instagram']
            ],
            'copyright' => '© 2025 Aiweb.pt. All rights reserved.'
        ]
    ];
    
    if (file_exists($config_file)) {
        $config = json_decode(file_get_contents($config_file), true);
        return $config ?: $default_config;
    }
    
    return $default_config;
}

// Função para obter configurações específicas
function getHeaderConfig() {
    $config = getHeaderFooterConfig();
    return $config['header'] ?? [];
}

function getFooterConfig() {
    $config = getHeaderFooterConfig();
    return $config['footer'] ?? [];
}
?>