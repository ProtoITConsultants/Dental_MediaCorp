// GoHighLevel (LeadConnector) API v4, sub-account "Dental Media Corp".
// GHL_TOKEN is a Private Integration token of that sub-account (scopes: contacts.write, calendars/events.write, notes.write).
// It lives in .env locally and in Vercel's environment variables, never in the pages.
// (The leading underscore keeps Vercel from turning this helper into an endpoint.)
const LOCATION = process.env.GHL_LOCATION_ID || "v35MZikAtK8afgIpeRRz";
const base = () => process.env.GHL_API || "https://services.leadconnectorhq.com"; // GHL_API is for tests only

const ready = () => !!process.env.GHL_TOKEN;

async function call(path, body) {
  const r = await fetch(base() + path, {
    method: "POST",
    headers: { Authorization: `Bearer ${process.env.GHL_TOKEN}`, Version: "v4", "Content-Type": "application/json", Accept: "application/json" },
    body: JSON.stringify(body),
    signal: AbortSignal.timeout(8000),
  });
  const d = await r.json().catch(() => ({}));
  if (r.ok) return d;
  const m = (d.error && d.error.message) || d.message || "";
  const err = new Error(`GHL ${path.replace(/\/contacts\/[^/]+\/tags/, "/contacts/:id/tags")} ${r.status} ${Array.isArray(m) ? m.join("; ") : m}`);
  err.status = r.status;
  throw err;
}

// Creates the contact, or updates the one with the same email/phone. Returns its id.
// Tags go through their own call: tags sent with the upsert would replace the ones the contact already has.
async function saveContact(fields) {
  const body = Object.fromEntries(Object.entries(fields).filter(([, v]) => v));
  let d;
  try {
    d = await call("/contacts/upsert", body);
  } catch (err) {
    // one unreadable phone number rejects the whole contact: save it without the phone (it is still in the note)
    if (err.status !== 422 || !body.phone) throw err;
    delete body.phone;
    d = await call("/contacts/upsert", body);
  }
  if (!d.contact || !d.contact.id) throw new Error("GHL /contacts/upsert returned no contact id");
  return d.contact.id;
}

const addTag = (id, tag) => call(`/contacts/${encodeURIComponent(id)}/tags`, { tags: [tag] });

const esc = (s) => String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\r?\n/g, "<br>");
// rows: [label, value] pairs; empty values are left out
const addNote = (contactId, title, rows) =>
  call("/notes/", {
    title,
    body: rows.filter(([, v]) => v).map(([k, v]) => `<p><b>${esc(k)}:</b> ${esc(v)}</p>`).join(""),
    relations: [{ objectKey: "contact", recordId: contactId }],
  });

const book = (appointment) => call("/calendars/events/appointments", { locationId: LOCATION, ...appointment });

module.exports = { ready, saveContact, addTag, addNote, book };
