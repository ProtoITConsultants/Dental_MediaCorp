// Footer query box. Step 1: the pill with the query. Send opens it into a form (the query as a textarea,
// the email field under it). Step 2: a basic email check, then both go to /api/query (emailed to the team,
// reply-to = the visitor), and the box closes back to the pill with a thank-you.
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
// Live Server (5501) only serves files, so locally the form talks to the mail server started with npm start (port 3000)
const API = location.port === "5501" || location.protocol === "file:" ? "http://localhost:3000/api/query" : "/api/query";

document.querySelectorAll(".f-ask").forEach((f) => {
  const q = f.elements.q,
    em = f.elements.email,
    row = f.querySelector(".f-ask-e"),
    btn = f.querySelector("button[type=submit]"),
    chev = f.querySelector(".f-ask-c"),
    icon = btn.querySelector("i"),
    ph = q.placeholder;
  const isOpen = () => f.classList.contains("is-open");
  const open = (on) => {
    f.classList.toggle("is-open", on);
    row.inert = !on;
    btn.setAttribute("aria-label", on ? "Send" : "Send your query");
    if (!on) q.scrollTop = 0;
  };
  const say = (el, msg) => { el.setCustomValidity(msg); el.reportValidity(); };

  // the up chevron (only shown while open) closes the form again
  if (chev) chev.addEventListener("click", () => { open(false); q.focus({ preventScroll: true }); });

  f.noValidate = true; // our own messages, the same in every browser
  [q, em].forEach((el) => el.addEventListener("input", () => el.setCustomValidity("")));
  // in the pill, Enter sends like a one-line field; once open, Enter is a new line in the query
  q.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && !e.shiftKey && !isOpen()) { e.preventDefault(); f.requestSubmit(); }
  });
  // Escape closes the form again while the email is still empty
  f.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && isOpen() && !em.value) { open(false); q.focus(); }
  });

  f.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (btn.disabled) return;
    const text = q.value.trim();
    if (!text) return say(q, "Please write your query.");
    if (!isOpen()) { open(true); em.focus({ preventScroll: true }); return; }

    const mail = em.value.trim();
    if (!EMAIL.test(mail) || mail.length > 254) return say(em, "Please enter a valid email address.");

    btn.disabled = true;
    try {
      const r = await fetch(API, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ q: text, email: mail, website: f.elements.website ? f.elements.website.value : "", page: location.pathname }),
      });
      const d = await r.json().catch(() => ({}));
      if (!r.ok || !d.ok) throw new Error(d.error || "Couldn't send right now. Please try again.");
      q.value = "";
      em.value = "";
      open(false);
      q.placeholder = "Thanks, we'll be in touch.";
      icon.className = "ph ph-check";
      setTimeout(() => { q.placeholder = ph; icon.className = "ph-fill ph-paper-plane-tilt"; }, 5000);
    } catch (err) {
      say(em, err.message === "Failed to fetch" ? "Couldn't send right now. Please try again." : err.message);
    } finally {
      btn.disabled = false;
    }
  });
});
