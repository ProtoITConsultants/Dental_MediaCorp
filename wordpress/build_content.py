"""Reads every section of the static pages into wordpress/dmc/data/content.json (what the theme's setup page imports),
   writes the calendar and dashboards partials, and copies the pictures (3840px originals come down to 2560)."""
import re, os, json, shutil
from bs4 import BeautifulSoup as B, Comment, NavigableString
from PIL import Image
HERE = os.path.dirname(os.path.abspath(__file__)); ROOT = os.path.dirname(HERE); T = os.path.join(HERE, "dmc")
ORDER = ["index", "dental-marketing", "dental-call-centre", "dental-video-marketing", "dental-seo", "dental-website-design", "treatment-coordinator-training",
         "dental-reporting-dashboard", "dental-implant-marketing", "full-arch-marketing", "invisalign-marketing", "general-dentistry-marketing", "multi-location-dental-marketing", "case-studies",
         "case-west-grande-prairie-dental", "case-riverbend-denture-implant", "case-smile-now", "case-wye-dental", "case-modern-smiles", "reviews", "blog", "privacy-policy", "terms-of-service", "careers", "locations", "canada", "united-states", "australia"]
NAMES = {"dental-marketing": "Dental Marketing", "dental-call-centre": "Dental Call Centre", "dental-video-marketing": "Dental Video Marketing", "dental-seo": "Dental SEO & AI SEO",
         "dental-website-design": "Dental Website Design", "treatment-coordinator-training": "Consultation Training", "dental-reporting-dashboard": "Dental Reporting Dashboard",
         "dental-implant-marketing": "Dental Implant Marketing", "full-arch-marketing": "Full-Arch Marketing", "invisalign-marketing": "Invisalign Marketing",
         "general-dentistry-marketing": "General Dentistry Marketing", "multi-location-dental-marketing": "Multi-Location Dental Marketing", "index": "Home", "case-studies": "Case Studies", "reviews": "Reviews", "blog": "Blog",
         "privacy-policy": "Privacy Policy", "terms-of-service": "Terms of Use", "careers": "Careers", "locations": "Locations", "canada": "Canada", "united-states": "United States", "australia": "Australia"}
ALT = {}; USED = set()

def load(n):
    s = B(open(os.path.join(ROOT, n + ".html"), encoding="utf8").read(), "html.parser")
    for c in s.find_all(string=lambda t: isinstance(t, Comment)): c.extract()
    return s
def link(h):
    if not h or re.match(r"(https?:|mailto:|tel:)", h): return h
    p, _, a = h.partition("#"); a = "#" + a if a else ""
    if not p: return a
    p = p.replace(".html", "")
    if p == "index": return "/" + a
    if p.startswith("case-") and p != "case-studies": return "/case-studies/" + p[5:] + "/" + a
    return "/" + p + "/" + a
def txt(el):  # inline text; *stars* mark the serif accent words
    if el is None: return ""
    el = B(str(el), "html.parser").find(True)
    for x in el.select("span.hl"): x.replace_with("*" + x.decode_contents().strip() + "*")
    for x in el.find_all("span", style=re.compile("nowrap")): x.attrs = {"class": "nw"}
    h = el.decode_contents(formatter=None)
    return re.sub(r"\s+", " ", h).strip()
def heading(h):  # one line per row
    out = []
    for m in h.select(".ln-m"):
        kids = [k for k in m.children if not isinstance(k, NavigableString)]
        out.append(("*%s*" % txt(kids[0])) if "hl" in kids[0].get("class", []) else txt(kids[0]))
    return "\n".join(out)
def img(el):
    if el is None: return ""
    src = el["src"]; USED.add(src)
    if el.get("alt") and src not in ALT: ALT[src] = el["alt"].replace("&amp;", "&")
    return "@" + src  # the importer swaps this for the Media Library picture
def pos(el, var=None):
    m = re.search((var or "object-position") + r":\s*([^;]+)", el.get("style", "") if el else "")
    return m.group(1).strip() if m else ""
def icon(el):
    st, nm = [c for c in el["class"] if c.startswith("ph")][:2]
    return {"ph": "regular", "ph-fill": "fill", "ph-bold": "bold"}[st] + "/" + nm[3:]
def cta(d, a, k="cta"):
    if a is None: d[k + "_text"] = d[k + "_url"] = ""; return
    d[k + "_text"] = txt(a.select_one(".cta-t")); d[k + "_url"] = link(a["href"])
def paras(els): return "\n\n".join(txt(p) for p in els)
def stats(box): return [] if box is None else [{"num": txt(x.em), "label": txt(x.small)} for x in box.select(".h-num")]
def numbers(ul):
    r = []
    for li in ul.find_all("li"):
        st = li.select_one(".rv-stars"); 
        if st: st.extract()
        b = li.b; bold = txt(b); b.extract()
        r.append({"icon": icon(li.i), "bold": bold, "text": txt(li.span), "stars": "yes" if st else ""})
    return r
def barrow(li):
    b = li.b; bold = txt(b); b.extract(); return {"icon": icon(li.i), "bold": bold, "text": txt(li.span)}
def html(el): return re.sub(r"\s+", " ", el.decode_contents(formatter="minimal")).replace("> <", "><").strip()

def hero(s):
    d = {"title": heading(s.h1), "sub": txt(s.select_one(".h-sub")), "mark": img(s.select_one(".h-obj img"))}; cta(d, s.select_one(".h-side a"))
    d["badges"] = []
    for li in s.select(".h-badges li"):
        r = {"kind": "icon", "icon": "", "image": "", "css": ""}
        if li.svg: r["kind"] = "google"
        elif li.img: r.update(kind="image", image=img(li.img), css=li.img["class"][0])
        else: r["icon"] = icon(li.i); r["kind"] = "meta"
        b = li.b; r["bold"] = txt(b); b.extract(); r["text"] = txt(li.span); d["badges"].append(r)
    d["stats"] = stats(s.select_one(".h-stat")); return d
def problems(s):
    return {"title": heading(s.h2), "sub": txt(s.select_one(".pain-sub")), "items": [{"title": txt(x.h3), "text": txt(x.p), "icon": icon(x.select_one(".pn-i i"))} for x in s.select(".pn-s")]}
def method(s):
    d = {"title": heading(s.h2), "steps": []}
    for t, p, v in zip(s.select(".mx-t"), s.select(".mx-pane"), s.select(".vz")):
        r = {"tab": txt(t.b), "title": "\n".join(txt(x) for x in p.h3.find_all("span", recursive=False)), "text": txt(p.select_one(".dc-lead"))}; cta(r, p.a)
        im = v.find_all("img")
        r["kind"] = "duo" if v.select_one(".vz-duo") else "photo" if v.select_one(".vz-card") else "phone"
        r["image"] = img(im[0]); r["image2"] = img(im[1]) if len(im) > 1 else ""
        c = v.select_one(".vz-chip"); r.update(chip_icon=icon(c.i), chip_title=txt(c.b), chip_text=txt(c.small), chip_pink="yes" if "pk" in c["class"] else ""); d["steps"].append(r)
    return d
def booking(s):
    d = {"title": heading(s.select_one("#ct-title")), "calendar": s.select_one("#bk")["data-calendar"], "call": txt(s.select_one(".bk-title")), "length": "45 min", "desc": txt(s.select_one(".bk-desc")), "dash": ""}
    dc = s.select_one(".dc")
    if dc:
        d["dash"] = "yes"
        for i, k in ((1, "book"), (2, "rep")):
            p = dc.select_one("#dc-" + k); d[f"d{i}_title"] = heading(p); d[f"d{i}_text"] = txt(p.select_one(".dc-lead")); cta(d, p.a, f"d{i}b")
            d[f"d{i}_laptop"] = img(dc.select_one(f'.dc-lapw img[data-k="{k}"]')); d[f"d{i}_phone"] = img(dc.select_one(f'.dc-phw img[data-k="{k}"]'))
            d[f"d{i}_notes"] = [{"icon": icon(n.i), "title": txt(n.b), "text": txt(n.small)} for n in dc.select(f'.dc-notes[data-k="{k}"] .dc-note')]
            d[f"d{i}_a"], d[f"d{i}_b"] = [txt(n.b) for n in p.select(".dc-node")]
    return d
def svchero(s):
    im = s.select_one(".svb-img img")
    d = {"title": heading(s.h1), "text": paras(s.select(".svh-txt > p")), "photo": img(im), "photo_pos": pos(im, "--pos"), "photo_pos_m": pos(im, "--pos-m"), "stats": stats(s.select_one(".svb-nums")), "bar_label": "What we handle", "bar": [], "checks_title": "", "checks": []}
    cta(d, s.select_one(".hd-cta a")); b = s.select_one(".svs-bar")
    if b: d["bar_label"] = b["aria-label"]; d["bar"] = [barrow(li) for li in b.find_all("li")]
    if s.select_one(".ck"):
        d["checks_title"] = txt(s.select_one(".ck-cap"))
        for li in s.select(".ck-t"):
            p = li.p; t = txt(p); p.extract(); d["checks"].append({"title": txt(li.div), "text": t})
    return d
def helps(s):
    d = {"title": heading(s.h2), "text": paras(s.select(".help-hd .svs-p")), "items": []}; cta(d, s.select_one(".help-hd a.cta"))
    for a in s.select(".hp"):
        i = a.select_one(".hp-i"); ic = icon(i.i); i.extract(); d["items"].append({"icon": ic, "title": txt(a.h3), "text": txt(a.p)})
    return d
def revs(s): return {"title": heading(s.h2) if s.h2 else "", "page": "yes" if "rv-page" in s["class"] else ""}
def faq(s):
    d = {"title": heading(s.h2), "mark": ""}
    if s.select_one(".fq-mark"): d["mark"] = img(s.select_one(".fq-mark img")); cta(d, s.select_one(".fq-cta a"))
    return d
def casehero(s):
    d = {"title": heading(s.h1), "heading": heading(s.select_one(".cso h2")), "text": paras(s.select(".cso-r > p"))}; cta(d, s.select_one(".csh-cta a")); return d
def video(s):
    im = s.select_one(".vt-media img"); q2 = s.select_one(".vt-d")
    return {"embed": s.select_one("#vtBox")["data-embed"], "still": img(im), "still_pos": pos(im), "line": txt(s.select_one(".vt-q > span")), "line2": txt(q2.span) if q2 else "", "play_label": s.select_one(".vt-play")["aria-label"], "button": txt(s.select_one(".vt-go .cta-t"))}
def rvhead(s):
    d = {"title": heading(s.h1), "text": txt(s.select_one(".rvh-txt")), "numbers": numbers(s.select_one(".rvh-bar"))}; cta(d, s.select_one(".hd-cta a")); return d
def blog(s):
    d = {"title": heading(s.h1), "text": txt(s.select_one(".blg-txt > p")), "numbers": numbers(s.select_one(".blg-bar")), "posts": []}; cta(d, s.select_one(".hd-cta a"))
    for a in s.select("article"):
        im = a.img; m = a.select(".bc-meta span")
        d["posts"].append({"title": txt(a.h3), "topic": txt(m[0]), "mins": re.match(r"\d+", txt(m[1])).group(0), "link": link(a.a["href"]), "photo": img(im), "photo_pos": pos(im), "icon": icon(a.select_one(".bc-i i"))})
    return d
def works(s):
    d = {"title": heading(s.h1), "text": txt(s.select_one(".blg-txt > p")), "note": txt(s.select_one(".note"))}; cta(d, s.select_one(".hd-cta a")); return d
def lghead(s): return {"title": heading(s.h1), "text": txt(s.select_one(".rvh-txt")), "date": txt(s.select_one(".lg-d"))}
def lgbody(s): return {"label": s["aria-label"], "rows": [{"title": txt(r.h2), "body": re.sub(r'href="([\w-]+)\.html"', r'href="/\1/"', html(r.select_one(".lg-t")))} for r in s.select(".lg-r")]}
def person(f): return {"name": txt(f.b), "role": txt(f.figcaption.span), "text": txt(f.blockquote)}
def crquote(s): return {"photo": img(s.img), **person(s)}
def loclist(s): return {"title": heading(s.h2), "places": [{"name": "".join(r.h3.find_all(string=True, recursive=False)).strip(), "small": txt(r.small), "text": txt(r.p), "link_text": txt(r.a), "link_url": link(r.a["href"]) if r.a else ""} for r in s.select(".loc-r")]}
def crtext(s): p = s.select("p"); return {"title": heading(s.h2), "text": paras(p[:-1]), "big": txt(p[-1]), "photo": img(s.img)}
def crnext(s): d = {"title": heading(s.h2), "text": paras(s.select(".wrap > p"))}; cta(d, s.select_one("a.cta")); return d
def crform(s): return {"title": heading(s.h2), "text": paras(s.select(".cr-in > div:first-child > p")), "areas": "\n".join(txt(o) for o in s.select("option")[1:]), "button": txt(s.select_one("button .cta-t")), "done_title": txt(s.select_one("#crDone h3")), "done_text": txt(s.select_one("#crDone p"))}
MAP = [("loc", "loc-list", loclist), ("cr-ceo", "cr-quote", crquote), ("cr-std", "cr-text", crtext), ("cr-say", "cr-team", lambda s: {"title": heading(s.h2), "items": [person(f) for f in s.select("figure")]}), ("cr-next", "cr-next", crnext), ("cr-join", "cr-form", crform),
       ("hero", "home-hero", hero), ("pain", "home-problems", problems), ("meth", "home-method", method), ("cases", "home-cases", lambda s: {"title": heading(s.h2), "note": txt(s.select_one(".note"))}),
       ("svk-sec", "home-services", None), ("book", "booking", booking), ("help", "svc-help", helps), ("rvw", "reviews", revs), ("faq", "faq", faq), ("vt", "case-video", video), ("wks-list", "case-list", works), ("blg", "blog-list", blog), ("lgl", "legal-body", lgbody)]
def section(s, page):
    c = s["class"]
    if "svh" in c: return ("case-hero", casehero(s)) if page.startswith("case-") else ("svc-hero", svchero(s))
    if "rvh" in c: return ("legal-head", lghead(s)) if s.select_one("#lg-title") else ("review-head", rvhead(s))
    for k, w, f in MAP:
        if k in c:
            if f: return w, f(s)
            d = {"title": heading(s.h2)}; cta(d, s.select_one(".svk-cta a")); return w, d
    raise SystemExit("unknown section " + str(c))

out = {"pages": [], "reviews": [], "alt": ALT}
home = load("index"); lst = load("case-studies")
svcard = {}
for i, a in enumerate(home.select(".svk")):
    im = a.img; svcard[a.select_one(".svk-t a")["href"][:-5]] = {"home": "1", "card": img(im), "card_pos": pos(im), "question": txt(a.select_one(".svk-q")), "text": txt(a.select_one(".svk-p"))}
cases = {}
for a, b in zip(home.select(".cs"), lst.select("article.bc")):
    k = a["data-href"][:-5]; m = re.match(r"(.+): (\$[\d,]+) in revenue from a (\$[\d,]+) ad spend", a["aria-label"]); assert b.a["href"][:-5] == k
    cases[k] = {"name": m[1], "revenue": m[2], "spend": m[3], "revenue_short": txt(a.em), "spend_short": txt(b.select_one(".cc-sp b")), "roas": txt(a.select_one(".cs-meta b")), "card": img(a.img), "card_pos": pos(a.img), "list": img(b.img), "list_pos": pos(b.img)}
for f in home.select("#qTrack .q"):
    b = f.button; out["reviews"].append({"name": txt(f.b), "role": txt(f.select_one(".q-who span")), "quote": txt(f.blockquote), "photo": img(f.img), "google": "1" if f.select_one(".q-g") else "", "video": b["data-video"], "tall": "1" if b.has_attr("data-tall") else ""})
for i, n in enumerate(ORDER):
    s = load(n); g = lambda **k: (s.find("meta", attrs=k) or {}).get("content", "")
    can = s.find("link", rel="canonical")["href"].replace("https://dentalmediacorp.com", "").strip("/")
    p = {"file": n, "path": can, "title": NAMES.get(n) or cases[n]["name"], "order": i, "template": "", "seo": {"title": s.title.text.strip(), "desc": g(name="description"), "og_title": g(property="og:title"), "og_desc": g(property="og:description")}, "schema": "", "acf": {}, "faqs": [], "blocks": []}
    ld = s.find("script", type="application/ld+json")
    if ld:
        graph = [x for x in json.loads(ld.text)["@graph"] if x["@type"] != "FAQPage"]
        p["schema"] = json.dumps(graph, ensure_ascii=False, indent=2)
    if n in cases:
        h = s.select_one(".svb-img img"); dl = {txt(x.dt): txt(x.dd) for x in s.select(".cso-m > div")}
        c = cases[n]; c.update(photo=img(h), photo_pos=pos(h, "--pos"), photo_pos_m=pos(h, "--pos-m"), service=dl["Service"], spend_note=dl["Ad spend"].replace(c["spend"], "").strip(), show_rate=dl.get("Show rate", ""))
        p["acf"] = c; p["template"] = "case"
    elif s.select_one("#svc-title"): p["acf"] = svcard.get(n, {"home": "", "card": "", "card_pos": "", "question": "", "text": ""}); p["template"] = "service"
    for q in s.select(".fq"): p["faqs"].append({"q": txt(q.select_one(".fq-t")), "a": re.sub(r'href="([\w-]+)\.html"', r'href="/\1/"', html(q.select_one(".fq-in")))})
    divs = 0
    for el in s.main.find_all(True, recursive=False):
        if el.name == "div":
            divs += 1
            if not el.has_attr("hidden") and p["blocks"]: p["blocks"][-1]["set"]["glow"] = "mint" if divs % 2 else "pink"
        elif not el.has_attr("hidden"):
            w, d = section(el, n); d["glow"] = ""; p["blocks"].append({"type": w, "set": d})
    out["pages"].append(p)

# the blog's articles: articles/*.md, linked to their card on the blog page by "card"; as blocks, so they open in the block editor
def inl(s): return re.sub(r"\[([^\]]+)\]\(([^)]+)\)", r'<a href="\2">\1</a>', re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", re.sub(r'(^|[\s(])"', "\\1\u0001", s).replace("&", "&amp;").replace("'", "\u2019").replace("\u0001", "\u201c").replace('"', "\u201d")))
def article(f):
    top, body = open(f, encoding="utf8").read().split("\n\n", 1); a = dict(l.split(": ", 1) for l in top.splitlines()); o = []
    for x in body.strip().split("\n\n"):
        if x.startswith("## "): o.append(f'<!-- wp:heading -->\n<h2 class="wp-block-heading">{inl(x[3:])}</h2>\n<!-- /wp:heading -->')
        elif x.startswith("- "): o.append('<!-- wp:list -->\n<ul class="wp-block-list">' + "\n".join(f"<!-- wp:list-item -->\n<li>{inl(l[2:])}</li>\n<!-- /wp:list-item -->" for l in x.splitlines()) + "</ul>\n<!-- /wp:list -->")
        else: o.append(f"<!-- wp:paragraph -->\n<p>{inl(x)}</p>\n<!-- /wp:paragraph -->")
    c = next(c for p in out["pages"] if p["file"] == "blog" for c in p["blocks"][0]["set"]["posts"] if c["link"] == "#" + a["card"])
    return {"card": a["card"], "slug": a["slug"], "title": c["title"], "topic": c["topic"].replace("&amp;", "&"), "photo": c["photo"], "desc": a["desc"], "seo": a["seo"] + " | Dental Media Corp", "body": "\n\n".join(o)}
out["posts"] = [article(os.path.join(HERE, "articles", f)) for f in sorted(os.listdir(os.path.join(HERE, "articles")))]

# everything about cookies and outside services that changes because the theme carries its own fonts, icons and scripts
for p in out["pages"]:
    if p["file"] == "privacy-policy":
        for r in p["blocks"][1]["set"]["rows"]:
            old = "Our fonts, icons and page scripts load from Google Fonts, Fontshare, Cloudflare and unpkg. Videos play through YouTube, and only load when you press play. These companies receive your IP address when your browser loads something from them."
            if old in r["body"]:
                r["body"] = r["body"].replace(old, "Videos play through YouTube or Google Drive, and only load when you press play. Our booking calendar reads its open times from LeadConnector. These companies receive your IP address when your browser loads something from them."); break
        else: raise SystemExit("privacy text not found")

# partials: the calendar and the dashboards band keep their markup, with the editable words as tokens
def raw(el): return re.sub(r">\s+<", "><", re.sub(r"\s+", " ", str(el)))
bk = load("index").select_one("section.book"); dc = bk.select_one(".dc").extract()
b = bk.select_one("#bk"); b["data-calendar"] = "{{@calendar}}"; b["data-book-endpoint"] = "{{book_url}}"
b.select_one(".bk-title").string = "{{call}}"; b.select_one(".bk-desc").string = "{{desc}}"; b.select_one(".bk-logo img")["src"] = "{{logo}}"
li = b.select_one(".bk-meta li"); li.i.insert_after("{{length}}"); [x.extract() for x in list(li.children) if isinstance(x, NavigableString) and "45" in x]
bk.select_one("#ct-title").string = "{{hr title}}"
for k, i in (("book", 1), ("rep", 2)):
    p = dc.select_one("#dc-" + k); (p.h2 or p.h3).string = "{{h d%d_title}}" % i; p.select_one(".dc-lead").string = "{{d%d_text}}" % i; a = p.a
    a["href"] = "{{url d%db_url}}" % i; a.select_one(".cta-t").string = "{{d%db_text}}" % i
    for n, x in zip(p.select(".dc-node"), "ab"): n.b.string = "{{d%d_%s}}" % (i, x)
    for sel, key, size in ((".dc-lapw", "laptop", "(min-width: 900px) 60vw, 100vw"), (".dc-phw", "phone", "(min-width: 900px) 240px, 34vw")):
        im = dc.select_one(f'{sel} img[data-k="{k}"]'); on = ' class="on"' if "on" in im.get("class", []) else ""
        im.replace_with('{{img d%d_%s|%s|lazy%s|data-k="%s"%s}}' % (i, key, size, " deco" if not im.get("alt") else "", k, on))
    box = dc.select_one(f'.dc-notes[data-k="{k}"]'); box.clear(); box.append("{{NOTES%d}}" % i)
h = raw(bk).replace('<div class="wrap ct" id="contact">', "{{#dash}}" + raw(dc) + '{{/dash}}<div class="wrap ct" id="contact">')
for i in (1, 2):
    pk = "{{#_first}}%s{{/_first}}" % (" pk" if i == 1 else "")
    h = h.replace("{{NOTES%d}}" % i, '{{#d%d_notes}}<div class="dc-note n{{_i}}%s" style="--i:{{_0}}"><span class="dc-ni"><i class="{{icon icon}}"></i></span><span><b>{{title}}</b><small>{{text}}</small></span></div>{{/d%d_notes}}' % (i, pk if i == 1 else "", i))
h = h.replace("viewbox=", "viewBox=").replace("preserveaspectratio=", "preserveAspectRatio=").replace("pathlength=", "pathLength=").replace("&quot;", '"')
open(f"{T}/sections/booking.html", "w", encoding="utf8", newline="\n").write(h)

# pictures
USED |= {"assets/dmc-mark.png", "assets/img/v11/mark-pre.webp"}
tot = [0, 0]
for src in sorted(USED):
    a, b_ = os.path.join(ROOT, src), os.path.join(T, src); os.makedirs(os.path.dirname(b_), exist_ok=True); im = Image.open(a)
    if src.endswith("mark-pre.webp"): im.convert("RGB").resize((1600, 900), Image.LANCZOS).save(b_, "WEBP", quality=62, method=6)
    elif im.width > 2560: im.resize((2560, round(im.height * 2560 / im.width)), Image.LANCZOS).save(b_, "WEBP", quality=84, method=6)
    else: shutil.copy(a, b_)
    tot[0] += os.path.getsize(a); tot[1] += os.path.getsize(b_)
os.makedirs(f"{T}/data", exist_ok=True)
json.dump(out, open(f"{T}/data/content.json", "w", encoding="utf8", newline="\n"), ensure_ascii=False, indent=1)
# what a block shows when it is first dropped on a page: its first use on the site
first = {}
for p in out["pages"]:
    for b in p["blocks"]: first.setdefault(b["type"], b["set"])
json.dump(first, open(f"{T}/data/defaults.json", "w", encoding="utf8", newline="\n"), ensure_ascii=False, separators=(",", ":"))
print(len(out["pages"]), "pages", sum(len(p["blocks"]) for p in out["pages"]), "blocks", len(out["reviews"]), "reviews", len(USED), "pictures", [t // 1024 for t in tot], "KB")
print("no alt:", [u for u in USED if u not in ALT])
