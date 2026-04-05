<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTypes;

use App\Features\ProductTaxonomy\Attribute\AttributeTypes\Admin\AttributeTypesAdminService;
use App\Features\ProductTaxonomy\Attribute\AttributeTypes\Model\AttributeTypesModel;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Service to extend WooCommerce product attributes with a custom "Type" field
 * and add type-specific fields to attribute terms.
 * This service is instantiated by the DI container, which injects dependencies.
 */
class AttributeTypesService
{
  private AttributeTypesModel $model;
  private AttributeTypesAdminService $adminService;
  private array $registeredTaxonomies = [];

  /**
   * Constructor.
   * Injects dependencies and registers all necessary WordPress hooks.
   *
   * @param AttributeTypesModel $model The data model for attribute types.
   * @param AttributeTypesAdminService $adminService The service handling admin UI and logic.
   */
  public function __construct(AttributeTypesModel $model, AttributeTypesAdminService $adminService)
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
      add_action('admin_enqueue_scripts', [$this->adminService, 'enqueueAdminAssets']);
      $this->registerAttributeConfigHooks();
      $this->registerAttributeTermHooks();
    }
    add_action('created_term', [$this->adminService, 'handleTermMetaSave'], 10, 3);
    add_action('edited_term', [$this->adminService, 'handleTermMetaSave'], 10, 3);
  }

  /**
   * Registers hooks related to the main attribute configuration page.
   */
  private function registerAttributeConfigHooks(): void
  {
    add_action('woocommerce_after_add_attribute_fields', [$this->adminService, 'renderAddAttributeTypeField']);
    add_action('woocommerce_after_edit_attribute_fields', [$this->adminService, 'renderEditAttributeTypeField']);
    add_action('woocommerce_attribute_added', [$this->adminService, 'handleAttributeTypeSave'], 10, 1);
    add_action('woocommerce_attribute_updated', [$this->adminService, 'handleAttributeTypeSave'], 10, 1);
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
   * Helper function to register hooks for a single taxonomy to avoid duplication.
   *
   * @param object $attribute The attribute object from wc_get_attribute_taxonomies().
   */
  private function registerAttributeTaxonomyHooks(object $attribute): void
  {
    if (empty($attribute->attribute_name)) {
      return;
    }

    $taxonomy = 'pa_' . $attribute->attribute_name;
    if (isset($this->registeredTaxonomies[$taxonomy])) {
      return; // Avoid registering hooks multiple times
    }

    add_action($taxonomy . '_add_form_fields', [$this->adminService, 'renderAddTermFields']);
    add_action($taxonomy . '_edit_form_fields', [$this->adminService, 'renderEditTermFields'], 10, 2);
    add_filter('manage_edit-' . $taxonomy . '_columns', [$this->adminService, 'addAttributeTermColumns']);
    add_filter('manage_' . $taxonomy . '_custom_column', [$this->adminService, 'renderAttributeTermColumn'], 10, 3);
    $this->registeredTaxonomies[$taxonomy] = true;
  }

  /**
   * Callback function to set up hooks when a new attribute is added or updated.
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
