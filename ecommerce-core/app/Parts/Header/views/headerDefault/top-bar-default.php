<?php
// Expects $headerData and $assetManager to be passed in $args
$headerData = $args['headerData'] ?? [];
$assetManager = $args['assetManager'] ?? null;
$announcements = $headerData['announcements'] ?? [];
$address = $headerData['address'] ?? '';
$topBarMenu = $headerData['topBarMenu'] ?? [];
?>
<div class="top-bar top-bar--default">
  <div class="top-bar__container">
    <div class="top-bar__left">
      <?php if (!empty($address) && $assetManager) : ?>
        <?php echo $assetManager->getIcon('map-pin-filled', 'icon--filled'); ?>
        <span><?php echo esc_html($address); ?></span>
      <?php endif; ?>
    </div>
    <div class="top-bar__center">
      <?php if (!empty($announcements) && is_array($announcements)) : ?>
        <div class="swiper top-bar-swiper">
          <div class="swiper-wrapper">
            <?php foreach ($announcements as $announcement) :
              $text = $announcement['announcement_text'] ?? '';
              $link = $announcement['announcement_link'] ?? [];
              if (empty($text)) continue;
            ?>
              <div class="swiper-slide">
                <?php if (!empty($link) && !empty($link['url'])) : ?>
                  <a href="<?php echo esc_url($link['url']); ?>" target="<?php echo esc_attr($link['target'] ?: '_self'); ?>">
                    <?php echo esc_html($text); ?>
                  </a>
                <?php else : ?>
                  <span><?php echo esc_html($text); ?></span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <div class="top-bar__right">

      <!-- Top Bar Menu -->
      <?php if (!empty($topBarMenu)) : ?>
        <nav class="top-bar__nav">
          <ul>
            <?php foreach ($topBarMenu as $item) : ?>
              <li><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </nav>
        <div class="top-bar__separator">|</div>
      <?php endif; ?>

      <div id="language-switcher-root">
        <div data-hydrate-component="LanguageSwitcher"></div>
      </div>
    </div>
  </div>
</div>