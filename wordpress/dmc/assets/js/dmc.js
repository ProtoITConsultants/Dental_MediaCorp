(() => {
const root = document.documentElement,
pre = document.getElementById("pre"),
edge = document.getElementById("preEdge");
if (!pre || document.getElementById("hero")) return;
if (!root.classList.contains("is-pre")) return void (pre.remove(), edge && edge.remove());
const G = window.gsap;
if (G) G.globalTimeline.pause(); // the page's entrances wait for the wipe
const stop = (e) => (e.preventDefault(), e.stopImmediatePropagation());
const keys = (e) => [" ", "ArrowDown", "ArrowUp", "PageDown", "PageUp", "Home", "End"].includes(e.key) && stop(e);
addEventListener("wheel", stop, { passive: false, capture: true });
addEventListener("touchmove", stop, { passive: false, capture: true });
addEventListener("keydown", keys, { capture: true });
const inOut = "cubic-bezier(0.87, 0, 0.13, 1)"; // expo.inOut
pre.querySelector(".pre-obj").animate([{ transform: "scale(1.15)" }, { transform: "scale(1)" }], { duration: 2600, easing: "cubic-bezier(0.25, 0.46, 0.45, 0.94)", fill: "both" });
const t0 = performance.now();
window.__preWait().then(() => {
setTimeout(() => {
pre.querySelector(".pre-b").animate([{ transform: "none", opacity: 1 }, { transform: "translateY(-40%)", opacity: 0 }], { duration: 500, easing: "cubic-bezier(0.55, 0.06, 0.68, 0.19)", fill: "forwards" });
setTimeout(() => {
const z = parseFloat(getComputedStyle(root).zoom) || 1;
pre.animate([{ clipPath: "inset(0 0 0% 0)" }, { clipPath: "inset(0 0 100% 0)" }], { duration: 1100, easing: inOut, fill: "forwards" });
edge.style.opacity = "1";
edge.animate([{ transform: "translateY(0)" }, { transform: `translateY(${-innerHeight / z}px)` }], { duration: 1100, easing: inOut, fill: "forwards" });
}, 200);
setTimeout(() => G && G.globalTimeline.resume(), 750);
setTimeout(() => {
root.classList.remove("is-pre");
pre.remove();
edge.remove();
removeEventListener("wheel", stop, { capture: true });
removeEventListener("touchmove", stop, { capture: true });
removeEventListener("keydown", keys, { capture: true });
if (window.ScrollTrigger) ScrollTrigger.refresh();
}, 1350);
}, Math.max(0, 600 - (performance.now() - t0)));
});
})();
(() => {
const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
const fine = matchMedia("(hover: hover) and (pointer: fine)").matches;
const hasG = !!(window.gsap && window.ScrollTrigger);
if (hasG) gsap.registerPlugin(ScrollTrigger);
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const root = document.documentElement;
const motion = hasG && !reduce;
let lenis = null;
if (!reduce && window.Lenis) {
lenis = new Lenis({ lerp: 0.08, wheelMultiplier: 0.8 }); // a touch calmer on the wheel
if (hasG) {
lenis.on("scroll", ScrollTrigger.update);
gsap.ticker.add((t) => lenis.raf(t * 1000));
gsap.ticker.lagSmoothing(0);
} else {
const raf = (t) => {
lenis.raf(t);
requestAnimationFrame(raf);
};
requestAnimationFrame(raf);
}
}
const lock = (on) => {
if (lenis) on ? lenis.stop() : lenis.start();
else root.style.overflow = on ? "hidden" : "";
};
const isHome = !!$("#hero");
const goTo = (t) => {
if (hasG) gsap.getTweensOf(t).forEach((tw) => tw.progress(1));
if (lenis) lenis.scrollTo(t, { duration: 1.4, offset: isHome && t.id !== "contact" ? 0 : -90 });
else t.scrollIntoView({ behavior: reduce ? "auto" : "smooth" });
};
$$('a[href^="#"]').forEach((a) =>
a.addEventListener("click", (e) => {
const id = a.getAttribute("href");
const t = id.length > 1 && $(id);
if (!t) return;
e.preventDefault();
if (document.activeElement) document.activeElement.blur();
if (mOpen) closeMnav(() => goTo(t));
else goTo(t);
}),
);
if ($(".cs")) {
const fit = () =>
$$(".cs").forEach((c) => {
const h = $("h3", c);
if (!h) return;
const rg = document.createRange();
rg.selectNodeContents(h);
const tops = new Set([...rg.getClientRects()].map((r) => Math.round(r.top)));
const lh = parseFloat(getComputedStyle(h).lineHeight) || 30;
c.style.setProperty("--nm", (Math.max(1, tops.size) * lh * 0.72).toFixed(1) + "px");
});
fit();
addEventListener("resize", fit);
document.fonts && document.fonts.ready.then(fit);
}
const top = $("#top");
const stuck = () => top.classList.toggle("is-stuck", scrollY > 30);
addEventListener("scroll", stuck, { passive: true });
stuck();
const mnav = $("#mnav"),
burger = $(".burger");
let mOpen = false;
function openMnav() {
mOpen = true;
mnav.hidden = false;
mnav.classList.add("open");
burger.setAttribute("aria-expanded", "true");
lock(true);
if (motion) {
gsap.fromTo(mnav, { clipPath: "circle(0% at 92% 5%)" }, { clipPath: "circle(150% at 92% 5%)", duration: 0.9, ease: "expo.inOut" });
gsap.from($$(".mnav-cap, .mnav-list li, .mnav-rule, .mnav-foot", mnav), { y: 26, opacity: 0, duration: 0.7, ease: "power3.out", stagger: 0.035, delay: 0.25 });
}
$(".mnav-x").focus();
}
function closeMnav(then) {
const done = () => {
mOpen = false;
mnav.hidden = true;
mnav.classList.remove("open");
burger.setAttribute("aria-expanded", "false");
lock(false);
if (then) then();
else burger.focus();
};
if (motion) gsap.to(mnav, { clipPath: "circle(0% at 92% 5%)", duration: 0.6, ease: "expo.in", onComplete: done });
else done();
}
burger.addEventListener("click", openMnav);
$(".mnav-x").addEventListener("click", () => closeMnav());
if ($(".mnav-tg")) {
const tg = $(".mnav-tg"),
sub = $("#mnSub");
tg.addEventListener("click", () => {
const open = tg.getAttribute("aria-expanded") !== "true";
tg.setAttribute("aria-expanded", open);
tg.setAttribute("aria-label", (open ? "Hide" : "Show") + " Dental Marketing treatments");
sub.hidden = !open;
if (open && motion) gsap.fromTo($$("li", sub), { y: 10, opacity: 0 }, { y: 0, opacity: 1, duration: 0.45, ease: "power3.out", stagger: 0.04, clearProps: "transform,opacity" });
});
}
addEventListener("keydown", (e) => e.key === "Escape" && mOpen && closeMnav());
if (isHome) {
const float = motion && gsap.to(".h-obj-in", { y: -14, duration: 4.2, ease: "sine.inOut", yoyo: true, repeat: -1, paused: true });
const heroIn = (held) => {
const tl = gsap.timeline();
if (!held) tl.from(".h-obj img", { yPercent: 30, scale: 0.88, opacity: 0, filter: "blur(16px)", duration: 1.9, ease: "expo.out", clearProps: "filter" }, 0);
tl.add(() => float.play(), 0.6)
.from("#hero-title .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.15)
.from(".nav > *", { y: -16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.07 }, 0.25)
.from(".h-sub", { y: 18, opacity: 0, duration: 1, ease: "power3.out" }, 0.45)
.from(".h-side .cta", { y: 18, opacity: 0, duration: 1, ease: "power3.out" }, 0.55)
.from([".h-badges li", ".h-stat"], { y: 34, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.09 }, 0.75)
.from(".q-track > .q:nth-child(-n+6)", { x: 260, opacity: 0, duration: 1.4, ease: "expo.out", stagger: 0.07 }, 0.85);
return tl;
};
const pre = $("#pre");
if (motion && root.classList.contains("is-pre")) {
lock(true);
gsap.from(".pre-obj", { scale: 1.15, duration: 2.6, ease: "power2.out" });
window.__preWait().then(() => {
gsap
.timeline({
onComplete: () => {
root.classList.remove("is-pre");
pre.remove();
$("#preEdge").remove();
lock(false);
ScrollTrigger.refresh();
},
})
.to(".pre-b", { yPercent: -40, opacity: 0, duration: 0.5, ease: "power2.in" })
.to(pre, { clipPath: "inset(0 0 100% 0)", duration: 1.1, ease: "expo.inOut" }, 0.2)
.set("#preEdge", { opacity: 1 }, 0.2)
.to("#preEdge", { y: -innerHeight / (parseFloat(getComputedStyle(root).zoom) || 1), duration: 1.1, ease: "expo.inOut" }, 0.2)
.add(heroIn(innerWidth >= 1200), 0.75);
});
} else {
root.classList.remove("is-pre");
if (pre) pre.remove();
if (motion) heroIn();
}
if (motion) {
gsap.to(".h-obj-in", { yPercent: 14, ease: "none", scrollTrigger: { trigger: ".hero", start: "top top", end: "bottom top", scrub: true } });
if (fine) {
const ox = gsap.quickTo(".h-obj img", "x", { duration: 1.4, ease: "power3" }),
orot = gsap.quickTo(".h-obj img", "rotation", { duration: 1.6, ease: "power3" });
$(".hero").addEventListener("mousemove", (e) => {
const k = e.clientX / innerWidth - 0.5;
ox(k * 28);
orot(k * 1.5);
});
}
}
}
if ($("#mx")) {
const mx = $("#mx");
if (mx) {
const tabs = $$(".mx-t", mx),
panes = $$(".mx-pane", mx),
cards = $$(".vz", mx),
still = matchMedia("(prefers-reduced-motion: reduce)").matches;
let cur = 0;
const show = (i) => {
cur = (i + tabs.length) % tabs.length;
tabs.forEach((t, k) => {
t.classList.remove("on");
t.setAttribute("aria-selected", k === cur ? "true" : "false");
t.tabIndex = k === cur ? 0 : -1;
});
panes.forEach((pn, k) => {
const on = k === cur;
pn.classList.toggle("on", on);
pn.toggleAttribute("aria-hidden", !on);
$$("a", pn).forEach((a) => (a.tabIndex = on ? 0 : -1));
});
cards.forEach((c, k) => {
c.classList.toggle("on", k === cur);
c.classList.remove("play");
});
void mx.offsetWidth; // restart the line and the card's story
tabs[cur].classList.add("on");
cards[cur].classList.add("play");
};
tabs.forEach((t, k) => {
const go = () => k !== cur && show(k);
t.addEventListener("mouseenter", go);
t.addEventListener("click", go);
t.addEventListener("focus", go);
t.addEventListener("keydown", (e) => {
if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
e.preventDefault();
show(cur + (e.key === "ArrowRight" ? 1 : -1));
tabs[cur].focus();
});
$(".mx-n i", t).addEventListener("animationend", () => k === cur && show(cur + 1));
});
const bar = $(".mx-bar", mx); // only the labels hold it; the panel below never does (user)
bar.addEventListener("pointerenter", (e) => e.pointerType === "mouse" && mx.classList.add("hold"));
bar.addEventListener("pointerleave", () => mx.classList.remove("hold"));
mx.classList.add("off");
let seen = false;
new IntersectionObserver(
(en) => {
const vis = en[0].isIntersecting;
mx.classList.toggle("off", !vis);
if (vis && !seen) {
seen = true;
show(cur); // the first card tells its story when it is actually seen
}
},
{ threshold: 0.3 }
).observe(mx);
}
}
if ($(".dc-p")) {
const DWELL = 8000;
const p = $(".dc-p"),
keys = $$(".dc-pane").map((pn) => pn.id.slice(3));
if (p && keys.length) {
let cur = 0,
timer = 0;
const show = (i) => {
cur = i;
const k = keys[i];
$$(".dc-pane").forEach((pn) => {
const on = pn.id === "dc-" + k;
pn.classList.toggle("on", on);
pn.toggleAttribute("aria-hidden", !on);
$$("a", pn).forEach((a) => (a.tabIndex = on ? 0 : -1));
});
$$(".dc-media img").forEach((im) => im.classList.toggle("on", im.dataset.k === k));
const row = $("#dc-" + k + " .dc-flow");
[...$$(".dc-notes, .dc-ring"), row].forEach((n) => n.classList.remove("play"));
void p.offsetWidth; // restart the transitions
$$(`.dc-notes[data-k="${k}"], .dc-ring[data-k="${k}"]`).forEach((n) => n.classList.add("play"));
row.classList.add("play");
clearTimeout(timer);
timer = setTimeout(() => show((i + 1) % keys.length), DWELL);
};
new IntersectionObserver(
(en) => {
if (en[0].isIntersecting) show(cur);
else clearTimeout(timer);
},
{ threshold: 0.35 }
).observe(p);
}
}
if ($("#pn")) {
const pn = $("#pn");
if (pn) {
const card = $(".pn-card", pn),
sl = $$(".pn-s", pn),
dots = $$(".pn-dot", pn),
auto = !matchMedia("(prefers-reduced-motion: reduce)").matches;
let cur = 0,
timer = 0,
hold = false,
seen = false;
const plan = () => {
clearTimeout(timer);
if (auto && seen && !hold) timer = setTimeout(() => go(cur + 1), 10000); // long enough to read three lines
};
const go = (i) => {
cur = (i + sl.length) % sl.length;
sl.forEach((s, k) => {
s.classList.toggle("on", k === cur);
s.setAttribute("aria-hidden", k === cur ? "false" : "true");
});
dots.forEach((d, k) => (k === cur ? d.setAttribute("aria-current", "true") : d.removeAttribute("aria-current")));
plan();
};
$("#pnPrev").addEventListener("click", () => go(cur - 1));
$("#pnNext").addEventListener("click", () => go(cur + 1));
dots.forEach((d, k) => d.addEventListener("click", () => go(k)));
pn.addEventListener("pointerenter", () => ((hold = true), plan()));
pn.addEventListener("pointerleave", () => ((hold = false), plan()));
pn.addEventListener("focusin", () => ((hold = true), plan()));
pn.addEventListener("focusout", () => ((hold = false), plan()));
new IntersectionObserver(([e]) => ((seen = e.isIntersecting), plan()), { threshold: 0.4 }).observe(pn);
const cut = () => {
const tile = $(".pn-i", card),
W = card.offsetWidth,
H = card.offsetHeight,
R = parseFloat(getComputedStyle(card, "::before").borderTopLeftRadius) || 28,
r = Math.min(R, 22),
tw = tile.offsetWidth + 10,
th = tile.offsetHeight + 10;
card.style.setProperty("--cut", `path("M${R},0 H${W - R} A${R},${R} 0 0 1 ${W},${R} V${H - R} A${R},${R} 0 0 1 ${W - R},${H} H${tw + r} A${r},${r} 0 0 1 ${tw},${H - r} V${H - th + r} A${r},${r} 0 0 0 ${tw - r},${H - th} H${r} A${r},${r} 0 0 1 0,${H - th - r} V${R} A${R},${R} 0 0 1 ${R},0 Z")`);
};
cut();
if (window.ResizeObserver) new ResizeObserver(cut).observe(card);
}
}
if ($("#vGrid")) {
const grid = $("#vGrid");
if (grid) {
const cards = $$(".svk", grid);
cards.forEach((c) =>
c.addEventListener("click", (e) => {
if (e.target.closest("a")) return;
location.href = $(".svk-t a", c).href;
}),
);
}
}
if ($("#cRow")) {
const row = $("#cRow"),
prev = $("#cPrev"),
next = $("#cNext");
const stepW = () => $(".cs", row).offsetWidth + 22;
const sync = () => {
prev.disabled = row.scrollLeft < 4;
next.disabled = row.scrollLeft > row.scrollWidth - row.clientWidth - 4;
};
row.addEventListener("scroll", sync, { passive: true });
addEventListener("resize", sync);
sync();
prev.addEventListener("click", () => row.scrollBy({ left: -stepW(), behavior: "smooth" }));
next.addEventListener("click", () => row.scrollBy({ left: stepW(), behavior: "smooth" }));
row.addEventListener("keydown", (e) => {
if (e.key === "ArrowRight") (e.preventDefault(), next.click());
if (e.key === "ArrowLeft") (e.preventDefault(), prev.click());
});
let down = null,
moved = false;
row.addEventListener("pointerdown", (e) => {
if (e.pointerType !== "mouse") return;
down = { x: e.clientX, s: row.scrollLeft };
moved = false;
});
addEventListener("pointermove", (e) => {
if (!down) return;
const dx = e.clientX - down.x;
if (!moved && Math.abs(dx) > 5) {
moved = true;
row.classList.add("drag");
}
if (moved) row.scrollLeft = down.s - dx;
});
addEventListener("pointerup", () => {
if (!down) return;
down = null;
if (moved) {
row.classList.remove("drag");
const w = stepW();
row.scrollTo({ left: Math.round(row.scrollLeft / w) * w, behavior: "smooth" });
}
});
row.addEventListener("click", (e) => moved && e.preventDefault(), true);
const openCase = (c, e) => (e.ctrlKey || e.metaKey ? open(c.dataset.href, "_blank") : (location.href = c.dataset.href));
$$(".cs[data-href]", row).forEach((c) => {
c.addEventListener("click", (e) => !moved && !e.defaultPrevented && openCase(c, e));
c.addEventListener("keydown", (e) => e.key === "Enter" && openCase(c, e));
});
}
if ($(".svb-tab")) {
const box = $("#svb"),
tab = $(".svb-tab");
const cut = () => {
const W = box.offsetWidth,
H = box.offsetHeight,
R = parseFloat(getComputedStyle(box).borderTopLeftRadius) || 28,
r = R, // the notch's curves match the card's corners (user request)
g = 10,
tw = tab.offsetWidth + g,
th = tab.offsetHeight + g;
box.style.clipPath = `path("M${tw + r},0 H${W - R} A${R},${R} 0 0 1 ${W},${R} V${H - R} A${R},${R} 0 0 1 ${W - R},${H} H${R} A${R},${R} 0 0 1 0,${H - R} V${th + r} A${r},${r} 0 0 1 ${r},${th} H${tw - r} A${r},${r} 0 0 0 ${tw},${th - r} V${r} A${r},${r} 0 0 1 ${tw + r},0 Z")`;
};
cut();
new ResizeObserver(cut).observe(box);
}
if ($(".csh-tab")) {
const box = $("#svb"),
tab = $(".csh-tab");
const cut = () => {
if (getComputedStyle(tab).position !== "absolute") return void (box.style.clipPath = "");
const W = box.offsetWidth,
H = box.offsetHeight,
R = parseFloat(getComputedStyle(box).borderTopLeftRadius) || 28,
r = R,
g = 10,
tw = tab.offsetWidth + g,
th = Math.max(2 * r, tab.offsetHeight + g - box.offsetTop);
box.style.clipPath = `path("M${R},0 H${W - tw - r} A${r},${r} 0 0 1 ${W - tw},${r} V${th - r} A${r},${r} 0 0 0 ${W - tw + r},${th} H${W - R} A${R},${R} 0 0 1 ${W},${th + R} V${H - R} A${R},${R} 0 0 1 ${W - R},${H} H${R} A${R},${R} 0 0 1 0,${H - R} V${R} A${R},${R} 0 0 1 ${R},0 Z")`;
};
cut();
new ResizeObserver(cut).observe(box);
new ResizeObserver(cut).observe(tab);
document.fonts && document.fonts.ready.then(cut);
}
if ($("#vtBox")) {
const box = $("#vtBox"),
tab = $(".vt-tab"),
sec = box.closest(".vt");
const cut = () => {
if (sec.classList.contains("is-on") || getComputedStyle(tab).position !== "absolute") return void (box.style.clipPath = "");
const W = box.offsetWidth,
H = box.offsetHeight,
R = parseFloat(getComputedStyle(box).borderTopLeftRadius) || 28,
r = R,
g = Math.round(12 / (parseFloat(getComputedStyle(document.documentElement).zoom) || 1)),
tw = tab.offsetWidth + g,
th = tab.offsetHeight + g,
p = Math.min(tab.offsetHeight / 2 + g, th - r); // concentric with the pill: the gap stays g all the way round
box.style.clipPath = `path("M${R},0 H${W - R} A${R},${R} 0 0 1 ${W},${R} V${H - th - r} A${r},${r} 0 0 1 ${W - r},${H - th} H${W - tw + p} A${p},${p} 0 0 0 ${W - tw},${H - th + p} V${H - r} A${r},${r} 0 0 1 ${W - tw - r},${H} H${R} A${R},${R} 0 0 1 0,${H - R} V${R} A${R},${R} 0 0 1 ${R},0 Z")`;
};
cut();
new ResizeObserver(cut).observe(box);
new ResizeObserver(cut).observe(tab);
const go = $(".vt-go"),
media = $(".vt-media", box),
still = $("img", media),
x = $(".vt-x", box);
let frame = null;
const play = () => {
if (frame) return;
sec.classList.add("is-on");
cut();
x.tabIndex = 0;
const z = parseFloat(getComputedStyle(root).zoom) || 1;
const to = Math.max(box.offsetHeight, Math.min((box.offsetWidth * 9) / 16, (innerHeight * 0.86) / z));
if (motion) gsap.to(box, { height: to, duration: 0.9, ease: "expo.inOut" });
else box.style.height = to + "px";
frame = document.createElement("iframe");
frame.src = box.dataset.embed;
frame.allow = "autoplay; fullscreen; encrypted-media; picture-in-picture";
frame.allowFullscreen = true;
frame.referrerPolicy = "strict-origin-when-cross-origin";
frame.title = "Client video";
media.appendChild(frame);
still.style.opacity = "0";
x.focus({ preventScroll: true });
};
const stop = () => {
if (!frame) return;
frame.remove();
frame = null;
still.style.opacity = "";
sec.classList.remove("is-on");
x.tabIndex = -1;
const cur = box.style.height;
box.style.height = "";
const hh = box.offsetHeight;
box.style.height = cur;
if (motion) gsap.to(box, { height: hh, duration: 0.9, ease: "expo.inOut", clearProps: "height", onComplete: cut });
else box.style.height = "";
cut();
go.focus({ preventScroll: true });
};
$(".vt-play").addEventListener("click", play);
go.addEventListener("click", play);
x.addEventListener("click", stop);
addEventListener("keydown", (e) => e.key === "Escape" && stop());
}
const fitQ = () => {
const z = parseFloat(getComputedStyle(root).zoom) || 1;
root.style.setProperty("--qs", innerWidth >= 1200 ? (innerWidth / 1920 / z).toFixed(4) : "1");
};
fitQ();
addEventListener("resize", fitQ);
if (isHome) {
const fitSub = () => {
const sub = $(".h-sub"),
ref = $('.menu > a[href*="/case-studies"]');
if (!sub || !ref || innerWidth < 1200) return sub && sub.style.removeProperty("--sub-w");
const z = (parseFloat(getComputedStyle(root).zoom) || 1) * (parseFloat(getComputedStyle(sub).zoom) || 1); // the root and the subline's own zoom (wide screens)
sub.style.setProperty("--sub-w", Math.round((ref.getBoundingClientRect().right - sub.getBoundingClientRect().left) / z) + "px");
};
fitSub();
addEventListener("resize", fitSub);
}
if ($("#qRow")) {
const qRow = $("#qRow"),
track = $("#qTrack"),
items = [...track.children];
for (let k = 0; k < 3; k++)
items.forEach((n, i) => {
const c = n.cloneNode(true);
c.setAttribute("aria-hidden", "true");
c.querySelectorAll("button").forEach((btn) => (btn.tabIndex = -1));
c.querySelectorAll("pattern[id]").forEach((p) => {
const id = p.id + "c" + k + i;
c.querySelectorAll('[fill="url(#' + p.id + ')"]').forEach((r) => r.setAttribute("fill", "url(#" + id + ")"));
p.id = id;
});
track.append(c);
});
let setW = 0,
x = 0,
hover = false,
drag = null,
live = false,
hold = false;
const measure = () => (setW = track.children[items.length].offsetLeft - items[0].offsetLeft);
measure();
addEventListener("resize", measure);
const wrap = () => {
if (x <= -setW) x += setW;
if (x > 0) x -= setW;
};
const paint = () => (track.style.transform = "translate3d(" + x + "px,0,0)");
new IntersectionObserver((es) => (live = es[0].isIntersecting)).observe(qRow);
let last = performance.now();
const tick = (t) => {
const dt = Math.min(64, t - last);
last = t;
if (live && !drag && !hold && !reduce) {
x -= (hover ? 0.008 : 0.032) * dt;
wrap();
paint();
}
requestAnimationFrame(tick);
};
requestAnimationFrame(tick);
qRow.addEventListener("mouseenter", () => (hover = true));
qRow.addEventListener("mouseleave", () => (hover = false));
const vb = $("#vbox"),
vbF = $("#vboxF"),
vbX = $(".vbox-x");
let vbFrom = null;
const closeV = () => {
if (vb.hidden) return;
vb.hidden = true;
vbF.replaceChildren();
hold = false;
lock(false);
if (vbFrom) vbFrom.focus({ preventScroll: true });
};
qRow.addEventListener("click", (e) => {
const btn = e.target.closest(".q-play");
if (!btn || !btn.dataset.video) return;
const f = document.createElement("iframe");
f.src = "https://www.youtube-nocookie.com/embed/" + btn.dataset.video + "?autoplay=1&rel=0&playsinline=1";
f.title = btn.getAttribute("aria-label").replace(/^Play /, "");
f.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen";
f.allowFullscreen = true;
f.referrerPolicy = "strict-origin-when-cross-origin";
vbF.replaceChildren(f);
vb.classList.toggle("tall", "tall" in btn.dataset);
vb.hidden = false;
vbFrom = btn;
hold = true;
lock(true);
vbX.focus();
});
vbX.addEventListener("click", closeV);
vb.addEventListener("click", (e) => e.target === vb && closeV());
addEventListener("keydown", (e) => e.key === "Escape" && closeV());
qRow.addEventListener("pointerdown", (e) => {
if (e.target.closest(".q-play, video")) return;
drag = { x: e.clientX, s: x };
qRow.classList.add("drag");
qRow.setPointerCapture(e.pointerId);
});
qRow.addEventListener("pointermove", (e) => {
if (!drag) return;
x = drag.s + (e.clientX - drag.x) / (parseFloat(getComputedStyle(root).zoom) || 1); // screen px to track px, so the cards stay under the pointer
wrap();
paint();
});
const end = () => {
drag = null;
qRow.classList.remove("drag");
};
qRow.addEventListener("pointerup", end);
qRow.addEventListener("pointercancel", end);
}
if ($(".fq")) {
root.classList.add("js-fq");
const items = $$(".fq");
const setOpen = (f, on, now) => {
const a = $(".fq-a", f);
f.classList.toggle("open", on);
$(".fq-q", f).setAttribute("aria-expanded", on);
if (motion && !now)
gsap.to(a, { height: on ? "auto" : 0, duration: on ? 0.6 : 0.4, ease: on ? "expo.out" : "power3.inOut", overwrite: true, onComplete: () => ScrollTrigger.refresh() });
else a.style.height = on ? "auto" : "0px";
};
items.forEach((f) =>
$(".fq-q", f).addEventListener("click", () => {
const on = !f.classList.contains("open");
items.forEach((x) => x !== f && x.classList.contains("open") && setOpen(x, false));
setOpen(f, on);
}),
);
if (items[0]) setOpen(items[0], true, true);
}
if ($("#bk")) {
const bk = $("#bk"),
CAL = bk.dataset.calendar,
BOOK_URL = bk.dataset.bookEndpoint || "";
const daysEl = $("#bkDays"),
monthEl = $("#bkMonth"),
msgEl = $("#bkMsg"),
tzSel = $("#bkTz");
const timesEl = $("#bkTimes"),
slotsEl = $("#bkSlots"),
dayEl = $("#bkDay");
const prevBtn = $("#bkPrev"),
nextBtn = $("#bkNext"),
s1 = $("#bkS1"),
s2 = $("#bkS2"),
s3 = $("#bkS3");
const localTz =
Intl.DateTimeFormat().resolvedOptions().timeZone ||
"America/Edmonton";
const ZONES = [
[localTz, "Your time zone"],
["America/Edmonton", "Mountain Time (Calgary)"],
["America/Vancouver", "Pacific Time (Vancouver)"],
["America/Regina", "Central Time (Regina)"],
["America/Winnipeg", "Central Time (Winnipeg)"],
["America/Toronto", "Eastern Time (Toronto)"],
["America/Halifax", "Atlantic Time (Halifax)"],
["America/St_Johns", "Newfoundland Time"],
];
const MONTHS = [
"January",
"February",
"March",
"April",
"May",
"June",
"July",
"August",
"September",
"October",
"November",
"December",
];
const p2 = (n) => String(n).padStart(2, "0");
const isoToday = (tz) =>
new Intl.DateTimeFormat("en-CA", {
timeZone: tz,
year: "numeric",
month: "2-digit",
day: "2-digit",
}).format(new Date());
const clock = (tz) =>
new Intl.DateTimeFormat("en-US", {
hour: "numeric",
minute: "2-digit",
timeZone: tz,
})
.format(new Date())
.toLowerCase()
.replace(" ", "");
const dayName = (iso) => {
const [y, m, d] = iso.split("-").map(Number);
return new Date(Date.UTC(y, m - 1, d)).toLocaleDateString("en-US", {
weekday: "long",
month: "long",
day: "numeric",
year: "numeric",
timeZone: "UTC",
});
};
const slotTime = (s) => {
let h = +s.slice(11, 13);
const mi = s.slice(14, 16),
ap = h >= 12 ? "pm" : "am";
h = h % 12 || 12;
return h + ":" + mi + ap;
};
[...new Map(ZONES.map((z) => [z[0], z])).values()].forEach(
([id, name]) => {
const o = document.createElement("option");
o.value = id;
o.textContent = name + " (" + clock(id) + ")";
tzSel.append(o);
},
);
let tz = localTz,
today = isoToday(tz),
view = { y: +today.slice(0, 4), m: +today.slice(5, 7) - 1 };
const cache = {},
sel = { date: null, slot: null };
tzSel.value = tz;
const tzLabel = () => {
$("#bkTzLabel").textContent =
tzSel.options[tzSel.selectedIndex].textContent.replace(
/ \(.*\)$/,
"",
) +
" (" +
tz.replace(/_/g, " ") +
")";
};
const tzOff = (t) => {
const p = Object.fromEntries(
new Intl.DateTimeFormat("en-US", {
timeZone: tz,
hourCycle: "h23",
year: "numeric",
month: "2-digit",
day: "2-digit",
hour: "2-digit",
minute: "2-digit",
second: "2-digit",
})
.formatToParts(new Date(t))
.map((x) => [x.type, x.value]),
);
return (
Date.UTC(
+p.year,
p.month - 1,
+p.day,
+p.hour,
+p.minute,
+p.second,
) -
Math.floor(t / 1000) * 1000
);
};
async function load(y, m) {
const key = tz + "|" + y + "|" + m;
if (!cache[key]) {
const start = Date.UTC(y, m, 1) - tzOff(Date.UTC(y, m, 1)),
end = Date.UTC(y, m + 1, 1) - tzOff(Date.UTC(y, m + 1, 1)) - 1;
cache[key] = fetch(
"https://backend.leadconnectorhq.com/calendars/" +
CAL +
"/free-slots?startDate=" +
start +
"&endDate=" +
end +
"&timezone=" +
encodeURIComponent(tz),
)
.then((r) => {
if (!r.ok) throw new Error(r.status);
return r.json();
})
.then((j) => {
const pre = y + "-" + p2(m + 1) + "-",
out = {};
Object.keys(j).forEach((k) => {
if (
k.startsWith(pre) &&
j[k] &&
j[k].slots &&
j[k].slots.length
)
out[k] = j[k].slots;
});
return out;
})
.catch((e) => {
delete cache[key];
throw e;
});
}
return cache[key];
}
async function render() {
const { y, m } = view,
now = isoToday(tz);
monthEl.textContent = MONTHS[m] + " " + y;
prevBtn.disabled =
y < +now.slice(0, 4) ||
(y === +now.slice(0, 4) && m <= +now.slice(5, 7) - 1);
const first = (new Date(Date.UTC(y, m, 1)).getUTCDay() + 6) % 7,
days = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
daysEl.innerHTML =
"<span></span>".repeat(first) +
'<span class="sk"></span>'.repeat(days);
msgEl.textContent = "";
let open;
try {
open = await load(y, m);
} catch (e) {
if (view.y !== y || view.m !== m) return;
daysEl.innerHTML =
"<span></span>".repeat(first) +
Array.from(
{ length: days },
(_, i) => "<span>" + (i + 1) + "</span>",
).join("");
msgEl.innerHTML =
'We couldn’t load open times. <a href="https://api.leadconnectorhq.com/widget/bookings/dmc-calendar-intro" target="_blank" rel="noopener">Book on LeadConnector</a>';
return;
}
if (view.y !== y || view.m !== m) return;
let html = "<span></span>".repeat(first);
for (let d = 1; d <= days; d++) {
const iso = y + "-" + p2(m + 1) + "-" + p2(d),
cls = iso === now ? ' class="today"' : "";
html += open[iso]
? '<button type="button"' +
cls +
' data-d="' +
iso +
'" aria-pressed="' +
(sel.date === iso) +
'" aria-label="' +
dayName(iso) +
", " +
open[iso].length +
' times available">' +
d +
"</button>"
: "<span" + cls + ' aria-hidden="true">' + d + "</span>";
}
daysEl.innerHTML = html;
if (!Object.keys(open).length)
msgEl.innerHTML =
"No open times in " +
MONTHS[m] +
'. <button type="button" data-jump>See next month</button>';
if (hasG && !reduce)
gsap.fromTo($$("button", daysEl), { scale: 0.6, opacity: 0 }, {
scale: 1,
opacity: 1,
clearProps: "transform,opacity",
duration: 0.5,
ease: "back.out(2)",
stagger: 0.025,
});
}
function pickDay(iso) {
sel.date = iso;
sel.slot = null;
$$("button", daysEl).forEach((b) =>
b.setAttribute("aria-pressed", b.dataset.d === iso),
);
bk.classList.add("has-day");
timesEl.hidden = false;
dayEl.textContent = dayName(iso).replace(/, \d{4}$/, "");
const key = tz + "|" + view.y + "|" + view.m;
cache[key].then((open) => {
slotsEl.innerHTML = open[iso]
.map(
(s) =>
'<div class="bk-slot"><button type="button" class="t" data-s="' +
s +
'">' +
slotTime(s) +
'</button><button type="button" class="go" tabindex="-1">Next</button></div>',
)
.join("");
if (hasG && !reduce)
gsap.from(slotsEl.children, {
x: 24,
opacity: 0,
duration: 0.6,
ease: "expo.out",
stagger: 0.05,
});
});
}
function step(n) {
[s1, s2, s3].forEach((s, i) => {
s.hidden = i !== n - 1;
});
if (hasG && !reduce)
gsap.from([s1, s2, s3][n - 1], {
y: 16,
opacity: 0,
duration: 0.6,
ease: "power3.out",
});
if (hasG) ScrollTrigger.refresh();
}
daysEl.addEventListener("click", (e) => {
const b = e.target.closest("button[data-d]");
if (b) pickDay(b.dataset.d);
});
msgEl.addEventListener("click", (e) => {
if (e.target.closest("[data-jump]")) nextBtn.click();
});
slotsEl.addEventListener("click", (e) => {
const row = e.target.closest(".bk-slot");
if (!row) return;
if (e.target.closest(".go")) {
$("#bkWhenRow").hidden = false;
$("#bkWhen").textContent =
slotTime(sel.slot) + ", " + dayName(sel.date);
step(2);
$("#f-name").focus();
return;
}
sel.slot = $(".t", row).dataset.s;
$$(".bk-slot", slotsEl).forEach((r) => {
const on = r === row;
r.classList.toggle("sel", on);
$(".go", r).tabIndex = on ? 0 : -1;
});
});
prevBtn.addEventListener("click", () => {
if (--view.m < 0) {
view.m = 11;
view.y--;
}
render();
});
nextBtn.addEventListener("click", () => {
if (++view.m > 11) {
view.m = 0;
view.y++;
}
render();
});
tzSel.addEventListener("change", () => {
tz = tzSel.value;
sel.date = sel.slot = null;
bk.classList.remove("has-day");
timesEl.hidden = true;
tzLabel();
render();
});
$("#bkBack").addEventListener("click", () => {
$("#bkWhenRow").hidden = true;
step(1);
});
s2.addEventListener("submit", async (e) => {
e.preventDefault();
let ok = true;
[
[
"#f-name",
(v) => v.trim().length > 1,
"Please enter your name.",
],
[
"#f-email",
(v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v),
"Please enter a valid email.",
],
].forEach(([s, test, msg]) => {
const inp = $(s),
fld = inp.closest(".field"),
err = $(".err", fld),
good = test(inp.value);
fld.classList.toggle("bad", !good);
err.textContent = good ? "" : msg;
if (!good && ok) {
inp.focus();
ok = false;
}
});
if (!ok) return;
const data = Object.fromEntries(new FormData(s2));
$("#bkErr").textContent = "";
if (BOOK_URL) {
const btn = $(".bk-submit", s2);
btn.disabled = true;
btn.textContent = "Scheduling...";
try {
const r = await fetch(BOOK_URL, {
method: "POST",
headers: { "Content-Type": "application/json" },
body: JSON.stringify({
calendarId: CAL,
slot: sel.slot,
timezone: tz,
page: location.pathname,
...data,
}),
});
const d = await r.json().catch(() => ({}));
if (!r.ok || !d.ok) throw d;
} catch (d) {
btn.disabled = false;
btn.textContent = "Schedule Call";
const err = $("#bkErr");
if (d.taken) {
err.textContent = d.error;
Object.keys(cache).forEach((k) => delete cache[k]);
sel.date = sel.slot = null;
bk.classList.remove("has-day");
timesEl.hidden = true;
render();
} else if (d.error && !d.fallback) err.textContent = d.error;
else {
err.textContent = (d.error || "We couldn’t book that time.") + " ";
const a = document.createElement("a");
a.href = "https://api.leadconnectorhq.com/widget/bookings/dmc-calendar-intro";
a.target = "_blank";
a.rel = "noopener";
a.textContent = "Book on LeadConnector";
err.append(a);
}
return;
}
}
$("#bkDone").textContent =
"Intro Strategy Call on " +
$("#bkWhen").textContent +
". A confirmation will go to " +
data.email +
".";
$("#bkPreview").hidden = !!BOOK_URL;
step(3);
});
tzLabel();
new IntersectionObserver(
(es, o) => {
if (es[0].isIntersecting) {
o.disconnect();
render();
}
},
{ rootMargin: "600px" },
).observe(bk);
}
if ($(".bt")) {
const tabs = $$(".bt"),
cards = $$(".bc"),
empty = $(".bempty");
tabs.forEach((t) =>
t.addEventListener("click", () => {
const topic = t.dataset.topic;
tabs.forEach((x) => {
x.classList.toggle("on", x === t);
x.setAttribute("aria-pressed", x === t);
});
const shown = cards.filter((c) => {
const on = topic === "all" || c.dataset.topic === topic;
c.hidden = !on;
return on;
});
empty.hidden = shown.length > 0;
if (motion) gsap.fromTo(shown, { y: 24, opacity: 0 }, { y: 0, opacity: 1, duration: 0.7, ease: "expo.out", stagger: 0.05, clearProps: "opacity,transform" });
if (hasG) ScrollTrigger.refresh();
}),
);
}
if (motion && fine)
$$(".mag").forEach((el) => {
const xTo = gsap.quickTo(el, "x", { duration: 0.6, ease: "power3" }),
yTo = gsap.quickTo(el, "y", { duration: 0.6, ease: "power3" });
el.addEventListener("mousemove", (e) => {
const r = el.getBoundingClientRect();
xTo((e.clientX - r.left - r.width / 2) * 0.22);
yTo((e.clientY - r.top - r.height / 2) * 0.35);
});
el.addEventListener("mouseleave", () => {
xTo(0);
yTo(0);
});
});
if (!motion) return;
const st = (trigger, start = "top 82%") => ({ trigger, start, once: true });
const has = (s) => !!$(s);
if (!isHome) {
const tl = gsap.timeline().from(".nav > *", { y: -16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.07 }, 0);
if (has("#svc-title")) {
tl.from("#svc-title .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.15)
.from(".svh-txt p", { y: 18, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1 }, 0.4)
.from(".svb", { y: 60, opacity: 0, duration: 1.3, ease: "expo.out" }, 0.45)
.from(".svb-img img", { scale: 1.25, duration: 1.8, ease: "expo.out" }, 0.45);
if (has(".svb-tab")) tl.from(".svb-tab", { y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }, 1);
if (has(".svs-bar")) tl.from(".svh .svs-bar", { y: 30, opacity: 0, duration: 1.1, ease: "expo.out" }, 0.8);
} else if (has("#case-title")) {
tl.from(".svb", { y: 60, opacity: 0, duration: 1.3, ease: "expo.out" }, 0.25)
.from(".svb-img img", { scale: 1.25, duration: 1.8, ease: "expo.out" }, 0.25)
.from(".csh-tab .eyb", { y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }, 0.8)
.from("#case-title .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.85)
.from(".svb-stat", { y: 16, opacity: 0, duration: 0.9, ease: "power3.out" }, 1);
} else if (has(".blg-top")) {
tl.from(".blg-top .eyb", { y: 14, opacity: 0, duration: 0.9, ease: "power3.out" }, 0.1)
.from(".blg-top .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.15)
.from(".blg-txt p", { y: 18, opacity: 0, duration: 1, ease: "power3.out" }, 0.4);
if (has(".bt")) tl.from(".bt", { y: 16, opacity: 0, duration: 0.8, ease: "power3.out", stagger: 0.04 }, 0.5);
} else if (has("#lg-title")) {
tl.from(".rvh .eyb", { y: 14, opacity: 0, duration: 0.9, ease: "power3.out" }, 0.1)
.from("#lg-title .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.15)
.from([".rvh-txt", ".lg-d"], { y: 18, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1 }, 0.4);
}
}
$$(".t-h2").forEach((h) => gsap.from($$(".ln-m > span", h), { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09, scrollTrigger: st(h, "top 86%") }));
$$(".sh-rule").forEach((r) => gsap.from(r, { scaleX: 0, duration: 1.4, ease: "expo.inOut", scrollTrigger: st(r, "top 90%") }));
const batch = (sel, y, opt, start) => {
if (!has(sel)) return;
gsap.set(sel, { opacity: 0, y });
ScrollTrigger.batch(sel, { start, once: true, onEnter: (b) => gsap.to(b, { opacity: 1, y: 0, ...opt }) });
};
if (has(".svs")) gsap.from(".svs > div:last-child > *", { y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".svs", "top 86%") });
if (has(".help-hd")) gsap.from([".help-hd .svs-p", ".help-hd .cta"], { y: 16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.1, scrollTrigger: st(".help-hd", "top 88%") });
if (has(".cr-ceo")) gsap.from(".cr-ceo figure", { y: 60, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".cr-ceo", "top 85%") });
if (has(".cr-std")) gsap.from(".cr-std p", { y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cr-std", "top 80%") });
if (has(".cr-next")) gsap.from([".cr-next p", ".cr-next .cta"], { y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cr-next", "top 80%") });
batch(".cr-q figure", 50, { duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }, "top 94%");
if (has(".cr-join")) gsap.from([".cr-join .cr-in > div > p", ".cr-form"], { y: 50, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.1, scrollTrigger: st(".cr-join", "top 82%") });
batch(".hp", 50, { duration: 1.1, ease: "expo.out", stagger: 0.08, clearProps: "opacity,transform" }, "top 94%");
if (has(".cso")) gsap.from([".cso .eyb", ".cso-r > *"], { y: 30, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.08, scrollTrigger: st(".cso", "top 86%") });
if (has(".vt-box")) {
gsap.from(".vt-box", { y: 60, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".vt", "top 85%") });
gsap.from(".vt-media img", { scale: 1.25, duration: 1.8, ease: "expo.out", scrollTrigger: st(".vt", "top 85%") });
gsap.from([".vt-play", ".vt-tab"], { y: 20, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1, delay: 0.4, scrollTrigger: st(".vt", "top 85%"), clearProps: "opacity,transform" });
}
if (has(".rvw-row")) gsap.from(".q-track > .q:nth-child(-n+6)", { x: 260, opacity: 0, duration: 1.4, ease: "expo.out", stagger: 0.07, scrollTrigger: st(".rvw-row", "top 88%") });
batch(".bc", 60, { duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }, "top 94%");
batch(".lg-r", 30, { duration: 0.9, ease: "power3.out", stagger: 0.06, clearProps: "opacity,transform" }, "top 94%");
if (has(".pn")) gsap.from(".pn", { y: 50, opacity: 0, duration: 1.1, ease: "expo.out", clearProps: "opacity,transform", scrollTrigger: st(".pain-grid", "top 85%") });
if (has(".fq-mark")) gsap.fromTo(".fq-mark img", { rotation: -7, yPercent: 5 }, { rotation: 7, yPercent: -5, ease: "none", scrollTrigger: { trigger: ".fq-grid", start: "top bottom", end: "bottom top", scrub: true } });
batch(".fq", 30, { duration: 0.9, ease: "power3.out", stagger: 0.06 }, "top 94%");
if (has("#mx")) gsap.from([".mx-bar", ".mx-p"], { y: 50, opacity: 0, duration: 1.1, ease: "expo.out", stagger: 0.12, clearProps: "opacity,transform", scrollTrigger: st("#mx", "top 85%") });
if (has(".dc-p")) {
gsap.from(".dc-p", { y: 60, opacity: 0, duration: 1.1, ease: "expo.out", clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") });
gsap.from(".dc-lapw", { x: 80, opacity: 0, duration: 1.3, ease: "expo.out", delay: 0.15, clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") });
gsap.from(".dc-phw", { y: 120, opacity: 0, duration: 1.3, ease: "expo.out", delay: 0.3, clearProps: "opacity,transform", scrollTrigger: st(".dc", "top 85%") });
}
batch(".svk", 50, { duration: 1.1, ease: "expo.out", stagger: 0.1, clearProps: "opacity,transform" }, "top 92%");
if (has("#cRow")) {
gsap.from(".cs", { x: 120, opacity: 0, duration: 1.3, ease: "expo.out", stagger: 0.08, scrollTrigger: st("#cRow", "top 85%") });
gsap.from(".cs-cover > .phx", { scale: 1.35, duration: 1.8, ease: "expo.out", stagger: 0.08, scrollTrigger: st("#cRow", "top 85%") });
gsap.from(".arw, .note", { opacity: 0, y: 16, duration: 0.9, ease: "power3.out", scrollTrigger: st(".arw", "top 96%") });
}
if (has(".bk") && isHome) gsap.from(".bk", { y: 70, opacity: 0, duration: 1.3, ease: "expo.out", scrollTrigger: st(".bk", "top 90%") });
gsap.from(".f-g > *", { y: 30, opacity: 0, duration: 1.1, ease: "power3.out", stagger: 0.1, scrollTrigger: st(".foot", "top 85%") });
addEventListener("load", () => ScrollTrigger.refresh());
})();
(() => {
const g = document.querySelector(".hp-g");
if (!g) return;
const cards = [...g.querySelectorAll(":scope > .hp")];
if (cards.length < 2) return;
let wait;
const open = (c) => cards.forEach((o) => o.classList.toggle("on", o === c));
cards.forEach((c) => {
const h = c.querySelector("h3");
const t = document.createElement("span");
t.className = "hp-tt";
[...h.childNodes].forEach((n) => {
if (!(n.nodeType === 1 && n.classList.contains("hp-i"))) t.appendChild(n);
});
h.appendChild(t);
const w = document.createElement("div");
w.className = "hp-w";
while (c.firstChild) w.appendChild(c.firstChild);
const s = document.createElement("span");
s.className = "hp-s";
s.setAttribute("aria-hidden", "true");
s.textContent = t.textContent.trim();
const box = document.createElement("div");
box.className = "hp-c";
box.append(s, w);
c.append(box);
c.tabIndex = 0;
c.addEventListener("mouseenter", () => {
clearTimeout(wait);
wait = setTimeout(() => open(c), 120);
});
c.addEventListener("mouseleave", () => clearTimeout(wait));
c.addEventListener("click", () => {
clearTimeout(wait);
open(c);
});
c.addEventListener("focus", () => open(c));
});
open(cards[0]);
g.style.setProperty("--n", cards.length);
g.classList.add("acc");
const wide = () => matchMedia("(min-width: 1200px)").matches;
const cut = (c) => {
if (!wide()) return c.style.removeProperty("--cut");
const W = c.offsetWidth,
H = c.offsetHeight,
tile = c.querySelector(".hp-i"),
R = parseFloat(getComputedStyle(c, "::before").borderTopLeftRadius) || 38,
gap = 10,
N = tile.offsetWidth + gap,
k = Math.min(22, R),
ri = Math.min((parseFloat(getComputedStyle(tile).borderTopLeftRadius) || 12) + gap, N - k);
c.style.setProperty(
"--cut",
`path("M${N + k} 0H${W - R}A${R} ${R} 0 0 1 ${W} ${R}V${H - R}A${R} ${R} 0 0 1 ${W - R} ${H}H${R}A${R} ${R} 0 0 1 0 ${H - R}V${N + k}A${k} ${k} 0 0 1 ${k} ${N}H${N - ri}A${ri} ${ri} 0 0 0 ${N} ${N - ri}V${k}A${k} ${k} 0 0 1 ${N + k} 0Z")`
);
};
let last = -1;
const sizeNames = () => {
const max = parseFloat(getComputedStyle(cards[0].querySelector("h3")).fontSize),
t = document.createElement("span");
t.style.cssText = "position:absolute;visibility:hidden;white-space:nowrap";
g.style.setProperty("--hs", max + "px");
let r = 0;
cards.forEach((c) => {
const s = c.querySelector(".hp-s"),
words = s.textContent.trim().split(/\s+|(?<=-)/); // a line can break after a hyphen
s.appendChild(t);
words.forEach((w) => {
t.textContent = w;
r = Math.max(r, t.offsetWidth / s.clientWidth);
});
t.remove();
});
if (r > 1) g.style.setProperty("--hs", Math.max(20, Math.floor(max / r)) + "px");
};
const fit = () => {
sizeNames();
const c0 = cards[0],
N = c0.querySelector(".hp-i").offsetWidth + 10,
p = parseFloat(getComputedStyle(c0).paddingBottom) || 24;
let m = 0;
cards.forEach((c) => {
m = Math.max(m, c.querySelector(".hp-w").offsetHeight, c.querySelector(".hp-s").offsetHeight);
});
m = Math.round(N + 28 + m + p);
if (m !== last) g.style.setProperty("--h", (last = m) + "px");
};
fit();
const ro = new ResizeObserver((es) => es.forEach((e) => (e.target === g ? fit() : cut(e.target))));
ro.observe(g);
cards.forEach((c) => ro.observe(c));
if (document.fonts) document.fonts.ready.then(() => (fit(), cards.forEach(cut)));
})();
(() => {
if (!document.getElementById("crForm")) return;
const f = document.getElementById("crForm"),
done = document.getElementById("crDone"),
fail = f.querySelector(".cr-fail"),
btn = f.querySelector("button[type=submit]"),
label = btn.querySelector(".cta-t"),
name = label.textContent;
const API = (window.DMC && DMC.query) || "/wp-json/dmc/v1/query";
const v = (k) => f.elements[k].value.trim();
const RULES = {
name: () => v("name").length < 2 && "Please enter your name.",
email: () => !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v("email")) && "Please enter a valid email address.",
area: () => !v("area") && "Please choose an area.",
q: () => !v("q") && "Please tell us a little about yourself.",
};
const mark = (k, msg) => {
const box = f.elements[k].closest(".field");
box.classList.toggle("bad", !!msg);
box.querySelector(".err").textContent = msg || "";
msg ? f.elements[k].setAttribute("aria-invalid", "true") : f.elements[k].removeAttribute("aria-invalid");
};
Object.keys(RULES).forEach((k) => f.elements[k].addEventListener("input", () => mark(k, "")));
f.addEventListener("submit", async (e) => {
e.preventDefault();
if (btn.disabled) return;
fail.textContent = "";
const bad = Object.keys(RULES).filter((k) => {
const msg = RULES[k]();
mark(k, msg);
return msg;
});
if (bad.length) return f.elements[bad[0]].focus();
btn.disabled = true;
label.textContent = "Sending";
try {
const r = await fetch(API, {
method: "POST",
headers: { "Content-Type": "application/json" },
body: JSON.stringify({ name: v("name"), email: v("email"), area: v("area"), link: v("link"), q: v("q"), website: f.elements.website.value, page: location.pathname }),
});
const d = await r.json().catch(() => ({}));
if (!r.ok || !d.ok) throw new Error(d.error || "");
f.hidden = true;
done.hidden = false;
done.focus({ preventScroll: true });
done.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
} catch (err) {
fail.textContent = err.message && err.message !== "Failed to fetch" ? err.message : "Couldn't send right now. Please try again.";
} finally {
btn.disabled = false;
label.textContent = name;
}
});
})();
{
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const API = (window.DMC && DMC.query) || "/wp-json/dmc/v1/query";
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
if (chev) chev.addEventListener("click", () => { open(false); q.focus({ preventScroll: true }); });
f.noValidate = true; // our own messages, the same in every browser
[q, em].forEach((el) => el.addEventListener("input", () => el.setCustomValidity("")));
q.addEventListener("keydown", (e) => {
if (e.key === "Enter" && !e.shiftKey && !isOpen()) { e.preventDefault(); f.requestSubmit(); }
});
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
}