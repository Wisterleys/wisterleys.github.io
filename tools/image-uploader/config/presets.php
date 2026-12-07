<?php
declare(strict_types=1);

return [
    'limits' => [
        'max_file_bytes' => 10 * 1024 * 1024, // 10 MB
        'max_pixels' => 25_000_000,           // 25 megapixels
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
    ],
    'output_base_dir' => '/data/img',
    'allowed_hosts' => [
        '127.0.0.1:8081',
        'localhost:8081',
    ],
    'allowed_origins' => [
        'http://127.0.0.1:8081',
        'http://localhost:8081',
    ],
    'presets' => [
        'profile_avatar' => [
            'id' => 'profile_avatar',
            'enabled' => true,
            'name' => 'Avatar de Perfil (Sidebar)',
            'description' => 'Foto circular exibida na barra lateral desktop e no drawer mobile (exibição 96×96 CSS px, salva em 320×320 para telas de alta densidade).',
            'repo_path' => 'assets/img/profile/avatar.webp',
            'relative_output' => 'profile/avatar.webp',
            'width' => 320,
            'height' => 320,
            'aspect_ratio' => 1.0,
            'aspect_label' => '1:1',
            'format' => 'webp',
            'quality' => 82,
        ],
        'site_favicon' => [
            'id' => 'site_favicon',
            'enabled' => true,
            'name' => 'Favicon do Site',
            'description' => 'Ícone exibido na aba do navegador e nos favoritos.',
            'repo_path' => 'assets/img/profile/favicon.png',
            'relative_output' => 'profile/favicon.png',
            'width' => 64,
            'height' => 64,
            'aspect_ratio' => 1.0,
            'aspect_label' => '1:1',
            'format' => 'png',
            'quality' => 9, // compressão PNG (0-9)
        ],
        'apple_touch_icon' => [
            'id' => 'apple_touch_icon',
            'enabled' => true,
            'name' => 'Apple Touch Icon',
            'description' => 'Ícone de atalho para dispositivos iOS e Android.',
            'repo_path' => 'assets/img/profile/apple-touch-icon.png',
            'relative_output' => 'profile/apple-touch-icon.png',
            'width' => 180,
            'height' => 180,
            'aspect_ratio' => 1.0,
            'aspect_label' => '1:1',
            'format' => 'png',
            'quality' => 9,
        ],

        // Presets futuros documentados — permanecem desabilitados até homologação
        'project_cover' => [
            'id' => 'project_cover',
            'enabled' => false,
            'name' => 'Capa de Projeto (Futuro)',
            'description' => 'Desabilitado até a etapa de Projetos.',
            'repo_path' => 'assets/img/projects/project-cover.webp',
            'relative_output' => 'projects/project-cover.webp',
            'width' => 1280,
            'height' => 720,
            'aspect_ratio' => 16 / 9,
            'aspect_label' => '16:9',
            'format' => 'webp',
            'quality' => 82,
        ],
        'og_social' => [
            'id' => 'og_social',
            'enabled' => false,
            'name' => 'Compartilhamento Social / Open Graph (Futuro)',
            'description' => 'Desabilitado até a definição de og:image.',
            'repo_path' => 'assets/img/social/og-cover.png',
            'relative_output' => 'social/og-cover.png',
            'width' => 1200,
            'height' => 630,
            'aspect_ratio' => 1200 / 630,
            'aspect_label' => '1.91:1',
            'format' => 'png',
            'quality' => 9,
        ],
    ],
];
