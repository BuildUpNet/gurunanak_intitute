/*
  Add / Edit Gallery Sub Category
  - "Inside" list shows only the sub categories of the chosen main category
  - Top level (year / group) and event show slightly different fields
*/
(function () {
    "use strict";

    var form = document.getElementById("galSubForm");
    if (!form) return;

    var category = document.getElementById("galSubCategory");
    var parent = document.getElementById("galSubParent");
    var title = document.getElementById("title");

    function filterParents() {
        var catId = category.value;
        Array.prototype.forEach.call(parent.options, function (opt) {
            if (!opt.value) return;
            var match = opt.getAttribute("data-category") === catId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (!match && opt.selected) parent.value = "";
        });
    }

    function applyMode() {
        var isEvent = !!parent.value;
        form.classList.toggle("is-event", isEvent);
        form.classList.toggle("is-top", !isEvent);
        title.placeholder = isEvent ? title.getAttribute("data-ph-event") : title.getAttribute("data-ph-top");
    }

    category.addEventListener("change", function () {
        filterParents();
        applyMode();
    });
    parent.addEventListener("change", applyMode);

    filterParents();
    applyMode();
})();
