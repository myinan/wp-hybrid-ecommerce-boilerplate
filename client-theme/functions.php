<?php

/**
 * Theme Functions
 */

if (!defined('ABSPATH')) {
  exit;
}

// 1. Load Composer Autoloader
// This handles all ClientTheme\ namespace classes automatically.
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
  require_once __DIR__ . '/vendor/autoload.php';
}

// 2. Load the theme's core initializer
require_once __DIR__ . '/app/Core/init.php';
