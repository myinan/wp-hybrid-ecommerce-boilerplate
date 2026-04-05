<?php

/**
 * Feature List (Trust Badges) Partial
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$items = $data['items'] ?? [];

if (empty($items)) return;

global $container;
$assetManager = $container->get('asset_manager');

// List of icons in our sprite that are drawn with paths intended for fill only
$filledIcons = [
  'whatsapp-filled',
  'credit-card-security',
  'heart-filled',
  'shopping-cart-filled'
];
?>

<section class="feature-list">
  <div class="feature-list__container">
    <div class="feature-list__grid">
      <?php foreach ($items as $item) :
        $iconName = $item['icon'];
        $isFilled = in_array($iconName, $filledIcons);

        // icon--filled removes stroke and applies fill: currentColor
        // feature-list__icon--outline applies a thinner stroke-width
        $modifierClass = $isFilled ? 'icon--filled' : 'feature-list__icon--outline';
        $fullIconClass = 'feature-list__icon ' . $modifierClass;
      ?>
        <div class="feature-list__item" data-gsap="fade" data-gsap-duration="1">
          <div class="feature-list__icon-wrapper">
            <?php echo $assetManager->getIcon($iconName, $fullIconClass); ?>
          </div>
          <div class="feature-list__content">
            <h3 class="feature-list__title"><?php echo esc_html($item['title']); ?></h3>
            <p class="feature-list__sub-title"><?php echo esc_html($item['sub_title']); ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>