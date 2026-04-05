<?php

namespace App\Features\ProductTaxonomy\Attribute\Api\Controllers;

use App\Shared\Api\Response\ApiResponseBuilder;
use App\Features\Product\Shared\ProductAttributeDataHelper;
use App\Shared\Logger\LoggerInterface;
use WP_REST_Request;

if (!defined('ABSPATH')) {
  exit;
}

class AttributeController
{
  private ProductAttributeDataHelper $attributeHelper;
  private ApiResponseBuilder $response;
  private LoggerInterface $logger;

  public function __construct(
    ProductAttributeDataHelper $attributeHelper,
    ApiResponseBuilder $response,
    LoggerInterface $logger
  ) {
    $this->attributeHelper = $attributeHelper;
    $this->response = $response;
    $this->logger = $logger;
  }

  public function getItems(WP_REST_Request $request)
  {
    $attributesData = [];

    // Filter: Allow themes to intercept or modify the list of attribute taxonomies
    $attributeTaxonomies = apply_filters('ecommerce_core_api_attribute_taxonomies', wc_get_attribute_taxonomies());

    if (empty($attributeTaxonomies)) {
      return $this->response->success([]);
    }

    foreach ($attributeTaxonomies as $tax) {
      $attributeId = $tax->attribute_id;
      $taxonomyName = 'pa_' . $tax->attribute_name;
      $displayType = $this->attributeHelper->getAttributeDisplayType($attributeId);

      // Filter: Allow themes to modify term fetching rules (e.g. showing empty terms)
      $termArgs = apply_filters('ecommerce_core_api_attribute_terms_args', [
        'taxonomy' => $taxonomyName,
        'hide_empty' => true
      ], $taxonomyName);

      $terms = get_terms($termArgs);

      if (is_wp_error($terms)) {
        $this->logger->warning('AttributeController: Failed to fetch terms for attribute.', [
          'taxonomy' => $taxonomyName,
          'attribute_id' => $attributeId,
          'error' => $terms->get_error_message()
        ]);
        continue;
      }

      if (empty($terms)) {
        continue;
      }

      $formattedTerms = [];
      foreach ($terms as $term) {
        $termData = [
          'id'   => $term->term_id,
          'name' => $term->name,
          'slug' => $term->slug,
          'count' => $term->count,
        ];

        $translatedTermName = $this->attributeHelper->getTermTranslation($term->term_id, $term->name);
        if ($translatedTermName !== $term->name) {
          $termData['translated_name'] = $translatedTermName;
        }

        // Add type-specific data (color hex, image url) and allow theme filtering via the helper
        $formattedTerms[] = $this->attributeHelper->addTermTypeSpecificData($termData, $term, $displayType);
      }

      $attributeNameTranslated = $this->attributeHelper->getAttributeTranslation($attributeId, $tax->attribute_label);

      $attributesData[] = [
        'id'            => $attributeId,
        'name'          => $tax->attribute_label,
        'translated_name' => $attributeNameTranslated,
        'slug'          => $tax->attribute_name,
        'taxonomy'      => $taxonomyName,
        'display_type'  => $displayType,
        'terms'         => $formattedTerms,
      ];
    }

    // Filter: Modify the entire response payload before sending to frontend
    $attributesData = apply_filters('ecommerce_core_api_attributes_response_data', $attributesData);

    return $this->response->success($attributesData);
  }
}
