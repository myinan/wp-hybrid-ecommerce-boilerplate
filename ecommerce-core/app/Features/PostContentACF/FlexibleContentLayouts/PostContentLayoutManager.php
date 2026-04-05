<?php

namespace App\Features\PostContentACF\FlexibleContentLayouts;

use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Accordion;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Checklist;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Header;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\ImageWithFeatures;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\SingleImage;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Video;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Gallery;
use App\Features\PostContentACF\FlexibleContentLayouts\Layouts\Wysiwyg;
use App\Shared\Logger\LoggerInterface;

if (!defined('ABSPATH')) {
  exit;
}

/**
 * Manages the registration of ACF Flexible Content field groups for post types.
 * This class orchestrates assigning specific layouts to different post types.
 */
class PostContentLayoutManager
{
  private FlexibleContentLayoutsRegistry $registry;
  private AcfFieldGroupRegistrar $fieldGroupRegistrar;
  private LoggerInterface $logger;

  public function __construct(
    FlexibleContentLayoutsRegistry $registry,
    AcfFieldGroupRegistrar $fieldGroupRegistrar,
    LoggerInterface $logger
  ) {
    $this->registry = $registry;
    $this->fieldGroupRegistrar = $fieldGroupRegistrar;
    $this->logger = $logger;

    $this->registerAllLayouts();
    $this->registerFlexibleContentGroup();
  }

  /**
   * Registers all individual layout classes with the registry.
   */
  private function registerAllLayouts(): void
  {
    $layoutsToRegister = [
      'post_header' => Header::class,
      'post_wysiwyg' => Wysiwyg::class,
      'post_single_image' => SingleImage::class,
      'post_checklist' => Checklist::class,
      'post_image_with_features' => ImageWithFeatures::class,
      'post_accordion' => Accordion::class,
      'post_video' => Video::class,
      'post_gallery' => Gallery::class,
    ];

    // Allow client themes to register their own layout classes for posts/CPTs
    $layoutsToRegister = apply_filters('ecommerce_core_post_content_layout_classes', $layoutsToRegister);

    foreach ($layoutsToRegister as $key => $class) {
      $this->registry->register($key, $class);
    }
  }

  /**
   * Gathers all registered layout definitions and instructs the Registrar
   * to register the flexible content field group for the specified post types.
   */
  private function registerFlexibleContentGroup(): void
  {
    $allLayoutKeys = $this->registry->getAllLayoutKeys();
    $allLayoutFields = $this->registry->getLayoutFieldsByKeys($allLayoutKeys);

    if (empty($allLayoutFields)) {
      $this->logger->warning('PostContentLayoutManager: No layouts found. Post content sections will not be registered.');
      return;
    }

    // Define default location rules
    $locationRules = [
      [['param' => 'post_type', 'operator' => '==', 'value' => 'hizmet']],
      [['param' => 'post_type', 'operator' => '==', 'value' => 'proje']],
      [['param' => 'post_type', 'operator' => '==', 'value' => 'post']],
    ];

    // Allow themes to add more post types or modify the rules
    $locationRules = apply_filters('ecommerce_core_post_content_location_rules', $locationRules);

    $this->fieldGroupRegistrar->register(
      'group_post_content_sections',
      'Post Content Sections',
      $allLayoutFields,
      $locationRules,
      'post_content_sections' // Field name for post content
    );
  }
}
