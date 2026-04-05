<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTranslations;

use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Admin\AttributeTranslationsAdminService;
use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Model\AttributeTranslationsModel;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service to extend WooCommerce product attributes with translation fields.
 * This service is instantiated by the DI container, which injects dependencies.
 */
class AttributeTranslationsService
{
  private AttributeTranslationsModel $model;
  private AttributeTranslationsAdminService $adminService;
  private array $registeredTaxonomies = [];

  /**
   * Constructor.
   * Injects dependencies and registers all necessary WordPress hooks.
   *
   * @param AttributeTranslationsModel $model The data model for attribute translations.
   * @param AttributeTranslationsAdminService $adminService The service handling admin UI and logic.
   */
  public function __construct(AttributeTranslationsModel $model, AttributeTranslationsAdminService $adminService)
  {
    $this->model = $model;
    $this->adminService = $adminService;
    $this->registerHooks();
  }

  /**
   * Registers all WordPress hooks for this service.
   */
  private function registerHooks(): void
  {
    if (is_admin()) {
      $this->registerAttributeConfigHooks();
      $this->registerAttributeTermHooks();
    }
    // These hooks are for saving term meta, triggered by WordPress
    add_action('created_term', [$this->adminService, 'handleTermTranslationsSave'], 10, 3);
    add_action('edited_term', [$this->adminService, 'handleTermTranslationsSave'], 10, 3);
  }

  /**
   * Registers hooks related to the main attribute configuration page.
   */
  private function registerAttributeConfigHooks(): void
  {
    add_action('woocommerce_after_add_attribute_fields', [$this->adminService, 'renderAddAttributeTranslationFields']);
    add_action('woocommerce_after_edit_attribute_fields', [$this->adminService, 'renderEditAttributeTranslationFields']);
    add_action('woocommerce_attribute_added', [$this->adminService, 'handleAttributeTranslationsSave'], 10, 1);
    add_action('woocommerce_attribute_updated', [$this->adminService, 'handleAttributeTranslationsSave'], 10, 1);
  }

  /**
   * Registers hooks for each individual product attribute taxonomy (e.g., pa_color).
   */
  private function registerAttributeTermHooks(): void
  {
    $attributeTaxonomies = $this->model->getAttributeTaxonomies();
    if (empty($attributeTaxonomies)) {
      return;
    }

    foreach ($attributeTaxonomies as $attribute) {
      $this->registerAttributeTaxonomyHooks($attribute);
    }

    // Also hook into attribute creation/updates to register hooks for new taxonomies
    add_action('woocommerce_attribute_added', [$this, 'setupAttributeHooks'], 20);
    add_action('woocommerce_attribute_updated', [$this, 'setupAttributeHooks'], 20);
  }

  /**
   * Helper function to register hooks for a single taxonomy.
   *
   * @param object $attribute The attribute object.
   */
  private function registerAttributeTaxonomyHooks(object $attribute): void
  {
    if (empty($attribute->attribute_name)) {
      return;
    }

    $taxonomy = 'pa_' . $attribute->attribute_name;
    if (isset($this->registeredTaxonomies[$taxonomy])) {
      return;
    }

    add_action($taxonomy . '_add_form_fields', [$this->adminService, 'renderAddTermTranslationFields']);
    add_action($taxonomy . '_edit_form_fields', [$this->adminService, 'renderEditTermTranslationFields'], 10, 2);
    $this->registeredTaxonomies[$taxonomy] = true;
  }

  /**
   * Callback to set up hooks when a new attribute is added or updated.
   *
   * @param int $attributeId The ID of the attribute being saved.
   */
  public function setupAttributeHooks(int $attributeId): void
  {
    $attribute = $this->model->getAttribute($attributeId);
    if ($attribute) {
      $this->registerAttributeTaxonomyHooks($attribute);
    }
  }
}
