<?php

namespace App\Features\Logistics\ReturnAvailability\Domain;

use App\Shared\Lang\DataTranslator;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Core logic engine for calculating return availability.
 * Resolves priority: Product > Category > Global.
 */
class ReturnAvailabilityLogic
{
  private DataTranslator $dataTranslator;

  public function __construct(DataTranslator $dataTranslator)
  {
    $this->dataTranslator = $dataTranslator;
  }

  /**
   * Calculates the return availability for a specific product.
   * 
   * @param int $productId The ID of the product.
   * @return array Contains 'is_returnable' (bool), 'days' (int|null), 'display_string' (string).
   */
  public function getReturnability(int $productId): array
  {
    $status = 'default';
    $days = null;

    // 1. Check Product-Level Override
    $prodStatus = get_field('prod_return_available', $productId);
    if ($prodStatus && $prodStatus !== 'default') {
      $status = $prodStatus; // 'yes' or 'no'
      if ($status === 'yes') {
        $days = (int) get_field('prod_return_days', $productId);
      }
    }

    // 2. Check Category-Level Cascade (if still default)
    if ($status === 'default') {
      $categories = get_the_terms($productId, 'product_cat');
      if ($categories && !is_wp_error($categories)) {
        $categoryOverride = $this->resolveCategoryCascade($categories);
        if ($categoryOverride) {
          $status = $categoryOverride['status'];
          $days = $categoryOverride['days'];
        }
      }
    }

    // 3. Check Global Settings (if still default)
    if ($status === 'default') {
      $isGlobalAvailable = get_field('default_return_available', 'option');
      $status = $isGlobalAvailable ? 'yes' : 'no';
      if ($status === 'yes') {
        $days = (int) get_field('default_return_days', 'option');
      }
    }

    // Filter the resolved raw values before formatting
    $filtered = apply_filters('ecommerce_core_return_availability_raw', [
      'status' => $status,
      'days'   => $days
    ], $productId);

    $status = $filtered['status'];
    $days = $filtered['days'];

    // 4. Final Data Construction
    $isReturnable = ($status === 'yes');
    $finalDays = $isReturnable ? ($days ?: 14) : null;

    // 5. Generate Display String using DataTranslator
    $displayString = '';

    if ($isReturnable) {
      $template = $this->dataTranslator->getOption('return_available_text');
      if (empty($template)) {
        $template = '%s Gün İade Hakkı'; // Hard fallback
      }
      $displayString = sprintf($template, $finalDays);
    } else {
      $text = $this->dataTranslator->getOption('return_not_available_text');
      if (empty($text)) {
        $text = 'İade Yok'; // Hard fallback
      }
      $displayString = $text;
    }

    // Filter final result
    return apply_filters('ecommerce_core_return_availability_result', [
      'is_returnable' => $isReturnable,
      'days' => $finalDays,
      'display_string' => $displayString
    ], $productId);
  }

  private function resolveCategoryCascade(array $terms): ?array
  {
    usort($terms, function ($a, $b) {
      $aAncestors = get_ancestors($a->term_id, 'product_cat');
      $bAncestors = get_ancestors($b->term_id, 'product_cat');
      return count($bAncestors) <=> count($aAncestors); // DESC
    });

    foreach ($terms as $term) {
      $currentTermId = $term->term_id;
      while ($currentTermId) {
        $status = get_field('cat_return_available', 'product_cat_' . $currentTermId);

        if ($status && $status !== 'default') {
          $days = (int) get_field('cat_return_days', 'product_cat_' . $currentTermId);
          return ['status' => $status, 'days' => $days];
        }

        $termObj = get_term($currentTermId, 'product_cat');
        $currentTermId = ($termObj && $termObj->parent) ? $termObj->parent : 0;
      }
    }

    return null;
  }
}
