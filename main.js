const OWNER_PHONE = "94713445642"; // WhatsApp number (country code + number, digits only)

document.addEventListener("DOMContentLoaded", () => {
  const menuToggle = document.getElementById("menuToggle");
  const navLinks = document.getElementById("navLinks");
  const year = document.getElementById("year");

  if (year) year.textContent = new Date().getFullYear();

  /* ---------- Responsive Navigation ---------- */
  if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", () => {
      const isOpen = navLinks.classList.toggle("open");
      menuToggle.setAttribute("aria-expanded", String(isOpen));
      menuToggle.innerHTML = isOpen
        ? '<i class="bi bi-x-lg"></i>'
        : '<i class="bi bi-list"></i>';
    });

    navLinks.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        navLinks.classList.remove("open");
        menuToggle.setAttribute("aria-expanded", "false");
        menuToggle.innerHTML = '<i class="bi bi-list"></i>';
      });
    });
  }

  /* ---------- Scroll Navigation Active State ---------- */
  // Only in-page "#hash" links take part in scroll-spy. Links to other pages
  // (e.g. certificate.html) keep the "active" class set in the HTML; before,
  // they lost it as soon as any section scrolled into view.
  const sections = document.querySelectorAll("section[id]");
  const links = document.querySelectorAll('.nav-link[href^="#"]');

  if (links.length && "IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        links.forEach((link) => {
          link.classList.toggle(
            "active",
            link.getAttribute("href") === `#${entry.target.id}`
          );
        });
      });
    }, { rootMargin: "-20% 0px -60% 0px" });

    sections.forEach((section) => observer.observe(section));
  }

  /* ---------- Forms (contact + appointment) ---------- */
  const phoneRule = (value) => {
    const digits = value.replace(/\D/g, "");
    return /^\+?[0-9\s\-().]{7,25}$/.test(value.trim()) && digits.length >= 7 && digits.length <= 15
      ? "" : "Please enter a valid phone number with country code.";
  };
  const nameRule = (value) => value.trim().length >= 2
    ? "" : "Please enter your name (at least 2 characters).";
  const emailRule = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim())
    ? "" : "Please enter a valid email address.";
  const requiredRule = (text) => (value) => value ? "" : text;

  function setupAjaxForm(formEl, rules) {
    if (!formEl) return;
    const statusEl = formEl.querySelector(".form-status");

    function validateField(field) {
      const wrapper = field.closest(".form-field");
      const error = wrapper?.querySelector(".field-error");
      const message = rules[field.id] ? rules[field.id](field.value) : "";
      wrapper?.classList.toggle("invalid", Boolean(message));
      if (error) error.textContent = message;
      field.setAttribute("aria-invalid", String(Boolean(message)));
      return !message;
    }

    const fields = Object.keys(rules).map((id) => document.getElementById(id)).filter(Boolean);
    fields.forEach((field) => {
      field.addEventListener("input", () => validateField(field));
      field.addEventListener("change", () => validateField(field));
    });

    formEl.addEventListener("submit", (event) => {
      event.preventDefault();
      statusEl.textContent = "";

      const valid = fields.map(validateField).every(Boolean);
      if (!valid) {
        statusEl.textContent = "Please check the highlighted fields and try again.";
        formEl.querySelector(
          ".form-field.invalid input, .form-field.invalid select, .form-field.invalid textarea"
        )?.focus();
        return;
      }

      // Static site: no server, so open WhatsApp with the message pre-filled.
      const v = (id) => (document.getElementById(id)?.value || "").trim();
      let text;
      if (formEl.dataset.kind === "appointment") {
        text = [
          "*Appointment request*",
          "Name: " + v("appt-name"),
          "Phone: " + v("appt-phone"),
          v("appt-email") ? "Email: " + v("appt-email") : "",
          "Date: " + v("appt-date"),
          "Time: " + v("appt-time") + " (Sri Lanka time)",
          "Meeting: " + v("appt-type"),
          "Topic: " + v("appt-topic"),
          v("appt-note") ? "Note: " + v("appt-note") : ""
        ].filter(Boolean).join("\n");
      } else {
        text = [
          "*New message from portfolio*",
          "Name: " + v("name"),
          "Email: " + v("email"),
          "Phone: " + v("phone"),
          "Topic: " + v("subject"),
          "",
          v("message")
        ].join("\n");
      }
      const url = "https://wa.me/" + OWNER_PHONE + "?text=" + encodeURIComponent(text.slice(0, 1500));
      window.open(url, "_blank", "noopener");
      statusEl.textContent = "Opening WhatsApp… press send there to deliver your message.";
      formEl.reset();
      formEl.querySelectorAll(".form-field").forEach((f) => f.classList.remove("invalid"));
    });
  }

  setupAjaxForm(document.getElementById("contact-form"), {
    name: nameRule,
    email: emailRule,
    phone: phoneRule,
    subject: requiredRule("Please choose a topic."),
    message: (value) => value.trim().length >= 10 ? "" : "Please write at least 10 characters."
  });

  const apptDate = document.getElementById("appt-date");
  if (apptDate) {
    const fmt = (d) => d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
    const today = new Date();
    const max = new Date(); max.setDate(max.getDate() + 90);
    apptDate.min = fmt(today);
    apptDate.max = fmt(max);
  }

  setupAjaxForm(document.getElementById("appointment-form"), {
    "appt-name": nameRule,
    "appt-phone": phoneRule,
    "appt-email": (value) => !value.trim() || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim())
      ? "" : "Please enter a valid email address or leave it empty.",
    "appt-date": (value) => {
      if (!value) return "Please choose a date.";
      const picked = new Date(value + "T00:00:00");
      const today = new Date(); today.setHours(0, 0, 0, 0);
      return picked < today ? "Please choose today or a future date." : "";
    },
    "appt-time": requiredRule("Please choose a time."),
    "appt-type": requiredRule("Please choose how we should meet."),
    "appt-topic": requiredRule("Please choose a topic.")
  });
});
