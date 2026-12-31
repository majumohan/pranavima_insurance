/* =====================================================================
   Pranavima — About Us Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  /* Sticky Bottom Promo Bar Dismiss */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  /* Back-to-Top Button */
  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
