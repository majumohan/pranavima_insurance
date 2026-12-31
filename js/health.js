/* =====================================================================
   Pranavima — Health Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let healthToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(healthToastTimer);
    healthToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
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

  /* 4. IRDAI Guide Link */
  document.getElementById("irdaiGuideLink")?.addEventListener("click", (e) => {
    e.preventDefault();
    notify("Register below to access our free 15-hour IRDAI POSP Exam Guide.");
    document.getElementById("registerModal")?.classList.add("open");
    document.getElementById("registerModal")?.setAttribute("aria-hidden", "false");
  });

  /* 5. Health Insurance Articles Modal */
  const healthArticles = {
    chiranjeevi: {
      title: "Chiranjeevi Yojana Renewal Online: Steps and Latest Status",
      body: "The Mukhyamantri Ayushman Arogya (MAA) Yojana (formerly Chiranjeevi Yojana) offers cashless healthcare benefits to eligible families across Rajasthan. Understanding state schemes helps advisors position private top-up cover accurately.",
      points: [
        "Verify Jan Aadhaar status and family member KYC before initiating renewal",
        "Check active empaneled hospital lists and annual coverage limits online",
        "Private super top-up plans complement state schemes for broader nationwide access",
      ],
    },
    cmchis: {
      title: "Chief Minister Health Insurance: CMCHIS Benefits and Card",
      body: "Tamil Nadu’s CMCHIS gives eligible families premium-free, cashless treatment across empaneled government and private hospitals for approved procedures and diagnostics.",
      points: [
        "Covers over 1,000 surgical and critical medical procedures across network hospitals",
        "Eligibility depends on annual household income thresholds and valid smart card",
        "Advisors can help families understand private add-ons for room-rent & non-listed treatments",
      ],
    },
    cancer: {
      title: "Health Insurance for Cancer Patients: Options and Rules",
      body: "Health insurance for cancer in India includes comprehensive hospitalization cover, critical illness riders, and dedicated cancer-care policies that disburse lump-sum payouts upon diagnosis.",
      points: [
        "Standard critical illness plans typically carry a 90-day initial waiting period",
        "Lump-sum benefits cover chemotherapy, radiation, recovery, and income loss",
        "Disclose all pre-existing conditions honestly during proposal submission to ensure smooth claims",
      ],
    },
    hipaa: {
      title: "Health Insurance Portability and Accountability Act Guide",
      body: "Signed in 1996, HIPAA protects health coverage continuity for employees changing jobs in the U.S. — while in India, IRDAI Health Insurance Portability lets policyholders switch insurers without losing accrued waiting-period credits.",
      points: [
        "Apply for portability at least 45 days before the existing policy renewal date",
        "Preserve accrued No Claim Bonus and pre-existing disease waiting period credits",
        "Pranavima advisors can compare portability options across leading health insurers in seconds",
      ],
    },
  };

  const modal = document.getElementById("healthArticleModal");
  const mArt = document.getElementById("hArticleModalArt");
  const mTitle = document.getElementById("hArticleModalTitle");
  const mBody = document.getElementById("hArticleModalBody");
  const mPoints = document.getElementById("hArticleModalPoints");

  function closeHealthModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-health-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const data = healthArticles[btn.dataset.healthArticle];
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

  document.querySelectorAll("[data-close-health-modal]").forEach((btn) => {
    btn.addEventListener("click", closeHealthModal);
  });

  document.getElementById("hArticleCtaBtn")?.addEventListener("click", () => {
    closeHealthModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeHealthModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeHealthModal();
  });

  /* 6. Partner Testimonials Carousel */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of incredible. The Pranavima platform is exceptional, offering the most extensive health insurance product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly advise both new and existing families on cashless health plans with dedicated RM support.",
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
      title: "Fast Cashless Claims",
      quote: "When one of my family-floater clients needed emergency hospitalization, the Pranavima claims desk ensured cashless pre-auth was approved in hours.",
      name: "Dr. Ritu Sharma",
      id: "IP91042",
    },
    {
      title: "Simple Plan Comparison",
      quote: "Comparing waiting periods, NCB, room-rent limits, and network hospitals side-by-side makes selling health insurance transparent and rewarding.",
      name: "Karthik Subramanian",
      id: "IP58721",
    },
  ];

  const testiGrid = document.getElementById("healthTestiGrid");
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

  /* 7. FAQ Accordion */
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

  /* 8. Sticky Bottom Promo Bar & Back-to-Top */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
