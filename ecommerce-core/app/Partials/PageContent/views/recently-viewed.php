<?php

/**
 * Recently Viewed Products Partial
 *
 * Renders a neutral hydration container.
 * Title and Subtitle are passed via data attributes for the React component to read.
 */

if (!defined('ABSPATH')) exit;

$data = $args['data'] ?? [];
$title = $data['title'] ?? '';
$sub_title = $data['sub_title'] ?? '';

?>

<!-- 
  We use a specific ID so the React component can find this specific element 
  in the DOM to read the data attributes.
-->
<div
  id="recently-viewed-root"
  data-hydrate-component="RecentlyViewed"
  data-title="<?php echo esc_attr($title); ?>"
  data-sub-title="<?php echo esc_attr($sub_title); ?>">
</div>