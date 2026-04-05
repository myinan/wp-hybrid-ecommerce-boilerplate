<?php

namespace App\Shared\Asset;

use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Utility service for managing static assets like Icons and Images.
 * This provides a PHP equivalent to the frontend Icon component.
 */
class AssetManager
{
  // Optional logger injection via setter to avoid breaking simple constructor if not needed elsewhere
  private ?LoggerInterface $logger = null;

  public function setLogger(LoggerInterface $logger): void
  {
    $this->logger = $logger;
  }

  /**
   * Generates the HTML markup for an SVG icon using the sprite system.
   * matches the logic of the React <Icon /> component.
   *
   * @param string $iconName The ID of the icon (without the 'icon-' prefix).
   * @param string $className Optional additional CSS classes.
   * @return string The rendered SVG HTML.
   */
  public function getIcon(string $iconName, string $className = ''): string
  {
    // Filter: Allow themes to dynamically remap icon names (e.g., 'cart' -> 'shopping-bag')
    $iconName = apply_filters('ecommerce_core_asset_icon_name', $iconName);

    // Basic validation
    if (empty($iconName)) {
      if ($this->logger) {
        $this->logger->warning('AssetManager: Icon name is empty.');
      }
      return '';
    }

    // Filter: Allow themes to globally append classes to specific or all icons
    $className = apply_filters('ecommerce_core_asset_icon_class', $className, $iconName);

    // Sanitize inputs for safety
    $safeIconName = esc_attr($iconName);
    $safeClassName = esc_attr($className);

    // Construct the BEM-style class
    $finalClass = trim("icon icon-{$safeIconName} {$safeClassName}");

    $html = sprintf(
      '<svg class="%1$s" aria-hidden="true" role="img"><use xlink:href="#icon-%2$s"></use></svg>',
      $finalClass,
      $safeIconName
    );

    // Filter: Allow themes to completely override the final SVG HTML output
    return apply_filters('ecommerce_core_asset_icon_html', $html, $iconName, $finalClass);
  }
}
