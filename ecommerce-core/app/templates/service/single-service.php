<?php

/**
 * Single Service Template
 */

global $container;
$view = $container->get('view');
$postPartialsDataProvider = $container->get('post_partials_data_provider');

$view->renderHeader();

if (have_posts()) :
  while (have_posts()) : the_post();

    $bannerData = $postPartialsDataProvider->getPostBannerData();
    $view->render('app/Partials/PostContent/views/post-banner', null, ['data' => $bannerData]);

?>
    <div class="single-service">
      <div class="single-service__container">

        <main class="single-service__main">
          <?php
          if (have_rows('post_content_sections')) {
            while (have_rows('post_content_sections')) {
              the_row();
              $layout = get_row_layout();

              switch ($layout) {
                case 'post_header':
                  $view->render('app/Partials/PostContent/views/header', null, ['data' => $postPartialsDataProvider->getHeaderData()]);
                  break;
                case 'post_wysiwyg':
                  $view->render('app/Partials/PostContent/views/wysiwyg', null, ['data' => $postPartialsDataProvider->getWysiwygData()]);
                  break;
                case 'post_single_image':
                  $view->render('app/Partials/PostContent/views/single-image', null, ['data' => $postPartialsDataProvider->getSingleImageData()]);
                  break;
                case 'post_checklist':
                  $view->render('app/Partials/PostContent/views/checklist', null, ['data' => $postPartialsDataProvider->getChecklistData()]);
                  break;
                case 'post_image_with_features':
                  $view->render('app/Partials/PostContent/views/image-with-features', null, ['data' => $postPartialsDataProvider->getImageWithFeaturesData()]);
                  break;
                case 'post_accordion':
                  $view->render('app/Partials/PostContent/views/accordion', null, ['data' => $postPartialsDataProvider->getAccordionData()]);
                  break;
                case 'post_video':
                  $view->render('app/Partials/PostContent/views/video', null, ['data' => $postPartialsDataProvider->getVideoData()]);
                  break;
                case 'post_gallery':
                  $view->render('app/Partials/PostContent/views/gallery', null, ['data' => $postPartialsDataProvider->getGalleryData()]);
                  break;
                default:
                  $customData = $postPartialsDataProvider->getCustomLayoutData($layout);
                  do_action('ecommerce_core_render_post_custom_layout', $layout, $customData, $view);
                  break;
              }
            }
          } else {
            the_content();
          }
          ?>
        </main>

        <aside class="single-service__sidebar">
          <?php
          $sidebarData = $postPartialsDataProvider->getPostSidebarData();
          $view->render('app/Partials/PostContent/views/post-sidebar', null, ['data' => $sidebarData]);
          ?>
        </aside>

      </div>
    </div>
<?php

  endwhile;
endif;

$view->renderFooter();
