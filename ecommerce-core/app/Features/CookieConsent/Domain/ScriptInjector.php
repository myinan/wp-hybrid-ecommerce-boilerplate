<?php

namespace App\Features\CookieConsent\Domain;

use App\Shared\Logger\LoggerInterface;

/**
 * Service to register and output tracking scripts with consent attributes.
 * Prevents scripts from running until the JS Gatekeeper activates them.
 */
class ScriptInjector
{
  private LoggerInterface $logger;

  public function __construct(LoggerInterface $logger)
  {
    $this->logger = $logger;
    add_action('wp_head', [$this, 'printHeadScripts'], 20);
    add_action('wp_footer', [$this, 'printFooterScripts'], 20);
  }

  /**
   * Reads specific tool settings from ACF Options and prepares the scripts.
   */
  private function getConfiguredScripts(): array
  {
    if (!function_exists('get_field')) return [];

    $scripts = [];

    // =========================================================================
    // 1. ANALYTICS CATEGORY: Google Analytics 4 (with Consent Mode v2)
    // =========================================================================
    $gaId = get_field('cookie_consent_ga_id', 'option');
    if ($gaId) {
      $scripts[] = [
        'placement' => 'head',
        'category'  => 'analytics',
        'html'      => "
          <script async src='https://www.googletagmanager.com/gtag/js?id={$gaId}'></script>
          <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}

            // 1. Set default consent to 'granted' 
            // Since this script ONLY runs AFTER the user clicks accept in our theme,
            // we can safely initialize with 'granted' state.
            gtag('consent', 'default', {
              'ad_storage': 'granted',
              'ad_user_data': 'granted',
              'ad_personalization': 'granted',
              'analytics_storage': 'granted',
              'wait_for_update': 500
            });

            gtag('js', new Date());
            gtag('config', '{$gaId}');
          </script>
        "
      ];
    }

    // =========================================================================
    // 2. MARKETING CATEGORY: Meta Pixel
    // =========================================================================
    $pixelId = get_field('cookie_consent_pixel_id', 'option');
    if ($pixelId) {
      $scripts[] = [
        'placement' => 'head',
        'category'  => 'marketing',
        'html'      => "
          <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '{$pixelId}');
            fbq('track', 'PageView');
          </script>
        "
      ];
    }

    // Allow client themes to inject extra scripts (e.g. LinkedIn, Pinterest)
    // Structure: [['placement' => 'head'|'footer', 'category' => 'marketing'|'analytics', 'html' => '<script>...</script>']]
    return apply_filters('ecommerce_core_cookie_consent_scripts', $scripts);
  }

  /**
   * Helper to convert standard <script> tags into 'masqueraded' tags.
   */
  private function masqueradeScriptHtml(string $html, string $category): string
  {
    if (empty($html)) return '';

    // Replaces <script> with <script type='text/plain' data-cookiecategory='...'>
    $masked = preg_replace(
      '/<script(.*?)>/i',
      '<script$1 type="text/plain" data-cookiecategory="' . esc_attr($category) . '">',
      $html
    );

    return $masked;
  }

  public function printHeadScripts(): void
  {
    $scripts = $this->getConfiguredScripts();
    foreach ($scripts as $script) {
      if ($script['placement'] === 'head') {
        echo $this->masqueradeScriptHtml($script['html'], $script['category']);
      }
    }
  }

  public function printFooterScripts(): void
  {
    $scripts = $this->getConfiguredScripts();
    foreach ($scripts as $script) {
      if ($script['placement'] === 'footer') {
        echo $this->masqueradeScriptHtml($script['html'], $script['category']);
      }
    }
  }
}
