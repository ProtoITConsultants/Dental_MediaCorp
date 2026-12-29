# -*- coding: utf-8 -*-
# Builds privacy-policy.html and terms-of-service.html from reviews.html's shared parts (style, header, mobile menu,
# footer, scripts). Head as on the reviews page, then hairline rows: teal number | title | text.
# Company details confirmed by Brad (2026-12-29). Change UPDATED whenever the text changes.
# Run from the repo root:  python .claude/skills/dmc-design/build_legal.py
import re

src = open('reviews.html', 'rb').read().decode('utf-8').replace('\r\n', '\n')
EMAIL = 'brad@dentalmediacorp.com'
MAIL = f'<a href="mailto:{EMAIL}">{EMAIL}</a>'
EXT = lambda u, t: f'<a href="{u}" target="_blank" rel="noopener">{t}</a>'
P = lambda *a: ''.join(f'<p>{x}</p>' for x in a)
UL = lambda *a: '<ul>' + ''.join(f'<li>{x}</li>' for x in a) + '</ul>'
UPDATED = 'December 29, 2026'

PRIVACY = [
    ('Who we are', P(
        f'Dental Media Corp is a dental marketing company based in Calgary, Alberta. In this policy, “we” means Dental Media Corp.',
        'This policy covers this website. It does not cover information we handle for a clinic as part of our services. That is set out in our agreement with the clinic.')),
    ('What we collect', P('Only what you choose to send us:') + UL(
        '<b>When you book a call:</b> your name, work email, chosen time and time zone. Your phone number, clinic name, website and message are optional.',
        '<b>When you send a query:</b> your message and your email address.') + P(
        'We also note which page you sent the form from. Like most websites, our hosting provider automatically records technical details such as your IP address, browser and the time of your visit.',
        'Please don’t send us patient names, health information or records through this website.')),
    ('How we use it', UL(
        'To reply to your query',
        'To book your call, confirm it and remind you about it',
        'To prepare for the call and keep a record of our conversation',
        'To keep the website working and secure') + P(
        'We do not sell your information. Any marketing email we send will have a way to unsubscribe.')),
    ('Your consent', P(
        f'By sending us a form, you agree that we can use your details for the reasons above. You can change your mind at any time by writing to {MAIL}. If you do, we may not be able to keep your booking or answer your query.')),
    ('Who helps us run the site', P('We share your details only with the companies that provide the tools we use:') + UL(
        '<b>GoHighLevel (LeadConnector):</b> our booking calendar and contact records',
        '<b>Google:</b> our email, and Google Meet for calls',
        '<b>WordPress and SiteGround:</b> our website and its hosting') + P(
        'Our fonts, icons and page scripts load from Google Fonts, Fontshare, Cloudflare and unpkg. Videos play through YouTube, and only load when you press play. These companies receive your IP address when your browser loads something from them.',
        'We may also share information if the law requires it.')),
    ('Where it is stored', P(
        'Some of these companies store or process information outside Canada, including in the United States. While it is there, it is subject to the laws of that country, and authorities there may be able to access it. Write to us if you have questions about how these companies handle your information.')),
    ('Cookies', P(
        'We don’t use advertising or analytics cookies on this website. We save one small marker in your browser so the opening animation plays only once per visit. It is cleared when you close the tab.',
        'YouTube may store information in your browser when you play a video. If you open our LeadConnector booking page, its own privacy terms apply.')),
    ('How long we keep it', P(
        f'We keep your details for as long as we need them to answer you, manage your booking or work with you, or for as long as the law requires. You can ask us to delete them at any time by writing to {MAIL}.')),
    ('How we protect it', P(
        'The website uses an encrypted connection, and access to your details is limited to the people who need them. No system is perfectly secure, but if something goes wrong that puts you at real risk, we will tell you and the privacy commissioner as the law requires.')),
    ('Your rights', P(
        f'You can ask to see the information we have about you, correct it, or have it deleted. Write to {MAIL} and we will answer within 30 days. We may need to confirm who you are first.',
        f'If you are not happy with our answer, you can contact the {EXT("https://oipc.ab.ca/", "Information and Privacy Commissioner of Alberta")} or the {EXT("https://www.priv.gc.ca/en/", "Privacy Commissioner of Canada")}.')),
    ('Changes to this policy', P(
        'If we change how we handle your information, we will update this page and the date at the top.')),
    ('Contact us', P(
        'Our privacy contact is Brad Crewe, CEO of Dental Media Corp.',
        f'Email: {MAIL}')),
]

TERMS = [
    ('Using this website', P(
        f'This website is run by Dental Media Corp, based in Calgary, Alberta. In these terms, “we” means Dental Media Corp. By using the website, you agree to these terms. If you don’t agree with them, please don’t use it.')),
    ('Our services', P(
        'The website describes what we do for dental practices. It is general information, not an offer or a contract. If we work together, our services, fees and responsibilities will be set out in a separate written agreement. If that agreement and these terms disagree, the agreement applies.')),
    ('Booking a call', P(
        'Strategy calls are free, and booking one doesn’t commit you to anything. Please give us correct details so we can reach you. Sometimes we may need to move or cancel a call, and we will let you know if we do.')),
    ('Results', P(
        'Our case studies, figures and reviews are individual examples. Results vary by clinic, market, competition, advertising budget and treatment offering. They are not a promise that your clinic will get the same results.')),
    ('Not professional advice', P(
        'Nothing on this website is legal, financial, medical or dental advice. If you are a patient with a question about your teeth or treatment, please speak to a dentist.')),
    ('Our content', P(
        'The text, videos, photos, designs and logos on this website, including Dental Connect, belong to us or to people who let us use them. Clinic names and logos belong to their owners. You can view and share links to our pages, but please ask us before you copy or reuse the content.')),
    ('Fair use', P('Please don’t:') + UL(
        'send false details, spam or anything unlawful through our forms',
        'send patient health information through our forms',
        'try to break into, overload or damage the website',
        'copy the website’s content in bulk using automated tools')),
    ('Other websites', P(
        'We link to other websites and use tools from other companies, such as YouTube and LeadConnector. We don’t control them, and their own terms apply when you use them.')),
    ('Our responsibility', P(
        'We work to keep the website accurate and available, but we provide it “as is” and can’t promise it will always be complete, up to date or free of errors.',
        'As far as the law allows, we are not responsible for any loss that comes from using this website or relying on what it says. Nothing in these terms limits rights or responsibilities that the law does not allow us to limit.')),
    ('Privacy', P(
        'Our <a href="privacy-policy.html">Privacy Policy</a> explains what we collect through this website and how we use it.')),
    ('Governing law', P(
        'These terms follow the laws of Alberta and the laws of Canada that apply there. Any dispute about them will be dealt with by the courts of Alberta.')),
    ('Changes to these terms', P(
        'We may update these terms from time to time. The date at the top shows the latest version.')),
    ('Contact us', P(
        f'Questions about these terms? Write to {MAIL}.')),
]

CSS = """
      /* ================= legal pages (privacy-policy.html, terms-of-service.html; built by build_legal.py) =================
         The reviews page's head, then the site's hairline list: a small teal number, a title, the text beside it. */
      .lgl {
        padding-top: clamp(48px, calc(6 * var(--uvh)), 80px);
      }
      .lg {
        max-width: var(--max);
        margin-inline: auto;
        border-bottom: 1px solid rgba(13, 19, 18, 0.1);
      }
      .lg-r {
        display: grid;
        grid-template-columns: 56px minmax(0, 4fr) minmax(0, 7fr);
        column-gap: 24px;
        align-items: baseline;
        padding: 36px 0;
        border-top: 1px solid rgba(13, 19, 18, 0.1);
      }
      .lg-n {
        font-size: var(--fs-small);
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        color: var(--teal);
      }
      .lg-r h2 {
        font-size: var(--fs-h4);
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: var(--ink);
      }
      .lg-t {
        display: grid;
        gap: 14px;
        max-width: 760px;
        font-size: var(--fs-body);
        line-height: 1.6;
        color: var(--body);
      }
      .lg-t ul {
        display: grid;
        gap: 10px;
      }
      .lg-t li {
        position: relative;
        padding-left: 20px;
      }
      .lg-t li::before {
        content: "";
        position: absolute;
        left: 2px;
        top: 0.68em;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--teal-3);
      }
      .lg-t b {
        font-weight: 600;
        color: var(--ink);
      }
      .lg-t a {
        color: var(--teal);
        text-decoration: underline;
        text-decoration-thickness: 1px;
        text-underline-offset: 3px;
        overflow-wrap: anywhere;
        transition: color 0.3s;
      }
      .lg-t a:hover {
        color: var(--deep);
      }
      .lg-d {
        margin-top: 14px;
        font-size: var(--fs-small);
        color: var(--body);
      }
      @media (max-width: 899px) {
        .lg-r {
          grid-template-columns: 34px minmax(0, 1fr);
          column-gap: 8px;
          row-gap: 12px;
          padding: 28px 0;
        }
        .lg-t {
          grid-column: 1 / -1;
        }
      }
"""

def cut(s, a, b, new, keep_b=True):
    i = s.index(a); j = s.index(b, i)
    return s[:i] + new + (s[j:] if keep_b else s[j + len(b):])

def build(file, slug, name, l1, l2, intro, desc, rows):
    h = src
    h = re.sub(r'<title>.*?</title>', f'<title>{name} | Dental Media Corp</title>', h, count=1)
    h = re.sub(r'<meta name="description" content="[^"]*" />', f'<meta name="description" content="{desc}" />', h, count=1)
    h = h.replace('https://dentalmediacorp.com/reviews/', f'https://dentalmediacorp.com/{slug}/')
    h = h.replace('content="Reviews | Dental Media Corp"', f'content="{name} | Dental Media Corp"')
    h = h.replace('<a class="is-cur" href="reviews.html">', '<a href="reviews.html">')
    k = h.index('    </style>')
    h = h[:k] + CSS.lstrip('\n') + h[k:]
    items = '\n'.join(
        f'            <div class="lg-r"><span class="lg-n" aria-hidden="true">{i:02d}</span><h2>{t}</h2><div class="lg-t">{b}</div></div>'
        for i, (t, b) in enumerate(rows, 1))
    main = f'''<main id="main">
      <!-- ============ {name.upper()}
           Elementor: Container (H1 | intro and date), then a Repeater (title, WYSIWYG text) in hairline rows. -->
      <section class="rvh" aria-labelledby="lg-title">
        <div class="wrap">
          <div class="rvh-in">
            <div>
              <p class="eyb">Legal</p>
              <h1 class="t-h1" id="lg-title">
                <span class="ln-m"><span>{l1}</span></span>
                <span class="ln-m"><span><span class="hl">{l2}</span></span></span>
              </h1>
            </div>
            <div>
              <p class="rvh-txt">{intro}</p>
              <p class="lg-d">Last updated: {UPDATED}</p>
            </div>
          </div>
        </div>
      </section>
      <section class="lgl" aria-label="{name}">
        <div class="wrap">
          <div class="lg">
{items}
          </div>
        </div>
      </section>
    </main>
'''
    h = cut(h, '<main id="main">', '    <div class="sbreak" aria-hidden="true"></div>\n    <!-- ============ FOOTER', main + '\n')
    # no review cards or lightbox here, so their scripts go too
    h = cut(h, '        /* ---------- reviews: the cards keep their share', '        /* ---------- FAQ: one answer', '')
    h = cut(h, '        // hero: label and headline rise', '        gsap.from(".f-g > *"', '''        // head: label and headline rise, the intro follows; the rows rise as they come into view
        gsap
          .timeline()
          .from(".nav > *", { y: -16, opacity: 0, duration: 0.9, ease: "power3.out", stagger: 0.07 }, 0)
          .from(".rvh .eyb", { y: 14, opacity: 0, duration: 0.9, ease: "power3.out" }, 0.1)
          .from("#lg-title .ln-m > span", { yPercent: 110, duration: 1.2, ease: "expo.out", stagger: 0.09 }, 0.15)
          .from([".rvh-txt", ".lg-d"], { y: 18, opacity: 0, duration: 1, ease: "power3.out", stagger: 0.1 }, 0.4);
        gsap.set(".lg-r", { opacity: 0, y: 30 });
        ScrollTrigger.batch(".lg-r", { start: "top 94%", once: true, onEnter: (b) => gsap.to(b, { opacity: 1, y: 0, duration: 0.9, ease: "power3.out", stagger: 0.06, clearProps: "opacity,transform" }) });
''')
    open(file, 'wb').write(h.replace('\n', '\r\n').encode('utf-8'))
    print(file, 'rows', len(rows))

build('privacy-policy.html', 'privacy-policy', 'Privacy Policy', 'Privacy policy,', 'in plain words.',
      'What we collect when you use this website, why we need it, and how you stay in control of it.',
      'What Dental Media Corp collects through this website, how we use it, who helps us handle it, and how to see, correct or delete your information.', PRIVACY)
build('terms-of-service.html', 'terms-of-service', 'Terms of Use', 'Terms of use,', 'in plain words.',
      'The simple rules for using this website, and what you can expect from us.',
      'The terms for using the Dental Media Corp website: our content, strategy calls, case study results and responsibilities.', TERMS)
