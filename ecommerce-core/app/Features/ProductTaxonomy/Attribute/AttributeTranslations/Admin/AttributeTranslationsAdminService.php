<?php

namespace App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Admin;

use App\Features\ProductTaxonomy\Attribute\AttributeTranslations\Model\AttributeTranslationsModel;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Services for handling product attribute translations in admin
 */
class AttributeTranslationsAdminService
{
  private $model;

  public function __construct(AttributeTranslationsModel $model)
  {
    $this->model = $model;
  }

  public function renderAddAttributeTranslationFields()
  {
    $supportedLanguages = $this->model->getSupportedLanguages();
    if (empty($supportedLanguages)) {
      return;
    }
    $this->renderAttributeTranslationsFieldsHtml($supportedLanguages, []);

    do_action('ecommerce_core_after_add_attribute_translation_fields', $supportedLanguages);
  }

  private function renderAttributeTranslationsFieldsHtml(array $supportedLanguages, array $translations)
  {
?>
    <div class="form-field">
      <label>Çeviriler</label>
      <div class="attribute-translations">
        <?php foreach ($supportedLanguages as $lang) :
          $languageName = $this->model->getLanguageName($lang); ?>
          <div class="translation-field">
            <label for="attribute_translation_<?php echo esc_attr($lang); ?>">
              <?php echo esc_html($languageName); ?>:
            </label>
            <input type="text" id="attribute_translation_<?php echo esc_attr($lang); ?>" name="attribute_translations[<?php echo esc_attr($lang); ?>]" value="<?php echo esc_attr($translations[$lang] ?? ''); ?>" placeholder="<?php echo esc_attr('Özellik adı (' . $languageName . ')'); ?>" />
          </div>
        <?php endforeach; ?>
      </div>
      <p class="description">Bu özelliğin adının çevrilmiş versiyonlarını girin.</p>
    </div>
  <?php
  }

  public function renderEditAttributeTranslationFields()
  {
    $attributeId = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
    if (!$attributeId) {
      return;
    }
    $supportedLanguages = $this->model->getSupportedLanguages();
    if (empty($supportedLanguages)) {
      return;
    }
    $translations = $this->model->getAttributeTranslations($attributeId);
    $this->renderAttributeTranslationsFieldsHtml($supportedLanguages, $translations);

    do_action('ecommerce_core_after_edit_attribute_translation_fields', $attributeId, $supportedLanguages, $translations);
  }

  public function handleAttributeTranslationsSave(int $attributeId)
  {
    if (!isset($_POST['attribute_translations']) || !is_array($_POST['attribute_translations'])) {
      return;
    }
    $this->model->saveAttributeTranslations($attributeId, $_POST['attribute_translations']);

    do_action('ecommerce_core_save_custom_attribute_translations', $attributeId);
  }

  public function renderAddTermTranslationFields(string $taxonomy)
  {
    if (strpos($taxonomy, 'pa_') !== 0) {
      return;
    }
    $supportedLanguages = $this->model->getSupportedLanguages();
    if (empty($supportedLanguages)) {
      return;
    }
    $this->renderTermTranslationsFieldsHtml($supportedLanguages, []);

    do_action('ecommerce_core_after_add_term_translation_fields', $taxonomy, $supportedLanguages);
  }

  public function renderEditTermTranslationFields(\WP_Term $term, string $taxonomy)
  {
    if (strpos($taxonomy, 'pa_') !== 0) {
      return;
    }
    $supportedLanguages = $this->model->getSupportedLanguages();
    if (empty($supportedLanguages)) {
      return;
    }
    $translations = $this->model->getTermTranslations($term->term_id);
    $this->renderTermTranslationsFieldsHtml($supportedLanguages, $translations, true);

    do_action('ecommerce_core_after_edit_term_translation_fields', $term, $taxonomy, $supportedLanguages, $translations);
  }

  private function renderTermTranslationsFieldsHtml(array $supportedLanguages, array $translations, bool $isEdit = false)
  {
    $fieldWrapperStart = $isEdit ? '<tr class="form-field term-translations-wrap"><th>Çeviriler</th><td>' : '<div class="form-field term-translations-wrap"><label>Çeviriler</label>';
    $fieldWrapperEnd = $isEdit ? '</td></tr>' : '</div>';
    echo $fieldWrapperStart;
  ?>
    <div class="term-translations">
      <?php foreach ($supportedLanguages as $lang) :
        $languageName = $this->model->getLanguageName($lang); ?>
        <div class="translation-field">
          <label for="term_translation_<?php echo esc_attr($lang); ?>">
            <?php echo esc_html($languageName); ?>:
          </label>
          <input type="text" id="term_translation_<?php echo esc_attr($lang); ?>" name="term_translations[<?php echo esc_attr($lang); ?>]" value="<?php echo esc_attr($translations[$lang] ?? ''); ?>" placeholder="<?php echo esc_attr('Terim adı (' . $languageName . ')'); ?>" />
        </div>
      <?php endforeach; ?>
    </div>
    <p class="description">Bu terimin adının çevrilmiş versiyonlarını girin.</p>
<?php
    echo $fieldWrapperEnd;
  }

  public function handleTermTranslationsSave(int $termId, int $ttId, string $taxonomy)
  {
    if (strpos($taxonomy, 'pa_') !== 0 || !isset($_POST['term_translations']) || !is_array($_POST['term_translations'])) {
      return;
    }
    $this->model->saveTermTranslations($termId, $_POST['term_translations']);

    do_action('ecommerce_core_save_custom_term_translations', $termId, $taxonomy);
  }
}
