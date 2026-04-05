<?php

namespace App\Core;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Asset Enqueuing Service
 * Handles enqueuing of core styles, scripts, and Vite React Refresh with environment integration.
 * Supports Hybrid Mode: Can load production assets while PHP remains in development mode.
 */
class EnqueueAssets
{
  public const MAIN_JS_HANDLE = 'ecommerce-core-main';
  public const MAIN_CSS_HANDLE = 'ecommerce-core-style';

  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;

    // Inject React Refresh Preamble into <head> BEFORE scripts load
    add_action('wp_head', [$this, 'injectViteReactRefresh'], 1);

    // Standard asset loading in footer
    add_action('wp_enqueue_scripts', [$this, 'loadCoreAssets']);

    // Add type="module" to Vite scripts
    add_filter('script_loader_tag', [$this, 'addTypeAttributeToScripts'], 10, 3);
  }

  /**
   * Determines the current asset loading mode.
   * Priority:
   * 1. CORE_ASSET_MODE (Specific override)
   * 2. WP_ENV (Global setting)
   * 3. 'production' (Fallback)
   * 
   * @return string 'development' or 'production'
   */
  private function getAssetMode(): string
  {
    // 1. Check for specific Core Asset Mode override
    $specificMode = getenv('CORE_ASSET_MODE');
    if ($specificMode) {
      return $specificMode;
    }

    // 2. Fallback to Global WP_ENV constant
    if (defined('WP_ENV')) {
      return WP_ENV;
    }

    // 3. Fallback to Global WP_ENV environment variable
    $globalEnv = getenv('WP_ENV');
    if ($globalEnv) {
      return $globalEnv;
    }

    return 'production';
  }

  /**
   * Injects the Vite React Refresh preamble required for HMR during development.
   */
  public function injectViteReactRefresh(): void
  {
    // Only inject if we are explicitly in development asset mode
    if ($this->getAssetMode() !== 'development') {
      return;
    }

    if (!apply_filters('ecommerce_core_enqueue_assets', true)) {
      return;
    }

    // Read port from Docker environment, fallback to 1090
    $port = getenv('VITE_CORE_PORT') ?: '1090';
    $defaultServerUrl = 'http://localhost:' . $port;
    $vite_url = apply_filters('ecommerce_core_vite_server_url', $defaultServerUrl);

    echo '<script type="module">
            import RefreshRuntime from "' . esc_url($vite_url) . '/@react-refresh"
            RefreshRuntime.injectIntoGlobalHook(window)
            window.$RefreshReg$ = () => {}
            window.$RefreshSig$ = () => (type) => type
            window.__vite_plugin_react_preamble_installed__ = true
        </script>' . "\n";
  }

  public function loadCoreAssets(): void
  {
    // Allow a theme to completely disable core frontend assets if building headless
    if (!apply_filters('ecommerce_core_enqueue_assets', true)) {
      return;
    }

    if ($this->getAssetMode() === 'development') {
      $this->enqueueDevAssets();
    } else {
      $this->enqueueProdAssets();
    }
  }

  private function enqueueDevAssets(): void
  {
    // Read port from Docker environment, fallback to 1090
    $port = getenv('VITE_CORE_PORT') ?: '1090';
    $defaultServerUrl = 'http://localhost:' . $port;
    $devServerUrl = apply_filters('ecommerce_core_vite_server_url', $defaultServerUrl);

    $devVersion = time();

    // The vite client script
    wp_enqueue_script('vite-client', $devServerUrl . '/@vite/client', [], $devVersion, ['strategy' => 'defer', 'in_footer' => true]);

    // The main JS entry point
    wp_enqueue_script(self::MAIN_JS_HANDLE, $devServerUrl . '/js/main.ts', ['vite-client'], $devVersion, ['strategy' => 'defer', 'in_footer' => true]);
  }

  private function enqueueProdAssets(): void
  {
    $manifestPath = ECOMMERCE_CORE_DIR . 'assets/dist/.vite/manifest.json';

    if (!file_exists($manifestPath)) {
      // Only log critical error if we expected to find it but didn't
      $this->logger->critical('EnqueueAssets: Production manifest.json not found.', [
        'path' => $manifestPath,
        'mode' => $this->getAssetMode()
      ]);
      return;
    }

    $manifestContent = file_get_contents($manifestPath);
    $manifest = json_decode($manifestContent, true);

    if (!$manifest) {
      $this->logger->error('EnqueueAssets: Failed to decode manifest.json.', [
        'json_error' => json_last_error_msg()
      ]);
      return;
    }

    $distUri = ECOMMERCE_CORE_URL . 'assets/dist';

    // 1. Enqueue Main JavaScript
    $jsEntryKey = 'js/main.ts';
    if (isset($manifest[$jsEntryKey]) && isset($manifest[$jsEntryKey]['file'])) {
      wp_enqueue_script(self::MAIN_JS_HANDLE, $distUri . '/' . $manifest[$jsEntryKey]['file'], [], null, ['strategy' => 'defer', 'in_footer' => true]);
    } else {
      $this->logger->warning('EnqueueAssets: Main JS entry point missing in manifest.', ['key' => $jsEntryKey]);
    }

    // 2. Enqueue Main CSS
    $cssEntryKey = 'style.css';
    if (isset($manifest[$cssEntryKey]) && isset($manifest[$cssEntryKey]['file'])) {
      wp_enqueue_style(self::MAIN_CSS_HANDLE, $distUri . '/' . $manifest[$cssEntryKey]['file'], [], null);
    }
  }

  public function addTypeAttributeToScripts(string $tag, string $handle, string $src): string
  {
    $module_handles = ['vite-client', self::MAIN_JS_HANDLE, 'client-theme-main']; // Added client-theme-main here for safety
    if (in_array($handle, $module_handles, true)) {
      return str_replace('<script ', '<script type="module" ', $tag);
    }
    return $tag;
  }
}
