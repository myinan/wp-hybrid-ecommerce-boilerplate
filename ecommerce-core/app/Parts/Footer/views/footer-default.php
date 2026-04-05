<?php

// Exit if accessed directly.
if (!defined('ABSPATH')) {
  exit;
}

global $container;
$footerDataProvider = $container->get('footer_data_provider');
$footerData = $footerDataProvider->getFooterData();
$assetManager = $container->get('asset_manager');
$view = $container->get('view');
?>

</main> <!-- end .page-content -->

<!-- begin::Footer -->
<footer class="site-footer site-footer--default">
  <div class="site-footer__container">
    <div class="site-footer__top">
      <!-- Widget 1: Branding, About & Socials -->
      <div class="site-footer__widget">
        <?php if (!empty($footerData['logoUrl'])) : ?>
          <a href="<?php echo esc_url($footerData['homeUrl']); ?>" class="site-footer__logo-link">
            <img src="<?php echo esc_url($footerData['logoUrl']); ?>" alt="<?php echo esc_attr($footerData['siteName']); ?>" class="site-footer__logo-image">
          </a>
        <?php endif; ?>

        <?php if (!empty($footerData['aboutUsText'])) : ?>
          <div class="site-footer__about-text">
            <?php echo wp_kses_post($footerData['aboutUsText']); ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($footerData['socials'])) : ?>
          <ul class="social-links">
            <?php foreach ($footerData['socials'] as $social) :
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
                // Allow dynamic fallback for custom icons injected via filters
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
        <?php endif; ?>
      </div>

      <!-- Widget 2: Quick Links -->
      <div class="site-footer__widget">
        <h5 class="widget-title"><?php echo esc_html($footerData['quickLinksTitle']); ?></h5>
        <?php if (!empty($footerData['quickLinksMenuItems'])) : ?>
          <ul class="footer-nav">
            <?php foreach ($footerData['quickLinksMenuItems'] as $item) : ?>
              <li><a href="<?php echo esc_url($item->url); ?>"><?php echo esc_html($item->title); ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Widget 3: Shop Links -->
      <div class="site-footer__widget">
        <h5 class="widget-title"><?php echo esc_html($footerData['shopLinksTitle']); ?></h5>
        <?php if (!empty($footerData['shopLinksMenuItems'])) : ?>
          <ul class="footer-nav">
            <?php foreach ($footerData['shopLinksMenuItems'] as $item) : ?>
              <li><a href="<?php echo esc_url($item->url); ?>"><?php echo esc_html($item->title); ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Widget 4: Legal Links -->
      <div class="site-footer__widget">
        <h5 class="widget-title"><?php echo esc_html($footerData['legalLinksTitle']); ?></h5>
        <?php if (!empty($footerData['legalLinksMenuItems'])) : ?>
          <ul class="footer-nav">
            <?php foreach ($footerData['legalLinksMenuItems'] as $item) : ?>
              <li><a href="<?php echo esc_url($item->url); ?>"><?php echo esc_html($item->title); ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <!-- Widget 5: Contact Info -->
      <div class="site-footer__widget">
        <h5 class="widget-title"><?php echo esc_html($footerData['contactTitle']); ?></h5>
        <ul class="contact-info">
          <?php if (!empty($footerData['contactDetails']['address'])) : ?>
            <li class="contact-info__item">
              <?php echo $assetManager->getIcon('map-pin-filled', 'icon--filled'); ?>
              <span><?php echo esc_html($footerData['contactDetails']['address']); ?></span>
            </li>
          <?php endif; ?>
          <?php if (!empty($footerData['contactDetails']['phone1'])) : ?>
            <li class="contact-info__item">
              <?php echo $assetManager->getIcon('phone-filled', 'icon--filled'); ?>
              <a href="tel:<?php echo esc_attr(str_replace(' ', '', $footerData['contactDetails']['phone1'])); ?>"><?php echo esc_html($footerData['contactDetails']['phone1']); ?></a>
            </li>
          <?php endif; ?>
          <?php if (!empty($footerData['contactDetails']['email'])) : ?>
            <li class="contact-info__item">
              <?php echo $assetManager->getIcon('envelope-filled', 'icon--filled'); ?>
              <a href="mailto:<?php echo esc_attr($footerData['contactDetails']['email']); ?>"><?php echo esc_html($footerData['contactDetails']['email']); ?></a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <?php do_action('ecommerce_core_footer_before_bottom', $footerData); ?>

    <div class="site-footer__bottom">
      <p class="site-footer__copyright"><?php echo esc_html($footerData['copyrightText']); ?></p>

      <!-- begin::Developer Credits -->
      <?php if (!empty($footerData['developerLogo']) || !empty($footerData['developerLabel'])) : ?>
        <div class="site-footer__credits">
          <?php if ($footerData['developerLabel']) : ?>
            <span class="site-footer__credits-label"><?php echo esc_html($footerData['developerLabel']); ?></span>
          <?php endif; ?>

          <?php if ($footerData['developerUrl']) : ?>
            <a href="<?php echo esc_url($footerData['developerUrl']); ?>" target="_blank" rel="nofollow" class="site-footer__credits-link">
              <?php if ($footerData['developerLogo']) : ?>
                <img src="<?php echo esc_url($footerData['developerLogo']); ?>" alt="Developer Logo" class="site-footer__credits-logo">
              <?php else : ?>
                <?php echo esc_html(parse_url($footerData['developerUrl'], PHP_URL_HOST)); ?>
              <?php endif; ?>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <!-- end::Developer Credits -->
    </div>
  </div>

  <?php do_action('ecommerce_core_footer_end', $footerData); ?>
</footer>
<!-- end::Footer -->

<!-- Hydration Roots -->
<div id="mobile-bottom-nav-root" data-hydrate-component="MobileBottomNav"></div>
<div id="fixed-actions-left-root" data-hydrate-component="FixedActionsLeft"></div>
<div id="fixed-actions-right-root" data-hydrate-component="FixedActionsRight"></div>
<div id="multipanel-off-canvas-root" data-hydrate-component="AppPanels"></div>
<div id="settings-popup-root" data-hydrate-component="SettingsPopup"></div>
<div id="global-popup-root" data-hydrate-component="GlobalPopup"></div>
<div id="global-modal-root" data-hydrate-component="GlobalModal"></div>
<div id="global-product-modal-root" data-hydrate-component="ProductModal"></div>
<div id="global-toaster-root" data-hydrate-component="GlobalToaster"></div>
<div id="cookie-banner-root" data-hydrate-component="CookieBanner"></div>

</div><!-- end .page-wrapper -->

<?php $view->render('app/Parts/Footer/icon-sprite');  ?>
<?php wp_footer(); ?>
</body>

</html>