/* =====================================================================
   Pranavima — Commercial Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let otherToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(otherToastTimer);
    otherToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
  }

  /* 1. Language Switcher */
  document.getElementById("langSwitcher")?.addEventListener("change", (e) => {
    notify(`Display language preference set to ${e.target.value}.`);
  });

  /* 2. Hero Scroll Down Button */
  document.getElementById("heroScrollDown")?.addEventListener("click", () => {
    document.getElementById("how-to-become")?.scrollIntoView({ behavior: "smooth" });
  });

  /* 3. Expandable "Read More" Toggles */
  document.querySelectorAll("[data-toggle-panel]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const panel = document.getElementById(btn.dataset.togglePanel);
      if (!panel) return;
      const isHidden = panel.classList.toggle("hidden");
      btn.textContent = isHidden ? "Read More" : "Read Less";
      btn.setAttribute("aria-expanded", String(!isHidden));
    });
  });

  /* 4. Commercial Insurance Articles Modal */
  const otherArticles = {
    micro: {
      title: "Micro Insurance: Meaning, Types, Importance & Examples in India",
      body: "Micro insurance is an affordable insurance solution designed for low-income households, rural entrepreneurs, and small businesses needing targeted protection against health, life, crop, or asset shocks.",
      points: [
        "Small, easy-to-afford ticket sizes tailored for first-time policyholders",
        "Expands financial inclusion across Tier-2, Tier-3, and rural markets in India",
        "Covers life, health, livestock, shop, and personal accident risks",
      ],
    },
    epli: {
      title: "What is Employment Practices Liability Insurance (EPLI)?",
      body: "Employment Practices Liability Insurance (EPLI) protects businesses and employers against legal claims related to workplace disputes, wrongful termination, discrimination, or compliance issues.",
      points: [
        "Covers legal defense costs, settlements, and judgments arising from employee claims",
        "Crucial for growing startups, SMEs, and corporate offices hiring at scale",
        "Helps advisors build high-value B2B relationships with founders and HR teams",
      ],
    },
    homeParams: {
      title: "Key Parameters to Decide Home Insurance Coverage",
      body: "Protecting a home or commercial premises requires evaluating reconstruction cost, contents value, natural disaster exposure, and optional add-on covers accurately.",
      points: [
        "Calculate sum assured on rebuilding cost rather than market land price",
        "Bundle structure + contents + burglary + fire cover for seamless protection",
        "Multi-year property policies lock in predictable premiums and strong retention",
      ],
    },
    commercialVehicle: {
      title: "Commercial Vehicle Insurance",
      body: "Commercial vehicle insurance protects trucks, delivery vans, cabs, buses, and fleet operators against accidents, third-party liabilities, cargo transit risks, and natural calamities.",
      points: [
        "Covers Goods-Carrying, Passenger-Carrying, and Miscellaneous-D vehicles",
        "High-ticket annual renewals generate consistent recurring advisor commissions",
        "Instant quotes and digital inspection support via Pranavima’s dedicated desk",
      ],
    },
  };

  const modal = document.getElementById("otherArticleModal");
  const mArt = document.getElementById("oArticleModalArt");
  const mTitle = document.getElementById("oArticleModalTitle");
  const mBody = document.getElementById("oArticleModalBody");
  const mPoints = document.getElementById("oArticleModalPoints");

  function closeOtherModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-other-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const data = otherArticles[btn.dataset.otherArticle];
      if (!data || !modal) return;
      const card = btn.closest(".m-article-card");
      mArt.innerHTML = card?.querySelector(".m-article-art")?.innerHTML || "";
      mTitle.textContent = data.title;
      mBody.textContent = data.body;
      mPoints.innerHTML = data.points.map((p) => `<li>${p}</li>`).join("");
      modal.classList.add("open");
      modal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
    });
  });

  document.querySelectorAll("[data-close-other-modal]").forEach((btn) => {
    btn.addEventListener("click", closeOtherModal);
  });

  document.getElementById("oArticleCtaBtn")?.addEventListener("click", () => {
    closeOtherModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeOtherModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeOtherModal();
  });

  /* 5. Partner Testimonials Carousel */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of incredible. The Pranavima platform is exceptional, offering the most extensive commercial and specialty product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly advise fleet owners and SME businesses with fast quotes and dedicated RM support.",
      name: "Vellanki Sai Abhishith",
      id: "IP107899",
    },
    {
      title: "Professional Family",
      quote: "Being a part of Pranavima feels like being part of a professional family that genuinely cares about my growth & success. I highly recommend Pranavima to any insurance agent!",
      name: "Ashvin Antony",
      id: "IP40442",
    },
    {
      title: "High-Value Fleet Deals",
      quote: "Commercial vehicle and fire insurance placements are seamless with Pranavima's specialized underwriting team backing every proposal.",
      name: "Rajeev Jindal",
      id: "IP82610",
    },
    {
      title: "All Lines, One Portal",
      quote: "Managing motor fleets, marine transit, shop fire, and employee health policies from one dashboard doubled my business retention.",
      name: "Deepika Menon",
      id: "IP64908",
    },
  ];

  const testiGrid = document.getElementById("otherTestiGrid");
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

  /* 6. FAQ Accordion */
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

  /* 7. Sticky Bottom Promo Bar & Back-to-Top */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
