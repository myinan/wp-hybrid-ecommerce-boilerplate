<?php

namespace App\Parts\Head;

use App\Shared\Lang\LanguageManager\LanguageManagerInterface;
use App\Shared\Lang\DataTranslator;
use App\Shared\Cache\Utils\TemplateCacheService;
use App\Core\Seo\SchemaGeneratorService;

/**
 * Provides data and prepared HTML for the <head> section of the document.
 */
class HeadDataProvider
{
  private LanguageManagerInterface $languageManager;
  private DataTranslator $dataTranslator;
  private TemplateCacheService $templateCache;
  private SchemaGeneratorService $schemaGenerator;

  /**
   * Constructor.
   * 
   * @param LanguageManagerInterface $languageManager The language management service.
   * @param DataTranslator $dataTranslator Service for handling translated data.
   * @param TemplateCacheService $templateCache Service for caching page template lookups.
   * @param SchemaGeneratorService $schemaGenerator Service for JSON-LD generation.
   */
  public function __construct(
    LanguageManagerInterface $languageManager,
    DataTranslator $dataTranslator,
    TemplateCacheService $templateCache,
    SchemaGeneratorService $schemaGenerator
  ) {
    $this->languageManager = $languageManager;
    $this->dataTranslator = $dataTranslator;
    $this->templateCache = $templateCache;
    $this->schemaGenerator = $schemaGenerator;
  }

  /**
   * Creates the full attribute string for the <html> tag.
   * Includes the language attribute.
   *
   * @return string The full attribute string (e.g., 'lang="en"').
   */
  public function createHtmlAttributes(): string
  {
    $lang = $this->languageManager->getCurrentLanguageCode();
    // Filter: Allow themes to add extra html attributes (e.g. dir="ltr")
    $attributes = apply_filters('ecommerce_core_html_attributes', 'lang="' . esc_attr($lang) . '"');

    return $attributes;
  }


  /**
   * Generates the full <title> HTML tag.
   * Uses a translated page title if available via DataTranslator.
   * Otherwise, falls back to the default WordPress document title.
   *
   * @return string The full <title> HTML tag.
   */
  public function getPageTitleHtml(): string
  {
    $titleString = wp_get_document_title();
    $titleString = str_replace([' – ', ' – ', ' - '], ' | ', $titleString);

    if (function_exists('get_field')) {
      $currentLangCode = $this->languageManager->getCurrentLanguageCode();
      $defaultLangCode = $this->languageManager->getDefaultLanguageCode();

      if ($currentLangCode !== $defaultLangCode) {
        $postId = get_the_ID();

        // --- START: ROBUST PAGE FINDING LOGIC ---
        if (function_exists('is_shop') && is_shop()) {
          $shopPageId = wc_get_page_id('shop');
          if ($shopPageId > 0) {
            $postId = $shopPageId;
          }
        } elseif (is_post_type_archive('hizmet')) {
          $archiveId = $this->templateCache->getPageIdByTemplate('app/templates/service/archive-services.php');
          if ($archiveId > 0) {
            $postId = $archiveId;
          }
        } elseif (is_post_type_archive('proje')) {
          $archiveId = $this->templateCache->getPageIdByTemplate('app/templates/project/archive-projects.php');
          if ($archiveId > 0) {
            $postId = $archiveId;
          }
        } elseif (is_home()) {
          $blogPageId = get_option('page_for_posts');
          if ($blogPageId > 0) {
            $postId = $blogPageId;
          }
        }
        // --- END: ROBUST PAGE FINDING LOGIC ---

        if ($postId) {
          $translatedTitle = $this->dataTranslator->getField('page_title', $postId);

          if (!empty($translatedTitle)) {
            $siteName = get_bloginfo('name', 'display');
            if (strpos($translatedTitle, $siteName) === false) {
              $titleString = esc_html($translatedTitle) . ' | ' . esc_html($siteName);
            } else {
              $titleString = esc_html($translatedTitle);
            }
          }
        }
      }
    }

    // Filter: Allow themes to programmatically modify the final title string
    $titleString = apply_filters('ecommerce_core_head_title', $titleString);

    return '<title>' . $titleString . '</title>' . "\n";
  }

  public function getFaviconLinksHtml(): string
  {
    if (!function_exists('get_field')) {
      return '';
    }

    $faviconUrl = get_field('theme_website_icon', 'option');

    // Filter: Allow themes to override favicon programmatically
    $faviconUrl = apply_filters('ecommerce_core_head_favicon_url', $faviconUrl);

    if (!empty($faviconUrl)) {
      $escapedFaviconUrl = esc_url($faviconUrl);
      return '<link rel="icon" href="' . $escapedFaviconUrl . '" />' . "\n";
    }

    return '';
  }

  /**
   * Generates the standard meta description tag.
   */
  public function getMetaDescriptionHtml(): string
  {
    $description = get_bloginfo('description'); // Fallback: Tagline
    $postId = get_the_ID();

    if (function_exists('is_shop') && is_shop()) {
      $postId = wc_get_page_id('shop');
    }

    if (is_singular() || (function_exists('is_shop') && is_shop())) {
      $postObj = get_post($postId);
      if ($postObj) {
        $rawExcerpt = $postObj->post_excerpt ?: wp_trim_words($postObj->post_content, 25);
        if ($rawExcerpt) {
          $description = strip_tags($rawExcerpt);
        }
      }
    } elseif (is_category() || is_tax() || is_tag()) {
      $termDesc = term_description();
      if ($termDesc) {
        $description = strip_tags($termDesc);
      }
    }

    $description = trim(preg_replace('/\s+/', ' ', $description));

    // Filter: Allow themes to inject custom meta description logic
    $description = apply_filters('ecommerce_core_head_meta_description', $description, $postId);

    if (empty($description)) return '';

    return '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
  }

  /**
   * Generates Open Graph and Twitter Card Meta Tags.
   */
  public function getSocialMetaTagsHtml(): string
  {
    $postId = get_the_ID();

    // Default Image (Fallback)
    $imageUrl = function_exists('get_field') ? get_field('theme_header_logo', 'option') : '';
    $description = get_bloginfo('description');
    $title = wp_get_document_title();
    $url = home_url(add_query_arg(NULL, NULL));

    // Contextual Data
    if (is_singular() || (function_exists('is_shop') && is_shop())) {
      if (function_exists('is_shop') && is_shop()) {
        $postId = wc_get_page_id('shop');
      }

      // 1. Image
      if (has_post_thumbnail($postId)) {
        $imageUrl = get_the_post_thumbnail_url($postId, 'large');
      } elseif (function_exists('get_field')) {
        $banner = get_field('post_banner_image', $postId);
        if ($banner) $imageUrl = $banner;
      }

      // 2. Description (Excerpt or Content)
      $postObj = get_post($postId);
      if ($postObj) {
        $excerpt = $postObj->post_excerpt ?: wp_trim_words($postObj->post_content, 25);
        if ($excerpt) $description = strip_tags($excerpt);
      }
    }

    // Build associative array of tags
    $tags = [
      'og:title' => $title,
      'og:description' => $description,
      'og:url' => $url,
      'og:site_name' => get_bloginfo('name'),
      'og:type' => is_singular('product') ? 'product' : 'website',
      'twitter:card' => 'summary_large_image',
      'twitter:title' => $title,
      'twitter:description' => $description,
    ];

    if ($imageUrl) {
      $tags['og:image'] = $imageUrl;
      $tags['twitter:image'] = $imageUrl;
    }

    // Filter: Expose the array to the theme before rendering HTML
    $tags = apply_filters('ecommerce_core_head_social_tags', $tags, $postId);

    // Generate HTML
    $html = '';
    foreach ($tags as $property => $content) {
      // For twitter, use 'name' instead of 'property' for strict validity, though 'property' often works
      $attrName = strpos($property, 'twitter:') === 0 ? 'name' : 'property';
      $html .= '<meta ' . $attrName . '="' . esc_attr($property) . '" content="' . esc_attr($content) . '" />' . "\n";
    }

    return $html;
  }

  /**
   * Returns JSON-LD Scripts.
   */
  public function getJsonLdHtml(): string
  {
    // The SchemaGeneratorService already has extensive filtering internally (`ecommerce_core_schema_all`)
    return $this->schemaGenerator->getHeadJsonLd();
  }

  /**
   * Provides an array of hreflang and canonical URL data for SEO.
   *
   * @return array An array with 'hreflang' and 'canonical' keys.
   */
  public function getSeoLanguageData(): array
  {
    $seoData = [
      'hreflang' => [],
      'canonical' => ''
    ];

    if (!is_singular() && !is_tax() && !is_post_type_archive() && !is_home() && !is_front_page() && !(function_exists('is_shop') && is_shop())) {
      return apply_filters('ecommerce_core_head_seo_data', $seoData);
    }

    $current_url = home_url(add_query_arg(NULL, NULL));

    if (!$this->languageManager->isActive()) {
      $seoData['canonical'] = $current_url;
      return apply_filters('ecommerce_core_head_seo_data', $seoData);
    }

    $supported_langs = $this->languageManager->getSupportedLanguageCodes();
    $default_lang = $this->languageManager->getDefaultLanguageCode();

    // 1. Prepare hreflang tag data
    foreach ($supported_langs as $lang) {
      $lang_url = ($lang === $default_lang)
        ? remove_query_arg('lang', $current_url)
        : add_query_arg('lang', $lang, $current_url);

      $seoData['hreflang'][] = [
        'lang' => $lang,
        'url' => $lang_url,
      ];
    }

    // 2. Prepare canonical tag data
    $seoData['canonical'] = $current_url;

    // Filter: Allow themes to modify SEO URL data
    return apply_filters('ecommerce_core_head_seo_data', $seoData);
  }
}
