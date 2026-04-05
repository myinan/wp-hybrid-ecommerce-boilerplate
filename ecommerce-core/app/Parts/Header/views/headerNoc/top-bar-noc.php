<?php
$headerData = $args['headerData'] ?? [];
$announcements = $headerData['announcements'] ?? [];
$topBarMenu = $headerData['topBarMenu'] ?? [];
?>
<div class="top-bar-noc">
  <div class="top-bar-noc__container">

    <!-- Left: Announcements (Swiper) -->
    <div class="top-bar-noc__left">
      <?php if (!empty($announcements) && is_array($announcements)) : ?>
        <div class="swiper top-bar-swiper">
          <div class="swiper-wrapper">
            <?php foreach ($announcements as $announcement) :
              $text = $announcement['announcement_text'] ?? '';
              if (empty($text)) continue;
            ?>
              <div class="swiper-slide">
                <span><?php echo esc_html($text); ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right: Menu + Switchers -->
    <div class="top-bar-noc__right">

      <!-- WP Menu -->
      <?php if (!empty($topBarMenu)) : ?>
        <nav class="top-bar-noc__nav">
          <ul>
            <?php foreach ($topBarMenu as $item) : ?>
              <li><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </nav>
        <div class="top-bar-noc__separator">|</div>
      <?php endif; ?>

      <!-- Switchers (Hydrated) -->
      <div class="top-bar-noc__switchers">
        <div data-hydrate-component="LanguageSwitcher"></div>
      </div>

    </div>
  </div>
</div>