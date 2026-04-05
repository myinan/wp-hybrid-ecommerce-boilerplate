<?php

namespace App\Features\Product\Admin\ProductBatchSorting;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

class ProductBatchSortingAdminUI
{
  public function __construct()
  {
    add_action('restrict_manage_posts', [$this, 'renderBatchSortControls'], 20);
    add_action('admin_footer', [$this, 'renderBatchSortScript']);
  }

  public function renderBatchSortControls($post_type): void
  {
    if ($post_type !== 'product') {
      return;
    }

    echo '<button type="button" id="batch_sort_submit" class="button button-primary" style="margin-left: 10px;">Kategori Sırasına Göre Düzenle</button>';
    wp_nonce_field('batch_sort_products_nonce', 'batch_sort_nonce_field');
  }

  public function renderBatchSortScript(): void
  {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'product' || $screen->base !== 'edit') {
      return;
    }
?>
    <script type="text/javascript">
      jQuery(document).ready(function($) {
        const $btn = $('#batch_sort_submit');
        const $spinner = $('<span class="spinner" style="float:none; margin: 0 0 0 5px;"></span>');
        $btn.after($spinner);

        $btn.on('click', function(e) {
          e.preventDefault();

          if (!confirm('Tüm ürün sıralaması, kategorilerin kendi sıralamasına göre (Üstten alta) yeniden düzenlenecektir. Onaylıyor musunuz?')) {
            return;
          }

          const nonce = $('#batch_sort_nonce_field').val();
          $btn.prop('disabled', true);
          $spinner.addClass('is-active');

          $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
              action: 'batch_sort_category_to_top', // Keep same action for registry
              nonce: nonce
            },
            success: function(response) {
              if (response.success) {
                window.location.reload();
              } else {
                alert('Hata: ' + (response.data ? response.data.message : 'İşlem başarısız.'));
                $btn.prop('disabled', false);
                $spinner.removeClass('is-active');
              }
            },
            error: function() {
              alert('Sunucu hatası oluştu.');
              $btn.prop('disabled', false);
              $spinner.removeClass('is-active');
            }
          });
        });
      });
    </script>
<?php
  }
}
