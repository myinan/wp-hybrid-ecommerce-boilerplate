<?php

namespace App\Features\Legal;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles the ACF Options Page and Field definitions for Legal Texts and Agreements.
 */
class LegalTextsAndAgreementsAdminService
{
  private LanguageManagerInterface $languageManager;

  public function __construct(LanguageManagerInterface $languageManager)
  {
    $this->languageManager = $languageManager;
    add_action('acf/init', [$this, 'registerOptionsPage']);
    add_action('acf/init', [$this, 'registerFieldGroups']);
  }

  public function registerOptionsPage(): void
  {
    if (function_exists('acf_add_options_page')) {
      acf_add_options_page([
        'page_title' => 'Yasal Metinler & Sözleşmeler',
        'menu_title' => 'Yasal Metinler',
        'menu_slug'  => 'legal-agreements-settings',
        'capability' => 'manage_legal_texts',
        'redirect'   => false,
        'icon_url'   => 'dashicons-text-page',
        // Set to 3.1 to appear directly under Theme Settings (which is at position 3)
        'position'   => 3.1,
      ]);
    }
  }

  public function registerFieldGroups(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $defaultLangCode = $this->languageManager->getDefaultLanguageCode();
    $defaultLangName = $this->languageManager->getLanguageName($defaultLangCode);
    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();

    $fields = [];

    // --- Helper: Placeholder Instructions ---
    $placeholderMessage = '
      <div style="padding: 10px; background: #f0f0f1; border-left: 4px solid #72aee6; margin-bottom: 15px;">
        <strong>Kullanılabilir Değişkenler (Placeholders):</strong><br>
        Bu değişkenler sipariş anında otomatik olarak doldurulacaktır.<br><br>
        
        <strong>Site Bilgileri (Otomatik):</strong><br>
        <code>{{site_domain}}</code> - Alan adı (örn: www.mysite.com)<br>
        <code>{{site_url}}</code> - Tam site adresi (örn: https://www.mysite.com)<br><br>

        <strong>Önerilen (Akıllı Blok):</strong><br>
        <code>{{buyer_identity_block}}</code> - Müşteri tipine göre (Bireysel/Kurumsal) TCKN, VKN ve Firma bilgisini otomatik formatlar.<br><br>

        <strong>Temel Bilgiler:</strong><br>
        <code>{{buyer_name}}</code> - Alıcı Adı Soyadı<br>
        <code>{{buyer_phone}}</code> - Telefon<br>
        <code>{{buyer_email}}</code> - E-posta<br>
        <code>{{buyer_address}}</code> - Sadece Açık Adres (İl/İlçe dahil)<br><br>

        <strong>Spesifik Alanlar (Manuel kullanım için):</strong><br>
        <code>{{customer_type}}</code> - "Bireysel" veya "Kurumsal"<br>
        <code>{{company_name}}</code> - Firma Ünvanı (Bireyselse boş döner)<br>
        <code>{{tckn}}</code> - TC Kimlik No (Kurumsalsa boş döner)<br>
        <code>{{vkn}}</code> - Vergi Kimlik No (Bireyselse boş döner)<br><br>

        <strong>Sipariş Detayları:</strong><br>
        <code>{{order_date}}</code> - Sipariş Tarihi<br>
        <code>{{order_number}}</code> - Sipariş Numarası<br>
        <code>{{order_items_table}}</code> - Ürün Tablosu<br>
        <code>{{total_amount}}</code> - Toplam Tutar<br><br>

        <strong>Satıcı Bilgileri:</strong><br>
        <code>{{seller_name}}</code> - Firma Ünvanı / Satıcı Adı<br>
        <code>{{seller_data_controller}}</code> - Veri Sorumlusu<br>
        <code>{{seller_address}}</code> - Açık Adres<br>
        <code>{{seller_phone}}</code> - Telefon Numarası<br>
        <code>{{seller_email}}</code> - E-posta Adresi<br>
        <code>{{seller_mersis}}</code> - MERSIS No
      </div>
    ';

    // Allow themes to append custom instructions to the placeholder message
    $placeholderMessage = apply_filters('ecommerce_core_legal_placeholder_message', $placeholderMessage);

    // --- Helper: Simple Seller/Site Placeholders for Static Pages ---
    $simplePlaceholderMessage = '
      <div style="padding: 10px; background: #f0f0f1; border-left: 4px solid #72aee6; margin-bottom: 15px;">
        <strong>Kullanılabilir Değişkenler:</strong><br>
        Bu metinlerde aşağıdaki değişkenleri kullanabilirsiniz:<br><br>
        <code>{{seller_name}}</code> - Firma Ünvanı<br>
        <code>{{seller_data_controller}}</code> - Veri Sorumlusu<br>
        <code>{{seller_address}}</code> - Adres<br>
        <code>{{seller_phone}}</code> - Telefon<br>
        <code>{{seller_email}}</code> - E-posta<br>
        <code>{{seller_mersis}}</code> - MERSIS No<br>
        <code>{{site_domain}}</code> - Alan Adı<br>
        <code>{{site_url}}</code> - Site Adresi
      </div>
    ';

    // ============================================================
    // TAB 1: Satıcı Bilgileri (Moved to Top)
    // ============================================================
    $fields[] = [
      'key'       => 'tab_seller_info',
      'label'     => 'Satıcı Bilgileri',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_seller_info',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => 'Buraya girilen bilgiler sözleşmelerdeki <code>{{seller_...}}</code> değişkenlerine otomatik olarak yerleştirilecektir.',
    ];

    $fields[] = [
      'key'   => 'field_seller_company_name',
      'label' => 'Firma Ünvanı / Satıcı Adı <code>{{seller_name}}</code>',
      'name'  => 'seller_company_name',
      'type'  => 'text',
      'required' => 1,
    ];

    $fields[] = [
      'key'   => 'field_seller_data_controller',
      'label' => 'Veri Sorumlusu <code>{{seller_data_controller}}</code>',
      'name'  => 'seller_data_controller',
      'type'  => 'text',
      'instructions' => 'Gizlilik Politikası ve KVKK metinleri için veri sorumlusu ünvanı.',
      'required' => 1,
    ];

    $fields[] = [
      'key'   => 'field_seller_address',
      'label' => 'Açık Adres <code>{{seller_address}}</code>',
      'name'  => 'seller_address',
      'type'  => 'textarea',
      'rows'  => 3,
      'required' => 1,
    ];

    $fields[] = [
      'key'   => 'field_seller_phone',
      'label' => 'Telefon Numarası <code>{{seller_phone}}</code>',
      'name'  => 'seller_phone',
      'type'  => 'text',
      'required' => 1,
    ];

    $fields[] = [
      'key'   => 'field_seller_email',
      'label' => 'E-posta Adresi <code>{{seller_email}}</code>',
      'name'  => 'seller_email',
      'type'  => 'email',
      'required' => 1,
    ];

    $fields[] = [
      'key'   => 'field_seller_mersis',
      'label' => 'MERSIS No <code>{{seller_mersis}}</code>',
      'name'  => 'seller_mersis',
      'type'  => 'text',
    ];

    // ============================================================
    // TAB 2: Ön Bilgilendirme Formu
    // ============================================================
    $fields[] = [
      'key'       => 'tab_preliminary_info',
      'label'     => 'Ön Bilgilendirme Formu',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_preliminary_placeholders',
      'label'   => 'Değişkenler',
      'type'    => 'message',
      'message' => $placeholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_preliminary_info_template',
      'label'         => 'Şablon (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'preliminary_info_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'Varsayılan dildeki şablon.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_preliminary_info_template_' . $lang,
        'label'         => 'Şablon (' . $langName . ')',
        'name'          => 'preliminary_info_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki şablon.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 3: Mesafeli Satış Sözleşmesi
    // ============================================================
    $fields[] = [
      'key'       => 'tab_sales_agreement',
      'label'     => 'Mesafeli Satış Sözleşmesi',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_sales_agreement_placeholders',
      'label'   => 'Değişkenler',
      'type'    => 'message',
      'message' => $placeholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_distance_sales_agreement_template',
      'label'         => 'Şablon (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'distance_sales_agreement_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'Varsayılan dildeki şablon.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_distance_sales_agreement_template_' . $lang,
        'label'         => 'Şablon (' . $langName . ')',
        'name'          => 'distance_sales_agreement_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki şablon.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 4: İade & Cayma Politikası
    // ============================================================
    $fields[] = [
      'key'       => 'tab_return_policy',
      'label'     => 'İade & Cayma Politikası',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_return_policy_info',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => $simplePlaceholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_return_policy_template',
      'label'         => 'Politika Metni (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'return_policy_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'İade ve Cayma Hakkı metnini girin.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_return_policy_template_' . $lang,
        'label'         => 'Politika Metni (' . $langName . ')',
        'name'          => 'return_policy_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki metin.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 5: Üyelik Sözleşmesi
    // ============================================================
    $fields[] = [
      'key'       => 'tab_membership_agreement',
      'label'     => 'Üyelik Sözleşmesi',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_membership_agreement_info',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => $simplePlaceholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_membership_agreement_template',
      'label'         => 'Sözleşme Metni (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'membership_agreement_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'Üyelik Sözleşmesi metnini girin.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_membership_agreement_template_' . $lang,
        'label'         => 'Sözleşme Metni (' . $langName . ')',
        'name'          => 'membership_agreement_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki metin.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 6: KVKK Aydınlatma Metni
    // ============================================================
    $fields[] = [
      'key'       => 'tab_kvkk_clarification',
      'label'     => 'KVKK Aydınlatma Metni',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_kvkk_placeholders',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => $simplePlaceholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_kvkk_clarification_template',
      'label'         => 'KVKK Metni (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'kvkk_clarification_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'KVKK Aydınlatma Metnini girin.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_kvkk_clarification_template_' . $lang,
        'label'         => 'KVKK Metni (' . $langName . ')',
        'name'          => 'kvkk_clarification_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki metin.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 7: Gizlilik Politikası
    // ============================================================
    $fields[] = [
      'key'       => 'tab_privacy_policy',
      'label'     => 'Gizlilik Politikası',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_privacy_policy_info',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => $simplePlaceholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_privacy_policy_template',
      'label'         => 'Gizlilik Politikası (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'privacy_policy_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'Varsayılan dildeki Gizlilik Politikası metnini girin.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_privacy_policy_template_' . $lang,
        'label'         => 'Gizlilik Politikası (' . $langName . ')',
        'name'          => 'privacy_policy_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki metin.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // ============================================================
    // TAB 8: Çerez Politikası
    // ============================================================
    $fields[] = [
      'key'       => 'tab_cookie_policy',
      'label'     => 'Çerez Politikası',
      'type'      => 'tab',
      'placement' => 'top',
    ];

    $fields[] = [
      'key'     => 'msg_cookie_policy_info',
      'label'   => 'Bilgi',
      'type'    => 'message',
      'message' => $simplePlaceholderMessage,
    ];

    $fields[] = [
      'key'           => 'field_cookie_policy_template',
      'label'         => 'Çerez Politikası (' . $defaultLangName . ' - Varsayılan)',
      'name'          => 'cookie_policy_template',
      'type'          => 'wysiwyg',
      'instructions'  => 'Varsayılan dildeki çerez politikasını girin.',
      'tabs'          => 'all',
      'toolbar'       => 'full',
      'media_upload'  => 0,
      'delay'         => 0,
      'required'      => 1,
    ];

    foreach ($translationLanguages as $lang) {
      $langName = $this->languageManager->getLanguageName($lang);
      $fields[] = [
        'key'           => 'field_cookie_policy_template_' . $lang,
        'label'         => 'Çerez Politikası (' . $langName . ')',
        'name'          => 'cookie_policy_template_' . $lang,
        'type'          => 'wysiwyg',
        'instructions'  => $langName . ' dilindeki metin.',
        'tabs'          => 'all',
        'toolbar'       => 'full',
        'media_upload'  => 0,
        'delay'         => 0,
        'required'      => 0,
      ];
    }

    // Allow themes to add entire new Tabs or Fields (e.g. Subscription Agreement)
    $fields = apply_filters('ecommerce_core_legal_agreements_acf_fields', $fields, $this->languageManager);

    acf_add_local_field_group([
      'key'    => 'group_legal_agreements',
      'title'  => 'Sözleşme Ayarları',
      'fields' => $fields,
      'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'legal-agreements-settings']]],
      'menu_order' => 0,
      'position'   => 'normal',
      'style'      => 'default',
    ]);
  }
}
