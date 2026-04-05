jQuery(document).ready(function ($) {
  // Target both the standard Update button and HPOS save buttons
  var $saveButtons = $(".save_order, #publish");
  var $form = $("#post, .wc-order-edit-form");

  function validateShipmentData(e) {
    // 1. Get Current Status
    var status = $("#order_status").val();

    // Clean up status prefix if present (e.g. 'wc-completed' -> 'completed')
    if (status.indexOf("wc-") === 0) {
      status = status.substring(3);
    }

    // Only run check if status is 'completed'
    if (status !== "completed") {
      return true;
    }

    // 2. Get Shipment Fields
    var company = $("#shipping_company_select").val();
    var barcode = $("#tracking_barcode_input").val();

    // 3. Check emptiness
    if (
      !company ||
      company.trim() === "" ||
      !barcode ||
      barcode.trim() === ""
    ) {
      e.preventDefault();
      e.stopImmediatePropagation(); // Stop other handlers

      // Alert User
      alert(
        "DİKKAT: Siparişi 'Tamamlandı' durumuna getirmek için Kargo Firması ve Takip Kodu girmek zorunludur."
      );

      // Re-enable button/spinner if UI locked up
      $saveButtons.removeClass("disabled");
      return false;
    }

    return true;
  }

  // Bind to button click
  $saveButtons.on("click", validateShipmentData);

  // Bind to form submit (safety net)
  $form.on("submit", validateShipmentData);
});
