"""Builds the WordPress theme's scripts, styles and icons from the static pages in the repo root.
   python wordpress/build_assets.py <folder with satoshi-*.woff2, iserif-italic.woff2> <folder with gsap/lenis js> <folder with icon svgs>
   Output: wordpress/dmc/assets/{css,js,fonts}, wordpress/dmc/data/icons.json"""
import re, sys, os, json, glob, shutil
from bs4 import BeautifulSoup as B
HERE = os.path.dirname(os.path.abspath(__file__)); ROOT = os.path.dirname(HERE); T = os.path.join(HERE, "dmc")
FONTS, LIBS, SVGS = sys.argv[1:4]
rd = lambda p: open(p, encoding="utf8").read().replace("\r", "")
def wr(p, s):
    os.makedirs(os.path.dirname(p), exist_ok=True); open(p, "w", encoding="utf8", newline="\n").write(s)
page = lambda n: B(rd(os.path.join(ROOT, n + ".html")), "html.parser")
def inline(n):  # the page's big inline script (the last one without src)
    return [s.text for s in page(n).body.find_all("script") if not s.get("src")]

# ---------------------------------------------------------------- script: one file for every page, each block guarded
home = inline("index")[-1].split("\n"); case = inline("case-wye-dental")[-1].split("\n"); svc = inline("dental-seo")
gen_pre = svc[1]; hp = svc[-1]
def block(lines, marker, nth_close="        }"):
    """the lines from the comment that starts with `marker` to the block's closing brace"""
    i = next(k for k, l in enumerate(lines) if marker in l)
    s = next(k for k in range(i, i + 12) if lines[k] in ("        {",))
    e = next(k for k in range(s, len(lines)) if lines[k] == nth_close)
    return "\n".join(lines[s:e + 1])
def guard(sel, code):
    assert code.startswith("        {"), code[:60]
    return f'        if ($("{sel}")) ' + code.lstrip()
def span(lines, a, b):
    i = next(k for k, l in enumerate(lines) if a in l); j = next(k for k in range(i, len(lines)) if b in lines[k])
    return "\n".join(lines[i:j])
mnav = span(home, 'const mnav = $("#mnav")', "/* ---------- preloader (no counter")
heroin = span(home, "// after the loader on desktop the tooth", "/* ---------- the DMC Method: one step")
heroin = heroin.replace('gsap.from(".pre-obj"', 'gsap.from(".pre-obj"')
fitq = span(home, "const fitQ = () =>", "/* ---------- hero subline")
fitsub = span(home, "const fitSub = () =>", "/* ---------- testimonials: glass").replace('.menu > a[href="case-studies.html"]', '.menu > a[href*="/case-studies"]')
assert "case-studies.html" not in fitsub
fitcs = block(home, '"Real clinics": each card')
sub = block(home, "mobile menu: Dental Marketing")
book = block(home, "booking calendar: live open times")
book = re.sub(r'// Live Server \(5501\).*?BOOK_URL = .*?: "";', 'BOOK_URL = bk.dataset.bookEndpoint || "";', book, flags=re.S)
assert "localhost" not in book
mag = span(home, "if (motion && fine)\n" if False else "/* ---------- magnetic buttons", "/* ---------- the seven services")
rev = block(home, "testimonials: glass cards drift")
core = "\n".join(home[:next(k for k, l in enumerate(home) if "const goTo" in l)])
ask = rd(os.path.join(ROOT, "assets/js/f-ask.js"))
ask = re.sub(r"// Live Server.*?\nconst API = .*?;\n", 'const API = (window.DMC && DMC.query) || "/wp-json/dmc/v1/query";\n', ask, flags=re.S)
assert "localhost" not in ask
career = inline("careers")[-1]
career = re.sub(r"const API = .*?;\n", 'const API = (window.DMC && DMC.query) || "/wp-json/dmc/v1/query";\n', career, count=1).replace("(() => {\n", '(() => {\nif (!document.getElementById("crForm")) return;\n', 1)
assert "localhost" not in career and "crForm" in career
ch = "\n".join
JS = f"""/* Dental Media Corp: every page's behaviour in one cached file. Each block runs only when its section is on the page.
   Assembled by wordpress/build_assets.py from the static pages; edit there. */
{gen_pre.replace('if (!pre) return;', 'if (!pre || document.getElementById("hero")) return;').strip()}
{core.lstrip()}
        const isHome = !!$("#hero");
        const goTo = (t) => {{
          if (hasG) gsap.getTweensOf(t).forEach((tw) => tw.progress(1));
          if (lenis) lenis.scrollTo(t, {{ duration: 1.4, offset: isHome && t.id !== "contact" ? 0 : -90 }});
          else t.scrollIntoView({{ behavior: reduce ? "auto" : "smooth" }});
        }};
{span(home, "$$('a[href^=", "/* ---------- the team cards")}
{guard(".cs", fitcs)}
        const top = $("#top");
        const stuck = () => top.classList.toggle("is-stuck", scrollY > 30);
        addEventListener("scroll", stuck, {{ passive: true }});
        stuck();

        /* ---------- mobile menu ---------- */
        {mnav.strip()}
{guard(".mnav-tg", sub)}
        addEventListener("keydown", (e) => e.key === "Escape" && mOpen && closeMnav());

        /* ---------- home hero and preloader ---------- */
        if (isHome) {{
        {heroin.strip()}
        }}

        /* ---------- DMC Method ---------- */
{guard("#mx", block(home, "the DMC Method: one step at a time"))}
        /* ---------- Dental Connect ---------- */
{guard(".dc-p", block(home, "Dental Connect dashboards: Bookings"))}
        /* ---------- problems ---------- */
{guard("#pn", block(home, "problems: one at a time"))}
        /* ---------- services grid ---------- */
{guard("#vGrid", block(home, "services grid: the whole card"))}
        /* ---------- case studies row ---------- */
{guard("#cRow", block(home, "case studies: arrows, drag, keys"))}
        /* ---------- service banner notch ---------- */
{guard(".svb-tab", block(svc[2].split(chr(10)), "service banner: cut the notch"))}
        /* ---------- case banner notch ---------- */
{guard(".csh-tab", block(case, "case hero: cut the banner"))}
        /* ---------- client video ---------- */
{guard("#vtBox", block(case, "client video: the bottom-right notch"))}
        /* ---------- reviews ---------- */
{fitq}
        if (isHome) {{
{fitsub}
        }}
{guard("#qRow", rev)}
        /* ---------- FAQ ---------- */
{guard(".fq", block(home, "FAQ: one answer open"))}
        /* ---------- booking calendar ---------- */
{guard("#bk", book)}
        /* ---------- blog topics ---------- */
{guard(".bt", block(inline("blog")[-1].split(chr(10)), "topic tabs: show the posts"))}
{mag}
        /* ---------- choreography ---------- */
        if (!motion) return;
        const st = (trigger, start = "top 82%") => ({{ trigger, start, once: true }});
        const has = (s) => !!$(s);
        // entrances of the inner pages' heads
        if (!isHome) {{
          const tl = gsap.timeline().from(".nav > *", {{ y: -16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.07 }}, 0);
          if (has("#svc-title")) {{
            tl.from("#svc-title .ln-m > span", {{ yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }}, 0.15)
              .from(".svh-txt p", {{ y: 18, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1 }}, 0.4)
              .from(".svb", {{ y: 60, opacity: 0, duration: 1.3, ease: "expo.out" }}, 0.45)
              .from(".svb-img img", {{ scale: 1.25, duration: 1.8, ease: "expo.out" }}, 0.45);
            if (has(".svb-tab")) tl.from(".svb-tab", {{ y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }}, 1);
            if (has(".svs-bar")) tl.from(".svh .svs-bar", {{ y: 30, opacity: 0, duration: 1.1, ease: "expo.out" }}, 0.8);
          }} else if (has("#case-title")) {{
            tl.from(".svb", {{ y: 60, opacity: 0, duration: 1.3, ease: "expo.out" }}, 0.25)
              .from(".svb-img img", {{ scale: 1.25, duration: 1.8, ease: "expo.out" }}, 0.25)
              .from(".csh-tab .eyb", {{ y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }}, 0.8)
              .from("#case-title .ln-m > span", {{ yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }}, 0.85)
              .from(".svb-stat", {{ y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }}, 1);
          }} else if (has(".blg-top")) {{
            tl.from(".blg-top .eyb", {{ y: 14, opacity: 0, duration: 0.9, ease: "power3.out" }}, 0.1)
              .from(".blg-top .ln-m > span", {{ yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }}, 0.15)
              .from(".blg-txt p", {{ y: 18, opacity: 0, duration: 1, ease: "power3.out" }}, 0.4);
            if (has(".bt")) tl.from(".bt", {{ y: 16, opacity: 0, duration: 0.8, ease: "power3.out", stagger: 0.04 }}, 0.5);
          }} else if (has("#lg-title")) {{
            tl.from(".rvh .eyb", {{ y: 14, opacity: 0, duration: 0.9, ease: "power3.out" }}, 0.1)
              .from("#lg-title .ln-m > span", {{ yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }}, 0.15)
              .from([".rvh-txt", ".lg-d"], {{ y: 18, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1 }}, 0.4);
          }}
        }}
        $$(".t-h2").forEach((h) => gsap.from($$(".ln-m > span", h), {{ yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09, scrollTrigger: st(h, "top 86%") }}));
        $$(".sh-rule").forEach((r) => gsap.from(r, {{ scaleX: 0, duration: 1.4, ease: "expo.inOut", scrollTrigger: st(r, "top 90%") }}));
        const batch = (sel, y, opt, start) => {{
          if (!has(sel)) return;
          gsap.set(sel, {{ opacity: 0, y }});
          ScrollTrigger.batch(sel, {{ start, once: true, onEnter: (b) => gsap.to(b, {{ opacity: 1, y: 0, ...opt }}) }});
        }};
        if (has(".svs")) gsap.from(".svs > div:last-child > *", {{ y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".svs", "top 86%") }});
        if (has(".help-hd")) gsap.from([".help-hd .svs-p", ".help-hd .cta"], {{ y: 16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.1, scrollTrigger: st(".help-hd", "top 88%") }});
        if (has(".cr-ceo")) gsap.from(".cr-ceo figure", {{ y: 60, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".cr-ceo", "top 85%") }});
        if (has(".cr-std")) gsap.from(".cr-std p", {{ y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cr-std", "top 80%") }});
        if (has(".cr-next")) gsap.from([".cr-next p", ".cr-next .cta"], {{ y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cr-next", "top 80%") }});
        batch(".cr-q figure", 50, {{ duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }}, "top 94%");
        if (has(".cr-join")) gsap.from([".cr-join .cr-in > div > p", ".cr-form"], {{ y: 50, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.1, scrollTrigger: st(".cr-join", "top 82%") }});
        batch(".hp", 50, {{ duration: 1.1, ease: "expo.out", stagger: 0.08, clearProps: "opacity,transform" }}, "top 94%");
        if (has(".cso")) gsap.from([".cso .eyb", ".cso-r > *"], {{ y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cso", "top 86%") }});
        if (has(".vt-box")) {{
          gsap.from(".vt-box", {{ y: 60, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".vt", "top 85%") }});
          gsap.from(".vt-media img", {{ scale: 1.25, duration: 1.8, ease: "expo.out", scrollTrigger: st(".vt", "top 85%") }});
          gsap.from([".vt-play", ".vt-tab"], {{ y: 20, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1, delay: 0.4, scrollTrigger: st(".vt", "top 85%"), clearProps: "opacity,transform" }});
        }}
        if (has(".rvw-row")) gsap.from(".q-track > .q:nth-child(-n+6)", {{ x: 260, opacity: 0, duration: 1.4, ease: "expo.out", stagger: 0.07, scrollTrigger: st(".rvw-row", "top 88%") }});
        batch(".bc", 60, {{ duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }}, "top 94%");
        batch(".lg-r", 30, {{ duration: 0.9, ease: "power3.out", stagger: 0.06, clearProps: "opacity,transform" }}, "top 94%");
        if (has(".pn")) gsap.from(".pn", {{ y: 50, opacity: 0, duration: 1.1, ease: "expo.out", clearProps: "opacity,transform", scrollTrigger: st(".pain-grid", "top 85%") }});
        if (has(".fq-mark")) gsap.fromTo(".fq-mark img", {{ rotation: -7, yPercent: 5 }}, {{ rotation: 7, yPercent: -5, ease: "none", scrollTrigger: {{ trigger: ".fq-grid", start: "top bottom", end: "bottom top", scrub: true }} }});
        batch(".fq", 30, {{ duration: 0.9, ease: "power3.out", stagger: 0.06 }}, "top 94%");
        if (has("#mx")) gsap.from([".mx-bar", ".mx-p"], {{ y: 50, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.12, clearProps: "opacity,transform", scrollTrigger: st("#mx", "top 85%") }});
        if (has(".dc-p")) {{
          gsap.from(".dc-p", {{ y: 60, opacity: 0, duration: 1.1, ease: "expo.out", clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") }});
          gsap.from(".dc-lapw", {{ x: 80, opacity: 0, duration: 1.3, ease: "expo.out", delay: 0.15, clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") }});
          gsap.from(".dc-phw", {{ y: 120, opacity: 0, duration: 1.3, ease: "expo.out", delay: 0.3, clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") }});
        }}
        batch(".svk", 50, {{ duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }}, "top 92%");
        if (has("#cRow")) {{
          gsap.from(".cs", {{ x: 120, opacity: 0, duration: 1.3, ease: "expo.out", stagger: 0.08, scrollTrigger: st("#cRow", "top 85%") }});
          gsap.from(".cs-cover > .phx", {{ scale: 1.35, duration: 1.8, ease: "expo.out", stagger: 0.08, scrollTrigger: st("#cRow", "top 85%") }});
          gsap.from(".arw, .note", {{ opacity: 0, y: 16, duration: 0.9, ease: "power3.out", scrollTrigger: st(".arw", "top 96%") }});
        }}
        if (has(".bk") && isHome) gsap.from(".bk", {{ y: 70, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".bk", "top 90%") }});
        gsap.from(".f-g > *", {{ y: 30, opacity: 0, duration: 1.1, ease: "power3.out", stagger: 0.1, scrollTrigger: st(".foot", "top 85%") }});
        addEventListener("load", () => ScrollTrigger.refresh());
      }})();
{hp.strip()}
{career.strip()}
{{
{ask}
}}
"""
# whole-line comments and indentation only (nothing that could change a string)
out, tick = [], False
for l in JS.split("\n"):
    s = l if tick else l.strip()
    if not tick and (not s or s.startswith("//")): continue
    if s.count("`") % 2: tick = not tick
    out.append(s)
JSMIN = "\n".join(out)
JSMIN = re.sub(r"(?m)^/\*[^`]*?\*/\n", "", JSMIN)
wr(f"{T}/assets/js/dmc.js", JSMIN)
wr(f"{T}/assets/js/lib.js", "\n".join(re.sub(r"(?m)^\s*//# sourceMappingURL.*$", "", rd(os.path.join(LIBS, f))).strip() for f in ("gsap.min.js", "ScrollTrigger.min.js", "lenis.min.js")))

# ---------------------------------------------------------------- styles: per page type, only the rules that type can use
TYPES = {"home": ["index"], "service": ["dental-seo", "dental-marketing", "dental-call-centre", "full-arch-marketing", "invisalign-marketing"], "service-checks": ["general-dentistry-marketing"],
         "case": ["case-riverbend-denture-implant", "case-modern-smiles"], "blog": ["blog"], "cases": ["case-studies"], "reviews": ["reviews"], "legal": ["privacy-policy", "terms-of-service"], "careers": ["careers"]}
jswords = set()
for m in re.finditer(r'class(?:List\.\w+\(|Name = )([^;\n]*)', JSMIN): jswords |= set(re.findall(r"[A-Za-z_][\w-]*", " ".join(re.findall(r'"([^"]*)"', m.group(1)))))
for m in re.finditer(r'class="([^"]*)"', JSMIN): jswords |= set(m.group(1).split())
for m in re.finditer(r"class: \"([^\"]*)\"|createElement\(\"(\w+)\"\)", JSMIN): jswords |= set((m.group(1) or "").split())
jswords |= {"lenis", "lenis-smooth", "lenis-stopped", "lenis-scrolling", "is-pre", "js-fq", "bad", "on-dark"}
def parse(css):
    """[(prelude, body or [children])] for a flat sheet with at-rules one or more levels deep"""
    res, i, n = [], 0, len(css)
    while i < n:
        while i < n and css[i] in " \n\t;": i += 1
        if i >= n: break
        j, q = i, None
        while j < n and (q or css[j] not in "{;"):
            if q: q = None if css[j] == q else q
            elif css[j] in "\"'": q = css[j]
            j += 1
        pre = css[i:j].strip()
        if j >= n or css[j] == ";": res.append((pre + ";", None)); i = j + 1; continue
        d, k, q = 1, j + 1, None
        while d:
            c = css[k]
            if q: q = None if c == q else q
            elif c in "\"'": q = c
            elif c == "{": d += 1
            elif c == "}": d -= 1
            k += 1
        body = css[j + 1:k - 1]
        res.append((pre, parse(body) if re.match(r"@(media|supports|layer|container)", pre) else body)); i = k
    return res
def split(sel):
    r, d, c = [], 0, ""
    for ch_ in sel:
        d += (ch_ in "([") - (ch_ in ")]")
        if ch_ == "," and d == 0: r.append(c); c = ""
        else: c += ch_
    return [x.strip() for x in r + [c] if x.strip()]
def usable(sel, words):
    # :is(.a, .b) needs one of its parts on the page, not all of them
    for part in re.findall(r":(?:is|where)\(((?:[^()]|\([^()]*\))*)\)", sel):
        if not any(usable(x, words) for x in split(part)): return False
    sel = re.sub(r":(?:is|where)\((?:[^()]|\([^()]*\))*\)", "", sel)
    s = re.sub(r":not\((?:[^()]|\([^()]*\))*\)", "", sel); s = re.sub(r"\[[^\]]*\]", "", s)
    return all(w in words for w in re.findall(r"[.#]([A-Za-z_][\w-]*)", s))
def mini(s):
    s = re.sub(r"\s+", " ", s)
    s = re.sub(r"\s*([{};])\s*", r"\1", s); s = re.sub(r"([\w-]+)\s*:\s+", r"\1:", s); s = re.sub(r",\s+", ",", s)
    return s.replace(";}", "}").strip()
def emit(rules, words, frames):
    o = ""
    for pre, body in rules:
        if body is None: o += pre; continue
        if isinstance(body, list):
            inner = emit(body, words, frames)
            if inner: o += re.sub(r"\s+", " ", pre) + "{" + inner + "}"
            continue
        if pre.startswith("@keyframes"):
            if pre.split()[1] in frames: o += re.sub(r"\s+", " ", pre) + "{" + mini(body) + "}"
            continue
        if pre.startswith("@"): o += pre + "{" + mini(body) + "}"; continue
        keep = [re.sub(r"\s+", " ", s) for s in split(pre) if usable(s, words)]
        if keep and body.strip(): o += ",".join(keep) + "{" + mini(body).rstrip(";") + "}"
    return o
sizes = {}
for t, pages in TYPES.items():
    words = set(jswords) | {"g-logo", "mint", "pink", "has-glow"}
    for n in pages:
        s = page(n)
        for el in s.body.find_all(True):
            if n == "index" and el.find_parent("section", class_="team"): continue
            words |= set(el.get("class", [])); words |= {el["id"]} if el.get("id") else set()
    css = "\n".join(x.text for x in page(pages[0]).find_all("style"))
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    # the glows alternate by position on the static pages; here each block says which one it has
    css = css.replace("main > .sbreak:nth-of-type(odd)::before", "main > .sbreak.mint::before").replace("main > .sbreak:nth-of-type(even)::before", "main > .sbreak.pink::before")
    css = css.replace("main > .sbreak", "main .sbreak")  # in the Elementor editor a block sits inside Elementor's own wrappers
    tree = parse(css)
    first = emit(tree, words, set())
    used = set(re.findall(r"[A-Za-z][\w-]*", " ".join(re.findall(r"animation(?:-name)?:([^;}]*)", first))))
    final = emit(tree, words, used)
    # the preloader picture is a background, so it is only downloaded on the first page of a visit
    final += "html.is-pre .pre-obj{background:url(%PRE%) 68% 50%/cover no-repeat}"
    if t == "blog": final += mini(re.sub(r"/\*.*?\*/", "", rd(os.path.join(HERE, "article.css")), flags=re.S))
    if t == "careers": wr(f"{T}/style.css", re.match(r"/\*.*?\*/\n", rd(f"{T}/style.css"), re.S).group(0) + final)  # the live host can't take a new file
    else: wr(f"{T}/assets/css/{t}.css", final)
    sizes[t] = (len(css), len(final))

# ---------------------------------------------------------------- icons and fonts
icons = {}
for f in sorted(glob.glob(os.path.join(SVGS, "*.svg"))):
    st, name = os.path.basename(f)[:-4].split("-", 1)
    icons[f"{st}/{name}"] = re.search(r"<svg[^>]*>(.*)</svg>", rd(f), re.S).group(1)
wr(f"{T}/data/icons.json", json.dumps(icons, separators=(",", ":")))
for f in ("satoshi-400", "satoshi-500", "satoshi-700", "iserif-italic"): 
    os.makedirs(f"{T}/assets/fonts", exist_ok=True); shutil.copy(os.path.join(FONTS, f + ".woff2"), f"{T}/assets/fonts/{f}.woff2")
print({k: f"{a//1024}KB -> {b//1024}KB" for k, (a, b) in sizes.items()}, "js", len(JSMIN) // 1024, "KB, icons", len(icons))
