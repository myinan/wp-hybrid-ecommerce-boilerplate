<?php

namespace App\Features\Navigation\Walkers;

use Walker_Nav_Menu;
use App\Shared\Lang\DataTranslator;
use App\Shared\Asset\AssetManager;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * A Custom Navigation Walker for the mobile offcanvas menu.
 */
class MobileNavWalker extends Walker_Nav_Menu
{
  private ?DataTranslator $dataTranslator = null;
  private ?AssetManager $assetManager = null;

  public function __construct()
  {
    if (isset($GLOBALS['container'])) {
      $this->dataTranslator = $GLOBALS['container']->get('data_translator');
      $this->assetManager = $GLOBALS['container']->get('asset_manager');
    }
  }

  public function start_lvl(&$output, $depth = 0, $args = null)
  {
    // Depth 0 = The submenu coming off the main menu (Level 1)
    // Depth 1 = The submenu coming off a sub-item (Level 2)
    $level = $depth + 1;
    $indent = str_repeat("\t", $depth + 1);

    // Add explicit level class
    $output .= "\n$indent<ul class=\"mobile-menu-offcanvas__sub-menu mobile-menu-offcanvas__sub-menu--level-$level\">\n";
  }

  public function end_lvl(&$output, $depth = 0, $args = null)
  {
    $indent = str_repeat("\t", $depth + 1);
    $output .= "$indent</ul>\n";
  }

  public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
  {
    $indent = ($depth) ? str_repeat("\t", $depth) : '';

    $li_classes = empty($item->classes) ? [] : (array) $item->classes;
    $li_classes[] = 'mobile-menu-offcanvas__nav-item';
    // Add depth class for consistent targeting
    $li_classes[] = 'menu-item--depth-' . $depth;

    $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($li_classes), $item, $args, $depth));

    $output .= $indent . '<li class="' . esc_attr($class_names) . '">';

    $atts = [
      'title'  => !empty($item->attr_title) ? esc_attr($item->attr_title) : '',
      'target' => !empty($item->target) ? esc_attr($item->target) : '',
      'rel'    => !empty($item->xfn) ? esc_attr($item->xfn) : '',
      'href'   => !empty($item->url) ? esc_url($item->url) : '#',
      'class'  => 'mobile-menu-offcanvas__nav-link',
    ];

    // Theme-specific filter for JS attributes
    $atts = apply_filters('ecommerce_core_mobile_nav_link_attributes', $atts, $item, $depth);

    $attributes = '';
    foreach ($atts as $attr => $value) {
      if (!empty($value)) {
        $attributes .= ' ' . $attr . '="' . $value . '"';
      }
    }

    $title = apply_filters('the_title', $item->title, $item->ID);

    if ($this->dataTranslator) {
      // 1. Priority: Menu Item Label Translation
      // The DataTranslator handles the language check and fallback logic internally.
      $menuTranslation = $this->dataTranslator->getField('menu_label', $item->ID);

      if (!empty($menuTranslation)) {
        $title = $menuTranslation;
      }
      // 2. Fallback: Post Type Object Title Translation (Page, Post, or any CPT)
      // We check if item type is 'post_type' which covers all CPTs automatically
      elseif ($item->type === 'post_type') {
        $objectTranslation = $this->dataTranslator->getField('page_title', $item->object_id);
        if (!empty($objectTranslation)) {
          $title = $objectTranslation;
        }
      }
    }

    $title = apply_filters('ecommerce_core_mobile_nav_item_title', $title, $item);

    $item_output = $args->before;
    $item_output .= '<a' . $attributes . '>';
    $item_output .= $args->link_before . esc_html($title) . $args->link_after;
    $item_output .= '</a>';

    // --- TOGGLE BUTTON LOGIC ---
    // Only render the toggle button if:
    // 1. The item has children
    // 2. We are at Depth 0 (Top Level) OR Depth 1 (First Submenu).
    // This strictly prevents opening anything deeper than Level 2.
    if ($args->walker->has_children && $depth < 2 && $this->assetManager) {
      $item_output .= '<button class="mobile-menu-offcanvas__submenu-toggle" aria-expanded="false">' . $this->assetManager->getIcon('chevron-down', 'icon--stroke-thick') . '</button>';
    }

    $item_output .= $args->after;

    $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
  }

  public function end_el(&$output, $item, $depth = 0, $args = null)
  {
    $indent = ($depth) ? str_repeat("\t", $depth) : '';
    $output .= "$indent</li>\n";
  }
}
