<?php

namespace App\Features\ThemeSettings;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Payment\PaymentGatewayManager;

// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Handles ACF Field registrations for the Theme Sales Settings Options Page.
 * This service manages Promotions, Logistics, and Payment Gateway translations.
 */
class SalesSettingsFieldsService
{
  private LanguageManagerInterface $languageManager;
  private PaymentGatewayManager $paymentManager;

  public function __construct(LanguageManagerInterface $languageManager, PaymentGatewayManager $paymentManager)
  {
    $this->languageManager = $languageManager;
    $this->paymentManager = $paymentManager;
    add_action('acf/init', [$this, 'registerOptionsPage']);
    add_action('acf/init', [$this, 'registerFields']);
  }

  public function registerOptionsPage(): void
  {
    if (function_exists('acf_add_options_page')) {
      acf_add_options_page([
        'page_title' => 'Tema Satış Ayarları',
        'menu_title' => 'Satış Ayarları',
        'menu_slug'  => 'theme-sales-settings',
        'capability' => 'manage_theme_settings',
        'redirect'   => false,
        'icon_url'   => 'dashicons-cart',
        'position'   => 3.1,
      ]);
    }
  }

  public function registerFields(): void
  {
    if (!function_exists('acf_add_local_field_group')) {
      return;
    }

    $translationLanguages = $this->languageManager->getTranslationLanguageCodes();
    $defaultLangName = $this->languageManager->getLanguageName($this->languageManager->getDefaultLanguageCode());

    $bacsFields = [];
    $ccPaymentFields = [];
    $pluxeeFields = [];

    // --- BACS Translation Fields ---
    $isBacsEnabled = $this->paymentManager->isGatewayEnabled($this->paymentManager::BACS);
    if (class_exists('WooCommerce') && $isBacsEnabled && !empty($translationLanguages)) {
      $bacsFields[] = ['key' => 'tab_bacs_translations_main', 'label' => 'Banka Havalesi (Çeviri)', 'type' => 'tab', 'placement' => 'top'];
      $bacsFields[] = ['key' => 'field_bacs_info_message', 'label' => 'Bilgi', 'type' => 'message', 'message' => 'Varsayılan dil (Türkçe) ayarları WooCommerce ödeme ayarlarından yönetilir. Buradan diğer diller için çevirileri girebilirsiniz.'];

      foreach ($translationLanguages as $langCode) {
        $langName = $this->languageManager->getLanguageName($langCode);
        $bacsFields[] = ['key' => 'field_bacs_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'bacs_title_' . $langCode, 'type' => 'text'];
        $bacsFields[] = ['key' => 'field_bacs_description_' . $langCode, 'label' => 'Açıklama (' . $langName . ')', 'name' => 'bacs_description_' . $langCode, 'type' => 'textarea', 'rows' => 3];
        $bacsFields[] = ['key' => 'field_bacs_instructions_' . $langCode, 'label' => 'Talimatlar (' . $langName . ')', 'name' => 'bacs_instructions_' . $langCode, 'type' => 'textarea', 'rows' => 4];
      }
    }

    // --- Generic Credit Card Translation Fields ---
    $isIyzicoEnabled = $this->paymentManager->isGatewayEnabled($this->paymentManager::IYZICO);
    $isPaytrEnabled  = $this->paymentManager->isGatewayEnabled($this->paymentManager::PAYTR);

    if (($isIyzicoEnabled || $isPaytrEnabled) && !empty($translationLanguages)) {
      $ccPaymentFields[] = ['key' => 'tab_cc_payment_translations_main', 'label' => 'Kredi Kartı / Banka Kartı (Çeviri)', 'type' => 'tab', 'placement' => 'top'];
      $ccPaymentFields[] = ['key' => 'field_cc_payment_info_message', 'label' => 'Bilgi', 'type' => 'message', 'message' => 'Bu alanlar Iyzico, PayTR ve benzeri kredi kartı ödeme yöntemleri için ortak çeviri alanlarıdır.'];

      foreach ($translationLanguages as $langCode) {
        $langName = $this->languageManager->getLanguageName($langCode);
        $ccPaymentFields[] = ['key' => 'field_cc_payment_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'cc_payment_title_' . $langCode, 'type' => 'text'];
        $ccPaymentFields[] = ['key' => 'field_cc_payment_description_' . $langCode, 'label' => 'Açıklama (' . $langName . ')', 'name' => 'cc_payment_description_' . $langCode, 'type' => 'textarea', 'rows' => 3];
      }
    }

    // --- Pluxee Translation Fields ---
    $isPluxeeEnabled = $this->paymentManager->isGatewayEnabled($this->paymentManager::PLUXEE);

    if ($isPluxeeEnabled && !empty($translationLanguages)) {
      $pluxeeFields[] = ['key' => 'tab_pluxee_translations_main', 'label' => 'Pluxee', 'type' => 'tab', 'placement' => 'top'];

      // 1. ADD THE LOGO FIELD (Outside the translation loop, as it's the same for all languages)
      $pluxeeFields[] = [
        'key' => 'field_pluxee_logo',
        'label' => 'Pluxee Resmi Logosu',
        'name' => 'pluxee_logo',
        'type' => 'image',
        'return_format' => 'url',
        'instructions' => 'Ödeme formunda gösterilecek resmi Pluxee logosunu yükleyin.'
      ];

      $pluxeeFields[] = ['key' => 'field_pluxee_info_message', 'label' => 'Bilgi', 'type' => 'message', 'message' => 'Pluxee yönteminin ödeme adımındaki başlık ve açıklamalarının diğer dillerdeki çevirilerini buradan yönetebilirsiniz.'];

      // 2. KEEP ONLY TITLE AND DESCRIPTION IN THE LOOP
      foreach ($translationLanguages as $langCode) {
        $langName = $this->languageManager->getLanguageName($langCode);
        $pluxeeFields[] = ['key' => 'field_pluxee_title_' . $langCode, 'label' => 'Başlık (' . $langName . ')', 'name' => 'pluxee_title_' . $langCode, 'type' => 'text'];
        $pluxeeFields[] = ['key' => 'field_pluxee_description_' . $langCode, 'label' => 'Açıklama (' . $langName . ')', 'name' => 'pluxee_description_' . $langCode, 'type' => 'textarea', 'rows' => 3];
      }
    }

    // =========================================================================
    // PROMOTIONS & AUTOMATION TAB (REFACTORED WITH ACCORDIONS)
    // =========================================================================

    // Reusable styled info box
    $infoBoxStyle = 'padding:15px; background:#fff; border-left:4px solid #0073aa; box-shadow:0 1px 1px rgba(0,0,0,.04); margin-bottom:10px; font-size:14px;';

    $promotionFields = [
      ['key' => 'tab_promotions_automation', 'label' => 'Promosyonlar & Otomasyon', 'type' => 'tab', 'placement' => 'top'],

      // --- ACCORDION 1: BACS Discount ---
      [
        'key' => 'acc_bacs_discount',
        'label' => 'Havale / EFT İndirimi',
        'type' => 'accordion',
        'multi_expand' => 1,
      ],
      ['key' => 'msg_promotion_bacs_discount', 'label' => '', 'type' => 'message', 'message' => "<div style='{$infoBoxStyle}'><strong>Nasıl Çalışır?</strong> Müşteri ödeme adımında 'Banka Havalesi' yöntemini seçtiğinde sepet tutarına otomatik olarak sanal bir indirim uygulanır.</div>"],
      ['key' => 'field_enable_payment_method_discount', 'label' => 'Aktifleştir', 'name' => 'enable_payment_method_discount', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0],
      [
        'key' => 'field_bacs_discount_type',
        'label' => 'İndirim Türü',
        'name' => 'bacs_discount_type',
        'type' => 'select',
        'choices' => [
          'percent' => 'Yüzde (%)',
          'fixed_cart' => 'Sabit Tutar'
        ],
        'default_value' => 'percent',
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_payment_method_discount', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_bacs_discount_amount',
        'label' => 'İndirim Miktarı',
        'name' => 'bacs_discount_amount',
        'type' => 'number',
        'instructions' => 'Yüzde veya TL cinsinden miktarı giriniz.',
        'default_value' => 5,
        'min' => 0,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_payment_method_discount', 'operator' => '==', 'value' => '1']]]
      ],

      // --- ACCORDION 2: Gift Product ---
      [
        'key' => 'acc_gift_product',
        'label' => 'Hediye Ürün Promosyonu',
        'type' => 'accordion',
        'multi_expand' => 1,
      ],
      ['key' => 'msg_promotion_gift_product', 'label' => '', 'type' => 'message', 'message' => "<div style='{$infoBoxStyle}'><strong>Nasıl Çalışır?</strong> Belirli bir 'Tetikleyici Ürün' sepete eklendiğinde, seçilen 'Hediye Ürün' otomatik ve ücretsiz olarak sepete eklenir. Tetikleyici ürün sepetten çıkarılırsa hediye ürün de silinir.</div>"],
      ['key' => 'field_enable_gift_product', 'label' => 'Aktifleştir', 'name' => 'enable_gift_product', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0],
      [
        'key' => 'field_gift_trigger_product',
        'label' => 'Tetikleyici Ürün',
        'name' => 'gift_trigger_product',
        'type' => 'post_object',
        'post_type' => ['product'],
        'return_format' => 'id',
        'ui' => 1,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_gift_product', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_gift_awarded_product',
        'label' => 'Hediye Edilecek Ürün',
        'name' => 'gift_awarded_product',
        'type' => 'post_object',
        'post_type' => ['product'],
        'return_format' => 'id',
        'ui' => 1,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_gift_product', 'operator' => '==', 'value' => '1']]]
      ],

      // --- ACCORDION 3: Buy X Pay Y ---
      [
        'key' => 'acc_buy_x_pay_y',
        'label' => 'X Al Y Öde Promosyonu',
        'type' => 'accordion',
        'multi_expand' => 1,
      ],
      ['key' => 'msg_promotion_buy_x_pay_y', 'label' => '', 'type' => 'message', 'message' => "<div style='{$infoBoxStyle}'><strong>Nasıl Çalışır?</strong> Sepetteki her X adet ürün için sadece Y adet ödenir. Sistem otomatik olarak en düşük fiyatlı ürünü (veya ürünleri) ücretsiz hale getirir. Tüm mağazada veya seçili kategori/ürünlerde geçerli kılabilirsiniz.</div>"],
      ['key' => 'field_enable_buy_x_pay_y', 'label' => 'Aktifleştir', 'name' => 'enable_buy_x_pay_y', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0],
      [
        'key' => 'field_buy_x_qty',
        'label' => 'Sepette Olması Gereken Adet (X)',
        'name' => 'buy_x_qty',
        'type' => 'number',
        'default_value' => 3,
        'min' => 2,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_buy_x_pay_y', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_pay_y_qty',
        'label' => 'Ödenecek Adet (Y)',
        'name' => 'pay_y_qty',
        'type' => 'number',
        'default_value' => 2,
        'min' => 1,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_buy_x_pay_y', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_buy_x_eligible_categories',
        'label' => 'Geçerli Kategoriler (Opsiyonel)',
        'name' => 'buy_x_eligible_categories',
        'type' => 'taxonomy',
        'taxonomy' => 'product_cat',
        'field_type' => 'multi_select',
        'allow_null' => 1,
        'return_format' => 'id',
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_buy_x_pay_y', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_buy_x_eligible_products',
        'label' => 'Geçerli Ürünler (Opsiyonel)',
        'name' => 'buy_x_eligible_products',
        'type' => 'post_object',
        'post_type' => ['product'],
        'return_format' => 'id',
        'ui' => 1,
        'multiple' => 1,
        'allow_null' => 1,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_enable_buy_x_pay_y', 'operator' => '==', 'value' => '1']]]
      ],

      // --- ACCORDION 4: First Purchase Discount ---
      [
        'key' => 'acc_first_purchase',
        'label' => 'İlk Sipariş İndirimi',
        'type' => 'accordion',
        'multi_expand' => 1,
      ],
      ['key' => 'msg_promotion_first_purchase', 'label' => '', 'type' => 'message', 'message' => "<div style='{$infoBoxStyle}'><strong>Nasıl Çalışır?</strong> Sisteme kayıtlı (ve giriş yapmış) üyelerin yapacakları ilk alışverişte otomatik olarak sepet tutarı üzerinden indirim uygulanır. Sepet ve ödeme sayfasında ziyaretçileri üye olmaya teşvik eden bir banner çıkar.</div>"],
      ['key' => 'field_enable_first_purchase_discount', 'label' => 'Aktifleştir', 'name' => 'enable_first_purchase_discount', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0],
      [
        'key' => 'field_first_purchase_discount_percentage',
        'label' => 'İndirim Oranı (%)',
        'name' => 'first_purchase_discount_percentage',
        'type' => 'number',
        'instructions' => 'Uygulanacak yüzde indirim oranını girin (Örn: 10).',
        'default_value' => 10,
        'min' => 1,
        'max' => 100,
        'conditional_logic' => [[['field' => 'field_enable_first_purchase_discount', 'operator' => '==', 'value' => '1']]]
      ],
      [
        'key' => 'field_first_purchase_promo_text',
        'label' => 'Ziyaretçi Teşvik Metni (' . $defaultLangName . ')',
        'name' => 'first_purchase_promo_text',
        'type' => 'text',
        'instructions' => 'Kayıt olmamış kullanıcılara gösterilecek metin. %s yerine indirim oranı gelecektir.',
        'default_value' => 'Üye olun, ilk siparişinizde %s indirim kazanın!',
        'conditional_logic' => [[['field' => 'field_enable_first_purchase_discount', 'operator' => '==', 'value' => '1']]]
      ]
    ];

    // Add translation fields for First Purchase Promo Text inside Accordion 4
    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $promotionFields[] = [
        'key' => 'field_first_purchase_promo_text_' . $langCode,
        'label' => 'Ziyaretçi Teşvik Metni (' . $langName . ')',
        'name' => 'first_purchase_promo_text_' . $langCode,
        'type' => 'text',
        'conditional_logic' => [[['field' => 'field_enable_first_purchase_discount', 'operator' => '==', 'value' => '1']]]
      ];
    }

    // --- ACCORDION ENDPOINT ---
    $promotionFields[] = [
      'key' => 'acc_promotions_end',
      'label' => 'Endpoint',
      'type' => 'accordion',
      'endpoint' => 1, // Closes the accordion container
    ];

    // --- Fulfillment (Logistics & Return) Tab ---
    $fulfillmentFields = [
      ['key' => 'tab_fulfillment_settings', 'label' => 'Teslimat ve İade', 'type' => 'tab', 'placement' => 'top'],

      // Delivery Section
      ['key' => 'msg_logistics_info', 'label' => 'Teslimat Ayarları', 'type' => 'message', 'message' => 'Bu ayarlar <strong>genel varsayılan</strong> değerlerdir. <br><br>• Hazırlık süreleri <strong>Kategori</strong> veya <strong>Ürün</strong> düzenleme sayfalarından;<br>• Kargo süreleri ise <strong>WooCommerce Kargo Ayarları</strong> üzerinden (Yöntem bazlı) özelleştirilebilir.<br><br>Tahmini teslimat süreleri "iş günü" cinsinden hesaplanır.'],
      ['key' => 'field_default_min_processing', 'label' => 'Min. Hazırlık Süresi (Genel)', 'name' => 'default_min_processing', 'type' => 'number', 'default_value' => 1, 'wrapper' => ['width' => '25']],
      ['key' => 'field_default_max_processing', 'label' => 'Max. Hazırlık Süresi (Genel)', 'name' => 'default_max_processing', 'type' => 'number', 'default_value' => 2, 'wrapper' => ['width' => '25']],
      ['key' => 'field_default_min_transit', 'label' => 'Min. Kargo Süresi (Genel)', 'name' => 'default_min_transit', 'type' => 'number', 'default_value' => 2, 'wrapper' => ['width' => '25']],
      ['key' => 'field_default_max_transit', 'label' => 'Max. Kargo Süresi (Genel)', 'name' => 'default_max_transit', 'type' => 'number', 'default_value' => 4, 'wrapper' => ['width' => '25']],

      // Return Section
      ['key' => 'msg_return_info', 'label' => 'İade Ayarları', 'type' => 'message', 'message' => 'Ürünlerin iade edilebilirliğini ve süresini yönetin. Bu ayarlar kategori veya ürün bazında özelleştirilebilir.'],
      [
        'key' => 'field_default_return_available',
        'label' => 'İade Kabul Ediliyor (Varsayılan)',
        'name' => 'default_return_available',
        'type' => 'true_false',
        'ui' => 1,
        'default_value' => 1,
        'wrapper' => ['width' => '50']
      ],
      [
        'key' => 'field_default_return_days',
        'label' => 'İade Süresi (Gün)',
        'name' => 'default_return_days',
        'type' => 'number',
        'default_value' => 14,
        'wrapper' => ['width' => '50'],
        'conditional_logic' => [[['field' => 'field_default_return_available', 'operator' => '==', 'value' => '1']]]
      ],

      // --- Return Messages ---
      ['key' => 'msg_return_texts', 'label' => 'İade Metinleri', 'type' => 'message', 'message' => 'Ürün sayfasında gösterilecek metinler. İade günü için <code>%s</code> kullanın (örn: %s Gün İade Hakkı).'],

      // Available Text (Default + Translations)
      [
        'key' => 'field_return_available_text',
        'label' => 'İade Mümkün Metni (' . $defaultLangName . ')',
        'name' => 'return_available_text',
        'type' => 'text',
        'default_value' => '%s Gün İade Hakkı',
        'wrapper' => ['width' => '50']
      ],
    ];

    // Add translation fields for "Available" text
    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $fulfillmentFields[] = [
        'key' => 'field_return_available_text_' . $langCode,
        'label' => 'İade Mümkün Metni (' . $langName . ')',
        'name' => 'return_available_text_' . $langCode,
        'type' => 'text',
        'default_value' => '%s Days Return Policy',
        'wrapper' => ['width' => '50']
      ];
    }

    // Not Available Text (Default + Translations)
    $fulfillmentFields[] = [
      'key' => 'field_return_not_available_text',
      'label' => 'İade Yok Metni (' . $defaultLangName . ')',
      'name' => 'return_not_available_text',
      'type' => 'text',
      'default_value' => 'İade Yok',
      'wrapper' => ['width' => '50']
    ];

    foreach ($translationLanguages as $langCode) {
      $langName = $this->languageManager->getLanguageName($langCode);
      $fulfillmentFields[] = [
        'key' => 'field_return_not_available_text_' . $langCode,
        'label' => 'İade Yok Metni (' . $langName . ')',
        'name' => 'return_not_available_text_' . $langCode,
        'type' => 'text',
        'default_value' => 'No Returns',
        'wrapper' => ['width' => '50']
      ];
    }

    // --- Shipment Tracking Tab ---
    $trackingFields = [
      ['key' => 'tab_shipment_tracking_settings', 'label' => 'Kargo Takip', 'type' => 'tab', 'placement' => 'top'],
      ['key' => 'msg_shipment_tracking_info', 'label' => 'Kargo Firmaları', 'type' => 'message', 'message' => 'Buraya ekleyeceğiniz kargo firmaları, sipariş düzenleme ekranında seçilebilir olacaktır. Kargo sorgulama sayfasının linkini girin.'],
      [
        'key' => 'field_shipping_companies',
        'label' => 'Kargo Firmaları',
        'name' => 'shipping_companies',
        'type' => 'repeater',
        'layout' => 'table',
        'button_label' => 'Firma Ekle',
        'sub_fields' => [
          [
            'key' => 'field_company_name',
            'label' => 'Firma Adı',
            'name' => 'company_name',
            'type' => 'text',
            'required' => 1,
            'placeholder' => 'Örn: Yurt içi Kargo',
          ],
          [
            'key' => 'field_tracking_url_pattern', // Kept key name for compatibility
            'label' => 'Sorgulama Sayfası URL',
            'name' => 'tracking_url_pattern',
            'type' => 'text',
            'required' => 1,
            'placeholder' => 'https://yurticikargo.com/kargo-takip',
            'instructions' => 'Müşterinin kargo kodunu gireceği sayfanın tam adresi.',
          ],
        ],
      ],
    ];

    // --- Final Merge ---
    $finalFields = array_merge($promotionFields, $fulfillmentFields, $trackingFields, $bacsFields, $ccPaymentFields, $pluxeeFields);

    // Filter: Allow themes to append/modify fields in Sales Settings
    $finalFields = apply_filters('ecommerce_core_sales_settings_acf_fields', $finalFields, $this->languageManager);

    acf_add_local_field_group([
      'key'      => 'group_theme_sales_settings',
      'title'    => 'Satış Ayarları',
      'fields'   => $finalFields,
      'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'theme-sales-settings']]],
    ]);
  }
}
