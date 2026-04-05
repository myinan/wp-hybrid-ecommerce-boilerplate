<?php

namespace ClientTheme\Features\PageContent;

use App\Shared\Logger\LoggerInterface;
use ClientTheme\Partials\PageContent\PagePartialsDataProvider;
use ClientTheme\Features\PageContent\Layouts\CustomPromoBanner;

if (!defined('ABSPATH')) exit;

class CustomLayoutsSubscriber
{
  private LoggerInterface $logger;
  private PagePartialsDataProvider $dataProvider;

  public function __construct(LoggerInterface $logger, PagePartialsDataProvider $dataProvider)
  {
    $this->logger = $logger;
    $this->dataProvider = $dataProvider;

    // 1. Register the Layout Class
    add_filter('ecommerce_core_page_content_layout_classes', [$this, 'registerCustomLayouts']);

    // 2. Map the Layout to specific Page Templates
    add_filter('ecommerce_core_page_content_layout_map', [$this, 'mapCustomLayouts']);

    // 3. Extract Data (Controller)
    add_filter('ecommerce_core_page_content_custom_data', [$this, 'provideCustomLayoutData'], 10, 3);

    // 4. Render HTML (View)
    add_action('ecommerce_core_render_custom_layout', [$this, 'renderCustomLayout'], 10, 3);
  }

  public function registerCustomLayouts(array $layouts): array
  {
    $layouts['custom_promo_banner'] = CustomPromoBanner::class;
    return $layouts;
  }

  public function mapCustomLayouts(array $map): array
  {
    if (isset($map['app/templates/home.php'])) {
      $map['app/templates/home.php'][] = 'custom_promo_banner';
    }

    if (isset($map['app/templates/about.php'])) {
      $map['app/templates/about.php'][] = 'custom_promo_banner';
    }

    return $map;
  }

  public function provideCustomLayoutData(array $data, string $layoutName, $provider): array
  {
    // Delegate the data fetching logic to the injected DataProvider
    return $this->dataProvider->getCustomLayoutData($data, $layoutName);
  }

  public function renderCustomLayout(string $layout, array $customData, $view): void
  {
    if ($layout === 'custom_promo_banner_section') {
      $data = $customData;
      $viewPath = get_stylesheet_directory() . '/app/Partials/PageContent/views/custom-promo-banner.php';

      if (file_exists($viewPath)) {
        include $viewPath;
      } else {
        $this->logger->error('CustomLayoutsSubscriber: Custom Promo Banner view not found.', [
          'path' => $viewPath
        ]);
      }
    }
  }
}
