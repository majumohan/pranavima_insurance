/* =====================================================================
   Pranavima — Life Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let lifeToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(lifeToastTimer);
    lifeToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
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

  /* 4. Life Insurance Articles Modal */
  const lifeArticles = {
    openArch: {
      title: "Open Architecture Insurance",
      img: "../../assets/images/articles/life-art-1.jpg",
      body: "Open architecture insurance allows eligible intermediaries like Pranavima to distribute life insurance products from multiple leading insurers under one roof, empowering advisors to recommend truly unbiased plans.",
      points: [
        "Compare term, endowment, ULIP & retirement plans across top insurers",
        "Offer objective recommendations aligned to each family's real goals",
        "Faster digital onboarding, underwriting tracking & claim support",
      ],
    },
    hlv: {
      title: "Human Life Value (HLV): Meaning, Formula & Calculation",
      img: "../../assets/images/articles/life-art-2.jpg",
      body: "Human Life Value (HLV) measures the present value of a breadwinner's future earning potential, helping life insurance advisors determine the exact sum assured a family needs.",
      points: [
        "Accounts for annual income, household expenses, liabilities & inflation",
        "Helps prevent under-insurance when advising young earning families",
        "Standard industry rule suggests 10x–15x annual income as baseline term cover",
      ],
    },
    ulip: {
      title: "ULIP vs Mutual Fund: Returns, Tax Benefits & Which One to Choose",
      img: "../../assets/images/articles/life-art-3.jpg",
      body: "ULIPs combine market-linked wealth creation with built-in life insurance cover, whereas mutual funds are pure investment instruments focused solely on returns and liquidity.",
      points: [
        "ULIPs include a 5-year lock-in period and tax-free fund switching between equity & debt",
        "Dual benefit of insurance protection plus long-term compounding discipline",
        "Ideal to explain side-by-side based on client liquidity and family protection needs",
      ],
    },
    duration: {
      title: "What is the Ideal Term Insurance Duration? 30, 40 Years or Till 99?",
      img: "../../assets/images/articles/life-art-4.jpg",
      body: "Choosing the right term insurance duration ensures a family stays protected through every active financial milestone—children's education, home loans, and retirement readiness.",
      points: [
        "Cover until retirement age (60–65) keeps premiums affordable with maximum protection",
        "Whole-life cover till age 99 suits clients planning estate or legacy transfer",
        "Match policy term directly with loan tenures and dependent milestones",
      ],
    },
  };

  const modal = document.getElementById("lifeArticleModal");
  const mArt = document.getElementById("lArticleModalArt");
  const mTitle = document.getElementById("lArticleModalTitle");
  const mBody = document.getElementById("lArticleModalBody");
  const mPoints = document.getElementById("lArticleModalPoints");

  function closeLifeModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-life-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const data = lifeArticles[btn.dataset.lifeArticle];
      if (!data || !modal) return;
      mArt.innerHTML = `<img src="${data.img}" alt="${data.title}" />`;
      mTitle.textContent = data.title;
      mBody.textContent = data.body;
      mPoints.innerHTML = data.points.map((p) => `<li>${p}</li>`).join("");
      modal.classList.add("open");
      modal.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";
    });
  });

  document.querySelectorAll("[data-close-life-modal]").forEach((btn) => {
    btn.addEventListener("click", closeLifeModal);
  });

  document.getElementById("lArticleCtaBtn")?.addEventListener("click", () => {
    closeLifeModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeLifeModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeLifeModal();
  });

  /* 5. Partner Testimonials Carousel */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of incredible. The Pranavima platform is exceptional, offering the most extensive life insurance product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly advise both new and existing families on term and savings plans with dedicated RM support.",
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
      title: "Trusted Advisory Tools",
      quote: "Comparing ULIPs, guaranteed return plans, and pure term quotes on one clean dashboard makes client consultations effortless and transparent.",
      name: "Meera Nair",
      id: "IP75420",
    },
    {
      title: "Strong Renewal Income",
      quote: "Life insurance persistence renewals with Pranavima helped me build predictable annual earnings while working flexibly from home.",
      name: "Sandeep Kulkarni",
      id: "IP51984",
    },
  ];

  const testiGrid = document.getElementById("lifeTestiGrid");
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
