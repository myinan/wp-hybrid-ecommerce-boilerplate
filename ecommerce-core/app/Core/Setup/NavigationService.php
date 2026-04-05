<?php

namespace App\Core\Setup;

use App\Shared\Cache\Utils\TemplateCacheService;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles logic for navigation menus, specifically CPT highlighting and ancestor management.
 */
class NavigationService
{
  private TemplateCacheService $templateCache;

  public function __construct(TemplateCacheService $templateCache)
  {
    $this->templateCache = $templateCache;
    add_filter('wp_nav_menu_objects', [$this, 'handleCptMenuHighlighting'], 10, 2);
  }

  public function handleCptMenuHighlighting(array $sorted_menu_items, object $args): array
  {
    // Filterable map of Post Types to their Archive Templates.
    // This allows the client theme to register new CPTs or change the template path.
    $cptTemplateMap = apply_filters('ecommerce_core_cpt_nav_mapping', [
      'hizmet' => 'app/templates/service/archive-services.php',
      'proje'  => 'app/templates/project/archive-projects.php',
    ]);

    $currentPostType = get_post_type();

    if (!in_array($currentPostType, array_keys($cptTemplateMap)) || (!is_post_type_archive($currentPostType) && !is_singular($currentPostType))) {
      return $sorted_menu_items;
    }

    $targetPageId = $this->templateCache->getPageIdByTemplate($cptTemplateMap[$currentPostType]);

    if ($targetPageId === 0) return $sorted_menu_items;

    $menuItemToHighlight = null;

    foreach ($sorted_menu_items as $item) {
      if ($item->object === 'page' && (int)$item->object_id === $targetPageId) {
        $menuItemToHighlight = $item;
        if (is_post_type_archive($currentPostType)) {
          $item->classes[] = 'current-menu-item';
        } else {
          $item->classes[] = 'current-menu-ancestor';
        }
        $item->current = true;
        break;
      }
    }

    if ($menuItemToHighlight) {
      $parentId = (int) $menuItemToHighlight->menu_item_parent;
      while ($parentId > 0) {
        foreach ($sorted_menu_items as $parentItem) {
          if ((int) $parentItem->ID === $parentId) {
            $parentItem->classes[] = 'current-menu-ancestor';
            $parentItem->classes[] = 'current-menu-parent';
            $parentId = (int) $parentItem->menu_item_parent;
            continue 2;
          }
        }
        break;
      }
    }

    return $sorted_menu_items;
  }
}
