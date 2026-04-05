<?php

namespace App\Core;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Handles locating and loading templates, enabling the "Thin Theme" override system.
 */
class TemplateLoader
{
  /**
   * Locates a template file. 
   * 1. Checks the active theme's directory directly (e.g., app/templates/...).
   * 2. Falls back to the plugin's root directory.
   *
   * @param string $templateName The relative path to the template (e.g., 'app/templates/home.php')
   * @return string|false The absolute path to the file, or false if not found.
   */
  public function locateTemplate(string $templateName)
  {
    // 1. Check the active client theme first
    // Since $templateName already includes 'app/...', this will look for:
    // wp-content/themes/emubaharat-theme/app/templates/home.php
    $themeOverridePath = locate_template($templateName);

    if ($themeOverridePath && file_exists($themeOverridePath)) {
      return $themeOverridePath;
    }

    // 2. Fallback to the plugin directory
    $pluginPath = ECOMMERCE_CORE_DIR . $templateName;

    if (file_exists($pluginPath)) {
      return $pluginPath;
    }

    return false;
  }
}
