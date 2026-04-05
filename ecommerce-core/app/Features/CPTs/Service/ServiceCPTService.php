<?php

namespace App\Features\CPTs\Service;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles the registration of the "Hizmet" (Service) Custom Post Type.
 */
class ServiceCPTService
{
  /**
   * Constructor that hooks the registration method into WordPress 'init'.
   */
  public function __construct()
  {
    add_action('init', [$this, 'registerPostType']);
  }

  /**
   * Registers the custom post type with all its labels and arguments.
   */
  public function registerPostType(): void
  {
    $labels = [
      'name'                  => 'Hizmetler',
      'singular_name'         => 'Hizmet',
      'menu_name'             => 'Hizmetler',
      'name_admin_bar'        => 'Hizmet',
      'archives'              => 'Hizmet Arşivleri',
      'attributes'            => 'Hizmet Nitelikleri',
      'parent_item_colon'     => 'Üst Hizmet:',
      'all_items'             => 'Tüm Hizmetler',
      'add_new_item'          => 'Yeni Hizmet Ekle',
      'add_new'               => 'Yeni Ekle',
      'new_item'              => 'Yeni Hizmet',
      'edit_item'             => 'Hizmeti Düzenle',
      'update_item'           => 'Hizmeti Güncelle',
      'view_item'             => 'Hizmeti Görüntüle',
      'view_items'            => 'Hizmetleri Görüntüle',
      'search_items'          => 'Hizmet Ara',
      'not_found'             => 'Hizmet bulunamadı',
      'not_found_in_trash'    => 'Çöp kutusunda hizmet bulunamadı',
      'featured_image'        => 'Öne Çıkan Görsel',
      'set_featured_image'    => 'Öne çıkan görseli ayarla',
      'remove_featured_image' => 'Öne çıkan görseli kaldır',
      'use_featured_image'    => 'Öne çıkan görsel olarak kullan',
      'insert_into_item'      => 'Hizmete ekle',
      'uploaded_to_this_item' => 'Bu hizmete yüklendi',
      'items_list'            => 'Hizmet listesi',
      'items_list_navigation' => 'Hizmet listesi navigasyonu',
      'filter_items_list'     => 'Hizmet listesini filtrele',
    ];

    $args = [
      'label'                 => 'Hizmet',
      'description'           => 'Web sitesinde yer alan hizmetler.',
      'labels'                => $labels,
      'supports'              => ['title', 'thumbnail', 'excerpt', 'revisions', 'page-attributes'],
      'hierarchical'          => false,
      'public'                => true,
      'show_ui'               => true,
      'show_in_menu'          => true,
      'menu_position'         => 20,
      'menu_icon'             => 'dashicons-hammer', // Icon changed for Services
      'show_in_admin_bar'     => true,
      'show_in_nav_menus'     => true,
      'can_export'            => true,
      'has_archive'           => 'hizmetler',
      'exclude_from_search'   => false,
      'publicly_queryable'    => true,
      'capability_type'       => 'post',
      'show_in_rest'          => true,
      'rewrite'               => ['slug' => 'hizmetler', 'with_front' => false],
    ];

    // Allow client themes to modify the registration arguments (e.g. change slug, labels, icon)
    $args = apply_filters('ecommerce_core_cpt_service_args', $args);

    register_post_type('hizmet', $args);
  }
}
