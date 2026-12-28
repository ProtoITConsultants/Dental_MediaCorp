// Local server: serves the site and the form endpoints (footer query, booking). Run: npm start, then open http://localhost:3000
const http = require("http");
const fs = require("fs");
const path = require("path");

// .env is read again on every send, so edits apply without a restart (values set outside .env win)
const ENV = path.join(__dirname, ".env");
const outside = new Set(Object.keys(process.env));
const loadEnv = () => {
  try {
    const vars = require("util").parseEnv(fs.readFileSync(ENV, "utf8"));
    for (const k in vars) if (!outside.has(k)) process.env[k] = vars[k].trim();
  } catch {}
};
loadEnv();
const API = { "/api/query": require("./api/query"), "/api/book": require("./api/book") };

const ROOT = __dirname;
const PORT = Number(process.env.PORT) || 3000;
const TYPES = {
  ".html": "text/html; charset=utf-8", ".css": "text/css", ".js": "text/javascript", ".json": "application/json",
  ".png": "image/png", ".jpg": "image/jpeg", ".jpeg": "image/jpeg", ".webp": "image/webp", ".svg": "image/svg+xml",
  ".ico": "image/x-icon", ".mp4": "video/mp4", ".woff2": "font/woff2", ".pdf": "application/pdf",
};
// never serve secrets or server code
const hidden = (rel) =>
  rel.split(path.sep).some((s) => s.startsWith(".") || s === "node_modules") ||
  /^(api|server\.js|package(-lock)?\.json)/.test(rel);

http.createServer(async (req, res) => {
  const url = new URL(req.url, "http://localhost");

  if (Object.hasOwn(API, url.pathname)) {
    // let the page on Live Server (localhost:5501) post here
    const origin = req.headers.origin || "";
    if (/^http:\/\/(localhost|127\.0\.0\.1):\d+$/.test(origin)) {
      res.setHeader("Access-Control-Allow-Origin", origin);
      res.setHeader("Access-Control-Allow-Methods", "POST, OPTIONS");
      res.setHeader("Access-Control-Allow-Headers", "Content-Type");
    }
    if (req.method === "OPTIONS") { res.statusCode = 204; return res.end(); }
    loadEnv();
    let body = "";
    for await (const chunk of req) {
      body += chunk;
      if (body.length > 100000) { res.statusCode = 413; return res.end(); }
    }
    try { req.body = JSON.parse(body || "{}"); } catch { req.body = {}; }
    return API[url.pathname](req, res);
  }

  let p;
  try { p = decodeURIComponent(url.pathname); } catch { res.statusCode = 400; return res.end(); }
  if (p.endsWith("/")) p += "index.html";
  const file = path.join(ROOT, path.normalize(p));
  const rel = path.relative(ROOT, file);
  if (rel.startsWith("..") || path.isAbsolute(rel) || hidden(rel)) { res.statusCode = 404; return res.end("Not found"); }

  fs.stat(file, (err, st) => {
    if (err || !st.isFile()) { res.statusCode = 404; return res.end("Not found"); }
    res.setHeader("Content-Type", TYPES[path.extname(file).toLowerCase()] || "application/octet-stream");
    fs.createReadStream(file).pipe(res);
  });
}).listen(PORT, () => console.log(`Dental Media Corp: http://localhost:${PORT}`));
