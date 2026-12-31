/* =====================================================================
   Pranavima — Contact Us Page Interactions
   (Reuses shared header, dropdown, mobile drawer & modal logic from script.js)
   ===================================================================== */

document.addEventListener("DOMContentLoaded", () => {
  const toastEl = document.getElementById("appToast");
  let toastTimer = null;
  function notify(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove("show"), 3400);
  }

  /* 1. Contact Form Validation & LocalStorage Persistence */
  const form = document.getElementById("contactForm");
  const fieldsWrap = document.getElementById("contactFieldsWrap");
  const successWrap = document.getElementById("contactSuccessWrap");
  const errEl = document.getElementById("contactError");
  const phoneEl = document.getElementById("cPhone");

  phoneEl?.addEventListener("input", () => {
    phoneEl.value = phoneEl.value.replace(/\D/g, "").slice(0, 10);
  });

  form?.addEventListener("submit", (e) => {
    e.preventDefault();
    if (errEl) errEl.textContent = "";

    const name = document.getElementById("cName")?.value.trim() || "";
    const phone = phoneEl?.value.trim() || "";
    const email = document.getElementById("cEmail")?.value.trim() || "";
    const topic = document.getElementById("cTopic")?.value || "General Inquiry";
    const message = document.getElementById("cMessage")?.value.trim() || "";

    if (name.length < 2) {
      if (errEl) errEl.textContent = "Please enter your full name.";
      document.getElementById("cName")?.focus();
      return;
    }
    if (!/^[6-9]\d{9}$/.test(phone)) {
      if (errEl) errEl.textContent = "Please enter a valid 10-digit Indian mobile number.";
      phoneEl?.focus();
      return;
    }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      if (errEl) errEl.textContent = "Please enter a valid email address.";
      document.getElementById("cEmail")?.focus();
      return;
    }
    if (message.length < 6) {
      if (errEl) errEl.textContent = "Please share a short message so we can assist you better.";
      document.getElementById("cMessage")?.focus();
      return;
    }

    try {
      const saved = JSON.parse(localStorage.getItem("pranavima_contacts") || "[]");
      saved.push({ name, phone, email, topic, message, submittedAt: new Date().toISOString() });
      localStorage.setItem("pranavima_contacts", JSON.stringify(saved));
    } catch {
      /* ignore storage errors in restricted browsing modes */
    }

    const nmOut = document.getElementById("cSuccessName");
    const phOut = document.getElementById("cSuccessPhone");
    if (nmOut) nmOut.textContent = name;
    if (phOut) phOut.textContent = phone;

    fieldsWrap?.classList.add("hidden");
    successWrap?.classList.remove("hidden");
    notify("Message received! Our Pranavima team will reach out shortly.");
  });

  document.getElementById("cResetBtn")?.addEventListener("click", () => {
    form?.reset();
    if (errEl) errEl.textContent = "";
    successWrap?.classList.add("hidden");
    fieldsWrap?.classList.remove("hidden");
  });

  /* 2. Quick Support FAQ Accordion */
  const faqCards = Array.from(document.querySelectorAll(".faq-card"));
  faqCards.forEach((card) => {
    const btn = card.querySelector(".faq-q-btn");
    const sym = card.querySelector(".faq-sym");
    btn?.addEventListener("click", () => {
      const willOpen = !card.classList.contains("open");
      faqCards.forEach((other) => {
        other.classList.remove("open");
        other.querySelector(".faq-q-btn")?.setAttribute("aria-expanded", "false");
        const os = other.querySelector(".faq-sym");
        if (os) os.textContent = "+";
      });
      if (willOpen) {
        card.classList.add("open");
        btn.setAttribute("aria-expanded", "true");
        if (sym) sym.textContent = "×";
      }
    });
  });

  /* 3. Sticky Promo Bar Dismiss & Back-to-Top */
  const promoBar = document.getElementById("stickyPromoBar");
  document.getElementById("promoCloseBtn")?.addEventListener("click", () => {
    promoBar?.classList.add("dismissed");
    document.body.style.paddingBottom = "0";
  });

  document.getElementById("backToTopBtn")?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
});
