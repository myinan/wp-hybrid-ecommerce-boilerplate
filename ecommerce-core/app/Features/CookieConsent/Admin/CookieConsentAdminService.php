<?php

namespace App\Features\CookieConsent\Admin;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles ACF Field registrations for Cookie Consent Settings.
 */
class CookieConsentAdminService
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerOptionsPage']);
    add_action('acf/init', [$this, 'registerFields']);
  }

  public function registerOptionsPage(): void
  {
    if (function_exists('acf_add_options_page')) {
      acf_add_options_page([
        'page_title' => 'Çerez Yönetimi & Scriptler',
        'menu_title' => 'Çerez Yönetimi',
        'menu_slug'  => 'theme-cookie-consent',
        'capability' => 'manage_cookie_consent',
        'redirect'   => false,
        'icon_url'   => 'dashicons-shield',
        'position'   => 3.2,
      ]);
    }
  }

  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();

    // --- Banner Text Fields (Translatable) ---
    $textFields = [
      [
        'key' => 'field_cookie_banner_text',
        'label' => 'Banner Metni (Varsayılan)',
        'name' => 'cookie_banner_text',
        'type' => 'textarea',
        'rows' => 2,
        'default_value' => 'Sitemizde en iyi deneyimi sunabilmek için çerezleri kullanıyoruz.',
        'required' => 1,
      ]
    ];

    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $textFields[] = [
        'key' => 'field_cookie_banner_text_' . $langCode,
        'label' => 'Banner Metni (' . $langName . ')',
        'name' => 'cookie_banner_text_' . $langCode,
        'type' => 'textarea',
        'rows' => 2,
        'required' => 0,
      ];
    }

    $fields = [
      // =====================================================================
      // TAB 1: ANALYTICS (Analitik)
      // =====================================================================
      [
        'key' => 'tab_cookie_analytics',
        'label' => 'Analitik',
        'type' => 'tab',
      ],
      [
        'key' => 'msg_cookie_analytics_info',
        'label' => 'Analitik Araçları',
        'type' => 'message',
        'message' => 'Bu bölümde yapılandırılan araçlar, kullanıcı <strong>"Analitik"</strong> kategorisine izin verdiğinde çalışacaktır.'
      ],
      [
        'key' => 'field_cookie_consent_ga_id',
        'label' => 'Google Analytics 4 (Measurement ID)',
        'name' => 'cookie_consent_ga_id',
        'type' => 'text',
        'placeholder' => 'G-XXXXXXXXXX',
        'instructions' => 'ID girildiğinde GA4 kodu otomatik olarak maskelenmiş şekilde sayfaya eklenir.',
      ],

      // =====================================================================
      // TAB 2: MARKETING (Pazarlama)
      // =====================================================================
      [
        'key' => 'tab_cookie_marketing',
        'label' => 'Pazarlama',
        'type' => 'tab',
      ],
      [
        'key' => 'msg_cookie_marketing_info',
        'label' => 'Pazarlama Araçları',
        'type' => 'message',
        'message' => 'Bu bölümde yapılandırılan araçlar, kullanıcı <strong>"Pazarlama"</strong> kategorisine izin verdiğinde çalışacaktır.'
      ],
      [
        'key' => 'field_cookie_consent_pixel_id',
        'label' => 'Meta Pixel ID',
        'name' => 'cookie_consent_pixel_id',
        'type' => 'text',
        'placeholder' => '1234567890',
        'instructions' => 'ID girildiğinde Pixel kodu otomatik olarak maskelenmiş şekilde sayfaya eklenir.',
      ],

      // =====================================================================
      // TAB 3: BANNER CONTENT
      // =====================================================================
      [
        'key' => 'tab_cookie_banner_content',
        'label' => 'Banner İçeriği',
        'type' => 'tab',
      ],
      ...$textFields,
      [
        'key' => 'field_cookie_policy_page',
        'label' => 'Çerez Politikası Sayfası',
        'name' => 'cookie_policy_page_link',
        'type' => 'post_object',
        'post_type' => ['page'],
        'return_format' => 'id',
        'ui' => 1,
        'allow_null' => 1,
        'instructions' => '"Daha Fazla Bilgi" linki için kullanılacak sayfa.'
      ]
    ];

    // Allow client themes to add extra fields (e.g. LinkedIn ID input)
    $fields = apply_filters('ecommerce_core_cookie_consent_acf_fields', $fields);

    acf_add_local_field_group([
      'key' => 'group_cookie_consent_settings',
      'title' => 'Çerez Ayarları',
      'fields' => $fields,
      'location' => [
        [
          ['param' => 'options_page', 'operator' => '==', 'value' => 'theme-cookie-consent'],
        ],
      ],
    ]);
  }
}
