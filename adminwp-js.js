jQuery(document).ready(function ($) {
  // Mỗi thiệp chỉ có 1 theme (taxonomy <type>_theme: love_theme, school_theme...) — ép chỉ chọn 1.
  function singleCheckboxTaxonomy(taxonomy) {
    $(document).on(
      "change",
      "#taxonomy-" + taxonomy + ' input[type="checkbox"]',
      function () {
        if (!this.checked) return;
        // giữ ô trùng value (tab "Most Used") đồng bộ, bỏ tick các ô khác
        $("#taxonomy-" + taxonomy + ' input[type="checkbox"]')
          .not('[value="' + this.value + '"]')
          .prop("checked", false);
      },
    );
  }
  // tên taxonomy do functions.php truyền vào (cardAdmin.themeTaxonomy)
  if (window.cardAdmin && cardAdmin.themeTaxonomy) singleCheckboxTaxonomy(cardAdmin.themeTaxonomy);
});
