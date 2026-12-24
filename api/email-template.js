// The email the team receives for each footer query. Site theme: white card on #f7f7f7, ink text, teal accents,
// a mint footer band, the DMC mark (sent inline as cid:dmc-mark). Tables + inline styles so every mail app shows it.
const esc = (s) =>
  String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

const FONT = "'Satoshi', -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif";
const INK = "#0d1312", BODY = "#56625f", GREY = "#8b9693", TEAL = "#1b7f73", MINT = "#ddf2ec", LINE = "#e3e8e5";

module.exports = ({ q, email, page, logo = "cid:dmc-mark" }) => {
  const when = new Date().toLocaleString("en-CA", { timeZone: "America/Edmonton", dateStyle: "medium", timeStyle: "short" });
  const reply = `mailto:${encodeURIComponent(email)}?subject=${encodeURIComponent("Re: Your question for Dental Media Corp")}`;
  const where = page ? `the ${esc(page.replace(/^\//, "").replace(/\.html$/, "").replace(/-/g, " ") || "home")} page` : "the website";

  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="light only" />
<title>New query from your website</title>
<link href="https://api.fontshare.com/v2/css?f[]=satoshi@400,500,700&display=swap" rel="stylesheet" />
<style>
  @media (max-width: 520px) {
    .px { padding-left: 24px !important; padding-right: 24px !important; }
    .h1 { font-size: 24px !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f7f7f7;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">${esc(email)}: ${esc(q.slice(0, 90))}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f7f7f7;">
<tr><td align="center" style="padding:40px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid ${LINE};border-radius:24px;overflow:hidden;font-family:${FONT};">

    <!-- brand bar -->
    <tr><td class="px" style="padding:28px 40px;border-bottom:1px solid ${LINE};">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td style="vertical-align:middle;">
          <img src="${logo}" width="30" height="30" alt="" style="display:inline-block;vertical-align:middle;border:0;" />
          <span style="display:inline-block;vertical-align:middle;margin-left:10px;font-size:16px;font-weight:700;letter-spacing:-0.02em;color:${INK};">Dental Media Corp</span>
        </td>
        <td align="right" style="vertical-align:middle;font-size:13px;font-weight:500;color:${TEAL};white-space:nowrap;">Website query</td>
      </tr></table>
    </td></tr>

    <!-- heading -->
    <tr><td class="px" align="center" style="padding:44px 40px 8px;">
      <div style="font-size:14px;color:${GREY};">Someone just asked a question</div>
      <div class="h1" style="margin-top:8px;font-size:28px;line-height:1.2;font-weight:700;letter-spacing:-0.035em;color:${INK};">New query from your website</div>
      <div style="width:40px;height:3px;margin:18px auto 0;background:#ff9fc4;border-radius:3px;font-size:0;line-height:0;">&nbsp;</div>
    </td></tr>

    <!-- the query -->
    <tr><td class="px" style="padding:28px 40px 0;">
      <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:${TEAL};">Their question</div>
      <div style="margin-top:10px;padding:20px 22px;background:#f7f7f7;border-left:3px solid ${TEAL};border-radius:0 14px 14px 0;font-size:16px;line-height:1.6;color:${INK};white-space:pre-wrap;word-break:break-word;">${esc(q)}</div>
    </td></tr>

    <!-- from -->
    <tr><td class="px" style="padding:24px 40px 0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid ${LINE};border-bottom:1px solid ${LINE};"><tr>
        <td style="padding:14px 0;font-size:14px;color:${GREY};">From</td>
        <td align="right" style="padding:14px 0;font-size:15px;font-weight:500;"><a href="mailto:${esc(email)}" style="color:${INK};text-decoration:none;">${esc(email)}</a></td>
      </tr><tr>
        <td style="padding:0 0 14px;font-size:14px;color:${GREY};">Sent</td>
        <td align="right" style="padding:0 0 14px;font-size:15px;color:${INK};">${esc(when)}</td>
      </tr></table>
    </td></tr>

    <!-- reply button -->
    <tr><td class="px" align="center" style="padding:32px 40px 12px;">
      <a href="${reply}" style="display:inline-block;padding:16px 30px;background:${INK};border-radius:999px;font-size:16px;font-weight:500;color:#ffffff;text-decoration:none;">Reply to ${esc(email)}</a>
    </td></tr>
    <tr><td class="px" align="center" style="padding:0 40px 40px;font-size:14px;line-height:1.55;color:${BODY};">
      Or just press Reply in your mail app: it goes straight to them.
    </td></tr>

    <!-- footer band -->
    <tr><td class="px" align="center" style="padding:28px 40px 32px;background:${MINT};font-size:12px;line-height:1.6;color:${BODY};">
      This came from the “Write your query” form on ${where} of dentalmediacorp.com.<br />
      Calgary, Alberta
      <div style="margin-top:16px;"><img src="${logo}" width="22" height="22" alt="Dental Media Corp" style="border:0;" /></div>
    </td></tr>

  </table>
</td></tr>
</table>
</body>
</html>`;
};
