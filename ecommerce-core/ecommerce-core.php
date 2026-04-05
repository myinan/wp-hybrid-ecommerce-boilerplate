<?php

/**
 * Plugin Name: Ecommerce Core
 * Description: Core business logic, APIs, and React application for the Ecommerce ecosystem.
 * Version: 1.1.2
 * Author: bir2uc_myinan
 * Text Domain: ecommerce-core
 */

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly.
}

// Define core constants.
define('ECOMMERCE_CORE_VERSION', '1.1.2');
define('ECOMMERCE_CORE_DIR', plugin_dir_path(__FILE__));
define('ECOMMERCE_CORE_URL', plugin_dir_url(__FILE__));

// Load Composer autoloader
if (file_exists(ECOMMERCE_CORE_DIR . 'vendor/autoload.php')) {
  require_once ECOMMERCE_CORE_DIR . 'vendor/autoload.php';
} else {
  add_action('admin_notices', function () {
    echo '<div class="error"><p>Ecommerce Core Plugin: Composer autoloader not found. Please run "composer install" in the plugin directory.</p></div>';
  });
}

// --- Private Plugin Updater ---
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

// Initialize the Update Checker ONLY if the library is loaded and the token is defined in custom-config
if (class_exists('YahnisElsts\PluginUpdateChecker\v5\PucFactory') && defined('ECOMMERCE_CORE_UPDATE_TOKEN') && ECOMMERCE_CORE_UPDATE_TOKEN !== '') {

  $update_server_url = 'https://update.birikiuc.net/core/meta.php?token=' . urlencode(ECOMMERCE_CORE_UPDATE_TOKEN);

  $myUpdateChecker = PucFactory::buildUpdateChecker(
    $update_server_url,
    __FILE__,
    'ecommerce-core'
  );
}
// ------------------------------

// 1. Load the Core initialization
if (file_exists(ECOMMERCE_CORE_DIR . 'app/Core/init.php')) {
  require_once ECOMMERCE_CORE_DIR . 'app/Core/init.php';
}

// 2. Setup Database Migrations on Plugin Activation
register_activation_hook(__FILE__, 'ecommerce_core_activate');

function ecommerce_core_activate()
{
  // We need to manually load the container here because the activation hook 
  // fires before 'plugins_loaded' (which is where we normally bootstrap in init.php).
  if (file_exists(ECOMMERCE_CORE_DIR . 'app/Core/DI/DIContainer.php') && file_exists(ECOMMERCE_CORE_DIR . 'app/Core/DI/ServiceProvider.php')) {

    $container = \App\Core\DI\DIContainer::getInstance();
    (new \App\Core\DI\ServiceProvider())->register($container);

    // Run database migrations once upon activation
    if ($container->get('form_table_migration')) {
      $container->get('form_table_migration')->checkAndCreate();
    }
    if ($container->get('stock_table_migration')) {
      $container->get('stock_table_migration')->checkAndCreate();
    }
    if ($container->get('mailing_consent_table_migration')) {
      $container->get('mailing_consent_table_migration')->checkAndCreate();
    }
  }
}
