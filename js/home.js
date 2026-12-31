/* =====================================================================
   Pranavima — Home Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let homeToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(homeToastTimer);
    homeToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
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

  /* 4. Home Insurance Articles Modal */
  const homeArticles = {
    insVsAssur: {
      title: "Insurance vs. Assurance: Things you Need to Know",
      body: "Insurance generally protects against uncertain events like fire, burglary, or natural disasters affecting your home or vehicle, while assurance guarantees a payout for a certain event such as life cover.",
      points: [
        "Home, motor, health, and travel policies are classic general insurance contracts",
        "Term and whole-life plans often represent assurance against inevitable life events",
        "Understanding both helps Pranavima advisors educate families clearly before recommending cover",
      ],
    },
    potd: {
      title: "Post Office Time Deposit Scheme: Interest Rate, Benefits & Eligibility",
      body: "The Post Office Time Deposit Scheme is a government-backed fixed-income option popular among conservative Indian households planning property goals and emergency reserves.",
      points: [
        "Available in 1, 2, 3, and 5-year deposit tenures with sovereign-backed safety",
        "5-year deposits qualify for tax deduction benefits under Section 80C (old regime)",
        "Pairing savings instruments with Home Insurance protects wealth from catastrophic repair costs",
      ],
    },
    pmfby: {
      title: "All about Pradhan Mantri Fasal Bima Yojana: Crop Insurance 2026",
      body: "Pradhan Mantri Fasal Bima Yojana (PMFBY) offers affordable crop insurance protection to Indian farmers against non-preventable natural calamities, pests, and post-harvest losses.",
      points: [
        "Low subsidized farmer premium rates across Kharif, Rabi, and horticultural crops",
        "Digital enrollment and satellite-assisted claim assessment speed up payouts",
        "Advisors serving rural and semi-urban regions can educate households on both crop and home cover",
      ],
    },
    publicPrivate: {
      title: "Public vs Private Healthcare in India: Key Differences",
      body: "Public and private healthcare in India differ in accessibility, wait times, room availability, and out-of-pocket costs—making holistic family protection (health + home) critical.",
      points: [
        "Public hospitals offer subsidized care while private networks provide faster specialist access",
        "Combining health cover with home asset protection safeguards lifetime savings from shocks",
        "Pranavima POSP partners can offer complete multi-line advisory from one dashboard",
      ],
    },
  };

  const modal = document.getElementById("homeArticleModal");
  const mArt = document.getElementById("hmArticleModalArt");
  const mTitle = document.getElementById("hmArticleModalTitle");
  const mBody = document.getElementById("hmArticleModalBody");
  const mPoints = document.getElementById("hmArticleModalPoints");

  function closeHomeModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-home-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const data = homeArticles[btn.dataset.homeArticle];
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

  document.querySelectorAll("[data-close-home-modal]").forEach((btn) => {
    btn.addEventListener("click", closeHomeModal);
  });

  document.getElementById("hmArticleCtaBtn")?.addEventListener("click", () => {
    closeHomeModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeHomeModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeHomeModal();
  });

  /* 5. Partner Testimonials Carousel */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of incredible. The Pranavima platform is exceptional, offering the most extensive home and property insurance product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly advise homeowners and landlords on structure and contents cover with dedicated RM support.",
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
      title: "Easy Bundle Cross-Sell",
      quote: "Homeowners buying life or motor cover are immediately receptive to protecting their home structure and appliances for just a few rupees a day.",
      name: "Ananya Chatterjee",
      id: "IP71843",
    },
    {
      title: "Quick Digital Issuance",
      quote: "Long-term 3-year and 5-year home policies issue digitally within minutes, making society and builder partnerships effortless.",
      name: "Vikramjeet Malhotra",
      id: "IP55029",
    },
  ];

  const testiGrid = document.getElementById("homeTestiGrid");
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
