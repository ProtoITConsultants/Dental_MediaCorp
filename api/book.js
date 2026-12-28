// "Book a free strategy call" form: saves the visitor as a contact in GoHighLevel and books the chosen time.
// GoHighLevel then sends the confirmation and reminders set on that calendar.
const ghl = require("./_ghl");

// the calendars the site may book; a page picks one with data-calendar
const CALENDARS = {
  eUrf2zbFwuzAXtbJs1I8: "Intro Call", // 45 min, Google Meet with Brad
  "709qVi9A1w9vEmue5l75": "Brad Crewe Discovery Call", // 30 min
};
const text = (v, max) => String(v == null ? "" : v).trim().slice(0, max);
const zone = (tz) => { try { new Intl.DateTimeFormat("en", { timeZone: tz }); return tz; } catch { return ""; } };

module.exports = async (req, res) => {
  const send = (code, body) => {
    res.statusCode = code;
    res.setHeader("Content-Type", "application/json");
    res.end(JSON.stringify(body));
  };
  if (req.method !== "POST") return send(405, { ok: false, error: "Method not allowed." });

  let b = req.body || {};
  if (typeof b === "string") {
    try { b = JSON.parse(b); } catch { b = {}; }
  }
  const name = text(b.name, 120), email = text(b.email, 255), phone = text(b.phone, 40), clinic = text(b.clinic, 160),
    website = text(b.website, 300), message = text(b.message, 2000), page = text(b.page, 200), slot = text(b.slot, 40),
    timezone = b.timezone ? zone(text(b.timezone, 60)) : "";
  if (name.length < 2) return send(400, { ok: false, error: "Please enter your name." });
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) || email.length > 254)
    return send(400, { ok: false, error: "Please enter a valid email." });
  if (!Object.hasOwn(CALENDARS, b.calendarId)) return send(400, { ok: false, error: "Unknown calendar." });
  if (!/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(Z|[+-]\d\d:\d\d)$/.test(slot) || !(Date.parse(slot) > Date.now()))
    return send(400, { ok: false, error: "Please pick another time." });

  if (!ghl.ready()) {
    console.error("book: GHL_TOKEN is empty");
    return send(503, { ok: false, error: "Booking isn't available here right now.", fallback: true });
  }

  let contactId;
  try {
    contactId = await ghl.saveContact({ name, email, phone, companyName: clinic, website, timezone });
    await ghl.book({
      calendarId: b.calendarId,
      contactId,
      startTime: slot,
      title: `Strategy call: ${name}${clinic ? `, ${clinic}` : ""}`,
      appointmentStatus: "confirmed",
      ...(message && { description: message }),
    });
  } catch (err) {
    console.error("book:", err.message);
    if (contactId && err.status === 400 && /slot|available/i.test(err.message))
      return send(409, { ok: false, error: "That time was just taken. Please pick another one.", taken: true });
    return send(502, { ok: false, error: "We couldn't book that time.", fallback: true });
  }

  // the call is booked: a missing tag or note must not show the visitor an error
  const extra = await Promise.allSettled([
    ghl.addTag(contactId, "website booking"),
    ghl.addNote(contactId, "Website booking", [["Clinic", clinic], ["Website", website], ["Phone", phone], ["Needs help with", message], ["Page", page]]),
  ]);
  extra.forEach((r) => r.status === "rejected" && console.error("book:", r.reason.message));
  send(200, { ok: true });
};
