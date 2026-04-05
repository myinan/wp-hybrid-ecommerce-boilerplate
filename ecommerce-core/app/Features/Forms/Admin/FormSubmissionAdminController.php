<?php

namespace App\Features\Forms\Admin;

use App\Features\Forms\Domain\FormSubmissionRepository;
use App\Features\Forms\Admin\FormSubmissionListTable;

if (!defined('ABSPATH')) {
  exit;
}

class FormSubmissionAdminController
{
  private FormSubmissionRepository $repository;
  private string $pageSlug = 'ecommerce-form-submissions';

  public function __construct(FormSubmissionRepository $repository)
  {
    $this->repository = $repository;
    add_action('admin_menu', [$this, 'registerMenuPage']);
  }

  public function registerMenuPage(): void
  {
    // Use the count of 'new' items for the notification bubble (optional but cool)
    // For now, standard menu registration:
    add_menu_page(
      'Form Başvuruları',
      'Form Başvuruları',
      'view_form_submissions',
      $this->pageSlug,
      [$this, 'renderPage'],
      'dashicons-email',
      26
    );
  }

  public function renderPage(): void
  {
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;

    if ($action === 'delete' && $id) {
      $this->handleDelete($id);
      return;
    }

    echo '<div class="wrap">';

    if ($action === 'view' && $id) {
      $this->renderSingleView($id);
    } else {
      $this->renderArchiveView();
    }

    echo '</div>';
  }

  private function handleDelete(int $id): void
  {
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'delete_submission_' . $id)) {
      wp_die('Güvenlik kontrolü başarısız.');
    }

    $this->repository->delete($id);

    echo '<script>window.location.href="admin.php?page=' . $this->pageSlug . '";</script>';
    exit;
  }

  private function renderArchiveView(): void
  {
    echo '<h1 class="wp-heading-inline">Form Başvuruları</h1>';

    $table = new FormSubmissionListTable($this->repository);
    $table->prepare_items();

    echo '<form method="post">';
    $table->display();
    echo '</form>';
  }

  private function renderSingleView(int $id): void
  {
    $item = $this->repository->getById($id);

    if (!$item) {
      echo '<div class="notice notice-error"><p>Başvuru bulunamadı.</p></div>';
      return;
    }

    // --- AUTO-READ LOGIC ---
    // If the status is 'new', update it to 'read' immediately upon viewing.
    if ($item['status'] === 'new') {
      $this->repository->updateStatus($id, 'read');
      $item['status'] = 'read'; // Update local variable for display
    }
    // -----------------------

    $backLink = admin_url('admin.php?page=' . $this->pageSlug);
    $deleteLink = wp_nonce_url(
      add_query_arg(['action' => 'delete', 'id' => $id], $backLink),
      'delete_submission_' . $id
    );

    $metaData = !empty($item['meta_data']) ? json_decode($item['meta_data'], true) : [];

    // Map status to Turkish for display
    $statusLabels = [
      'new' => 'Yeni',
      'read' => 'Okundu'
    ];
    $statusLabel = $statusLabels[$item['status']] ?? ucfirst($item['status']);

?>
    <h1 class="wp-heading-inline">Başvuru Detayları</h1>
    <a href="<?php echo esc_url($backLink); ?>" class="page-title-action">Listeye Dön</a>
    <hr class="wp-header-end">

    <div id="poststuff">
      <div id="post-body" class="metabox-holder columns-2">

        <!-- Main Content -->
        <div id="post-body-content">
          <div class="postbox">
            <div class="postbox-header">
              <h2 class="hndle">Mesaj İçeriği</h2>
            </div>
            <div class="inside">
              <?php if ($item['subject']): ?>
                <h3><?php echo esc_html($item['subject']); ?></h3>
              <?php endif; ?>

              <?php if ($item['message']): ?>
                <div style="background: #f6f7f7; padding: 15px; border-radius: 4px; border: 1px solid #dcdcde;">
                  <?php echo nl2br(esc_html($item['message'])); ?>
                </div>
              <?php else: ?>
                <p><em>Mesaj içeriği bulunmuyor.</em></p>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!empty($metaData)): ?>
            <div class="postbox">
              <div class="postbox-header">
                <h2 class="hndle">Ek Bilgiler</h2>
              </div>
              <div class="inside">
                <table class="widefat striped">
                  <tbody>
                    <?php foreach ($metaData as $key => $value): ?>
                      <tr>
                        <td style="width: 30%;"><strong><?php echo esc_html(ucwords(str_replace('_', ' ', $key))); ?></strong></td>
                        <td><?php echo esc_html(is_array($value) ? json_encode($value) : $value); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div id="postbox-container-1" class="postbox-container">
          <div class="postbox">
            <div class="postbox-header">
              <h2 class="hndle">Bilgiler</h2>
            </div>
            <div class="inside">
              <p><strong>Tarih:</strong> <?php echo esc_html($item['created_at']); ?></p>
              <p><strong>Form Türü:</strong> <span class="badge" style="background:#2271b1; color:white; padding:2px 6px; border-radius:4px; font-size:11px;"><?php echo esc_html($item['form_type']); ?></span></p>

              <!-- Status Display -->
              <p><strong>Durum:</strong>
                <?php if ($item['status'] === 'new'): ?>
                  <span style="color:#d63638; font-weight:bold;"><?php echo esc_html($statusLabel); ?></span>
                <?php else: ?>
                  <span style="color:#00a32a; font-weight:bold;"><?php echo esc_html($statusLabel); ?></span>
                <?php endif; ?>
              </p>

              <p><strong>IP Adresi:</strong> <?php echo esc_html($item['ip_address']); ?></p>

              <hr>

              <p><strong>Ad Soyad:</strong> <?php echo esc_html($item['name']); ?></p>
              <p><strong>E-posta:</strong> <a href="mailto:<?php echo esc_attr($item['email']); ?>"><?php echo esc_html($item['email']); ?></a></p>
              <?php if ($item['phone']): ?>
                <p><strong>Telefon:</strong> <?php echo esc_html($item['phone']); ?></p>
              <?php endif; ?>

              <div id="major-publishing-actions" style="margin-top: 15px; padding: 10px; background: #f6f7f7; border-top: 1px solid #dcdcde;">
                <div id="delete-action">
                  <a class="submitdelete deletion" style="color: #a00; text-decoration: none;" href="<?php echo esc_url($deleteLink); ?>" onclick="return confirm('Bu başvuruyu silmek istediğinize emin misiniz?');">Başvuruyu Sil</a>
                </div>
                <div class="clear"></div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
<?php
  }
}
