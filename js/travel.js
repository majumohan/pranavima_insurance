/* =====================================================================
   Pranavima — Travel Insurance POSP Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let travelToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(travelToastTimer);
    travelToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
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

  /* 4. Travel Insurance Articles Modal */
  const travelArticles = {
    liability: {
      title: "Personal Liability in Travel Insurance: Coverage Explained",
      body: "Personal liability cover in travel insurance protects travelers against accidental third-party bodily injury or property damage caused while traveling abroad, preventing costly legal or out-of-pocket expenses.",
      points: [
        "Covers third-party property damage and accidental injury claims overseas",
        "Helps cover legal defense costs up to the policy sum insured",
        "Essential add-on for international trips to Europe, USA, UK, and Australia",
      ],
    },
    usa: {
      title: "Going to the USA Without Travel Insurance? Read This First",
      body: "Healthcare costs in the United States are among the highest in the world. A single emergency room visit or hospitalization without travel insurance can easily cost thousands of dollars.",
      points: [
        "Choose high medical sum insured (USD $100,000 to $500,000+) for US trips",
        "Covers emergency hospitalization, ambulance, dental emergencies & evacuation",
        "Includes passport loss, baggage delay, and flight cancellation protection",
      ],
    },
    honeymoon: {
      title: "Best Honeymoon Travel Insurance Plans for 2026",
      body: "A honeymoon should be about creating memories—not worrying about delayed flights, lost luggage, or medical surprises. Couple travel policies protect both travelers seamlessly under one plan.",
      points: [
        "Covers trip cancellation, missed connecting flights & hotel rebooking",
        "Protection for adventure activities like scuba diving or snorkeling (with rider)",
        "Instant digital policy issuance right before departure with 24×7 global assistance",
      ],
    },
    cruise: {
      title: "Rising Demand for Cruise Travel Insurance This New Year - Here's Why",
      body: "Cruise vacations involve multi-port itineraries, pre-paid cabins, and onboard medical facilities that standard domestic policies may not cover. Dedicated cruise cover fills those gaps cleanly.",
      points: [
        "Covers missed cruise embarkation due to delayed inbound flights",
        "Onboard medical care and emergency sea-to-shore evacuation support",
        "Reimbursement for cancelled shore excursions and lost checked baggage",
      ],
    },
  };

  const modal = document.getElementById("travelArticleModal");
  const mArt = document.getElementById("tArticleModalArt");
  const mTitle = document.getElementById("tArticleModalTitle");
  const mBody = document.getElementById("tArticleModalBody");
  const mPoints = document.getElementById("tArticleModalPoints");

  function closeTravelModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  document.querySelectorAll("[data-travel-article]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const data = travelArticles[btn.dataset.travelArticle];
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

  document.querySelectorAll("[data-close-travel-modal]").forEach((btn) => {
    btn.addEventListener("click", closeTravelModal);
  });

  document.getElementById("tArticleCtaBtn")?.addEventListener("click", () => {
    closeTravelModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  modal?.addEventListener("click", (e) => {
    if (e.target === modal) closeTravelModal();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeTravelModal();
  });

  /* 5. Partner Testimonials Carousel */
  const testimonials = [
    {
      title: "Exceptional Platform",
      quote: "My experience with Pranavima has been nothing short of incredible. The Pranavima platform is exceptional, offering the most extensive travel insurance product line in the industry.",
      name: "Monish Sunil Parekh",
      id: "IP29361",
    },
    {
      title: "Dedicated RM Support",
      quote: "I joined Pranavima and began doing business immediately. I regularly advise families and student travelers on Schengen and USA travel plans with dedicated RM support.",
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
      title: "2-Minute Policy Issuance",
      quote: "Issuing international travel plans for last-minute flyers takes less than two minutes on the Pranavima app. My travel-agency referral partners love the speed!",
      name: "Neha Malhotra",
      id: "IP88214",
    },
    {
      title: "Great Cross-Sell Category",
      quote: "Travel insurance is the easiest cross-sell to my existing Health and Motor clients whenever they plan a holiday or business trip abroad.",
      name: "Raghavendra Rao",
      id: "IP67302",
    },
  ];

  const testiGrid = document.getElementById("travelTestiGrid");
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
