<?php

namespace App\Core;

use App\Shared\Lang\StaticTranslator\StaticTranslatorInterface;
use App\Core\Setup\EnvironmentSetup;
use App\Shared\Logger\LoggerInterface;
use App\Core\TemplateLoader;

/**
 * Manages rendering of template parts and provides access to services within the view layer.
 * This object is made available to top-level templates (e.g., 404.php, page.php)
 * and then passed down to template parts.
 */
class View
{
  private StaticTranslatorInterface $translator;
  private LoggerInterface $logger;
  private TemplateLoader $templateLoader;

  private array $headerMap;
  private array $footerMap;

  /**
   * The View class receives its dependencies via the DI container.
   */
  public function __construct(
    StaticTranslatorInterface $translator,
    LoggerInterface $logger,
    TemplateLoader $templateLoader
  ) {
    $this->translator = $translator;
    $this->logger = $logger;
    $this->templateLoader = $templateLoader;

    // Make the header/footer maps filterable so themes can register new variants
    $this->headerMap = apply_filters('ecommerce_core_header_variant_map', [
      'default' => 'app/Parts/Header/views/headerDefault/header-default',
      'noc'     => 'app/Parts/Header/views/headerNoc/header-noc',
    ]);

    $this->footerMap = apply_filters('ecommerce_core_footer_variant_map', [
      'default' => 'app/Parts/Footer/views/footer-default',
    ]);
  }

  /**
   * A convenient proxy to the StaticTranslator's get() method.
   *
   * @param string $key The dot-notation translation key (e.g., 'footer.scrollToTop').
   * @param array $replacements Optional associative array for placeholder replacements.
   * @return string The translated string.
   */
  public function t(string $key, array $replacements = []): string
  {
    return $this->translator->get($key, $replacements);
  }

  /**
   * Renders the site header based on configuration.
   *
   * @param string|null $variantOverride Optional key to force a specific header.
   * @param array $args Optional arguments to pass to the template.
   */
  public function renderHeader(?string $variantOverride = null, array $args = []): void
  {
    $variant = $variantOverride ?? EnvironmentSetup::getActiveHeaderVariant();
    $slug = $this->headerMap[$variant] ?? $this->headerMap['default'];

    $this->render($slug, null, $args);
  }

  /**
   * Renders the site footer based on configuration.
   *
   * @param string|null $variantOverride Optional key to force a specific footer.
   * @param array $args Optional arguments to pass to the template.
   */
  public function renderFooter(?string $variantOverride = null, array $args = []): void
  {
    $variant = $variantOverride ?? EnvironmentSetup::getActiveFooterVariant();
    $slug = $this->footerMap[$variant] ?? $this->footerMap['default'];

    $this->render($slug, null, $args);
  }

  public function render(string $slug, ?string $name = null, array $args = []): void
  {
    $templates = [];
    $name = (string) $name;
    if ('' !== $name) {
      $templates[] = "{$slug}-{$name}.php";
    }
    $templates[] = "{$slug}.php";

    $locatedPath = false;
    foreach ($templates as $templatePath) {
      $locatedPath = $this->templateLoader->locateTemplate($templatePath);
      if ($locatedPath) {
        break;
      }
    }

    if (!$locatedPath) {
      $this->logger->warning("View: Template part not found in Theme or Plugin.", [
        'slug' => $slug,
        'name' => $name
      ]);
      return;
    }

    // Allow themes to inject or modify arguments passed to the view
    $args = apply_filters('ecommerce_core_view_data', $args, $slug, $name);

    // Merge our View object into the arguments so it becomes available as `$view`
    $args['view'] = $this;

    // Extract variables to make them accessible inside the included file
    extract($args, EXTR_SKIP);

    // Include the resolved file
    include $locatedPath;
  }
}
