/**
 * Admin JavaScript for Variations Extender (Final jQuery Version)
 */
(function ($) {
  "use strict";

  // This function is now standalone. Its 'this' context will be provided by .bind()
  function onMediaFrameSelect() {
    // 'this' now correctly refers to the frame instance because we use .bind()
    const { galleryContainer, galleryIdsField } = this.galleryContext;

    if (
      !galleryContainer ||
      !galleryIdsField ||
      !galleryContainer.length ||
      !galleryIdsField.length
    ) {
      console.error("Context is missing on the media frame.");
      return;
    }

    const selection = this.state().get("selection");
    const initialIds = galleryIdsField.val();
    const galleryIds = initialIds ? initialIds.split(",") : [];

    selection.each(function (attachment) {
      const attachmentData = attachment.toJSON();
      if (galleryIds.indexOf(attachmentData.id.toString()) === -1) {
        galleryIds.push(attachmentData.id.toString());
        const imageUrl =
          attachmentData.sizes && attachmentData.sizes.thumbnail
            ? attachmentData.sizes.thumbnail.url
            : attachmentData.url;

        galleryContainer.append(
          `<div class="variation-gallery-image" data-id="${attachmentData.id}">` +
            `<img src="${imageUrl}" />` +
            '<a href="#" class="remove-variation-gallery-image"><span class="dashicons dashicons-no-alt"></span></a>' +
            "</div>",
        );
      }
    });

    // Update field and trigger multiple change events to ensure WC detects the change
    galleryIdsField
      .val(galleryIds.join(","))
      .trigger("change")
      .trigger("input");
  }

  function openMediaFrame(button) {
    const galleryWrapper = button.closest(".variation-gallery-wrapper");
    const galleryContainer = galleryWrapper.find(".variation-gallery-images");
    const galleryIdsField = galleryWrapper.find(".variation-gallery-ids");

    // Always create a new frame to ensure a clean state
    const frame = wp.media({
      title: variationsExtender.i18n.addImages,
      button: { text: variationsExtender.i18n.addImages },
      multiple: true,
      library: { type: "image" },
    });

    // Attach our custom context object directly to the frame instance
    frame.galleryContext = {
      galleryContainer,
      galleryIdsField,
    };

    // Attach event listener using .bind(frame) to preserve context
    frame.on("select", onMediaFrameSelect.bind(frame));

    frame.open();
  }

  function initVariationGallery() {
    // Use event delegation for buttons since variations are loaded dynamically
    $(document).on(
      "click",
      ".variation-gallery-wrapper .add-variation-gallery-image",
      function (e) {
        e.preventDefault();
        openMediaFrame($(this));
      },
    );

    $(document).on(
      "click",
      ".variation-gallery-wrapper .remove-variation-gallery-image",
      function (e) {
        e.preventDefault();
        removeGalleryImage($(this));
      },
    );

    // Initialize sortable on existing elements
    initSortableGallery();

    // Re-initialize sortable when WooCommerce loads new variations (e.g. pagination or initial load)
    $(document).on(
      "woocommerce_variations_loaded woocommerce_variations_added",
      function () {
        initSortableGallery();
      },
    );
  }

  function initSortableGallery() {
    // Only target containers that haven't been initialized yet to prevent double-binding issues if called multiple times
    $(".variation-gallery-images")
      .not(".ui-sortable")
      .sortable({
        items: ".variation-gallery-image",
        cursor: "move",
        scrollSensitivity: 40,
        forcePlaceholderSize: true,
        helper: "clone",
        opacity: 0.65,
        placeholder: "variation-gallery-image ui-sortable-placeholder",
        update: function () {
          updateGalleryIdsField($(this));
        },
      });
  }

  function removeGalleryImage(button) {
    const image = button.closest(".variation-gallery-image");
    const galleryWrapper = button.closest(".variation-gallery-wrapper");
    const galleryIdsField = galleryWrapper.find(".variation-gallery-ids");
    const imageId = image.data("id").toString();
    let galleryIds = galleryIdsField.val()
      ? galleryIdsField.val().split(",")
      : [];

    galleryIds = galleryIds.filter((id) => id !== imageId);

    // Trigger input event as well for modern change detection
    galleryIdsField
      .val(galleryIds.join(","))
      .trigger("change")
      .trigger("input");

    image.fadeOut(300, () => image.remove());
  }

  function updateGalleryIdsField(galleryContainer) {
    const galleryWrapper = galleryContainer.closest(
      ".variation-gallery-wrapper",
    );
    const galleryIdsField = galleryWrapper.find(".variation-gallery-ids");
    const galleryIds = [];
    galleryContainer.find(".variation-gallery-image").each(function () {
      galleryIds.push($(this).data("id"));
    });

    // Trigger input event as well
    galleryIdsField
      .val(galleryIds.join(","))
      .trigger("change")
      .trigger("input");
  }

  $(document).ready(initVariationGallery);
})(jQuery);
