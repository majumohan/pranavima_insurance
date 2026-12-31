/* =====================================================================
   Pranavima — Kerala City Advisor Page Interactions
   (Reuses shared header, dropdown, mobile drawer, lead form & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let cityToastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(cityToastTimer);
    cityToastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
  }

  /* 1. Language Switcher */
  document.getElementById("langSwitcher")?.addEventListener("change", (e) => {
    notify(`Display language preference set to ${e.target.value}.`);
  });

  /* 2. Why Become Expandable Read More */
  const whyBody = document.getElementById("whyCopyBody");
  const whyToggle = document.getElementById("whyReadMoreBtn");
  whyToggle?.addEventListener("click", () => {
    const expanded = whyBody.classList.toggle("expanded");
    whyToggle.classList.toggle("expanded", expanded);
    whyToggle.querySelector("span").textContent = expanded ? "Read Less" : "Read More";
    whyToggle.setAttribute("aria-expanded", String(expanded));
  });

  /* 3. 100+ Insurer Advisors Carousel (3 visible, 5 total) */
  const advisors = [
    {
      name: "Arun",
      fullName: "Arun Nair",
      sold: "Sold 1,240+ policies this financial year",
      city: "Kochi, Kerala",
      experience: "6+ Years",
      bio: "I am ARUN NAIR from Pranavima Insurance Broking Services in Kochi. Happy to connect with you as your dedicated Insurance Advisor for family health, motor, and term insurance across Ernakulam and nearby districts with transparent advice and claim support.",
    },
    {
      name: "Meera",
      fullName: "Meera Krishnan",
      sold: "Sold 9,850+ policies this financial year",
      city: "Thiruvananthapuram, Kerala",
      experience: "8+ Years",
      bio: "My name is Meera Krishnan and I work as a senior insurance advisor with Pranavima Insurance Broking Services. With 9,850+ policies sold across Kerala, I compare plans across 51+ insurers so families, senior citizens, and NRI households get protection that genuinely fits.",
    },
    {
      name: "Faisal",
      fullName: "Faisal Rahman",
      sold: "Sold 5,620+ policies this financial year",
      city: "Kozhikode, Kerala",
      experience: "5+ Years",
      bio: "Helping families, expatriate households, and SME owners in Kozhikode and Malappuram secure comprehensive motor, health, home, and travel policies with quick digital issuance and responsive claims assistance.",
    },
    {
      name: "Lakshmi",
      fullName: "Lakshmi Menon",
      sold: "Sold 4,380+ policies this financial year",
      city: "Thrissur, Kerala",
      experience: "4+ Years",
      bio: "Guiding customers across Thrissur and Palakkad on family floater health cover, parents’ medical policies, and retirement-ready life plans through Pranavima’s digital comparison platform.",
    },
    {
      name: "Thomas",
      fullName: "Thomas Mathew",
      sold: "Sold 6,140+ policies this financial year",
      city: "Kottayam, Kerala",
      experience: "7+ Years",
      bio: "Focused on commercial vehicle, home protection, and high-value health insurance across Kottayam and Alappuzha. Known for hassle-free renewals and step-by-step claim handholding.",
    },
  ];

  const advGrid = document.getElementById("advisorsGrid");
  const advModal = document.getElementById("advisorProfileModal");
  let advStart = 0;

  function openAdvisorModal(a) {
    if (!advModal) return;
    document.getElementById("advModalName").textContent = a.fullName;
    document.getElementById("advModalCity").textContent = `${a.city} • ${a.experience}`;
    document.getElementById("advModalSold").textContent = a.sold;
    document.getElementById("advModalBio").textContent = a.bio;
    advModal.classList.add("open");
    advModal.setAttribute("aria-hidden", "false");
    document.body.style.overflow = "hidden";
  }

  function closeAdvisorModal() {
    if (!advModal) return;
    advModal.classList.remove("open");
    advModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  function renderAdvisors() {
    if (!advGrid) return;
    advGrid.innerHTML = "";
    for (let i = 0; i < 3; i++) {
      const a = advisors[(advStart + i) % advisors.length];
      const card = document.createElement("article");
      card.className = `advisor-card${i === 1 ? " is-center" : ""}`;
      card.innerHTML = `
        <div class="adv-banner"></div>
        <div class="adv-avatar" aria-hidden="true">
          <svg viewBox="0 0 64 64" fill="none">
            <circle cx="32" cy="24" r="12" fill="#0d6efd"/>
            <path d="M12 56c2-13 12-20 20-20s18 7 20 20" fill="#0b4dc2"/>
          </svg>
        </div>
        <h3 class="adv-name">${a.name}</h3>
        <div class="adv-stars" aria-label="5 out of 5 stars">★★★★★</div>
        <div class="adv-role">Insurance Agent</div>
        <span class="adv-pill">${a.sold}</span>
        <p class="adv-bio">${a.bio}</p>
        <div class="adv-card-foot">
          <button type="button" class="adv-read-btn">Read More ▾</button>
        </div>
      `;
      card.querySelector(".adv-read-btn")?.addEventListener("click", () => openAdvisorModal(a));
      advGrid.appendChild(card);
    }
  }

  document.getElementById("advPrev")?.addEventListener("click", () => {
    advStart = (advStart - 1 + advisors.length) % advisors.length;
    renderAdvisors();
  });

  document.getElementById("advNext")?.addEventListener("click", () => {
    advStart = (advStart + 1) % advisors.length;
    renderAdvisors();
  });

  document.querySelectorAll("[data-close-adv-modal]").forEach((btn) => {
    btn.addEventListener("click", closeAdvisorModal);
  });

  advModal?.addEventListener("click", (e) => {
    if (e.target === advModal) closeAdvisorModal();
  });

  document.getElementById("advModalCta")?.addEventListener("click", () => {
    closeAdvisorModal();
    const regModal = document.getElementById("registerModal");
    if (regModal) {
      regModal.classList.add("open");
      regModal.setAttribute("aria-hidden", "false");
    }
  });

  renderAdvisors();

  /* 4. Bordered Card FAQ Accordion (+ / ×) */
  const cfaqItems = Array.from(document.querySelectorAll(".cfaq-item"));
  cfaqItems.forEach((item) => {
    const qBtn = item.querySelector(".cfaq-q");
    const sym = item.querySelector(".cfaq-toggle");
    qBtn?.addEventListener("click", () => {
      const willOpen = !item.classList.contains("open");
      cfaqItems.forEach((other) => {
        other.classList.remove("open");
        other.querySelector(".cfaq-q")?.setAttribute("aria-expanded", "false");
        const os = other.querySelector(".cfaq-toggle");
        if (os) os.textContent = "+";
      });
      if (willOpen) {
        item.classList.add("open");
        qBtn.setAttribute("aria-expanded", "true");
        if (sym) sym.textContent = "×";
      }
    });
  });

  /* 5. PoSP Advisor in Cities Pill Strip */
  const pillsTrack = document.getElementById("cityPillsTrack");
  document.getElementById("cityStripPrev")?.addEventListener("click", () => {
    pillsTrack?.scrollBy({ left: -220, behavior: "smooth" });
  });
  document.getElementById("cityStripNext")?.addEventListener("click", () => {
    pillsTrack?.scrollBy({ left: 220, behavior: "smooth" });
  });

  pillsTrack?.querySelectorAll(".city-pill").forEach((pill) => {
    pill.addEventListener("click", () => {
      const city = pill.textContent.trim();
      if (city === "Kerala") return;
      if (city === "Bangalore") {
        window.location.href = "insurance-advisor-bangalore.html";
        return;
      }
      notify(`${city} city page coming soon — contact us on 98765 43210!`);
    });
  });

  /* 6. Insurer Logo Marquee (duplicated for seamless loop) */
  const marqueeLogos = [
    { name: "AEGON Life", color: "#0072CE" },
    { name: "AVIVA", color: "#1E3A8A", bg: "#FDE047" },
    { name: "AXIS MAX", color: "#97144D" },
    { name: "Bajaj Allianz", color: "#005BAC" },
    { name: "bharti AXA", color: "#002B7F" },
    { name: "Aditya Birla", color: "#FFFFFF", bg: "#C8102E" },
    { name: "HDFC ERGO", color: "#C8102E" },
    { name: "Canara HSBC", color: "#004B8D" },
    { name: "care HEALTH", color: "#153E75", bg: "#FACC15" },
    { name: "Chola MS", color: "#C8102E" },
    { name: "digit", color: "#111827" },
    { name: "Future Generali", color: "#C21807" },
    { name: "ICICI Lombard", color: "#9A1B2F" },
    { name: "LIC", color: "#003D7A", bg: "#FDE047" },
    { name: "Star Health", color: "#004B8D" },
    { name: "Tata AIG", color: "#004B87" },
  ];

  const mqTrack = document.getElementById("insurerMarqueeTrack");
  if (mqTrack) {
    [...marqueeLogos, ...marqueeLogos].forEach((m) => {
      const tile = document.createElement("div");
      tile.className = "mq-tile";
      tile.style.color = m.color;
      if (m.bg) {
        tile.style.background = m.bg;
        tile.style.borderColor = m.bg;
      }
      tile.textContent = m.name;
      mqTrack.appendChild(tile);
    });
  }

  /* 7. Sticky Bottom Promo Bar & Back-to-Top */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeAdvisorModal();
  });
});
