/* =====================================================================
   Pranavima — Motor Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let motorToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(motorToastTimer);
    motorToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
  }

  /* -------------------------------------------------------------------
     1. Language Switcher
  ------------------------------------------------------------------- */
  document.getElementById("langSwitcher")?.addEventListener("change", (e) => {
    notify(`Display language preference set to ${e.target.value}.`);
  });

  /* -------------------------------------------------------------------
     2. Hero Scroll Down Button
  ------------------------------------------------------------------- */
  document.getElementById("heroScrollDown")?.addEventListener("click", () => {
    document.getElementById("how-to-become")?.scrollIntoView({ behavior: "smooth" });
  });

  /* -------------------------------------------------------------------
     3. Expandable "Read More" Toggles
  ------------------------------------------------------------------- */
  document.querySelectorAll("[data-toggle-panel]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const targetId = btn.dataset.togglePanel;
      const panel = document.getElementById(targetId);
      if (!panel) return;
      const isHidden = panel.classList.toggle("hidden");
      btn.textContent = isHidden ? "Read More" : "Read Less";
      btn.setAttribute("aria-expanded", String(!isHidden));
    });
  });

  /* -------------------------------------------------------------------
     4. Motor Insurance Articles Modal
  ------------------------------------------------------------------- */
  const motorArticles = {
    cashless: {
      title: "Cashless vs. Reimbursement Claims in Car Insurance",
      body: "Cashless and reimbursement claims differ mainly in how repair bills are paid and approved. As a Pranavima Motor POSP, helping your customers choose the right claim flow builds long-term renewal loyalty.",
      points: [
        "Cashless claims are settled directly with network garages after surveyor approval",
        "Reimbursement claims allow repairs at any preferred garage with bill submission",
        "Zero-Depreciation & Consumables add-ons significantly reduce out-of-pocket bills",
        "Pranavima’s dedicated claims desk tracks every step until final settlement",
      ],
    },
    disasters: {
      title: "Are Natural Disasters Covered in Car Insurance: A Complete Guide",
      body: "Comprehensive car insurance covers damage caused by natural calamities such as floods, cyclones, earthquakes, landslides, and hailstorms under the Own Damage (OD) section.",
      points: [
        "Third-Party-only policies do NOT cover natural disaster damage to your own vehicle",
        "Engine Protect add-on covers hydrostatic lock during heavy monsoon flooding",
        "Keep clear photos and notify the insurer within 24–48 hours for smooth inspection",
      ],
    },
    ncb: {
      title: "When Not To Claim Car Insurance Policy and Save Your NCB",
      body: "A car insurance policy acts as a safety net for major financial losses. Filing claims for tiny scratches can reset your accumulated No Claim Bonus (NCB) discount of up to 50%.",
      points: [
        "Compare the minor repair bill against your next-year NCB discount before claiming",
        "Consider offering the NCB Protection add-on to preserve bonus even after 1–2 claims",
        "Always file a claim immediately for third-party injuries or major accidental damage",
      ],
    },
    odtp: {
      title: "Difference Between Own Damage and Third-Party Car Insurance",
      body: "Own Damage (OD) insurance covers repairs or losses to your own vehicle, while Third-Party (TP) insurance is legally mandatory to cover injuries or property damage caused to others.",
      points: [
        "Standalone OD covers accidents, theft, fire, and natural or man-made calamities",
        "Third-Party liability follows uniform IRDAI-regulated pricing across insurers",
        "Comprehensive policies combine both OD + TP for complete road protection",
      ],
    },
  };

  const mArticleModal = document.getElementById("motorArticleModal");
  const mArticleArt = document.getElementById("mArticleModalArt");
  const mArticleTitle = document.getElementById("mArticleModalTitle");
  const mArticleBody = document.getElementById("mArticleModalBody");
  const mArticlePoints = document.getElementById("mArticleModalPoints");

  document.querySelectorAll("[data-motor-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const key = btn.dataset.motorArticle;
      const data = motorArticles[key];
      if (!data || !mArticleModal) return;

      const card = btn.closest(".m-article-card");
      const artHtml = card?.querySelector(".m-article-art")?.innerHTML || "";
      mArticleArt.innerHTML = artHtml;
      mArticleTitle.textContent = data.title;
      mArticleBody.textContent = data.body;
      mArticlePoints.innerHTML = data.points.map((p) => `<li>${p}</li>`).join("");

      mArticleModal.classList.add("open");
      mArticleModal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
    });
  });

  document.getElementById("mArticleCtaBtn")?.addEventListener("click", () => {
    if (mArticleModal) {
      mArticleModal.classList.remove("open");
      mArticleModal.setAttribute("aria-hidden", "true");
    }
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  function closeMotorArticleModal() {
    if (!mArticleModal) return;
    mArticleModal.classList.remove("open");
    mArticleModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-close-motor-modal]").forEach((btn) => {
    btn.addEventListener("click", closeMotorArticleModal);
  });

  mArticleModal?.addEventListener("click", (e) => {
    if (e.target === mArticleModal) closeMotorArticleModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeMotorArticleModal();
  });

  /* -------------------------------------------------------------------
     5. Partner Testimonials Carousel (3 visible, 5 total)
  ------------------------------------------------------------------- */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of an incredible experience. The Pranavima platform is exceptional, offering the most extensive product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly interact with both new and existing clients, providing them with the best quotes for their car insurance with dedicated RM support.",
      name: "Vellanki Sai Abhishith",
      id: "IP107899",
    },
    {
      title: "Professional Family",
      quote: "Being a part of Pranavima feels like being part of a professional family that genuinely cares about my growth & success. I highly recommend Pranavima to any insurance agent looking to elevate their career!",
      name: "Ashvin Antony",
      id: "IP40442",
    },
    {
      title: "Instant Motor Payouts",
      quote: "The on-demand payout system changed how I manage cash flow. Comparing 20+ motor insurers takes under a minute and renewals happen almost automatically.",
      name: "Priya Deshmukh",
      id: "IP84215",
    },
    {
      title: "Smooth Claims Experience",
      quote: "Whenever my commercial or car clients face an accident, the Pranavima claim desk steps in fast. That peace of mind keeps customers referring their friends every month.",
      name: "Harpreet Singh Gill",
      id: "IP63109",
    },
  ];

  const testiGrid = document.getElementById("motorTestiGrid");
  let testiStart = 0;

  function renderTestimonials() {
    if (!testiGrid) return;
    testiGrid.innerHTML = "";
    for (let i = 0; i < 3; i++) {
      const t = testimonials[(testiStart + i) % testimonials.length];
      const card = document.createElement("article");
      card.className = "m-testi-card";
      card.innerHTML = `
        <div class="m-testi-top">
          <span class="m-testi-avatar" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 20c1.4-4 12.6-4 14 0"/></svg>
          </span>
          <h3>${t.title}</h3>
        </div>
        <p class="m-testi-quote">${t.quote}</p>
        <div class="m-testi-author">
          <strong>${t.name}</strong>
          <span>${t.id}</span>
        </div>
        <span class="m-testi-mark" aria-hidden="true">”</span>
      `;
      testiGrid.appendChild(card);
    }
  }

  document.getElementById("testiPrev")?.addEventListener("click", () => {
    testiStart = (testiStart - 1 + testimonials.length) % testimonials.length;
    renderTestimonials();
  });

  document.getElementById("testiNext")?.addEventListener("click", () => {
    testiStart = (testiStart + 1) % testimonials.length;
    renderTestimonials();
  });

  renderTestimonials();

  /* -------------------------------------------------------------------
     6. FAQ Accordion
  ------------------------------------------------------------------- */
  const faqItems = Array.from(document.querySelectorAll(".faq-item"));
  faqItems.forEach((item) => {
    const qBtn = item.querySelector(".faq-q");
    qBtn?.addEventListener("click", () => {
      const willOpen = !item.classList.contains("open");
      faqItems.forEach((other) => {
        other.classList.remove("open");
        other.querySelector(".faq-q")?.setAttribute("aria-expanded", "false");
      });
      if (willOpen) {
        item.classList.add("open");
        qBtn.setAttribute("aria-expanded", "true");
      }
    });
  });

  /* -------------------------------------------------------------------
     7. Sticky Bottom Promo Bar & Back-to-Top
  ------------------------------------------------------------------- */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
