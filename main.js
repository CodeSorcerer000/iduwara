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
  const sections = document.querySelectorAll("section[id]");
  const links = document.querySelectorAll(".nav-link");

  if ("IntersectionObserver" in window) {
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

      const button = formEl.querySelector(".send-button");
      const original = button.innerHTML;
      button.disabled = true;
      button.innerHTML = 'Sending… <i class="bi bi-hourglass-split"></i>';

      fetch(formEl.action, {
        method: "POST",
        headers: { "X-Requested-With": "fetch", "Accept": "application/json" },
        body: new FormData(formEl)
      })
        .then((response) => response.json().catch(() => ({ ok: false })))
        .then((result) => {
          statusEl.textContent = result.message ||
            (result.ok ? "Your message has been sent." : "Something went wrong. Please try again.");
          if (result.ok) {
            formEl.reset();
            formEl.querySelectorAll(".form-field").forEach((f) => f.classList.remove("invalid"));
          }
        })
        .catch(() => {
          statusEl.textContent = "Network error. Please check your connection and try again.";
        })
        .finally(() => {
          button.disabled = false;
          button.innerHTML = original;
        });
    });
  }

  setupAjaxForm(document.getElementById("contact-form"), {
    name: nameRule,
    email: emailRule,
    phone: phoneRule,
    subject: requiredRule("Please choose a topic."),
    message: (value) => value.trim().length >= 10 ? "" : "Please write at least 10 characters."
  });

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
