/* =====================================================================
   Pranavima Insurance Advisor Landing Page — Interactive JavaScript
   ===================================================================== */

const _pranavimaScriptEl =
  document.currentScript || document.querySelector('script[src$="js/script.js"]');
const ADVISOR_CONTACT_API_URL = _pranavimaScriptEl?.src
  ? new URL("../backend/api/advisor-contact.php", _pranavimaScriptEl.src).href
  : "backend/api/advisor-contact.php";
const BLOGS_API_URL = _pranavimaScriptEl?.src
  ? new URL("../backend/api/blogs.php", _pranavimaScriptEl.src).href
  : "backend/api/blogs.php";
const SITE_ROOT_URL = _pranavimaScriptEl?.src
  ? new URL("../", _pranavimaScriptEl.src).href
  : "";

document.addEventListener("DOMContentLoaded", () => {
  if (window.lucide && typeof window.lucide.createIcons === "function") {
    window.lucide.createIcons();
  }

  /* -------------------------------------------------------------------
     Toast Utility
  ------------------------------------------------------------------- */
  const toastEl = document.getElementById("appToast");
  let toastTimer = null;
  function showToast(message) {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove("show"), 3200);
  }

  /* -------------------------------------------------------------------
     1. Sticky Header Scroll Effect & Dropdowns
  ------------------------------------------------------------------- */
  const header = document.getElementById("siteHeader");
  const updateHeader = () => {
    if (window.scrollY > 24) header.classList.add("scrolled");
    else header.classList.remove("scrolled");
  };
  updateHeader();
  window.addEventListener("scroll", updateHeader, { passive: true });

  const dropdowns = Array.from(document.querySelectorAll(".nav-dropdown"));
  dropdowns.forEach((dd) => {
    const trigger = dd.querySelector("button");
    if (!trigger) return;
    trigger.addEventListener("click", (e) => {
      e.stopPropagation();
      const willOpen = !dd.classList.contains("open");
      dropdowns.forEach((other) => {
        other.classList.remove("open");
        const b = other.querySelector("button");
        if (b) b.setAttribute("aria-expanded", "false");
      });
      if (willOpen) {
        dd.classList.add("open");
        trigger.setAttribute("aria-expanded", "true");
      }
    });
  });

  document.addEventListener("click", () => {
    dropdowns.forEach((dd) => {
      dd.classList.remove("open");
      const b = dd.querySelector("button");
      if (b) b.setAttribute("aria-expanded", "false");
    });
  });

  /* -------------------------------------------------------------------
     2. Mobile Navigation Drawer
  ------------------------------------------------------------------- */
  const mobileMenuBtn = document.getElementById("mobileMenuBtn");
  const mobileDrawer = document.getElementById("mobileDrawer");

  function setDrawer(open) {
    mobileDrawer.classList.toggle("open", open);
    mobileMenuBtn.setAttribute("aria-expanded", String(open));
    mobileDrawer.setAttribute("aria-hidden", String(!open));
  }

  if (mobileMenuBtn && mobileDrawer) {
    mobileMenuBtn.addEventListener("click", () => {
      setDrawer(!mobileDrawer.classList.contains("open"));
    });
    mobileDrawer.querySelectorAll(".mobile-link").forEach((link) => {
      link.addEventListener("click", () => setDrawer(false));
    });
  }

  /* -------------------------------------------------------------------
     Shared Advisor API Helper (used by Hero Lead Form & Register Modal)
  ------------------------------------------------------------------- */
  async function submitAdvisorDetails({ full_name, mobile_number, city, source }) {
    const response = await fetch(ADVISOR_CONTACT_API_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({ full_name, mobile_number, city, source }),
    });

    let payload = null;
    try {
      payload = await response.json();
    } catch (_) {
      payload = null;
    }

    if (!response.ok || !payload || !payload.success) {
      const errMsg =
        (payload && typeof payload.message === "string" && payload.message) ||
        "Unable to submit your details right now. Please try again.";
      return { ok: false, message: errMsg };
    }

    return { ok: true, payload };
  }

  /* -------------------------------------------------------------------
     3. Hero Frosted-Glass Name & Phone Submit Form
  ------------------------------------------------------------------- */
  const leadForm = document.getElementById("leadForm");
  const leadFormStep = document.getElementById("leadFormStep");
  const loginSuccessStep = document.getElementById("loginSuccessStep");
  const nameInput = document.getElementById("nameInput");
  const mobileInput = document.getElementById("mobileInput");
  const cityInput = document.getElementById("cityInput");
  const loginError = document.getElementById("loginError");
  const submittedName = document.getElementById("submittedName");
  const submittedPhone = document.getElementById("submittedPhone");
  const submittedCity = document.getElementById("submittedCity");
  const resetLoginBtn = document.getElementById("resetLoginBtn");
  const leadSubmitBtn = document.getElementById("leadSubmitBtn");
  const defaultSubmitText = leadSubmitBtn ? leadSubmitBtn.textContent.trim() : "Submit";
  let isLeadSubmitting = false;

  function clearLeadForm() {
    if (nameInput) nameInput.value = "";
    if (mobileInput) mobileInput.value = "";
    if (cityInput) {
      const defaultOpt = cityInput.querySelector("option[data-default]");
      cityInput.value = defaultOpt ? defaultOpt.value : "";
      cityInput.classList.toggle("is-placeholder", !cityInput.value);
    }
  }

  function setLeadSubmitting(submitting) {
    isLeadSubmitting = submitting;
    if (leadSubmitBtn) {
      leadSubmitBtn.disabled = submitting;
      leadSubmitBtn.setAttribute("aria-busy", String(submitting));
      leadSubmitBtn.textContent = submitting ? "Submitting..." : defaultSubmitText;
      leadSubmitBtn.style.opacity = submitting ? "0.75" : "";
      leadSubmitBtn.style.cursor = submitting ? "not-allowed" : "";
    }
  }

  if (mobileInput) {
    mobileInput.addEventListener("input", () => {
      mobileInput.value = mobileInput.value.replace(/\D/g, "").slice(0, 10);
      if (loginError.textContent) loginError.textContent = "";
    });
  }

  if (nameInput) {
    nameInput.addEventListener("input", () => {
      if (loginError.textContent) loginError.textContent = "";
    });
  }

  if (cityInput) {
    const syncPlaceholder = () => {
      cityInput.classList.toggle("is-placeholder", !cityInput.value);
    };
    syncPlaceholder();
    cityInput.addEventListener("change", () => {
      syncPlaceholder();
      if (loginError.textContent) loginError.textContent = "";
    });
  }

  if (leadForm) {
    leadForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (isLeadSubmitting) return;

      const name = nameInput.value.trim();
      const phone = mobileInput.value.trim();
      const city = cityInput ? cityInput.value.trim() : "";

      if (name.length < 2) {
        loginError.textContent = "Please enter your full name.";
        nameInput.focus();
        return;
      }

      if (!/^[6-9]\d{9}$/.test(phone)) {
        loginError.textContent = "Please enter a valid 10-digit mobile number.";
        mobileInput.focus();
        return;
      }

      if (cityInput && !city) {
        loginError.textContent = "Please select your city.";
        cityInput.focus();
        return;
      }

      loginError.textContent = "";
      setLeadSubmitting(true);

      try {
        const result = await submitAdvisorDetails({
          full_name: name,
          mobile_number: phone,
          city,
          source: "advisor_contact",
        });

        if (!result.ok) {
          loginError.textContent = result.message;
          showToast(result.message);
          return;
        }

        // Clear form immediately after successful submission
        clearLeadForm();

        submittedName.textContent = name;
        submittedPhone.textContent = city ? `+91 ${phone} (${city})` : `+91 ${phone}`;
        if (submittedCity) submittedCity.textContent = city;
        leadFormStep.classList.add("hidden");
        loginSuccessStep.classList.remove("hidden");
        if (window.lucide) window.lucide.createIcons();
        showToast(
          result.payload.message ||
            (city
              ? `Thank you, ${name}! Details submitted for ${city}.`
              : `Thank you, ${name}! Details submitted successfully.`)
        );
      } catch (_) {
        const networkMsg =
          "Could not reach the server. Please make sure XAMPP Apache & MySQL are running and try again.";
        loginError.textContent = networkMsg;
        showToast(networkMsg);
      } finally {
        setLeadSubmitting(false);
      }
    });
  }

  if (resetLoginBtn) {
    resetLoginBtn.addEventListener("click", () => {
      loginSuccessStep.classList.add("hidden");
      leadFormStep.classList.remove("hidden");
      clearLeadForm();
      loginError.textContent = "";
      nameInput.focus();
    });
  }

  document.getElementById("qrTile")?.addEventListener("click", () => {
    showToast("Scan this QR code with your phone camera to install the Pranavima App.");
  });

  document.querySelectorAll(".store-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      showToast(`Opening Pranavima App on ${btn.dataset.store}…`);
    });
  });

  /* -------------------------------------------------------------------
     4. Scroll-Synced Feature Showcase & Sticky Phone Screen Switcher
  ------------------------------------------------------------------- */
  const featureBlocks = Array.from(document.querySelectorAll(".feature-block"));
  const phonePanels = Array.from(document.querySelectorAll(".phone-panel"));
  const phoneDots = Array.from(document.querySelectorAll(".pdot"));

  function activateFeatureStep(stepIndex) {
    featureBlocks.forEach((b) => {
      b.classList.toggle("is-active", Number(b.dataset.step) === stepIndex);
    });
    phonePanels.forEach((p) => {
      p.classList.toggle("is-active", Number(p.dataset.panel) === stepIndex);
    });
    phoneDots.forEach((d) => {
      d.classList.toggle("is-active", Number(d.dataset.step) === stepIndex);
    });
  }

  featureBlocks.forEach((block) => {
    block.addEventListener("click", () => activateFeatureStep(Number(block.dataset.step)));
    block.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        activateFeatureStep(Number(block.dataset.step));
      }
    });
  });

  phoneDots.forEach((dot) => {
    dot.addEventListener("click", () => {
      const idx = Number(dot.dataset.step);
      activateFeatureStep(idx);
    });
  });

  if ("IntersectionObserver" in window) {
    const stepObserver = new IntersectionObserver(
      (entries) => {
        const visible = entries
          .filter((en) => en.isIntersecting)
          .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
        if (visible.length) {
          activateFeatureStep(Number(visible[0].target.dataset.step));
        }
      },
      { rootMargin: "-32% 0px -45% 0px", threshold: [0.15, 0.4, 0.7] }
    );
    featureBlocks.forEach((block) => stepObserver.observe(block));
  }

  document.querySelectorAll(".pp-tile").forEach((tile) => {
    tile.addEventListener("click", () => {
      showToast(`Quick Quote demo ready for ${tile.dataset.prod}.`);
    });
  });

  /* -------------------------------------------------------------------
     5. Animated KPI Counters (Bharat Metrics Section)
  ------------------------------------------------------------------- */
  const kpiEls = Array.from(document.querySelectorAll(".kpi-value[data-count]"));
  let kpisAnimated = false;

  function animateCounters() {
    if (kpisAnimated) return;
    kpisAnimated = true;
    kpiEls.forEach((el) => {
      const target = parseFloat(el.dataset.count);
      const decimals = parseInt(el.dataset.decimals || "0", 10);
      const suffix = el.dataset.suffix || "";
      const duration = 1400;
      const start = performance.now();

      function tick(now) {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = target * eased;
        el.textContent =
          (decimals > 0 ? current.toFixed(decimals) : Math.round(current).toString()) + suffix;
        if (progress < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    });
  }

  const bharatSec = document.getElementById("bharat-presence");
  if (bharatSec && "IntersectionObserver" in window) {
    const counterObs = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          animateCounters();
          counterObs.disconnect();
        }
      },
      { threshold: 0.25 }
    );
    counterObs.observe(bharatSec);
  }

  /* -------------------------------------------------------------------
     6. Interactive India Map Pins (aligned to Simplemaps in.svg centroids)
  ------------------------------------------------------------------- */
  const cityPins = [
    { name: "Chandigarh", x: 33.5, y: 25.5, hub: true, partners: "6,400+", center: "Experience Center" },
    { name: "Ludhiana", x: 29.8, y: 24.8, hub: false, partners: "4,100+", center: "Regional Office", labelLeft: true },
    { name: "Dehradun", x: 37.8, y: 26.8, hub: false, partners: "2,850+", center: "Partner Hub" },
    { name: "Delhi NCR", x: 34.4, y: 32.0, hub: true, partners: "24,200+", center: "HQ & Experience Center" },
    { name: "Jaipur", x: 29.2, y: 37.8, hub: true, partners: "9,800+", center: "Experience Center", labelLeft: true },
    { name: "Lucknow", x: 45.2, y: 38.2, hub: true, partners: "11,500+", center: "Experience Center" },
    { name: "Kanpur", x: 42.8, y: 40.8, hub: false, partners: "5,300+", center: "Partner Hub" },
    { name: "Patna", x: 57.6, y: 41.1, hub: false, partners: "6,900+", center: "Regional Office" },
    { name: "Guwahati", x: 76.2, y: 39.8, hub: true, partners: "4,200+", center: "Experience Center" },
    { name: "Ahmedabad", x: 20.4, y: 48.1, hub: true, partners: "14,100+", center: "Experience Center", labelLeft: true },
    { name: "Rajkot", x: 14.8, y: 51.0, hub: false, partners: "3,600+", center: "Partner Hub", labelLeft: true },
    { name: "Bhopal", x: 36.2, y: 49.0, hub: false, partners: "5,800+", center: "Regional Office" },
    { name: "Indore", x: 31.2, y: 51.2, hub: true, partners: "7,400+", center: "Experience Center" },
    { name: "Surat", x: 22.4, y: 54.6, hub: false, partners: "6,100+", center: "Partner Hub", labelLeft: true },
    { name: "Ranchi", x: 56.4, y: 47.6, hub: false, partners: "3,900+", center: "Partner Hub" },
    { name: "Kolkata", x: 64.2, y: 53.2, hub: true, partners: "12,600+", center: "Experience Center" },
    { name: "Nagpur", x: 40.8, y: 56.5, hub: false, partners: "5,200+", center: "Regional Office" },
    { name: "Bhubaneswar", x: 57.4, y: 56.8, hub: true, partners: "4,900+", center: "Experience Center" },
    { name: "Mumbai", x: 24.2, y: 61.5, hub: true, partners: "19,400+", center: "Experience Center", labelLeft: true },
    { name: "Pune", x: 27.6, y: 63.6, hub: true, partners: "10,800+", center: "Experience Center" },
    { name: "Goa", x: 26.2, y: 71.4, hub: false, partners: "1,750+", center: "Partner Hub", labelLeft: true },
    { name: "Hyderabad", x: 39.7, y: 64.2, hub: true, partners: "13,200+", center: "Experience Center" },
    { name: "Vijayawada", x: 44.2, y: 69.8, hub: false, partners: "4,400+", center: "Partner Hub" },
    { name: "Bengaluru", x: 35.8, y: 78.8, hub: true, partners: "15,900+", center: "Experience Center", labelLeft: true },
    { name: "Chennai", x: 42.4, y: 79.0, hub: true, partners: "11,300+", center: "Experience Center" },
    { name: "Coimbatore", x: 34.4, y: 84.4, hub: false, partners: "4,600+", center: "Regional Office", labelLeft: true },
  ];

  const pinsLayer = document.getElementById("mapPinsLayer");
  const mapTooltip = document.getElementById("mapTooltip");

  if (pinsLayer && mapTooltip) {
    cityPins.forEach((city) => {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = `map-pin${city.hub ? " is-hub" : ""}${city.labelLeft ? " label-left" : ""}`;
      btn.style.left = `${city.x}%`;
      btn.style.top = `${city.y}%`;
      btn.setAttribute("aria-label", `${city.name}: ${city.partners} partners`);
      btn.innerHTML = `<span class="pin-dot"></span><span class="pin-label">${city.name}</span>`;

      const showTip = () => {
        mapTooltip.innerHTML = `<strong>${city.name}</strong><div>${city.center}</div><div><b>${city.partners}</b> Active Partners</div>`;
        mapTooltip.style.left = `${city.x}%`;
        mapTooltip.style.top = `${city.y}%`;
        mapTooltip.classList.add("visible");
      };
      const hideTip = () => mapTooltip.classList.remove("visible");

      btn.addEventListener("mouseenter", showTip);
      btn.addEventListener("focus", showTip);
      btn.addEventListener("mouseleave", hideTip);
      btn.addEventListener("blur", hideTip);
      btn.addEventListener("click", showTip);

      pinsLayer.appendChild(btn);
    });
  }

  /* -------------------------------------------------------------------
     7. Partner Success Stories Coverflow Carousel (5 Stories)
  ------------------------------------------------------------------- */
  const stories = [
    {
      name: "Utkarsh Gupta",
      role: "Jaipur • Motor & Health POSP",
      quote: "Pranavima gave me the digital tools and instant payout speed I needed to scale from 20 policies a month to over 180.",
      policies: "1,400+",
      years: "4 Years",
      tier: "Gold Club",
      skin: "#d99f77",
      shirt: "#38bdf8",
      suit: "#1e3a8a",
      hair: "#1e293b",
      gender: "m",
      glasses: false,
      bgA: "#0b63f6",
      bgB: "#1e40af",
    },
    {
      name: "Sarika Nahata",
      role: "Mumbai • Life & Health POSP",
      quote: "Having a dedicated Pranavima Mitra made claims support effortless for my clients. Renewal trust brings 70% of my new business now.",
      policies: "2,150+",
      years: "5 Years",
      tier: "Platinum",
      skin: "#d69e74",
      shirt: "#f8fafc",
      suit: "#1e293b",
      hair: "#111827",
      gender: "f",
      glasses: true,
      bgA: "#1d4ed8",
      bgB: "#0f2c75",
    },
    {
      name: "Rajesh Sharma",
      role: "Delhi NCR • Senior POSP Partner",
      quote: "In just 3 years with Pranavima, I built a recurring income stream, qualified for two international retreats, and grew my team to 12 sub-advisors.",
      policies: "3,420+",
      years: "3+ Years",
      tier: "Pranavima One Elite",
      skin: "#d8a079",
      shirt: "#ffffff",
      suit: "#0284c7",
      hair: "#27272a",
      gender: "m",
      glasses: true,
      bgA: "#0073ff",
      bgB: "#0a42a8",
    },
    {
      name: "Kajal Shah",
      role: "Ahmedabad • Family Insurance Advisor",
      quote: "The single dashboard lets me compare 42 insurers in seconds. Clients love the transparency, and my payouts settle right on time.",
      policies: "1,860+",
      years: "3 Years",
      tier: "Platinum",
      skin: "#dfac84",
      shirt: "#e0f2fe",
      suit: "#1d4ed8",
      hair: "#18181b",
      gender: "f",
      glasses: false,
      bgA: "#0284c7",
      bgB: "#1e3a8a",
    },
    {
      name: "Arijit Majumder",
      role: "Kolkata • Commercial & Motor Specialist",
      quote: "Transitioning from offline paperwork to Pranavima's 100% digital process saved hours every day and expanded my reach across Bengal.",
      policies: "2,980+",
      years: "6 Years",
      tier: "Diamond Club",
      skin: "#cf956c",
      shirt: "#ffffff",
      suit: "#334155",
      hair: "#4b5563",
      gender: "m",
      glasses: true,
      bgA: "#2563eb",
      bgB: "#0c2e6b",
    },
  ];

  function createPortraitSvg(s) {
    const hairPath =
      s.gender === "f"
        ? `<path d="M58 92c0-30 18-50 42-50s42 20 42 50l6 62H52l6-62z" fill="${s.hair}"/>`
        : `<path d="M68 78c0-26 15-40 32-40 18 0 32 14 32 38-6-10-18-16-32-16s-26 6-32 18z" fill="${s.hair}"/>`;

    const glassesSvg = s.glasses
      ? `<g stroke="#1f2937" stroke-width="2.2" fill="rgba(255,255,255,0.18)">
           <rect x="78" y="80" width="18" height="12" rx="4"/>
           <rect x="104" y="80" width="18" height="12" rx="4"/>
           <line x1="96" y1="86" x2="104" y2="86"/>
         </g>`
      : "";

    const mustacheSvg =
      s.gender === "m" && s.glasses
        ? `<path d="M89 102c5-3 17-3 22 0" stroke="${s.hair}" stroke-width="3" stroke-linecap="round" fill="none"/>`
        : "";

    return `
      <svg viewBox="0 0 200 220" class="story-portrait-svg" aria-hidden="true">
        <defs>
          <radialGradient id="skin-${s.name.replace(/\s/g, "")}" cx="45%" cy="35%" r="65%">
            <stop offset="0%" stop-color="#f3c5a2"/>
            <stop offset="100%" stop-color="${s.skin}"/>
          </radialGradient>
        </defs>
        ${hairPath}
        <!-- Shoulders & Suit -->
        <path d="M22 220c8-46 34-68 78-68s70 22 78 68H22z" fill="${s.suit}"/>
        <polygon points="82,152 118,152 100,206" fill="${s.shirt}"/>
        <path d="M82 152l18 28 18-28" stroke="rgba(15,23,42,0.18)" stroke-width="2" fill="none"/>
        <!-- Neck -->
        <rect x="87" y="122" width="26" height="34" rx="10" fill="${s.skin}"/>
        <!-- Head -->
        <ellipse cx="100" cy="88" rx="31" ry="38" fill="url(#skin-${s.name.replace(/\s/g, "")})"/>
        <!-- Ears -->
        <ellipse cx="69" cy="91" rx="5" ry="9" fill="${s.skin}"/>
        <ellipse cx="131" cy="91" rx="5" ry="9" fill="${s.skin}"/>
        <!-- Hair top fringe -->
        <path d="M70 76c4-20 17-30 30-30 15 0 27 10 30 28-8-8-18-13-30-13s-22 5-30 15z" fill="${s.hair}"/>
        <!-- Eyes & Brows -->
        <path d="M80 76c4-2.5 10-2.5 14 0M106 76c4-2.5 10-2.5 14 0" stroke="${s.hair}" stroke-width="2.2" fill="none" stroke-linecap="round"/>
        <circle cx="87" cy="86" r="2.7" fill="#0f172a"/>
        <circle cx="113" cy="86" r="2.7" fill="#0f172a"/>
        ${glassesSvg}
        <!-- Nose -->
        <path d="M100 88v11c0 2-2 3-4 2" stroke="rgba(120,60,30,0.4)" stroke-width="1.6" fill="none" stroke-linecap="round"/>
        ${mustacheSvg}
        <!-- Smile -->
        <path d="M87 107c4 7 22 7 26 0" stroke="#7c2d12" stroke-width="2.2" fill="#ffffff" stroke-linecap="round"/>
      </svg>
    `;
  }

  let activeStory = 2; // Start on center card Rajesh Sharma
  const track = document.getElementById("coverflowTrack");
  const dotsWrap = document.getElementById("storyDots");
  const storyPrev = document.getElementById("storyPrev");
  const storyNext = document.getElementById("storyNext");

  function renderCarousel() {
    if (!track || !dotsWrap) return;
    track.innerHTML = "";
    dotsWrap.innerHTML = "";
    const n = stories.length;

    stories.forEach((s, i) => {
      let diff = i - activeStory;
      if (diff > n / 2) diff -= n;
      if (diff < -n / 2) diff += n;

      const card = document.createElement("article");
      card.className = `story-card pos-${diff}`;
      card.style.background = `linear-gradient(180deg, ${s.bgA} 0%, ${s.bgB} 100%)`;
      card.innerHTML = `
        <div class="story-overlay-copy">Stories of<br/>Proud<br/>Partners</div>
        <div class="story-card-bg">${createPortraitSvg(s)}</div>
        <button type="button" class="story-play-btn" aria-label="Play ${s.name}'s story">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5.5v13l11-6.5L8 5.5z"/></svg>
        </button>
        <div class="story-meta">
          <div class="story-name">— ${s.name}</div>
          <div class="story-role">${s.role}</div>
        </div>
      `;

      card.addEventListener("click", (e) => {
        if (diff !== 0) {
          activeStory = i;
          renderCarousel();
        } else {
          openStoryModal(s);
        }
      });

      const playBtn = card.querySelector(".story-play-btn");
      playBtn?.addEventListener("click", (e) => {
        e.stopPropagation();
        openStoryModal(s);
      });

      track.appendChild(card);

      const dot = document.createElement("button");
      dot.type = "button";
      dot.className = `cdot${i === activeStory ? " is-active" : ""}`;
      dot.setAttribute("role", "tab");
      dot.setAttribute("aria-selected", String(i === activeStory));
      dot.setAttribute("aria-label", `View story by ${s.name}`);
      dot.addEventListener("click", () => {
        activeStory = i;
        renderCarousel();
      });
      dotsWrap.appendChild(dot);
    });
  }

  storyPrev?.addEventListener("click", () => {
    activeStory = (activeStory - 1 + stories.length) % stories.length;
    renderCarousel();
  });

  storyNext?.addEventListener("click", () => {
    activeStory = (activeStory + 1) % stories.length;
    renderCarousel();
  });

  // Touch swipe on carousel
  let touchStartX = 0;
  track?.addEventListener("touchstart", (e) => {
    touchStartX = e.changedTouches[0].screenX;
  }, { passive: true });
  track?.addEventListener("touchend", (e) => {
    const dx = e.changedTouches[0].screenX - touchStartX;
    if (Math.abs(dx) > 40) {
      activeStory =
        dx < 0
          ? (activeStory + 1) % stories.length
          : (activeStory - 1 + stories.length) % stories.length;
      renderCarousel();
    }
  }, { passive: true });

  renderCarousel();

  /* -------------------------------------------------------------------
     8. 42 Top Insurers Grid (6x7 exact layout matching Figma)
  ------------------------------------------------------------------- */
  const insurers = [
    // Row 1
    { name: "AEGON", sub: "LIFE", color: "#0072CE", badge: "A", badgeBg: "#0072CE", badgeFg: "#fff" },
    { name: "BAJAJ", sub: "Allianz", color: "#005BAC", bgPill: "#FFD600", pillText: "#003D82" },
    { name: "AXIS MAX", sub: "LIFE INSURANCE", color: "#97144D", badge: "▲", badgeBg: "#97144D", badgeFg: "#fff" },
    { name: "bharti AXA", sub: "suraksha ka", color: "#002B7F", badge: "AXA", badgeBg: "#002B7F", badgeFg: "#fff" },
    { name: "Canara HSBC", sub: "Life Insurance", color: "#004B8D", badge: "CH", badgeBg: "#0072BC", badgeFg: "#fff" },
    { name: "HDFC ERGO", sub: "General", color: "#C8102E", badge: "HE", badgeBg: "#E31837", badgeFg: "#fff" },
    // Row 2
    { name: "Edelweiss", sub: "GENERAL", color: "#003A70", badge: "E", badgeBg: "#0284C7", badgeFg: "#fff" },
    { name: "Aditya Birla", sub: "HEALTH", color: "#B91C1C", badge: "AB", badgeBg: "#C8102E", badgeFg: "#FDE047" },
    { name: "care", sub: "HEALTH INSURANCE", color: "#153E75", bgPill: "#FACC15", pillText: "#153E75" },
    { name: "Chola MS", sub: "GENERAL", color: "#C8102E", badge: "CMS", badgeBg: "#1E3A8A", badgeFg: "#fff" },
    { name: "digit", sub: "simplifying", color: "#111827", accent: "#F59E0B" },
    { name: "Future", sub: "GENERALI", color: "#C21807", badge: "FG", badgeBg: "#C21807", badgeFg: "#fff" },
    // Row 3
    { name: "GENERALI", sub: "CENTRAL", color: "#B91C1C", badge: "❖", badgeBg: "#B91C1C", badgeFg: "#fff" },
    { name: "ICICI", sub: "Lombard", color: "#9A1B2F", badge: "i", badgeBg: "#DC2626", badgeFg: "#fff" },
    { name: "HDFC", sub: "Life", color: "#ED1C24", badge: "H", badgeBg: "#ED1C24", badgeFg: "#fff" },
    { name: "IFFCO-TOKIO", sub: "GENERAL", color: "#0066B3", badge: "IT", badgeBg: "#E11D48", badgeFg: "#fff" },
    { name: "IndiaFirst", sub: "LIFE INSURANCE", color: "#004C97", accent: "#F97316" },
    { name: "Magma HDI", sub: "General", color: "#047857", bgPill: "#10B981", pillText: "#fff" },
    // Row 4
    { name: "kotak", sub: "General", color: "#003874", badge: "∞", badgeBg: "#ED1C24", badgeFg: "#fff" },
    { name: "kotak", sub: "Life Insurance", color: "#FFFFFF", bgPill: "#991B1B", pillText: "#fff" },
    { name: "LIC", sub: "INDIA", color: "#00529B", bgPill: "#FDE047", pillText: "#003D7A" },
    { name: "ManipalCigna", sub: "Health Insurance", color: "#003D73", badge: "MC", badgeBg: "#003D73", badgeFg: "#fff" },
    { name: "MAX BUPA", sub: "Health", color: "#15803D", accent: "#0284C7" },
    { name: "National", sub: "Insurance", color: "#1D4ED8", badge: "NI", badgeBg: "#1E40AF", badgeFg: "#fff" },
    // Row 5
    { name: "NEW INDIA", sub: "ASSURANCE", color: "#004B87", badge: "NIA", badgeBg: "#0D9488", badgeFg: "#fff" },
    { name: "PNB MetLife", sub: "Life", color: "#00629B", badge: "PM", badgeBg: "#A6192E", badgeFg: "#fff" },
    { name: "Reliance", sub: "GENERAL", color: "#1E3A8A", badge: "R", badgeBg: "#1E3A8A", badgeFg: "#fff" },
    { name: "niva", sub: "BUPA HEALTH", color: "#0072CE", badge: "nb", badgeBg: "#00AEEF", badgeFg: "#fff" },
    { name: "Oriental", sub: "INSURANCE", color: "#005696", badge: "O", badgeBg: "#0284C7", badgeFg: "#fff" },
    { name: "Pramerica", sub: "Life Insurance", color: "#B91C1C", badge: "P", badgeBg: "#F59E0B", badgeFg: "#1E293B" },
    // Row 6
    { name: "RAHEJA QBE", sub: "GENERAL", color: "#0F766E", badge: "RQ", badgeBg: "#0F766E", badgeFg: "#fff" },
    { name: "Royal Sundaram", sub: "General", color: "#1D4ED8", badge: "RS", badgeBg: "#1D4ED8", badgeFg: "#FACC15" },
    { name: "SBI", sub: "general", color: "#581C87", badge: "●", badgeBg: "#7E22CE", badgeFg: "#fff" },
    { name: "SBI Life", sub: "INSURANCE", color: "#003B73", badge: "●", badgeBg: "#00AEEF", badgeFg: "#fff" },
    { name: "Shriram", sub: "GENERAL", color: "#1F2937", bgPill: "#FACC15", pillText: "#111827" },
    { name: "Shriram", sub: "Life Insurance", color: "#B45309", badge: "SL", badgeBg: "#D97706", badgeFg: "#fff" },
    // Row 7
    { name: "STAR", sub: "Health Insurance", color: "#004B8D", badge: "★", badgeBg: "#0284C7", badgeFg: "#fff" },
    { name: "TATA AIA", sub: "LIFE INSURANCE", color: "#1D4ED8", accent: "#E11D48" },
    { name: "TATA AIG", sub: "INSURANCE", color: "#FFFFFF", bgPill: "#004B87", pillText: "#fff" },
    { name: "United India", sub: "INSURANCE", color: "#1E3A8A", bgPill: "#FDE047", pillText: "#1E3A8A" },
    { name: "zuno", sub: "General Insurance", color: "#0D9488", badge: "°", badgeBg: "#CCFBF1", badgeFg: "#0D9488" },
    { name: "ZURICH", sub: "kotak General", color: "#003399", badge: "Z", badgeBg: "#DC2626", badgeFg: "#fff" },
  ];

  const insurersGrid = document.getElementById("insurersGrid");
  if (insurersGrid) {
    insurers.forEach((ins) => {
      const tile = document.createElement("div");
      tile.className = "insurer-tile";
      tile.title = `${ins.name} ${ins.sub}`;

      if (ins.bgPill) {
        tile.innerHTML = `
          <span class="ins-mark" style="background:${ins.bgPill};color:${ins.pillText};padding:5px 10px;border-radius:5px;flex-direction:column;gap:0;">
            <span class="ins-main" style="font-size:11.5px;">${ins.name}</span>
            <span class="ins-sub" style="font-size:6.2px;">${ins.sub}</span>
          </span>`;
      } else if (ins.badge) {
        tile.innerHTML = `
          <span class="ins-mark">
            <span class="ins-badge" style="background:${ins.badgeBg};color:${ins.badgeFg};">${ins.badge}</span>
            <span class="ins-text-stack">
              <span class="ins-main" style="color:${ins.color};">${ins.name}</span>
              <span class="ins-sub" style="color:${ins.color};">${ins.sub}</span>
            </span>
          </span>`;
      } else {
        tile.innerHTML = `
          <span class="ins-mark" style="flex-direction:column;gap:1px;">
            <span class="ins-main" style="color:${ins.color};font-size:14px;">${ins.name}<span style="color:${ins.accent || ins.color};">.</span></span>
            <span class="ins-sub" style="color:${ins.accent || ins.color};">${ins.sub}</span>
          </span>`;
      }
      insurersGrid.appendChild(tile);
    });
  }

  /* -------------------------------------------------------------------
     9. Modals: Register, Video Story, and Knowledge Hub Articles
  ------------------------------------------------------------------- */
  const registerModal = document.getElementById("registerModal");
  const storyModal = document.getElementById("storyModal");
  const articleModal = document.getElementById("articleModal");

  function openModal(modal) {
    if (!modal) return;
    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.body.style.overflow = "hidden";
  }

  function closeAllModals() {
    [registerModal, storyModal, articleModal].forEach((m) => {
      if (!m) return;
      m.classList.remove("open");
      m.setAttribute("aria-hidden", "true");
    });
    document.body.style.overflow = "";
  }

  document.getElementById("openRegisterModal")?.addEventListener("click", () => openModal(registerModal));
  document.getElementById("mobileRegisterBtn")?.addEventListener("click", () => {
    setDrawer(false);
    openModal(registerModal);
  });
  document.querySelectorAll("[data-open-register]").forEach((el) => {
    el.addEventListener("click", (e) => {
      e.preventDefault();
      openModal(registerModal);
    });
  });

  document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", closeAllModals);
  });

  [registerModal, storyModal, articleModal].forEach((modal) => {
    modal?.addEventListener("click", (e) => {
      if (e.target === modal) closeAllModals();
    });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeAllModals();
      setDrawer(false);
    }
  });

  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    const regNameInput = document.getElementById("regName");
    const regMobileInput = document.getElementById("regMobile");
    const regCityInput = document.getElementById("regCity");
    const regSubmitBtn = registerForm.querySelector('button[type="submit"]');
    const defaultRegBtnText = regSubmitBtn ? regSubmitBtn.textContent.trim() : "Get Started Now";
    let isRegisterSubmitting = false;

    const regErrorEl = document.createElement("p");
    regErrorEl.setAttribute("role", "alert");
    regErrorEl.style.cssText =
      "color:#dc2626;font-size:13px;font-weight:500;margin:0;min-height:0;line-height:1.4;";
    if (regSubmitBtn) {
      registerForm.insertBefore(regErrorEl, regSubmitBtn);
    } else {
      registerForm.appendChild(regErrorEl);
    }

    const clearRegError = () => {
      regErrorEl.textContent = "";
    };

    const setRegisterSubmitting = (submitting) => {
      isRegisterSubmitting = submitting;
      if (regSubmitBtn) {
        regSubmitBtn.disabled = submitting;
        regSubmitBtn.setAttribute("aria-busy", String(submitting));
        regSubmitBtn.textContent = submitting ? "Submitting..." : defaultRegBtnText;
        regSubmitBtn.style.opacity = submitting ? "0.75" : "";
        regSubmitBtn.style.cursor = submitting ? "not-allowed" : "";
      }
    };

    regMobileInput?.addEventListener("input", () => {
      regMobileInput.value = regMobileInput.value.replace(/\D/g, "").slice(0, 10);
      clearRegError();
    });
    regNameInput?.addEventListener("input", clearRegError);
    regCityInput?.addEventListener("change", clearRegError);

    registerForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (isRegisterSubmitting) return;

      const name = (regNameInput?.value || "").trim();
      const mobile = (regMobileInput?.value || "").trim();
      const city = (regCityInput?.value || "").trim();

      if (name.length < 2) {
        regErrorEl.textContent = "Please enter your full name.";
        regNameInput?.focus();
        return;
      }

      if (!/^[6-9]\d{9}$/.test(mobile)) {
        regErrorEl.textContent = "Please enter a valid 10-digit Indian mobile number.";
        regMobileInput?.focus();
        return;
      }

      if (!city) {
        regErrorEl.textContent = "Please select your preferred city.";
        regCityInput?.focus();
        return;
      }

      clearRegError();
      setRegisterSubmitting(true);

      try {
        const result = await submitAdvisorDetails({
          full_name: name,
          mobile_number: mobile,
          city,
          source: "register_modal",
        });

        if (!result.ok) {
          regErrorEl.textContent = result.message;
          showToast(result.message);
          return;
        }

        registerForm.reset();
        clearRegError();
        closeAllModals();
        showToast(
          result.payload.message ||
            `Thank you, ${name}! Our onboarding team will contact you shortly.`
        );
      } catch (_) {
        const networkMsg =
          "Could not reach the server. Please make sure XAMPP Apache & MySQL are running and try again.";
        regErrorEl.textContent = networkMsg;
        showToast(networkMsg);
      } finally {
        setRegisterSubmitting(false);
      }
    });
  }

  function openStoryModal(s) {
    document.getElementById("storyModalCity").textContent = s.role;
    document.getElementById("storyModalTitle").textContent = s.name;
    document.getElementById("storyModalQuote").textContent = `"${s.quote}"`;
    document.getElementById("storyModalStage").innerHTML = `
      <div style="text-align:center;">
        <div style="font-size:12px;letter-spacing:0.12em;text-transform:uppercase;opacity:0.85;margin-bottom:8px;">Partner Video Story</div>
        <div style="font-family:var(--font-display);font-size:28px;font-weight:800;margin-bottom:14px;">Stories of Proud Partners</div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,0.18);padding:8px 16px;border-radius:999px;font-size:12px;">
          ▶ Playing preview transcript for ${s.name}
        </div>
      </div>
    `;
    document.getElementById("storyModalStats").innerHTML = `
      <div class="sm-stat"><strong>${s.policies}</strong><span>Policies Sold</span></div>
      <div class="sm-stat"><strong>${s.years}</strong><span>With Pranavima</span></div>
      <div class="sm-stat"><strong>${s.tier}</strong><span>Loyalty Status</span></div>
    `;
    openModal(storyModal);
  }

  /* Knowledge Hub Articles */
  const articles = {
    motor: {
      title: "Motor Insurance",
      img: "assets/images/articles/hub-motor.jpg",
      body: "Motor insurance is mandatory under the Motor Vehicles Act in India for cars, two-wheelers, and commercial vehicles. As a POSP, motor renewals create high-frequency repeat income.",
      points: [
        "Compare Third-Party, Standalone OD & Comprehensive plans across 22+ insurers",
        "Offer instant Zero-Depreciation, Engine Protect & RSA add-ons",
        "Paperless digital inspection & instant policy PDF issuance",
      ],
    },
    life: {
      title: "Life Insurance",
      img: "assets/images/articles/hub-life.jpg",
      body: "Life insurance protects a family’s long-term financial future through pure term protection, endowment savings, and guaranteed return plans.",
      points: [
        "High-value commission structures with multi-year renewal persistence",
        "Compare Term, ULIP, Child Education & Retirement solutions",
        "Dedicated underwriting guidance via your Pranavima Mitra manager",
      ],
    },
    health: {
      title: "Health Insurance",
      img: "assets/images/articles/hub-health.jpg",
      body: "Health insurance safeguards families against rising hospitalization and critical illness expenses, making it one of India's fastest-growing advisory categories.",
      points: [
        "Individual, Family Floater, Senior Citizen & Top-Up plans",
        "Quick comparison of network hospitals, NCB & waiting periods",
        "Dedicated cashless & reimbursement claims assistance team",
      ],
    },
    travel: {
      title: "Travel Insurance",
      img: "assets/images/articles/hub-travel.jpg",
      body: "Domestic and international travel insurance protects travelers against overseas medical emergencies, baggage loss, flight delays, and trip cancellations.",
      points: [
        "Schengen-compliant & multi-trip annual student/corporate policies",
        "Fast 2-minute digital quote-to-issuance workflow",
        "Easy cross-sell opportunity for existing health & motor clients",
      ],
    },
    other: {
      title: "Other & Commercial Insurance",
      img: "assets/images/articles/hub-other.jpg",
      body: "Expand beyond retail lines by helping SMEs, fleet operators, and homeowners insure commercial trucks, offices, fire risks, and transit cargo.",
      points: [
        "Goods-carrying, passenger-carrying & miscellaneous commercial vehicles",
        "Fire, Marine, Burglary & Group Health insurance for SMEs",
        "Specialized commercial lines placement support",
      ],
    },
    basics: {
      title: "Insurance Basics & Guidelines",
      img: "assets/images/articles/hub-basics.jpg",
      body: "Stay informed with IRDAI regulatory updates, POSP certification guides, sales scripts, and best practices designed to help you close more policies ethically.",
      points: [
        "Complete 15-hour online POSP certification preparation material",
        "Clear payout calculation examples & tax-saving explanations",
        "Practical objection-handling frameworks for new advisors",
      ],
    },
  };

  function safeArticleImageUrl(relPath) {
    if (typeof relPath !== "string") return "";
    const trimmed = relPath.trim();
    if (!trimmed || trimmed.includes("..") || trimmed.includes("\\")) return "";
    if (!/^assets\/[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp|gif)$/i.test(trimmed)) return "";
    return SITE_ROOT_URL ? SITE_ROOT_URL + trimmed : trimmed;
  }

  function parseBlogContent(excerpt, htmlContent) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlContent || "", "text/html");
    const listItems = Array.from(doc.querySelectorAll("li"))
      .map((li) => (li.textContent || "").trim())
      .filter(Boolean);
    const paragraphs = Array.from(doc.querySelectorAll("p, h2, h3, h4"))
      .map((el) => (el.textContent || "").trim())
      .filter(Boolean);
    const body = (excerpt && excerpt.trim()) || paragraphs.join(" ") || (doc.body.textContent || "").trim();
    return { body, points: listItems };
  }

  function openArticle(key) {
    const a = articles[key];
    if (!a) return;
    document.getElementById("articleModalImg").src = a.img;
    document.getElementById("articleModalImg").alt = a.title;
    document.getElementById("articleModalTitle").textContent = a.title;
    document.getElementById("articleModalBody").textContent = a.body;
    const pointsEl = document.getElementById("articleModalPoints");
    pointsEl.textContent = "";
    a.points.forEach((pt) => {
      const li = document.createElement("li");
      li.textContent = pt;
      pointsEl.appendChild(li);
    });
    openModal(articleModal);
  }

  function bindArticleTrigger(el) {
    if (!el || el.dataset.articleBound === "1") return;
    el.dataset.articleBound = "1";
    el.addEventListener("click", (e) => {
      if (el.tagName === "A") {
        e.preventDefault();
      }
      openArticle(el.dataset.article);
    });
    el.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        openArticle(el.dataset.article);
      }
    });
  }

  document.querySelectorAll("[data-article]").forEach(bindArticleTrigger);

  // Sync Knowledge Hub articles live from backend/api/blogs.php (managed in Admin Dashboard)
  const knowledgeGrid = document.querySelector("#knowledge-hub .knowledge-grid");
  if (knowledgeGrid || document.querySelector("[data-article]")) {
    fetch(BLOGS_API_URL, { headers: { Accept: "application/json" } })
      .then((res) => (res.ok ? res.json() : null))
      .then((payload) => {
        if (!payload || !payload.success || !Array.isArray(payload.data)) return;

        payload.data.forEach((post) => {
          const slug = typeof post.slug === "string" ? post.slug.trim() : "";
          const title = typeof post.title === "string" ? post.title.trim() : "";
          if (!slug || !title) return;

          const parsed = parseBlogContent(post.excerpt || "", post.content || "");
          const imgUrl = safeArticleImageUrl(post.featured_image) || articles[slug]?.img || "";

          articles[slug] = {
            title,
            img: imgUrl,
            body: parsed.body,
            points: parsed.points,
          };

          if (!knowledgeGrid) return;

          const existingCard = knowledgeGrid.querySelector(
            `.hub-card[data-article="${CSS.escape(slug)}"]`
          );
          if (existingCard) {
            const img = existingCard.querySelector("img");
            const h3 = existingCard.querySelector("h3");
            const p = existingCard.querySelector("p");
            if (img && imgUrl) {
              img.src = imgUrl;
              img.alt = title;
            }
            if (h3) h3.textContent = title;
            if (p && parsed.body) {
              p.textContent = parsed.body.length > 125
                ? parsed.body.slice(0, 122).trimEnd() + "..."
                : parsed.body;
            }
          } else {
            const card = document.createElement("article");
            card.className = "hub-card";
            card.dataset.article = slug;
            card.tabIndex = 0;

            const media = document.createElement("div");
            media.className = "hub-img-wrap";
            const img = document.createElement("img");
            img.src = imgUrl || (SITE_ROOT_URL + "assets/images/articles/hub-health.jpg");
            img.alt = title;
            img.loading = "lazy";
            media.appendChild(img);

            const heading = document.createElement("h3");
            heading.textContent = title;

            const desc = document.createElement("p");
            desc.textContent = parsed.body.length > 125
              ? parsed.body.slice(0, 122).trimEnd() + "..."
              : parsed.body;

            card.appendChild(media);
            card.appendChild(heading);
            card.appendChild(desc);
            bindArticleTrigger(card);
            knowledgeGrid.appendChild(card);
          }
        });
      })
      .catch(() => {
        // Keep built-in fallback articles when server is offline
      });
  }

  document.getElementById("articleCtaBtn")?.addEventListener("click", () => {
    closeAllModals();
    openModal(registerModal);
  });
});
