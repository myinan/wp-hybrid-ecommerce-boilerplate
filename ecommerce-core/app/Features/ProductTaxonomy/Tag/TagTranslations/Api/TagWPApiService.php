<?php

namespace App\Features\ProductTaxonomy\Tag\TagTranslations\Api;

use App\Features\ProductTaxonomy\Tag\TagTranslations\Model\TagTranslationModel;
use App\Shared\Lang\LanguageManager\LanguageManagerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service for registering translation fields with the WordPress REST API for product tags.
 */
class TagWPApiService
{
  private TagTranslationModel $tagModel;
  private LanguageManagerInterface $languageManager;

  public function __construct(TagTranslationModel $tagModel, LanguageManagerInterface $languageManager)
  {
    $this->tagModel = $tagModel;
    $this->languageManager = $languageManager;
    add_action('rest_api_init', [$this, 'registerRestFields']);
  }

  public function registerRestFields(): void
  {
    register_rest_field(
      'product_tag',
      'translations',
      [
        'get_callback' => [$this, 'getConditionalTranslations'],
        'schema'       => $this->getTranslationsSchema(),
      ]
    );
  }

  public function getConditionalTranslations(array $object): object
  {
    $termId = $object['id'];
    $currentLanguage = $this->languageManager->getCurrentLanguageCode();

    if ($currentLanguage === $this->languageManager->getDefaultLanguageCode()) {
      return (object)[];
    }
    $translationData = $this->tagModel->getTranslations($termId, $currentLanguage);

    // Filter: Allow adding extra fields to the API response for tags
    $translationData = apply_filters('ecommerce_core_tag_api_translation_data', $translationData, $termId, $currentLanguage);

    if (!empty($translationData)) {
      return (object)[$currentLanguage => $translationData];
    }
    return (object)[];
  }

  private function getTranslationsSchema(): array
  {
    $schema = [
      'description' => 'Translation object, contains data only for the current non-default language.',
      'type' => 'object',
      'context' => ['view', 'edit'],
      'properties' => [],
      'additionalProperties' => [
        'description' => 'Translation data for a specific language.',
        'type' => 'object',
        'properties' => [
          'name' => ['description' => 'Translated name', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
          'description' => ['description' => 'Translated description', 'type' => 'string', 'context' => ['view', 'edit'], 'readonly' => true],
        ],
      ],
      'readonly' => true,
    ];

    // Filter: Allow themes to extend the JSON schema for tags
    return apply_filters('ecommerce_core_tag_api_translation_schema', $schema);
  }
}
