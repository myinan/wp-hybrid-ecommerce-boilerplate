<?php

/**
 * Partial for displaying the sidebar on single post/CPT pages.
 * Refactored to use a BEM class structure.
 *
 * @var array $args The arguments passed to the partial.
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

$data = $args['data'] ?? [];
$currentPostId = $data['currentPostId'] ?? 0;
$otherPosts = $data['otherPosts'] ?? [];
$contactUrl = $data['contactUrl'] ?? '#';
$helpBox = $data['helpBox'] ?? [];

$helpBoxBgImage = $helpBox['backgroundImage'] ?? '';
$helpBoxIcon = $helpBox['icon'] ?? '';
$helpBoxTitle = $helpBox['title'] ?? 'How Can We Help?';
$helpBoxText = $helpBox['text'] ?? 'If you need any help, please feel free to contact us.';
$helpBoxBtnText = $helpBox['buttonText'] ?? 'Contact Us';

// FIX: Use the translated title from DataProvider, fallback to generic if missing
$nav_title = $data['navTitle'] ?? 'Recent Posts';
?>
<aside class="post-sidebar">
  <div class="post-sidebar__navigation">
    <h4 class="post-sidebar__title"><?php echo esc_html($nav_title); ?></h4>
    <?php if (!empty($otherPosts)) : ?>
      <ul class="post-sidebar__nav-list">
        <?php foreach ($otherPosts as $post_item) : ?>
          <li class="post-sidebar__nav-item <?php echo ($currentPostId === $post_item['id']) ? 'is-active' : ''; ?>">
            <a href="<?php echo esc_url($post_item['url']); ?>" class="post-sidebar__nav-link">
              <span><?php echo esc_html($post_item['title']); ?></span>
              <i class="fas fa-arrow-right"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <div class="post-sidebar__help-box">
    <?php if ($helpBoxBgImage) : ?>
      <div class="post-sidebar__help-box-background" style="background-image: url('<?php echo esc_url($helpBoxBgImage); ?>');"></div>
    <?php endif; ?>
    <div class="post-sidebar__help-box-content">
      <?php if ($helpBoxIcon) : ?>
        <img src="<?php echo esc_url($helpBoxIcon); ?>" alt="" class="post-sidebar__help-box-icon">
      <?php endif; ?>
      <h5 class="post-sidebar__help-box-title"><?php echo esc_html($helpBoxTitle); ?></h5>
      <p class="post-sidebar__help-box-text"><?php echo esc_html($helpBoxText); ?></p>
      <a href="<?php echo esc_url($contactUrl); ?>" class="post-sidebar__help-box-button">
        <?php echo esc_html($helpBoxBtnText); ?>
      </a>
    </div>
  </div>
</aside>