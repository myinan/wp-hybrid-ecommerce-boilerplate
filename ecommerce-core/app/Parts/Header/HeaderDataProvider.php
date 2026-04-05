<?php

namespace App\Parts\Header;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Lang\DataTranslator;
use App\Shared\Cache\CacheInterface;
use App\Shared\Cache\Utils\TemplateCacheService;
use App\Features\ProductTaxonomy\Category\Domain\CategoryTreeService;

/**
 * Provides data for the site header components.
 * This service handles the assembly of logo URLs, social links, announcements, 
 * and the hierarchical product category tree for both desktop and mobile menus.
 */
class HeaderDataProvider
{
  private LanguageManagerInterface $languageManager;
  private DataTranslator $dataTranslator;
  private CacheInterface $cache;
  private TemplateCacheService $templateCache;
  private CategoryTreeService $categoryTreeService;

  /**
   * Constructor.
   * Injects dependencies for language handling, data translation, caching, and category tree logic.
   * 
   * @param LanguageManagerInterface $languageManager The language management service.
   * @param DataTranslator $dataTranslator Service for handling translated data.
   * @param CacheInterface $cache The unified caching service.
   * @param TemplateCacheService $templateCache Service for caching page template lookups.
   * @param CategoryTreeService $categoryTreeService The shared domain service for building category hierarchies.
   */
  public function __construct(
    LanguageManagerInterface $languageManager,
    DataTranslator $dataTranslator,
    CacheInterface $cache,
    TemplateCacheService $templateCache,
    CategoryTreeService $categoryTreeService
  ) {
    $this->languageManager = $languageManager;
    $this->dataTranslator = $dataTranslator;
    $this->cache = $cache;
    $this->templateCache = $templateCache;
    $this->categoryTreeService = $categoryTreeService;
  }

  /**
   * Fetches all necessary data for the header template.
   * Utilizes the caching system to prevent redundant database queries.
   *
   * @return array An associative array of header data.
   */
  public function getHeaderData(): array
  {
    $currentLang = $this->languageManager->getCurrentLanguageCode();

    // Generate a robust cache key that accounts for login state.
    // This ensures cached 'My Account' links aren't served to guests, and vice-versa.
    $isLoggedIn = is_user_logged_in() ? 'auth' : 'guest';
    $cacheKey = "header_data_{$currentLang}_{$isLoggedIn}";

    // Bypass cache for logged-in users to ensure dynamic links (like My Account) are always correct,
    // or if WP_DEBUG is enabled for development.
    $bypassCache = (defined('WP_DEBUG') && WP_DEBUG) || is_user_logged_in();

    if (!$bypassCache) {
      $data = $this->cache->get($cacheKey, 'page_content');
      if ($data !== false) {
        return $data;
      }
    }

    $userLinkData = $this->getUserLinkData();
    $categoryTree = $this->getProductCategories();

    $data = [
      'logoUrl'             => function_exists('get_field') ? get_field('theme_header_logo', 'option') : '',
      'siteName'            => get_bloginfo('name'),
      'homeUrl'             => home_url('/'),
      'address'             => function_exists('get_field') ? get_field('theme_address_1', 'option') : '',
      'announcements'       => $this->getProcessedAnnouncements(),
      'contactDetails'      => $this->getContactDetails(),
      'socials'             => $this->getSocialLinks(),
      'productCategories'   => $categoryTree,
      'allParentPanels'     => $this->flattenParentCategories($categoryTree),
      'loginPageUrl'        => $this->getLoginPageUrl(),
      'userUrl'             => $userLinkData['url'],
      'userAriaLabel'       => $userLinkData['ariaLabel'],
      // Top Bar Menu for NOC Header
      'topBarMenu'          => $this->getMenuItems('top_bar_links_menu'),
    ];

    // Filter: Allow themes to append or override data sent to the header views
    $data = apply_filters('ecommerce_core_header_data', $data, $currentLang);

    if (!$bypassCache) {
      $this->cache->set($cacheKey, $data, 12 * HOUR_IN_SECONDS, 'page_content');
    }

    return $data;
  }

  /**
   * Traverses the category tree and returns a flat array of every category
   * that has children. Each entry represents a potential drill-down panel for the mobile menu.
   * 
   * @param array $nodes The recursive tree nodes.
   * @param array $flattened Reference to the accumulator array.
   * @return array The flattened array of parent categories.
   */
  private function flattenParentCategories(array $nodes, array &$flattened = []): array
  {
    foreach ($nodes as $node) {
      if (!empty($node['children'])) {
        $flattened[] = $node;
        $this->flattenParentCategories($node['children'], $flattened);
      }
    }
    return $flattened;
  }

  /**
   * Renders and caches the HTML for a specific WordPress navigation menu.
   * 
   * @param string $themeLocation The registered menu location slug.
   * @param object|string $walker The Walker class instance or name.
   * @param string $menuClass CSS classes for the <ul> element.
   * @param string $container HTML container element (e.g., 'nav' or '').
   * @param string $containerClass CSS class for the container.
   * @return string The rendered HTML.
   */
  public function getCachedMenuHtml(string $themeLocation, $walker, string $menuClass = '', string $container = '', string $containerClass = ''): string
  {
    if (!has_nav_menu($themeLocation)) {
      return '';
    }

    // 1. Build a Cache Key including language and current URI to ensure correct 'active' states.
    $currentLang = $this->languageManager->getCurrentLanguageCode();
    $currentUrlHash = md5($_SERVER['REQUEST_URI'] ?? '');
    $cacheKey = "{$themeLocation}_{$currentLang}_{$currentUrlHash}";

    // 2. Bypass cache for logged-in users or debug mode
    $bypassCache = (defined('WP_DEBUG') && WP_DEBUG) || is_user_logged_in();

    if (!$bypassCache) {
      $cachedHtml = $this->cache->get($cacheKey, 'nav_menus');
      if ($cachedHtml !== false) {
        return $cachedHtml;
      }
    }

    // 3. Generate HTML
    ob_start();
    wp_nav_menu([
      'theme_location' => $themeLocation,
      'container'      => $container,
      'container_class' => $containerClass,
      'menu_id'        => $themeLocation,
      'menu_class'     => $menuClass,
      'depth'          => 3,
      'walker'         => $walker,
      'fallback_cb'    => false,
    ]);
    $html = ob_get_clean();

    // 4. Store in Cache (12 hours)
    if (!$bypassCache && !empty($html)) {
      $this->cache->set($cacheKey, $html, 12 * HOUR_IN_SECONDS, 'nav_menus');
    }

    return $html;
  }

  /**
   * Resolves the category tree structure using the shared Domain Service.
   * Hierarchy building and internal caching are handled by the CategoryTreeService.
   * 
   * @return array The hierarchical category tree.
   */
  private function getProductCategories(): array
  {
    if (!class_exists('WooCommerce')) {
      return [];
    }

    // Simply delegate to the service which handles the SSOT logic and caching.
    return $this->categoryTreeService->getTree();
  }

  /**
   * Helper to fetch a simple menu items array for custom rendering (e.g., in the Top Bar).
   * Applies DataTranslator logic to item titles.
   * 
   * @param string $menuLocation The registered menu location slug.
   * @return array Array of menu items (title, url).
   */
  private function getMenuItems(string $menuLocation): array
  {
    $itemsData = [];
    if (!has_nav_menu($menuLocation)) {
      return $itemsData;
    }

    $locations = get_nav_menu_locations();

    if (!isset($locations[$menuLocation])) return [];

    $menu = wp_get_nav_menu_object($locations[$menuLocation]);
    if (!$menu) return [];

    $menuItems = wp_get_nav_menu_items($menu->term_id, ['order' => 'ASC']);

    if (empty($menuItems)) {
      return $itemsData;
    }

    foreach ($menuItems as $item) {
      if ($item->menu_item_parent != 0) continue;

      $title = $item->title;
      if ($item->object === 'page') {
        $translatedTitle = $this->dataTranslator->getField('page_title', $item->object_id);
        if (!empty($translatedTitle)) {
          $title = $translatedTitle;
        }
      } else {
        $menuLabel = $this->dataTranslator->getField('menu_label', $item->ID);
        if (!empty($menuLabel)) {
          $title = $menuLabel;
        }
      }

      $itemsData[] = [
        'title' => $title,
        'url' => $item->url,
      ];
    }
    return $itemsData;
  }

  /**
   * Fetches and processes announcements, selecting the correct translation via DataTranslator.
   * 
   * @return array Array of announcement data arrays.
   */
  private function getProcessedAnnouncements(): array
  {
    $rawAnnouncements = function_exists('get_field') ? get_field('theme_top_bar_announcements', 'option') : [];
    $processedAnnouncements = [];

    if (!empty($rawAnnouncements) && is_array($rawAnnouncements)) {
      foreach ($rawAnnouncements as $announcement) {
        $text = $this->dataTranslator->getValue($announcement, 'announcement_text');
        $link = $announcement['announcement_link'] ?? [];

        if (!empty($text)) {
          $processedAnnouncements[] = [
            'announcement_text' => $text,
            'announcement_link' => $link,
          ];
        }
      }
    }

    return $processedAnnouncements;
  }

  /**
   * Retrieves the physical contact details from ACF Theme Settings.
   * 
   * @return array
   */
  private function getContactDetails(): array
  {
    if (!function_exists('get_field')) {
      return [];
    }
    return [
      'address' => get_field('theme_address_1', 'option'),
      'phone1'  => get_field('theme_phone_1', 'option'),
      'email'   => get_field('theme_email_1', 'option'),
    ];
  }

  /**
   * Retrieves the social media links configured in ACF Theme Settings.
   * Includes a filter so client themes can inject extra platforms.
   * 
   * @return array
   */
  private function getSocialLinks(): array
  {
    if (!function_exists('get_field')) return [];

    $socials = [];

    $platforms = apply_filters('ecommerce_core_header_social_platforms', [
      'youtube'    => 'YouTube',
      'facebook'   => 'Facebook',
      'twitter_x'  => 'Twitter / X',
      'linkedin'   => 'LinkedIn',
      'instagram'  => 'Instagram',
      'pinterest'  => 'Pinterest',
    ]);

    foreach ($platforms as $key => $name) {
      $url = get_field('theme_social_' . $key, 'option');
      if (!empty($url)) {
        $socials[] = ['key' => $key, 'name' => $name, 'url' => $url];
      }
    }
    return $socials;
  }

  /**
   * Determines the correct URL and ARIA label for the main user action link.
   * Directs to 'My Account' if logged in, or 'Login' if guest.
   * 
   * @return array
   */
  private function getUserLinkData(): array
  {
    $isLoggedIn = is_user_logged_in();
    $loginPageUrl = $this->getLoginPageUrl();

    $myAccountUrl = '';
    if (class_exists('WooCommerce') && function_exists('wc_get_page_permalink')) {
      $myAccountUrl = wc_get_page_permalink('myaccount');
    }

    if (!$myAccountUrl) {
      $myAccountUrl = home_url('/my-account');
    }

    $userUrl = $isLoggedIn ? $myAccountUrl : $loginPageUrl;
    $userAriaLabel = $isLoggedIn ? 'My Account' : 'Login / Register';

    return [
      'url'       => $userUrl,
      'ariaLabel' => $userAriaLabel,
    ];
  }

  /**
   * Resolves the dynamically assigned Login Page URL via TemplateCacheService.
   * 
   * @return string
   */
  private function getLoginPageUrl(): string
  {
    $loginPageId = $this->templateCache->getPageIdByTemplate('app/templates/user/login.php');
    return $loginPageId ? get_permalink($loginPageId) : wp_login_url();
  }
}
