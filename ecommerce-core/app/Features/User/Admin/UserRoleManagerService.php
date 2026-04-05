<?php

namespace App\Features\User\Admin;

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}

/**
 * Manages the creation and capabilities of custom user roles for the theme.
 */
class UserRoleManagerService
{
  public const CONTENT_MANAGER_ROLE = 'content_manager';

  public function __construct()
  {
    // Priority 99 is vital to ensure WC is fully loaded before we check roles.
    add_action('init', [$this, 'createCustomRole'], 99);
    add_filter('editable_roles', [$this, 'addRoleToEditableList']);

    // Hook to hide specific admin menus specifically for this role
    add_action('admin_menu', [$this, 'restrictAdminMenus'], 999);
  }

  /**
   * Removes specific admin menu pages for Content Managers.
   */
  public function restrictAdminMenus(): void
  {
    $user = wp_get_current_user();
    if (in_array(self::CONTENT_MANAGER_ROLE, (array) $user->roles)) {

      // Filter: Allow themes to hide specific menus from the Content Manager
      $restrictedMenus = apply_filters('ecommerce_core_content_manager_restricted_menus', [
        'duplicator',
        // Example: 'wpallimport'
      ]);

      foreach ($restrictedMenus as $menuSlug) {
        remove_menu_page($menuSlug);
      }
    }
  }

  public function addRoleToEditableList(array $roles): array
  {
    if (isset($roles[self::CONTENT_MANAGER_ROLE])) {
      return $roles;
    }

    $roleObj = get_role(self::CONTENT_MANAGER_ROLE);
    if ($roleObj) {
      $roles[self::CONTENT_MANAGER_ROLE] = [
        'name' => 'İçerik Yöneticisi',
        'capabilities' => $roleObj->capabilities
      ];
    }

    return $roles;
  }

  /**
   * Creates the custom role.
   * Includes dynamic capability tracking to prevent unnecessary DB writes.
   */
  public function createCustomRole(): void
  {
    // Filter: Define core custom capabilities. 
    // Themes can add their own here (e.g. 'manage_testimonials')
    $customCaps = apply_filters('ecommerce_core_custom_capabilities', [
      'manage_theme_settings',
      'manage_legal_texts',
      'manage_cookie_consent',
      'view_search_logs',
      'view_form_submissions',
      'view_stock_notifications',
      'view_mailing_consents'
    ]);

    // 1. Grant admin access (Safety check)
    $adminRole = get_role('administrator');
    if ($adminRole) {
      foreach ($customCaps as $cap) {
        if (!$adminRole->has_cap($cap)) {
          $adminRole->add_cap($cap);
        }
      }
    }

    // 2. Determine Base Capabilities for Content Manager
    $shopManager = get_role('shop_manager');
    $baseCaps = $shopManager ? $shopManager->capabilities : [];

    if (empty($baseCaps)) {
      $editor = get_role('editor');
      $baseCaps = $editor ? $editor->capabilities : [];
    }

    // --- CLEANUP ---
    if (isset($baseCaps['manage_options'])) unset($baseCaps['manage_options']);

    // --- ENSURE CRITICAL CAPS ---
    $baseCaps['read'] = true;
    $baseCaps['level_7'] = true;
    $baseCaps['upload_files'] = true;
    $baseCaps['export'] = true;
    $baseCaps['edit_posts'] = true;
    $baseCaps['edit_pages'] = true;
    $baseCaps['publish_posts'] = true;
    $baseCaps['delete_posts'] = true;

    // Inject custom caps into the base array
    foreach ($customCaps as $cap) {
      $baseCaps[$cap] = true;
    }

    // Filter: Allow themes to modify the exact capability array for the content manager
    $expectedCaps = apply_filters('ecommerce_core_content_manager_caps', $baseCaps);

    // 3. DYNAMIC PERFORMANCE CHECK
    // Only update the database if the existing role doesn't perfectly match the expected caps
    $existingRole = get_role(self::CONTENT_MANAGER_ROLE);
    $needsUpdate = false;

    if (!$existingRole) {
      $needsUpdate = true;
    } else {
      $currentCaps = $existingRole->capabilities;

      // Check if count matches
      if (count($currentCaps) !== count($expectedCaps)) {
        $needsUpdate = true;
      } else {
        // Check if every expected cap exists and matches the boolean value
        foreach ($expectedCaps as $cap => $grant) {
          if (!isset($currentCaps[$cap]) || $currentCaps[$cap] !== $grant) {
            $needsUpdate = true;
            break;
          }
        }
      }
    }

    // 4. Create/Update the Role (Only hits DB if changed)
    if ($needsUpdate) {
      remove_role(self::CONTENT_MANAGER_ROLE);
      add_role(self::CONTENT_MANAGER_ROLE, 'İçerik Yöneticisi', $expectedCaps);
    }
  }
}
