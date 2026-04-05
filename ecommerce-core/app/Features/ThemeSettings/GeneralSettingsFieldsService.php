<?php

namespace App\Features\ThemeSettings;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles ACF Field registrations for the General Theme Settings.
 */
class GeneralSettingsFieldsService
{
  private LanguageManagerInterface $languageManager;
  private ThemeColorsService $themeColorsService;

  public function __construct(LanguageManagerInterface $languageManager, ThemeColorsService $themeColorsService)
  {
    $this->languageManager = $languageManager;
    $this->themeColorsService = $themeColorsService;
    add_action('acf/init', [$this, 'registerOptionsPage']);
    add_action('acf/init', [$this, 'registerFields']);
  }

  public function registerOptionsPage(): void
  {
    if (function_exists('acf_add_options_page')) {
      acf_add_options_page([
        'page_title' => 'Tema Genel Ayarları',
        'menu_title' => 'Tema Ayarları',
        'menu_slug'  => 'theme-general-settings',
        'capability' => 'manage_theme_settings',
        'redirect'   => false,
        'icon_url'   => 'dashicons-admin-settings',
        'position'   => 3
      ]);
    }
  }

  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();
    $sidebarFields = [];
    $footerFields = [];

    // --- Announcement Repeater ---
    $announcementSubFields = [
      [
        'key'      => 'field_theme_top_bar_announcement_text',
        'label'    => 'Duyuru Metni (Varsayılan)',
        'name'     => 'announcement_text',
        'type'     => 'text',
        'required' => 1,
      ],
    ];

    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $announcementSubFields[] = [
        'key'   => 'field_theme_top_bar_announcement_text_' . $langCode,
        'label' => 'Duyuru Metni (' . $langName . ')',
        'name'  => 'announcement_text_' . $langCode,
        'type'  => 'text',
      ];
    }

    $announcementSubFields[] = [
      'key'   => 'field_theme_top_bar_announcement_link',
      'label' => 'Duyuru Linki (İsteğe Bağlı)',
      'name'  => 'announcement_link',
      'type'  => 'link',
    ];

    // --- Sidebar Fields ---
    $sidebarFields[] = ['key' => 'field_sidebar_help_bg_image', 'label' => 'Yardım Kutusu Arkaplan Görseli', 'name' => 'sidebar_help_bg_image', 'type' => 'image', 'return_format' => 'url'];
    $sidebarFields[] = ['key' => 'field_sidebar_help_icon', 'label' => 'Yardım Kutusu İkonu', 'name' => 'sidebar_help_icon', 'type' => 'image', 'return_format' => 'url'];
    $sidebarFields[] = ['key' => 'field_sidebar_help_title', 'label' => 'Yardım Kutusu Başlığı', 'name' => 'sidebar_help_title', 'type' => 'text', 'default_value' => 'Nasıl Yardımcı Olabiliriz?'];
    $sidebarFields[] = ['key' => 'field_sidebar_help_text', 'label' => 'Yardım Kutusu Metni', 'name' => 'sidebar_help_text', 'type' => 'textarea', 'rows' => 2, 'default_value' => 'Yardıma ihtiyacınız olursa, bizimle iletişime geçmekten çekinmeyin.'];
    $sidebarFields[] = ['key' => 'field_sidebar_help_button_text', 'label' => 'Yardım Kutusu Buton Metni', 'name' => 'sidebar_help_button_text', 'type' => 'text', 'default_value' => 'Bize Ulaşın'];

    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $sidebarFields[] = ['key' => 'field_sidebar_help_title_' . $langCode, 'label' => 'Yardım Kutusu Başlığı (' . $langName . ')', 'name' => 'sidebar_help_title_' . $langCode, 'type' => 'text'];
      $sidebarFields[] = ['key' => 'field_sidebar_help_text_' . $langCode, 'label' => 'Yardım Kutusu Metni (' . $langName . ')', 'name' => 'sidebar_help_text_' . $langCode, 'type' => 'textarea', 'rows' => 2];
      $sidebarFields[] = ['key' => 'field_sidebar_help_button_text_' . $langCode, 'label' => 'Yardım Kutusu Buton Metni (' . $langName . ')', 'name' => 'sidebar_help_button_text_' . $langCode, 'type' => 'text'];
    }

    // --- Footer Fields ---
    $footerFields[] = ['key' => 'field_theme_footer_logo', 'label' => 'Footer Logosu', 'name' => 'theme_footer_logo', 'type' => 'image', 'instructions' => 'Web sitesi alt bilgisi için logoyu yükleyin.', 'required' => 1, 'return_format' => 'url', 'preview_size' => 'medium'];

    $footerFields[] = [
      'key'          => 'field_theme_footer_about_us_text',
      'label'        => 'Footer Hakkımızda Metni',
      'name'         => 'theme_footer_about_us_text',
      'type'         => 'wysiwyg',
      'instructions' => 'Footer\'da logo altında görünecek hakkımızda metni.',
      'required'     => 0,
      'tabs'         => 'all',
      'toolbar'      => 'basic',
      'media_upload' => 0,
    ];

    $footerFields[] = ['key' => 'field_theme_footer_copyright_text', 'label' => 'Footer Telif Hakkı Metni', 'name' => 'theme_footer_copyright_text', 'type' => 'text', 'instructions' => 'Alt bilgi için telif hakkı metnini girin. {current_year} kullanabilirsiniz.', 'default_value' => 'Telif Hakkı © {current_year} Tüm Hakları Saklıdır.', 'required' => 1];

    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $footerFields[] = ['key' => 'field_theme_footer_about_us_text_' . $langCode, 'label' => 'Footer Hakkımızda Metni (' . $langName . ')', 'name' => 'theme_footer_about_us_text_' . $langCode, 'type' => 'wysiwyg', 'tabs' => 'all', 'toolbar' => 'basic', 'media_upload' => 0];
      $footerFields[] = ['key' => 'field_theme_footer_copyright_text_' . $langCode, 'label' => 'Footer Telif Hakkı Metni (' . $langName . ')', 'name' => 'theme_footer_copyright_text_' . $langCode, 'type' => 'text'];
    }

    // --- Developer Credits Fields ---
    $footerFields[] = ['key' => 'field_footer_developer_msg', 'label' => 'Geliştirici Bilgileri', 'type' => 'message', 'message' => '<hr />Footer sağ alt köşede görünecek geliştirici/tasarımcı bilgileri.'];
    $footerFields[] = ['key' => 'field_footer_developer_label', 'label' => 'Geliştirici Etiketi (Varsayılan)', 'name' => 'footer_developer_label', 'type' => 'text', 'default_value' => 'Yazılım ve Tasarım :'];
    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $footerFields[] = ['key' => 'field_footer_developer_label_' . $langCode, 'label' => 'Geliştirici Etiketi (' . $langName . ')', 'name' => 'footer_developer_label_' . $langCode, 'type' => 'text'];
    }
    $footerFields[] = ['key' => 'field_footer_developer_logo', 'label' => 'Geliştirici Logosu', 'name' => 'footer_developer_logo', 'type' => 'image', 'return_format' => 'url', 'instructions' => 'SVG formatı önerilir.'];
    $footerFields[] = ['key' => 'field_footer_developer_url', 'label' => 'Geliştirici Linki', 'name' => 'footer_developer_url', 'type' => 'url'];

    // --- Social Media Fields (Dynamic) ---
    $socialPlatforms = apply_filters('ecommerce_core_general_settings_social_platforms', [
      'youtube' => 'YouTube',
      'instagram' => 'Instagram',
      'facebook' => 'Facebook'
    ]);

    $socialFields = [];
    foreach ($socialPlatforms as $slug => $label) {
      $socialFields[] = ['key' => 'field_theme_social_' . $slug, 'label' => $label . ' URL', 'name' => 'theme_social_' . $slug, 'type' => 'url'];
    }

    // --- FINAL ASSEMBLY ---
    $finalFields = array_merge(
      [
        ['key' => 'tab_contact_information', 'label' => 'İletişim Bilgileri', 'type' => 'tab', 'placement' => 'top'],
        ['key' => 'field_theme_address_1', 'label' => 'Adres 1', 'name' => 'theme_address_1', 'type' => 'textarea', 'required' => 1],
        ['key' => 'field_theme_phone_1', 'label' => 'Telefon Numarası 1', 'name' => 'theme_phone_1', 'type' => 'text', 'required' => 1],
        ['key' => 'field_theme_whatsapp_number', 'label' => 'WhatsApp Numarası', 'name' => 'theme_whatsapp_number', 'type' => 'text', 'placeholder' => '905551234567'],
        ['key' => 'field_theme_email_1', 'label' => 'E-posta Adresi 1', 'name' => 'theme_email_1', 'type' => 'email', 'required' => 1],
        ['key' => 'field_theme_google_maps_embed_url', 'label' => 'Google Haritalar Gömme URL\'si', 'name' => 'theme_google_maps_embed_url', 'type' => 'url'],

        ['key' => 'tab_social_media', 'label' => 'Sosyal Medya', 'type' => 'tab', 'placement' => 'top'],
        // Insert dynamic social fields here
        ...$socialFields,

        ['key' => 'tab_header_section', 'label' => 'Üst Kısım (Header)', 'type' => 'tab', 'placement' => 'top'],
        ['key' => 'field_theme_header_logo', 'label' => 'Header Logosu', 'name' => 'theme_header_logo', 'type' => 'image', 'required' => 1, 'return_format' => 'url'],
        ['key' => 'field_theme_website_icon', 'label' => 'Favicon', 'name' => 'theme_website_icon', 'type' => 'image', 'return_format' => 'url'],
        ['key' => 'field_theme_top_bar_announcements', 'label' => 'Üst Bar Duyuruları', 'name' => 'theme_top_bar_announcements', 'type' => 'repeater', 'layout' => 'table', 'button_label' => 'Duyuru Ekle', 'sub_fields' => $announcementSubFields],

        ['key' => 'tab_footer_section', 'label' => 'Alt Kısım (Footer)', 'type' => 'tab', 'placement' => 'top'],
        ...$footerFields,

        ['key' => 'tab_post_settings', 'label' => 'Post Ayarları', 'type' => 'tab', 'placement' => 'top'],
        ...$sidebarFields,
        ['key' => 'field_posts_archive_banner_image', 'label' => 'Varsayılan Post Banner', 'name' => 'posts_archive_banner_image', 'type' => 'image', 'return_format' => 'url'],

        ['key' => 'tab_popup_settings', 'label' => 'Popup Ayarları', 'type' => 'tab', 'placement' => 'top'],
        ['key' => 'field_theme_popup_image', 'label' => 'Popup Görseli', 'name' => 'theme_popup_image', 'type' => 'image', 'return_format' => 'url']
      ],
      $this->themeColorsService->getFields()
    );

    // Filter: Allow themes to append/modify any field in General Settings
    $finalFields = apply_filters('ecommerce_core_general_settings_acf_fields', $finalFields, $this->languageManager);

    acf_add_local_field_group([
      'key'    => 'group_theme_general_settings',
      'title'  => 'Genel Ayarlar',
      'fields' => $finalFields,
      'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'theme-general-settings']]],
    ]);
  }
}
