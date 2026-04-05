<?php

namespace App\Features\Navigation\Walkers;

use Walker_Nav_Menu;
use App\Shared\Lang\DataTranslator;
use App\Shared\Asset\AssetManager;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * A Custom Navigation Walker for the desktop header menu.
 * Now aligned with Mega Menu injection logic.
 */
class DesktopNavWalker extends Walker_Nav_Menu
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
    $level = $depth + 1;
    $indent = str_repeat("\t", $depth);
    $output .= "\n$indent<ul class=\"sub-menu sub-menu--level-$level\">\n";
  }

  public function end_lvl(&$output, $depth = 0, $args = null)
  {
    $indent = str_repeat("\t", $depth);
    $output .= "$indent</ul>\n";
  }

  public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
  {
    $indent = ($depth) ? str_repeat("\t", $depth) : '';

    $li_classes = empty($item->classes) ? [] : (array) $item->classes;
    $li_classes[] = 'menu-item--depth-' . $depth;

    $hasMegaMenu = false;
    if (function_exists('get_field')) {
      $hasMegaMenu = get_field('enable_mega_menu', $item->ID);
    }

    if ($hasMegaMenu) {
      $li_classes[] = 'menu-item--has-mega-menu';
    }

    $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($li_classes), $item, $args, $depth));
    $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

    $output .= $indent . '<li' . $class_names . '>';

    $atts = [
      'title'  => !empty($item->attr_title) ? esc_attr($item->attr_title) : '',
      'target' => !empty($item->target) ? esc_attr($item->target) : '',
      'rel'    => !empty($item->xfn) ? esc_attr($item->xfn) : '',
      'href'   => !empty($item->url) ? esc_url($item->url) : '#',
      'class'  => 'desktop-navigation__link',
    ];

    // Core WP Filter
    $atts = apply_filters('nav_menu_link_attributes', $atts, $item, $args, $depth);

    // Theme-specific filter for easier JS-targeted attributes
    $atts = apply_filters('ecommerce_core_desktop_nav_link_attributes', $atts, $item, $depth);

    $attributes = '';
    foreach ($atts as $attr => $value) {
      if (!empty($value)) {
        $attributes .= ' ' . $attr . '="' . $value . '"';
      }
    }

    // Title Translation Logic
    $title = apply_filters('the_title', $item->title, $item->ID);

    if ($this->dataTranslator) {
      $menuTranslation = $this->dataTranslator->getField('menu_label', $item->ID);

      if (!empty($menuTranslation)) {
        $title = $menuTranslation;
      } elseif ($item->type === 'post_type') {
        $objectTranslation = $this->dataTranslator->getField('page_title', $item->object_id);
        if (!empty($objectTranslation)) {
          $title = $objectTranslation;
        }
      }
    }

    // Allow theme to override final resolved title
    $title = apply_filters('ecommerce_core_desktop_nav_item_title', $title, $item);

    $item_output = $args->before;
    $item_output .= '<a' . $attributes . '>';
    $item_output .= $args->link_before . esc_html($title) . $args->link_after;

    if ($args->walker->has_children && $depth < 2 && $this->assetManager) {
      $item_output .= $this->assetManager->getIcon('chevron-down', 'desktop-navigation__submenu-indicator');
    }

    $item_output .= '</a>';

    if ($hasMegaMenu) {
      $item_output .= '<div class="mega-menu-wrapper" data-hydrate-component="MegaMenu"></div>';
    }

    $item_output .= $args->after;

    $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
  }

  public function end_el(&$output, $item, $depth = 0, $args = null)
  {
    $output .= "</li>\n";
  }
}
