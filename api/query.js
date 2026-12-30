// Footer "Write your query" form: emails the inquiry to Brad through the SMTP account in .env (SMTP_USER, SMTP_PASS)
// and saves it in GoHighLevel (contact + note + tag "website inquiry") when GHL_TOKEN is set.
// The careers page's "Introduce yourself" form uses it too: a chosen "area" makes it a careers introduction, with its own
// subject, email lines and the tag "careers", so applicants never look like dental leads.
// Works as a Vercel function (api/query.js) and through server.js for local runs.
const nodemailer = require("nodemailer");
const fs = require("fs");
const path = require("path");
const template = require("./email-template");
const ghl = require("./_ghl");

const MAX = 2000;
const BRAD = "Brad@dentalmediacorp.com";
const LOGO = path.join(__dirname, "..", "assets", "dmc-mark.png");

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
  if (b.website) return send(200, { ok: true }); // hidden field: only bots fill it
  const q = String(b.q || "").trim();
  const page = String(b.page || "").slice(0, 200);
  if (!q) return send(400, { ok: false, error: "Please write your query." });
  if (q.length > MAX) return send(400, { ok: false, error: `Please keep it under ${MAX} characters.` });
  const email = String(b.email || "").trim();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) || email.length > 254)
    return send(400, { ok: false, error: "Please enter a valid email address." });

  const text = (v, max) => String(v || "").replace(/\s+/g, " ").trim().slice(0, max);
  const job = b.area ? { name: text(b.name, 120), area: text(b.area, 60), link: text(b.link, 300) } : null;
  if (job && job.name.length < 2) return send(400, { ok: false, error: "Please enter your name." });

  // independent of each other: the inquiry counts as received once Brad's inbox or GoHighLevel has it
  const [mailed, saved] = await Promise.all([mail({ q, email, page, job }), save({ q, email, page, job })]);
  if (mailed || saved) return send(200, { ok: true });
  send(502, { ok: false, error: "Couldn't send right now. Please try again." });
};

async function save({ q, email, page, job }) {
  if (!ghl.ready()) return false;
  try {
    const id = await ghl.saveContact({ email, name: job && job.name });
    if (job) await ghl.addNote(id, "Careers introduction", [["Name", job.name], ["Area", job.area], ["Link", job.link], ["About them", q]]);
    else await ghl.addNote(id, "Website inquiry", [["Message", q], ["Page", template.about(page).name]]);
    await ghl.addTag(id, job ? "careers" : "website inquiry").catch((err) => console.error("query:", err.message));
    return true;
  } catch (err) {
    console.error("query:", err.message);
    return false;
  }
}

async function mail({ q, email, page, job }) {
  const { SMTP_USER, SMTP_PASS, MAIL_TO, VERCEL_ENV } = process.env;
  if (!SMTP_USER || !SMTP_PASS) {
    console.error("query: SMTP_USER or SMTP_PASS is empty");
    return false;
  }

  const message = {
    from: `"Dental Media Corp website" <${SMTP_USER}>`,
    to: VERCEL_ENV === "production" ? BRAD : MAIL_TO || BRAD, // the live site always writes to Brad; MAIL_TO is for tests only
    replyTo: { name: "", address: email }, // the sender must stay the SMTP account (servers refuse anything else); Reply goes to the visitor
    subject: template.subject({ q, page, job }),
    text: `${job ? `New careers introduction from ${job.name} (${email})\nArea: ${job.area}${job.link ? `\nLink: ${job.link}` : ""}` : `New inquiry from ${email}`}\n\n${q}\n\n---\nSent from: ${template.about(page).name}\nPress Reply to answer them directly.`,
    html: template({ q, email, page, job }),
    attachments: fs.existsSync(LOGO) ? [{ filename: "dmc-mark.png", path: LOGO, cid: "dmc-mark" }] : [], // no logo is better than no email
  };
  const auth = { user: SMTP_USER, pass: SMTP_PASS };
  let last;
  for (const s of await servers(SMTP_USER)) {
    try {
      await nodemailer.createTransport({ ...s, secure: s.port === 465, auth, connectionTimeout: 10000 }).sendMail(message);
      return true;
    } catch (err) {
      last = err;
      if (err.code === "EAUTH" || err.responseCode === 535) break; // wrong user/password: another server won't help
    }
  }
  console.error("query: send failed:", last && last.message, last && last.rejected ? `(rejected: ${last.rejected.join(", ")}, to: ${JSON.stringify(message.to)})` : "");
  return false;
}

// The SMTP server is worked out from SMTP_USER's domain (its MX records), so .env needs only the user and password.
// Optional override: SMTP_HOST (+ SMTP_PORT) in the environment.
async function servers(user) {
  const { SMTP_HOST, SMTP_PORT } = process.env;
  if (SMTP_HOST) return [{ host: SMTP_HOST, port: Number(SMTP_PORT) || 587 }];
  const domain = user.split("@")[1].toLowerCase();
  let mx = "";
  try {
    mx = (await require("dns").promises.resolveMx(domain)).map((r) => r.exchange.toLowerCase()).join(" ");
  } catch {}
  if (/google|googlemail/.test(mx) || /^(gmail|googlemail)\.com$/.test(domain)) return [{ host: "smtp.gmail.com", port: 465 }];
  if (/outlook|microsoft/.test(mx) || /^(outlook|hotmail|live)\.com$/.test(domain)) return [{ host: "smtp.office365.com", port: 587 }];
  if (/zoho/.test(mx)) return [{ host: "smtp.zoho.com", port: 465 }];
  if (/secureserver\.net/.test(mx)) return [{ host: "smtpout.secureserver.net", port: 465 }];
  // own hosting (cPanel etc.): the usual names, SSL first
  return [
    { host: `mail.${domain}`, port: 465 },
    { host: `mail.${domain}`, port: 587 },
    { host: `smtp.${domain}`, port: 587 },
  ];
}
