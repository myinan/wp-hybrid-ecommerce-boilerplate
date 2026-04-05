<?php

namespace ClientTheme\Core;

class EnqueueAssets
{
  private $logger;

  public function __construct($logger)
  {
    $this->logger = $logger;
    add_action('wp_enqueue_scripts', [$this, 'loadThemeAssets'], 30);
  }

  public function loadThemeAssets(): void
  {
    $mode = getenv('THEME_ASSET_MODE') ?: 'production';
    $port = getenv('VITE_THEME_PORT') ?: '1091';

    // 1. Development Mode (Vite Server)
    if ($mode === 'development') {
      wp_enqueue_script(
        'client-theme-main',
        "http://localhost:{$port}/js/main.ts",
        ['ecommerce-core-main'],
        null,
        ['strategy' => 'defer', 'in_footer' => true]
      );
      return;
    }

    // 2. Production Mode (Manifest)
    $manifestPath = get_stylesheet_directory() . '/assets/dist/.vite/manifest.json';
    if (file_exists($manifestPath)) {
      $manifest = json_decode(file_get_contents($manifestPath), true);

      // Enqueue JS
      $jsFile = $manifest['js/main.ts']['file'] ?? '';
      wp_enqueue_script('client-theme-main', get_stylesheet_directory_uri() . '/assets/dist/' . $jsFile, ['ecommerce-core-main'], null, ['strategy' => 'defer', 'in_footer' => true]);

      // Enqueue CSS
      if (isset($manifest['style.css']['file'])) {
        wp_enqueue_style(
          'client-theme-style',
          get_stylesheet_directory_uri() . '/assets/dist/' . $manifest['style.css']['file'],
          [],
          null
        );
      }
    } else {
      $this->logger->error('ClientTheme: Production manifest not found at ' . $manifestPath);
    }
  }
}
