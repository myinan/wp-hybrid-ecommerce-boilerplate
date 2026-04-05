<?php
// Expects $headerData, $headerDataProvider, $view, and $assetManager
$headerData = $args['headerData'] ?? [];
$headerDataProvider = $args['headerDataProvider'] ?? null;
$view = $args['view'] ?? null;
$assetManager = $args['assetManager'] ?? null;

$productCategories = $headerData['productCategories'] ?? [];
$allParentPanels = $headerData['allParentPanels'] ?? [];
$logoUrl = $headerData['logoUrl'] ?? '';
$homeUrl = $headerData['homeUrl'] ?? '/';
$siteName = $headerData['siteName'] ?? '';
?>

<div id="mobile-menu-offcanvas-wrapper" class="offcanvas-wrapper mobile-menu-offcanvas-wrapper" aria-hidden="true">
  <div class="offcanvas-overlay mobile-menu-offcanvas__overlay" tabindex="-1"></div>
  <div id="mobile-menu-offcanvas" class="offcanvas-panel mobile-menu-offcanvas__panel" role="dialog" aria-modal="true" aria-labelledby="mobile-menu-offcanvas-title">

    <!-- Header: Tabs & Close Button -->
    <div class="offcanvas-header mobile-menu-offcanvas__header">
      <!-- Tab Buttons -->
      <div class="mobile-menu-offcanvas__tabs">
        <!-- Menu Tab (Default Active) -->
        <button class="mobile-menu-offcanvas__tab-btn is-active" data-target="tab-menu">
          <?php echo esc_html($view->t('mobileMenuOffcanvas.tabMenu')); ?>
        </button>
        <!-- Categories Tab -->
        <button class="mobile-menu-offcanvas__tab-btn" data-target="tab-categories">
          <?php echo esc_html($view->t('mobileMenuOffcanvas.tabCategories')); ?>
        </button>

        <?php do_action('ecommerce_core_mobile_offcanvas_tabs', $headerData); ?>
      </div>

      <button class="offcanvas-close-btn mobile-menu-offcanvas__close-button" aria-label="Close menu">
        <?php echo $assetManager->getIcon('x-mark', 'icon--stroke-thickest'); ?>
      </button>
    </div>

    <div class="offcanvas-body mobile-menu-offcanvas__body">

      <!-- TAB 1: MAIN MENU (Standard List + Footer) -->
      <div id="tab-menu" class="mobile-menu-offcanvas__tab-pane is-active">

        <!-- Section 1: Shopping -->
        <div class="mobile-menu-section">
          <h3 class="mobile-menu-section__title"><?php echo esc_html($view->t('mobileMenu.shopping')); ?></h3>
          <?php
          echo $headerDataProvider->getCachedMenuHtml(
            'mobile_shopping_menu',
            new \App\Features\Navigation\Walkers\MobileNavWalker(),
            'mobile-menu-offcanvas__nav-list',
            'nav',
            'mobile-menu-offcanvas__nav'
          );
          ?>
        </div>

        <!-- Section 2: Corporate -->
        <div class="mobile-menu-section">
          <h3 class="mobile-menu-section__title"><?php echo esc_html($view->t('mobileMenu.corporate')); ?></h3>
          <?php
          echo $headerDataProvider->getCachedMenuHtml(
            'mobile_corporate_menu',
            new \App\Features\Navigation\Walkers\MobileNavWalker(),
            'mobile-menu-offcanvas__nav-list',
            'nav',
            'mobile-menu-offcanvas__nav'
          );
          ?>
        </div>

        <!-- Section 3: Legal -->
        <div class="mobile-menu-section">
          <h3 class="mobile-menu-section__title"><?php echo esc_html($view->t('mobileMenu.legal')); ?></h3>
          <?php
          echo $headerDataProvider->getCachedMenuHtml(
            'mobile_legal_menu',
            new \App\Features\Navigation\Walkers\MobileNavWalker(),
            'mobile-menu-offcanvas__nav-list',
            'nav',
            'mobile-menu-offcanvas__nav'
          );
          ?>
        </div>

        <!-- FOOTER (Only in Tab 1) -->
        <div class="mobile-menu-footer">
          <!-- Contact Info -->
          <div class="mobile-menu-footer__contact">
            <h4 class="mobile-menu-footer__title"><?php echo esc_html($view->t('mobileMenuOffcanvas.contactTitle')); ?></h4>
            <ul class="mobile-menu-footer__list">
              <?php if (!empty($headerData['contactDetails']['phone1'])) : ?>
                <li>
                  <?php echo $assetManager->getIcon('phone-filled', 'icon--filled'); ?>
                  <a href="tel:<?php echo esc_attr(str_replace(' ', '', $headerData['contactDetails']['phone1'])); ?>"><?php echo esc_html($headerData['contactDetails']['phone1']); ?></a>
                </li>
              <?php endif; ?>
              <?php if (!empty($headerData['contactDetails']['email'])) : ?>
                <li>
                  <?php echo $assetManager->getIcon('envelope-filled', 'icon--filled'); ?>
                  <a href="mailto:<?php echo esc_attr($headerData['contactDetails']['email']); ?>"><?php echo esc_html($headerData['contactDetails']['email']); ?></a>
                </li>
              <?php endif; ?>
            </ul>
          </div>

          <!-- Social Media -->
          <?php if (!empty($headerData['socials'])) : ?>
            <div class="mobile-menu-footer__socials">
              <h4 class="mobile-menu-footer__title"><?php echo esc_html($view->t('mobileMenuOffcanvas.followUsTitle')); ?></h4>
              <ul class="social-links">
                <?php foreach ($headerData['socials'] as $social) :
                  $icon_name = '';
                  $icon_class = 'icon--filled';
                  switch ($social['key']) {
                    case 'youtube':
                      $icon_name = 'youtube-filled';
                      break;
                    case 'facebook':
                      $icon_name = 'facebook-filled';
                      break;
                    case 'twitter_x':
                      $icon_name = 'twitter-x-outlined';
                      break;
                    case 'linkedin':
                      $icon_name = 'linkedin-filled';
                      break;
                    case 'instagram':
                      $icon_name = 'instagram-outlined';
                      break;
                    case 'pinterest':
                      $icon_name = 'pinterest-filled';
                      break;
                    default:
                      $icon_name = apply_filters('ecommerce_core_social_icon_name', '', $social['key']);
                      break;
                  }
                ?>
                  <li>
                    <a href="<?php echo esc_url($social['url']); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($social['name']); ?>">
                      <?php if ($icon_name) echo $assetManager->getIcon($icon_name, $icon_class); ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <!-- Bottom Row: Logo & Language -->
          <div class="mobile-menu-footer__bottom">
            <!-- Logo -->
            <div class="mobile-menu-footer__logo">
              <a href="<?php echo esc_url($homeUrl); ?>">
                <?php if ($logoUrl) : ?>
                  <img src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($siteName); ?>">
                <?php else : ?>
                  <span class="site-title"><?php echo esc_html($siteName); ?></span>
                <?php endif; ?>
              </a>
            </div>

            <!-- Language Switcher -->
            <div id="language-switcher-root-mobile">
              <div data-hydrate-component="LanguageSwitcher"></div>
            </div>
          </div>
        </div>
        <!-- END FOOTER -->

      </div>
      <!-- END TAB 1 -->

      <!-- TAB 2: CATEGORIES (DRILL-DOWN) -->
      <div id="tab-categories" class="mobile-menu-offcanvas__tab-pane mobile-drilldown-container">
        <?php if (class_exists('WooCommerce') && !empty($productCategories)) : ?>

          <!-- LEVEL 1: Root Categories (Cards) -->
          <div id="drilldown-root" class="mobile-drilldown-view is-current">
            <ul class="mobile-cat-cards">
              <?php foreach ($productCategories as $category) : ?>
                <?php
                // If has children, we drill down. If not, normal link.
                $hasChildren = !empty($category['children']);
                $bgStyle = !empty($category['image']) ? 'style="background-image: url(' . esc_url($category['image']) . ');"' : '';
                ?>
                <li class="mobile-cat-card" <?php echo $bgStyle; ?>>
                  <div class="mobile-cat-card__overlay"></div>

                  <?php if ($hasChildren) : ?>
                    <!-- Button triggers JS Drill Down -->
                    <button class="mobile-cat-card__trigger" data-target-panel="panel-<?php echo esc_attr($category['id']); ?>">
                      <span class="mobile-cat-card__title"><?php echo esc_html($category['name']); ?></span>
                    </button>
                  <?php else : ?>
                    <!-- Direct Link -->
                    <a href="<?php echo esc_url($category['link']); ?>" class="mobile-cat-card__link">
                      <span class="mobile-cat-card__title"><?php echo esc_html($category['name']); ?></span>
                    </a>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>

          <!-- RECURSIVE PANELS: Rendered as sibling panels for stack navigation -->
          <div id="drilldown-panels">
            <?php foreach ($allParentPanels as $parentCategory) : ?>
              <div id="panel-<?php echo esc_attr($parentCategory['id']); ?>" class="mobile-drilldown-panel">

                <!-- Panel Header: Back Button -->
                <div class="mobile-drilldown-panel__header">
                  <button class="mobile-drilldown-back-btn">
                    <?php echo $assetManager->getIcon('arrow-left', 'icon--stroke-thick'); ?>
                    <span><?php echo esc_html($parentCategory['name']); ?></span>
                  </button>
                </div>

                <!-- "All Products" Link for this parent -->
                <div class="mobile-drilldown-panel__all-link">
                  <a href="<?php echo esc_url($parentCategory['link']); ?>">
                    <span class="mobile-subcat-all-text">
                      <?php echo esc_html($view->t('mobileMenuOffcanvas.allCategoryProducts', ['categoryName' => $parentCategory['name']])); ?>
                    </span>
                  </a>
                </div>

                <!-- Children List -->
                <ul class="mobile-subcat-list">
                  <?php foreach ($parentCategory['children'] as $child) :
                    $childHasSub = !empty($child['children']);
                  ?>
                    <li>
                      <?php if ($childHasSub) : ?>
                        <!-- Button triggers deeper Drill Down -->
                        <button class="mobile-subcat-item mobile-subcat-item--trigger" data-target-panel="panel-<?php echo esc_attr($child['id']); ?>">
                          <span class="mobile-subcat-name"><?php echo esc_html($child['name']); ?></span>
                          <span class="mobile-subcat-arrow">
                            <?php echo $assetManager->getIcon('chevron-down', 'icon-rotate-right'); ?>
                          </span>
                        </button>
                      <?php else : ?>
                        <!-- Standard Link -->
                        <a href="<?php echo esc_url($child['link']); ?>" class="mobile-subcat-item">
                          <span class="mobile-subcat-name"><?php echo esc_html($child['name']); ?></span>
                          <span class="mobile-subcat-arrow">
                            <?php echo $assetManager->getIcon('arrow-right', 'icon--stroke-thick'); ?>
                          </span>
                        </a>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>

              </div>
            <?php endforeach; ?>
          </div>

        <?php endif; ?>
      </div>
      <!-- END TAB 2 -->

      <?php do_action('ecommerce_core_mobile_offcanvas_panes', $headerData); ?>

    </div>
  </div>
</div>