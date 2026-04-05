<?php

namespace App\Features\AdditionalBillingInfo\Admin;

use App\Features\AdditionalBillingInfo\Repository\AdditionalBillingInfoRepository;
use App\Features\AdditionalBillingInfo\Domain\AdditionalBillingInfoValidator;
use WP_User;

class UserProfileBillingFields
{
  private AdditionalBillingInfoRepository $repository;
  private AdditionalBillingInfoValidator $validator;

  public function __construct(
    AdditionalBillingInfoRepository $repository,
    AdditionalBillingInfoValidator $validator
  ) {
    $this->repository = $repository;
    $this->validator = $validator;

    add_action('show_user_profile', [$this, 'render']);
    add_action('edit_user_profile', [$this, 'render']);
    add_action('user_profile_update_errors', [$this, 'validate'], 10, 3);
    add_action('personal_options_update', [$this, 'save']);
    add_action('edit_user_profile_update', [$this, 'save']);
  }

  public function render(WP_User $user): void
  {
    // Allow client themes to completely bypass rendering
    if (!apply_filters('ecommerce_core_render_user_profile_billing_info', true, $user)) {
      return;
    }

    $data = $this->repository->getFromUser($user->ID);

    if (isset($_POST['billing_customer_type'])) {
      $data['type'] = sanitize_text_field($_POST['billing_customer_type']);
    }
    if (isset($_POST['billing_tckn'])) {
      $data['tckn'] = sanitize_text_field($_POST['billing_tckn']);
    }
    if (isset($_POST['billing_vkn'])) {
      $data['vkn'] = sanitize_text_field($_POST['billing_vkn']);
    }

    $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;
    $isTcknEnabled = apply_filters('ecommerce_core_enable_tckn_field', $isTcknEnabled);

    // Allow client themes to filter labels and descriptions
    $labels = apply_filters('ecommerce_core_user_profile_billing_labels', [
      'title'         => 'Fatura Ek Bilgileri (TCKN / VKN)',
      'customer_type' => 'Müşteri Tipi',
      'individual'    => 'Bireysel',
      'corporate'     => 'Kurumsal',
      'tckn'          => 'TC Kimlik No',
      'tckn_desc'     => 'Fatura ülkesi Türkiye (TR) seçili ise girilmesi önerilir (Opsiyonel).',
      'vkn'           => 'Vergi Kimlik No',
      'vkn_desc'      => 'Sadece fatura ülkesi Türkiye (TR) seçili ise zorunludur.',
    ]);

?>
    <h3><?php echo esc_html($labels['title']); ?></h3>
    <table class="form-table">
      <tr>
        <th><label for="billing_customer_type"><?php echo esc_html($labels['customer_type']); ?></label></th>
        <td>
          <select name="billing_customer_type" id="billing_customer_type">
            <option value="individual" <?php selected($data['type'], 'individual'); ?>><?php echo esc_html($labels['individual']); ?></option>
            <option value="corporate" <?php selected($data['type'], 'corporate'); ?>><?php echo esc_html($labels['corporate']); ?></option>
          </select>
        </td>
      </tr>
      <?php if ($isTcknEnabled) : ?>
        <tr>
          <th><label for="billing_tckn"><?php echo esc_html($labels['tckn']); ?></label></th>
          <td>
            <input type="text" name="billing_tckn" id="billing_tckn" value="<?php echo esc_attr($data['tckn']); ?>" class="regular-text" maxlength="11" />
            <p class="description"><?php echo esc_html($labels['tckn_desc']); ?></p>
          </td>
        </tr>
      <?php endif; ?>
      <tr>
        <th><label for="billing_vkn"><?php echo esc_html($labels['vkn']); ?></label></th>
        <td>
          <input type="text" name="billing_vkn" id="billing_vkn" value="<?php echo esc_attr($data['vkn']); ?>" class="regular-text" maxlength="10" />
          <p class="description"><?php echo esc_html($labels['vkn_desc']); ?></p>
        </td>
      </tr>
    </table>
<?php
  }

  public function validate(&$errors, $update, $user): void
  {
    // Allow themes to bypass validation here
    if (!apply_filters('ecommerce_core_validate_user_profile_billing_info', true, $user)) {
      return;
    }

    if (!isset($_POST['billing_customer_type'])) {
      return;
    }

    $type = sanitize_text_field($_POST['billing_customer_type']);
    $tckn = isset($_POST['billing_tckn']) ? sanitize_text_field($_POST['billing_tckn']) : '';
    $vkn = isset($_POST['billing_vkn']) ? sanitize_text_field($_POST['billing_vkn']) : '';

    // Check billing country from standard WP/Woo fields
    $country = isset($_POST['billing_country']) ? sanitize_text_field($_POST['billing_country']) : 'TR';

    try {
      $cleanTckn = preg_replace('/[^0-9]/', '', $tckn);
      $cleanVkn = preg_replace('/[^0-9]/', '', $vkn);

      if ($type === 'individual') {
        $this->validator->validate($type, $cleanTckn, '', $country);
      } elseif ($type === 'corporate') {
        $this->validator->validate($type, '', $cleanVkn, $country);
      }
    } catch (\Exception $e) {
      $errors->add('billing_info_error', '<strong>HATA</strong>: ' . $e->getMessage());
    }
  }

  public function save(int $userId): void
  {
    // Allow themes to bypass saving
    if (!apply_filters('ecommerce_core_save_user_profile_billing_info', true, $userId)) {
      return;
    }

    if (!current_user_can('edit_user', $userId)) {
      return;
    }

    if (!isset($_POST['billing_customer_type'])) {
      return;
    }

    $country = isset($_POST['billing_country']) ? sanitize_text_field($_POST['billing_country']) : 'TR';
    $tckn = $_POST['billing_tckn'] ?? '';
    $vkn = $_POST['billing_vkn'] ?? '';

    // If country is not TR, empty the fields before saving
    if ($country !== 'TR') {
      $tckn = '';
      $vkn = '';
    }

    // Safety check: if TCKN disabled, ensure we don't save post data unless it was already there or relevant
    $isTcknEnabled = defined('ENABLE_TCKN_FIELD') ? ENABLE_TCKN_FIELD : true;
    $isTcknEnabled = apply_filters('ecommerce_core_enable_tckn_field', $isTcknEnabled);
    if (!$isTcknEnabled) {
      $tckn = ''; // Force empty if disabled
    }

    $data = [
      'customer_type' => $_POST['billing_customer_type'],
      'tckn'          => $tckn,
      'vkn'           => $vkn,
    ];

    $this->repository->saveToUser($userId, $data);
  }
}
