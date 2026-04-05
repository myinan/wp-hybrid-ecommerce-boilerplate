<?php

namespace App\Parts\Footer;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Shared\Lang\DataTranslator;
use App\Shared\Cache\CacheInterface;

/**
 * Provides data for the site footer.
 */
class FooterDataProvider
{
  private LanguageManagerInterface $languageManager;
  private StaticTranslatorInterface $translator;
  private CacheInterface $cache;
  private DataTranslator $dataTranslator;

  public function __construct(
    LanguageManagerInterface $languageManager,
    StaticTranslatorInterface $translator,
    CacheInterface $cache,
    DataTranslator $dataTranslator
  ) {
    $this->languageManager = $languageManager;
    $this->translator = $translator;
    $this->cache = $cache;
    $this->dataTranslator = $dataTranslator;
  }

  public function getFooterData(): array
  {
    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $data = $this->cache->get($currentLang, 'footer_data');

    if ($data === false) {
      $data = [
        'logoUrl'             => function_exists('get_field') ? get_field('theme_footer_logo', 'option') : '',
        'aboutUsText'         => $this->dataTranslator->getOption('theme_footer_about_us_text'),
        'quickLinksMenuItems' => $this->getMenuItems('quick_links_menu'),
        'shopLinksMenuItems'  => $this->getMenuItems('shop_links_menu'),
        'legalLinksMenuItems' => $this->getMenuItems('legal_links_menu'),
        'contactDetails'      => $this->getContactDetails(),
        'socials'             => $this->getSocialLinks(),
        'copyrightText'       => $this->getCopyrightText(),
        'developerLabel'      => $this->dataTranslator->getOption('footer_developer_label'),
        'developerLogo'       => function_exists('get_field') ? get_field('footer_developer_logo', 'option') : '',
        'developerUrl'        => function_exists('get_field') ? get_field('footer_developer_url', 'option') : '',

        'homeUrl'             => home_url('/'),
        'siteName'            => get_bloginfo('name'),
        'quickLinksTitle'     => $this->translator->get('footer.quickLinksTitle'),
        'shopLinksTitle'      => $this->translator->get('footer.shopLinksTitle'),
        'legalLinksTitle'     => $this->translator->get('footer.legalLinksTitle'),
        'contactTitle'        => $this->translator->get('footer.contactTitle'),
      ];

      // Filter: Allow themes to inject or override data passed to the footer view
      $data = apply_filters('ecommerce_core_footer_data', $data, $currentLang);

      $this->cache->set($currentLang, $data, 12 * HOUR_IN_SECONDS, 'footer_data');
    }

    return $data;
  }

  private function getContactDetails(): array
  {
    if (!function_exists('get_field')) return [];
    return [
      'address' => get_field('theme_address_1', 'option'),
      'phone1'  => get_field('theme_phone_1', 'option'),
      'email'   => get_field('theme_email_1', 'option'),
    ];
  }

  private function getSocialLinks(): array
  {
    if (!function_exists('get_field')) return [];
    $socials = [];

    $platforms = apply_filters('ecommerce_core_footer_social_platforms', [
      'youtube'    => 'YouTube',
      'facebook'   => 'Facebook',
      'twitter_x'  => 'Twitter / X',
      'linkedin'   => 'LinkedIn',
      'instagram'  => 'Instagram',
      'pinterest'  => 'Pinterest'
    ]);

    foreach ($platforms as $key => $name) {
      $url = get_field('theme_social_' . $key, 'option');
      if (!empty($url)) {
        $socials[] = ['key' => $key, 'name' => $name, 'url' => $url];
      }
    }
    return $socials;
  }

  private function getMenuItems(string $menuLocation): array
  {
    if (!has_nav_menu($menuLocation)) return [];
    $locations = get_nav_menu_locations();

    if (!isset($locations[$menuLocation])) return [];

    $menu = wp_get_nav_menu_object($locations[$menuLocation]);
    if (!$menu) return [];

    $menuItems = wp_get_nav_menu_items($menu->term_id, ['order' => 'ASC']);
    $itemsData = [];

    if (empty($menuItems)) return [];

    foreach ($menuItems as $item) {
      if ($item->menu_item_parent != 0) continue;
      $title = $item->title;
      if ($item->object === 'page') {
        $translatedTitle = $this->dataTranslator->getField('page_title', $item->object_id);
        if (!empty($translatedTitle)) $title = $translatedTitle;
      }
      $item->title = $title;
      $itemsData[] = $item;
    }
    return $itemsData;
  }

  private function getCopyrightText(): string
  {
    $copyrightTextTemplate = $this->dataTranslator->getOption('theme_footer_copyright_text');
    if (empty($copyrightTextTemplate)) {
      $copyrightTextTemplate = 'Copyright © {current_year} All rights reserved.';
    }

    $copyrightTextTemplate = apply_filters('ecommerce_core_footer_copyright_template', $copyrightTextTemplate);

    return str_replace('{current_year}', date('Y'), $copyrightTextTemplate);
  }
}
