<?php

namespace App\Shared\Api\WCStoreApi;

use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Base class for Store API extensions
 * 
 * Provides common functionality for all Store API extenders.
 * NOTE: Child classes MUST explicitly call registerEndpoint() in their constructor.
 */
abstract class StoreApiExtenderBase
{
  /**
   * Stores Rest Extending instance.
   *
   * @var ExtendSchema
   */
  protected $extend;

  /**
   * Plugin Identifier, unique to each extension.
   *
   * @var string
   */
  protected $identifier;

  /**
   * Supported endpoint identifiers.
   *
   * @var array
   */
  protected $supportedEndpoints = [];

  /**
   * Constructor
   *
   * @param string $identifier Unique identifier for this extension
   */
  public function __construct(string $identifier)
  {
    $this->identifier = $identifier;
    // We no longer register the 'product' endpoint by default.
    // Child classes must explicitly register their target endpoints.
  }

  /**
   * Register an endpoint to extend
   * 
   * @param string $endpointIdentifier The endpoint identifier to extend
   * @return self
   */
  public function registerEndpoint(string $endpointIdentifier)
  {
    if (!in_array($endpointIdentifier, $this->supportedEndpoints)) {
      $this->supportedEndpoints[] = $endpointIdentifier;
    }
    return $this;
  }

  /**
   * Initializes the class and hooks required data.
   */
  public function init()
  {
    // Check if WooCommerce Blocks is active
    if (!$this->isWoocommerceBlocksActive()) {
      return;
    }

    add_action('woocommerce_blocks_loaded', [$this, 'onBlocksLoaded']);

    // If woocommerce_blocks_loaded has already fired, initialize immediately
    if (did_action('woocommerce_blocks_loaded')) {
      $this->onBlocksLoaded();
    }
  }

  /**
   * Check if WooCommerce Blocks is active and available
   * 
   * @return bool
   */
  protected function isWoocommerceBlocksActive()
  {
    if (!class_exists('Automattic\\WooCommerce\\StoreApi\\StoreApi') || !class_exists('Automattic\\WooCommerce\\StoreApi\\Schemas\\ExtendSchema')) {
      return false;
    }

    return true;
  }

  /**
   * Initialize when WooCommerce Blocks are loaded
   */
  public function onBlocksLoaded()
  {
    try {
      if (!method_exists(StoreApi::class, 'container')) {
        return;
      }
      $container = StoreApi::container();
      if (!$container) {
        return;
      }
      try {
        $this->extend = $container->get(ExtendSchema::class);
        if ($this->extend) {
          $this->extendStore();
        }
      } catch (\Exception $e) {
        // Silent fail - Store API internal error
      }
    } catch (\Exception $e) {
      // Silent fail
    }
  }

  /**
   * Registers the actual data into each endpoint.
   */
  public function extendStore()
  {
    // Filter: Allow themes to dynamically turn off extension per endpoint for this specific identifier
    $endpointsToExtend = apply_filters("ecommerce_core_store_api_endpoints_{$this->identifier}", $this->supportedEndpoints, $this);

    foreach ($endpointsToExtend as $endpoint) {
      try {
        $dataCallbackMethod = $this->getDataCallbackMethod($endpoint);
        $schemaCallbackMethod = $this->getSchemaCallbackMethod($endpoint);

        if (!method_exists($this, $dataCallbackMethod) || !method_exists($this, $schemaCallbackMethod)) {
          continue;
        }

        $this->extend->register_endpoint_data([
          'endpoint'  => $endpoint,
          'namespace' => $this->identifier,
          'data_callback' => [$this, $dataCallbackMethod],
          'schema_callback' => [$this, $schemaCallbackMethod],
        ]);
      } catch (\Exception $e) {
        // Silent fail
      }
    }

    // Action: Fire an event after this specific extension has registered its data
    do_action("ecommerce_core_store_api_extended_{$this->identifier}", $this->extend, $endpointsToExtend);
  }

  /**
   * Get the data callback method name for an endpoint
   * 
   * @param string $endpoint The endpoint identifier
   * @return string The method name
   */
  protected function getDataCallbackMethod($endpoint)
  {
    $endpointType = $this->getEndpointType($endpoint);
    return 'extend' . ucfirst(str_replace('_', '', $endpointType)) . 'Data';
  }

  /**
   * Get the schema callback method name for an endpoint
   * 
   * @param string $endpoint The endpoint identifier
   * @return string The method name
   */
  protected function getSchemaCallbackMethod($endpoint)
  {
    $endpointType = $this->getEndpointType($endpoint);
    return 'extend' . ucfirst(str_replace('_', '', $endpointType)) . 'Schema';
  }

  /**
   * Get the endpoint type from the identifier
   * 
   * @param string $endpoint The endpoint identifier
   * @return string The endpoint type
   */
  protected function getEndpointType($endpoint)
  {
    // Check if WC is active before defining this map which uses WC classes
    if (!class_exists('WooCommerce')) {
      return 'product'; // Return a safe default
    }

    $map = [
      \Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema::IDENTIFIER  => 'product',
      \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER     => 'cart',
      \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER => 'cart_item',
      \Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema::IDENTIFIER => 'checkout',
    ];

    return $map[$endpoint] ?? 'product';
  }

  /**
   * Add data to product response
   * Default implementation for backward compatibility
   * 
   * @param object $product The product object
   * @return array Additional data for the API response
   */
  public function extendProductData($product)
  {
    return [];
  }

  /**
   * Define the schema for product data
   * Default implementation for backward compatibility
   * 
   * @return array Schema for the API response
   */
  public function extendProductSchema()
  {
    return [];
  }

  /**
   * Add data to cart response
   * Optional implementation for cart endpoint extension
   * 
   * @param array|null $cart Cart data (may not be passed for the main cart endpoint).
   * @return array Additional data for the API response
   */
  public function extendCartData($cart = null)
  {
    return [];
  }

  /**
   * Define the schema for cart data
   * Optional implementation for cart endpoint extension
   * 
   * @return array Schema for the API response
   */
  public function extendCartSchema()
  {
    return [];
  }

  /**
   * Add data to cart item response
   * Optional implementation for cart item endpoint extension
   * 
   * @param array $cart_item Cart item data
   * @return array Additional data for the API response
   */
  public function extendCartItemData($cart_item)
  {
    return [];
  }

  /**
   * Define the schema for cart item data
   * Optional implementation for cart item endpoint extension
   * 
   * @return array Schema for the API response
   */
  public function extendCartItemSchema()
  {
    return [];
  }

  /**
   * Add data to checkout response
   * Optional implementation for checkout endpoint extension
   * 
   * @param array|null $checkout Checkout data (may not be passed for the main checkout endpoint).
   * @return array Additional data for the API response
   */
  public function extendCheckoutData($checkout = null)
  {
    return [];
  }

  /**
   * Define the schema for checkout data
   * Optional implementation for checkout endpoint extension
   * 
   * @return array Schema for the API response
   */
  public function extendCheckoutSchema()
  {
    return [];
  }
}
