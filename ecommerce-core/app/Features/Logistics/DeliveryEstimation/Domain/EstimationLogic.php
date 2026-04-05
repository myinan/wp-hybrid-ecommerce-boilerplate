<?php

namespace App\Features\Logistics\DeliveryEstimation\Domain;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Core logic engine for calculating delivery estimates.
 * Handles cascading processing times and method-specific transit times using business days.
 */
class EstimationLogic
{
  /**
   * Resolves the min/max preparation (processing) time for a specific product.
   * Priority: Product Override > Deepest Category Cascade > Global Fallback.
   */
  public function getProductProcessingTime(int $productId): array
  {
    $result = [
      'min' => (int)get_field('default_min_processing', 'option') ?: 1,
      'max' => (int)get_field('default_max_processing', 'option') ?: 2,
    ];

    $min = get_field('prod_min_processing', $productId);
    $max = get_field('prod_max_processing', $productId);

    if (is_numeric($min) && is_numeric($max)) {
      $result = ['min' => (int)$min, 'max' => (int)$max];
    } else {
      $categories = get_the_terms($productId, 'product_cat');
      if ($categories && !is_wp_error($categories)) {
        $cascadeResult = $this->resolveCategoryCascade($categories);
        if ($cascadeResult) {
          $result = $cascadeResult;
        }
      }
    }

    return apply_filters('ecommerce_core_product_processing_time', $result, $productId);
  }

  /**
   * Identifies the deepest category assigned to a product and cascades up the tree.
   */
  private function resolveCategoryCascade(array $terms): ?array
  {
    usort($terms, function ($a, $b) {
      $aAncestors = get_ancestors($a->term_id, 'product_cat');
      $bAncestors = get_ancestors($b->term_id, 'product_cat');
      return count($bAncestors) <=> count($aAncestors);
    });

    foreach ($terms as $term) {
      $currentTermId = $term->term_id;
      while ($currentTermId) {
        $min = get_field('cat_min_processing', 'product_cat_' . $currentTermId);
        $max = get_field('cat_max_processing', 'product_cat_' . $currentTermId);

        if (is_numeric($min) && is_numeric($max)) {
          return ['min' => (int)$min, 'max' => (int)$max];
        }

        $termObj = get_term($currentTermId, 'product_cat');
        $currentTermId = ($termObj && $termObj->parent) ? $termObj->parent : 0;
      }
    }
    return null;
  }

  /**
   * Resolves the transit time for a specific method instance.
   * Uses specific instance settings or differentiated global fallbacks.
   */
  public function getTransitTime(?string $chosenMethodId): array
  {
    $methodName = '';
    $instanceId = '';
    $result = null;

    if ($chosenMethodId) {
      // Handle both "method_id:instance_id" and plain "method_id" formats
      if (strpos($chosenMethodId, ':') !== false) {
        $parts = explode(':', $chosenMethodId);
        $methodName = $parts[0] ?? '';
        $instanceId = $parts[1] ?? '';
      } else {
        $methodName = $chosenMethodId;
      }

      // 1. Try to get specific instance settings from WooCommerce options
      if ($methodName && $instanceId) {
        $optionName = 'woocommerce_' . $methodName . '_' . $instanceId . '_settings';
        $settings = get_option($optionName);

        if (
          is_array($settings) &&
          isset($settings['min_transit']) && is_numeric($settings['min_transit']) &&
          isset($settings['max_transit']) && is_numeric($settings['max_transit'])
        ) {
          $result = [
            'min' => (int)$settings['min_transit'],
            'max' => (int)$settings['max_transit']
          ];
        }
      }
    }

    if (!$result) {
      // 2. If instance settings are empty, apply method-aware global fallbacks
      $pickupMethods = ['local_pickup', 'pickup_location'];

      if (in_array($methodName, $pickupMethods, true)) {
        $result = [
          'min' => (int)get_field('default_pickup_min_transit', 'option'),
          'max' => (int)get_field('default_pickup_max_transit', 'option'),
        ];
      } else {
        // 3. Final Fallback: Standard Cargo
        $result = [
          'min' => (int)get_field('default_min_transit', 'option') ?: 2,
          'max' => (int)get_field('default_max_transit', 'option') ?: 4,
        ];
      }
    }

    return apply_filters('ecommerce_core_shipping_transit_time', $result, $chosenMethodId);
  }

  /**
   * Helper to calculate a timestamp after N business days (Mon-Fri).
   */
  private function calculateDateAfterBusinessDays(int $daysToAdd): int
  {
    // Themes can hook here to inject custom holiday logic (e.g. skipping national holidays)
    $customTimestamp = apply_filters('ecommerce_core_business_days_timestamp', null, $daysToAdd);
    if ($customTimestamp !== null) {
      return (int) $customTimestamp;
    }

    $currentTimestamp = current_time('timestamp');
    if ($daysToAdd <= 0) {
      return $currentTimestamp;
    }

    $addedDays = 0;
    $tempTimestamp = $currentTimestamp;
    while ($addedDays < $daysToAdd) {
      $tempTimestamp = strtotime('+1 day', $tempTimestamp);
      $dayOfWeek = (int)date('N', $tempTimestamp);
      if ($dayOfWeek < 6) { // 1-5 is Mon-Fri
        $addedDays++;
      }
    }
    return $tempTimestamp;
  }

  /**
   * Formats numeric days into localized date strings.
   */
  public function formatEstimate(int $minDays, int $maxDays): array
  {
    $minTimestamp = $this->calculateDateAfterBusinessDays($minDays);
    $maxTimestamp = $this->calculateDateAfterBusinessDays($maxDays);

    $minStr = date_i18n('j M', $minTimestamp);
    $maxStr = date_i18n('j M', $maxTimestamp);

    $estimate = [
      'min_date'       => $minStr,
      'max_date'       => $maxStr,
      'min_days'       => $minDays,
      'max_days'       => $maxDays,
      'display_string' => ($minStr === $maxStr) ? $minStr : sprintf('%s - %s', $minStr, $maxStr)
    ];

    return apply_filters('ecommerce_core_formatted_delivery_estimate', $estimate);
  }
}
