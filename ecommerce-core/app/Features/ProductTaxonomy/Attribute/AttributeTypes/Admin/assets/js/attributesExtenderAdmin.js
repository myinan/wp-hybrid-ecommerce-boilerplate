/**
 * Admin JavaScript for Attributes Extender
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    // Initialize color pickers
    if ($.fn.wpColorPicker) {
      $(".color-picker").wpColorPicker();
    }

    // Media uploader for attribute term images
    var mediaFrame;

    // Handle image upload button click
    $(document).on("click", ".upload_image_button", function (e) {
      e.preventDefault();

      var button = $(this);
      var imagePreviewWrapper = button
        .closest("td, .form-field")
        .find(".image-preview-wrapper");
      var imagePreview = imagePreviewWrapper.find(".image-preview");
      var imageIdField = button
        .closest("td, .form-field")
        .find('input[name="term_meta[image_id]"]');
      var removeButton = button.siblings(".remove_image_button");

      // If the media frame already exists, reopen it
      if (mediaFrame) {
        mediaFrame.open();
        return;
      }

      // Create the media frame
      mediaFrame = wp.media({
        title: "Select or Upload Image",
        button: {
          text: "Use this image",
        },
        multiple: false,
      });

      // When an image is selected in the media frame
      mediaFrame.on("select", function () {
        var attachment = mediaFrame.state().get("selection").first().toJSON();
        imagePreview.attr(
          "src",
          attachment.sizes.thumbnail
            ? attachment.sizes.thumbnail.url
            : attachment.url
        );
        imageIdField.val(attachment.id);
        removeButton.show();
      });

      // Open the media frame
      mediaFrame.open();
    });

    // Handle remove image button click
    $(document).on("click", ".remove_image_button", function () {
      var button = $(this);
      var imagePreviewWrapper = button
        .closest("td, .form-field")
        .find(".image-preview-wrapper");
      var imagePreview = imagePreviewWrapper.find(".image-preview");
      var imageIdField = button
        .closest("td, .form-field")
        .find('input[name="term_meta[image_id]"]');

      imagePreview.attr(
        "src",
        woocommerce_admin_meta_boxes_variations.wc_placeholder_img_src
      );
      imageIdField.val("");
      button.hide();
      return false;
    });
  });
})(jQuery);
