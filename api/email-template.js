// The email Brad receives for each footer inquiry, and its subject. The website's look: the dashboards band's deep-teal
// gradient on top (flat --deep where a mail app has no gradients), Satoshi with the Instrument Serif italic accent, a white
// card on #f7f7f7, the ink pill with the pink arrow circle. Tables + inline styles so every mail app shows it; the DMC
// mark is sent inline as cid:dmc-mark.
const esc = (s) =>
  String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

const FONT = "'Satoshi', -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif";
const SERIF = "'Instrument Serif', Georgia, 'Times New Roman', serif";
const INK = "#0d1312", BODY = "#56625f", GREY = "#6f7b78", TEAL = "#1b7f73", DEEP = "#123b36", MINT = "#bfe6dc", PINK = "#ff9fc4", LINE = "#e3e8e5";

// the page the form was sent from: a service page tells Brad what the inquiry is about
const SERVICES = {
  "dental-marketing": "Dental Marketing",
  "dental-implant-marketing": "Dental Implant Marketing",
  "full-arch-marketing": "Full-Arch Marketing",
  "invisalign-marketing": "Invisalign Marketing",
  "general-dentistry-marketing": "General Dentistry Marketing",
  "multi-location-dental-marketing": "Multi-Location Dental Marketing",
  "dental-call-centre": "Dental Call Centre",
  "dental-video-marketing": "Dental Video Marketing",
  "dental-seo": "Dental SEO & AI SEO",
  "dental-website-design": "Dental Website Design",
  "treatment-coordinator-training": "Consultation Training",
  "dental-reporting-dashboard": "Dental Reporting Dashboard",
};
const PAGES = { "": "Home", index: "Home", "case-studies": "Case Studies", reviews: "Reviews", blog: "Blog", careers: "Careers", "privacy-policy": "Privacy Policy", "terms-of-service": "Terms of Use" };
const about = (page) => {
  const slug = String(page || "").split("/").filter(Boolean).pop() || "";
  const key = slug.replace(/\.html$/, "");
  const service = Object.hasOwn(SERVICES, key) ? SERVICES[key] : "";
  const other = Object.hasOwn(PAGES, key) ? PAGES[key] : /^case-[a-z-]+$/.test(key) ? "Case study: " + key.slice(5).replace(/-/g, " ").replace(/\b[a-z]/g, (c) => c.toUpperCase()) : "Website";
  return { service, name: service || other };
};

// "New inquiry about Dental Implant Marketing: “We want more full-arch patients…”": the service (when it came from a
// service page), then the start of the message on one line, without its greeting, cut at a word
const subject = ({ q, page, job }) => {
  if (job) return `New careers introduction from ${job.name}: ${job.area}`;
  const { service } = about(page);
  const line = q.replace(/\s+/g, " ").trim();
  let s = line.replace(/^(hi|hello|hey|good (morning|afternoon|evening))( there| brad| team| everyone)?\s*[,.!:-]+\s*/i, "") || line;
  s = s[0].toUpperCase() + s.slice(1);
  if (s.length > 60) s = s.slice(0, 60).replace(/\s+\S*$/, "").replace(/[\s,.;:-]+$/, "") + "…";
  return `New ${service ? `inquiry about ${service}` : "website inquiry"}: “${s}”`;
};

const html = ({ q, email, page, job, logo = "cid:dmc-mark" }) => {
  const when = new Date().toLocaleString("en-CA", { timeZone: "America/Edmonton", dateStyle: "full", timeStyle: "short" });
  const { service, name } = about(page);
  const reply = `mailto:${encodeURIComponent(email).replace("%40", "@")}?subject=${encodeURIComponent(`Re: Your ${job ? "introduction" : `${service ? service + " " : ""}inquiry`} | Dental Media Corp`)}`;
  const row = (label, value, last) => `<tr>
        <td style="padding:14px 16px 14px 0;font-size:14px;color:${GREY};vertical-align:top;white-space:nowrap;${last ? "" : `border-bottom:1px solid ${LINE};`}">${label}</td>
        <td align="right" style="padding:14px 0;font-size:15px;line-height:1.4;font-weight:500;color:${INK};word-break:break-word;${last ? "" : `border-bottom:1px solid ${LINE};`}">${value}</td>
      </tr>`;

  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="light only" />
<title>${job ? "New careers introduction" : "New inquiry from your website"}</title>
<link href="https://api.fontshare.com/v2/css?f[]=satoshi@400,500,700&display=swap" rel="stylesheet" />
<link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@1&display=swap" rel="stylesheet" />
<style>
  @media (max-width: 520px) {
    .px { padding-left: 24px !important; padding-right: 24px !important; }
    .h1 { font-size: 30px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f7f7f7;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">From ${esc(email)}: ${esc(q.slice(0, 120))}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f7f7f7;">
<tr><td align="center" style="padding:40px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border-radius:28px;overflow:hidden;font-family:${FONT};">

    <!-- the band: brand, headline -->
    <tr><td class="px" bgcolor="${DEEP}" style="padding:32px 40px 40px;background-color:${DEEP};background-image:linear-gradient(115deg,#0d1312 0%,#12302c 40%,#123b36 65%,#2a9488 125%);">
      <img src="${logo}" width="34" height="34" alt="" style="display:inline-block;vertical-align:middle;border:0;" />
      <span style="display:inline-block;vertical-align:middle;margin-left:10px;">
        <span style="display:block;font-size:17px;line-height:1.2;font-weight:700;letter-spacing:-0.02em;color:#ffffff;">Dental Media Corp</span>
        <span style="display:block;margin-top:2px;font-size:10px;line-height:1.2;font-weight:500;letter-spacing:0.12em;text-transform:uppercase;color:${MINT};">Dental marketing</span>
      </span>
      <div class="h1" style="margin-top:44px;font-size:36px;line-height:1.12;font-weight:700;letter-spacing:-0.035em;color:#ffffff;">
        ${job ? "Someone new wants to" : "You have a new inquiry"}<br />
        <span style="font-family:${SERIF};font-style:italic;font-weight:400;font-size:1.1em;letter-spacing:-0.01em;color:${MINT};">${job ? "join the DMC team." : service ? `about ${esc(service)}.` : "from your website."}</span>
      </div>
      <div style="width:44px;height:3px;margin-top:22px;background:${PINK};border-radius:3px;font-size:0;line-height:0;">&nbsp;</div>
    </td></tr>

    <!-- the message -->
    <tr><td class="px" style="padding:36px 40px 0;">
      <div style="font-size:14px;font-weight:500;color:${TEAL};">${job ? "About them" : "Their message"}</div>
      <div style="margin-top:12px;padding:22px 24px;background:#f7f7f7;border-radius:20px;font-size:17px;line-height:1.6;color:${INK};word-break:break-word;">${esc(q).replace(/\r?\n|\r/g, "<br />")}</div>
    </td></tr>

    <!-- who, where, when -->
    <tr><td class="px" style="padding:20px 40px 0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      ${job ? row("Name", esc(job.name)) + row("Area", esc(job.area)) + (job.link ? row("Link", esc(job.link)) : "") : ""}${row("Email", `<a href="mailto:${esc(email)}" style="color:${TEAL};text-decoration:none;">${esc(email)}</a>`)}
      ${row("Sent from", `${esc(name)}${name === "Website" || /^Case study/.test(name) ? "" : " page"}`)}
      ${row("Received", esc(when), true)}
      </table>
    </td></tr>

    <!-- reply: the site's ink pill with the pink arrow circle -->
    <tr><td class="px" align="center" style="padding:28px 40px 12px;">
      <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
        <td bgcolor="${INK}" style="background:${INK};border-radius:999px;padding:7px 7px 7px 28px;">
          <a href="${reply}" style="display:block;color:#ffffff;text-decoration:none;font-size:16px;font-weight:500;line-height:44px;white-space:nowrap;">Reply to ${job ? esc(job.name.split(" ")[0]) : "this inquiry"}<span style="display:inline-block;width:44px;height:44px;margin-left:20px;border-radius:50%;background:${PINK};color:${INK};font-size:20px;line-height:44px;text-align:center;vertical-align:top;">&rarr;</span></a>
        </td>
      </tr></table>
    </td></tr>
    <tr><td class="px" align="center" style="padding:0 40px 40px;font-size:14px;line-height:1.55;color:${BODY};">
      Or press Reply in your mail app. It goes straight to them.
    </td></tr>

  </table>
  <div style="padding:22px 16px 0;font-family:${FONT};font-size:13px;line-height:1.6;color:${GREY};">Sent by the inquiry form on your website</div>
</td></tr>
</table>
</body>
</html>`;
};

module.exports = html;
module.exports.subject = subject;
module.exports.about = about;
