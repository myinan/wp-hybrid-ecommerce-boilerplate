<?php

namespace App\Features\CPTs\Project;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles the registration of the "Proje" (Project) Custom Post Type.
 */
class ProjectCPTService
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
      'name'                  => 'Projeler',
      'singular_name'         => 'Proje',
      'menu_name'             => 'Projeler',
      'name_admin_bar'        => 'Proje',
      'archives'              => 'Proje Arşivleri',
      'attributes'            => 'Proje Nitelikleri',
      'parent_item_colon'     => 'Üst Proje:',
      'all_items'             => 'Tüm Projeler',
      'add_new_item'          => 'Yeni Proje Ekle',
      'add_new'               => 'Yeni Ekle',
      'new_item'              => 'Yeni Proje',
      'edit_item'             => 'Projeyi Düzenle',
      'update_item'           => 'Projeyi Güncelle',
      'view_item'             => 'Projeyi Görüntüle',
      'view_items'            => 'Projeleri Görüntüle',
      'search_items'          => 'Proje Ara',
      'not_found'             => 'Proje bulunamadı',
      'not_found_in_trash'    => 'Çöp kutusunda proje bulunamadı',
      'featured_image'        => 'Öne Çıkan Görsel',
      'set_featured_image'    => 'Öne çıkan görseli ayarla',
      'remove_featured_image' => 'Öne çıkan görseli kaldır',
      'use_featured_image'    => 'Öne çıkan görsel olarak kullan',
      'insert_into_item'      => 'Projeye ekle',
      'uploaded_to_this_item' => 'Bu projeye yüklendi',
      'items_list'            => 'Proje listesi',
      'items_list_navigation' => 'Proje listesi navigasyonu',
      'filter_items_list'     => 'Proje listesini filtrele',
    ];

    $args = [
      'label'                 => 'Proje',
      'description'           => 'Web sitesinde yer alan projeler.',
      'labels'                => $labels,
      'supports'              => ['title', 'thumbnail', 'excerpt', 'revisions', 'page-attributes'], // 'editor' removed, 'page-attributes' added for order
      'hierarchical'          => false,
      'public'                => true,
      'show_ui'               => true,
      'show_in_menu'          => true,
      'menu_position'         => 21, // After Services
      'menu_icon'             => 'dashicons-portfolio',
      'show_in_admin_bar'     => true,
      'show_in_nav_menus'     => true,
      'can_export'            => true,
      'has_archive'           => 'projeler',
      'exclude_from_search'   => false,
      'publicly_queryable'    => true,
      'capability_type'       => 'post',
      'show_in_rest'          => true, // Enable for Gutenberg and REST API
      'rewrite'               => ['slug' => 'projeler', 'with_front' => false],
    ];

    // Allow client themes to modify the registration arguments (e.g. change slug, labels, icon)
    $args = apply_filters('ecommerce_core_cpt_project_args', $args);

    register_post_type('proje', $args);
  }
}
