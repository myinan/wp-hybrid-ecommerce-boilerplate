jQuery(document).ready(function ($) {
  $(document).on("click", ".featured-term-toggle", function (e) {
    e.preventDefault();

    var $button = $(this);
    var $icon = $button.find(".dashicons");
    var termId = $button.data("term-id");
    var taxonomy = $button.data("taxonomy");
    var nonce = $button.data("nonce");

    // Optimistic UI update (optional, but handling loading state is safer)
    $button.addClass("disabled");
    $icon.css("opacity", "0.5");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "toggle_featured_term",
        term_id: termId,
        taxonomy: taxonomy,
        nonce: nonce,
      },
      success: function (response) {
        if (response.success) {
          if (response.data.is_featured) {
            $icon
              .removeClass("dashicons-star-empty")
              .addClass("dashicons-star-filled");
          } else {
            $icon
              .removeClass("dashicons-star-filled")
              .addClass("dashicons-star-empty");
          }
          // Update the title for accessibility and tooltip
          if (response.data.new_title) {
            $button.attr("title", response.data.new_title);
            $button.attr("aria-label", response.data.new_title);
          }
        } else {
          alert("Error updating featured status.");
        }
      },
      error: function () {
        alert("Request failed.");
      },
      complete: function () {
        $button.removeClass("disabled");
        $icon.css("opacity", "1");
      },
    });
  });
});
