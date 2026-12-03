#!/usr/bin/env python3
"""Builds lp-core/web2-body.html: the editable body of the Website development page (r101).
The body is stored in Admin > Pages (slug website-development); the shell around it lives in lp-core/web2.php."""
import json, subprocess, urllib.parse, html, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[1]
S = json.loads(subprocess.check_output(['php', '-r', 'function e($s){return $s;} require "%s/lp-core/content.php"; echo json_encode(lp_services()["web"], JSON_UNESCAPED_UNICODE);' % ROOT]))
PH = '917075146751'; TEL = '+917075146751'; DISP = '+91 70751 46751'
IMG = '/uploads/lp/web/'
def wa(text): return 'https://wa.me/%s?text=%s' % (PH, urllib.parse.quote(text))
WA = wa('Hi H View 👋 I need help with: a new website for my business (from: Website development page) [web]')
E = html.escape
def ic(name, cls='ic'): return '<svg class="%s" aria-hidden="true"><use href="#i-%s"/></svg>' % (cls, name)

hero = f'''
<!-- hv:full -->
<section class="w2-hero" id="top">
  <div class="w2-hero-bg" aria-hidden="true"><span class="w2-blob b1"></span><span class="w2-blob b2"></span><span class="w2-dots"></span>
    <svg class="w2-art w2-art-leaf" viewBox="0 0 220 260"><path d="M30 250C60 170 70 110 150 20"/><path d="M58 186c-30-10-46-34-44-62 26 6 44 30 44 62z"/><path d="M80 140c-26-14-36-40-30-66 24 10 36 36 30 66z"/><path d="M104 98c-18-18-22-44-12-66 20 14 26 42 12 66z"/><path d="M70 170c26-18 56-20 80-6-22 20-54 22-80 6z"/><path d="M96 124c22-20 52-26 76-14-20 22-50 28-76 14z"/></svg>
  </div>
  <div class="w2-wrap w2-hero-grid">
    <div class="w2-hero-copy">
      <p class="w2-eyebrow" data-r>Website design &amp; development</p>
      <h1 class="w2-h1" data-r>Websites that bring <em>more customers</em> to your business.</h1>
      <p class="w2-lead" data-r>Fast, mobile-first websites for Indian shops, clinics, schools, restaurants and startups, designed to attract, inform and turn visitors into real enquiries.</p>
      <ul class="w2-hero-feats" data-r>
        <li>{ic('mobile')}<span>Mobile-first<br>&amp; fast</span></li>
        <li>{ic('users')}<span>More enquiries<br>&amp; walk-ins</span></li>
        <li>{ic('bars')}<span>Built for<br>your business</span></li>
      </ul>
      <div class="w2-ctas" data-r>
        <a class="w2-btn w2-btn-pink" href="#quote" data-lp-ev="cta" data-x="hero">Get a free quote {ic('arrow')}</a>
        <a class="w2-btn w2-btn-line" href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="hero">{ic('wa')} Chat on WhatsApp</a>
      </div>
      <p class="w2-trust" data-r><b>From ₹9,999</b><span></span>Free consultation<span></span>Mon–Sat support</p>
    </div>
    <div class="w2-hero-art" data-r>
      <div class="w2-arch" data-parallax="0.06"><img src="{IMG}hero.webp" alt="Smiling Indian shop owner in a saree standing in her store" width="1500" height="1000" fetchpriority="high"></div>
      <div class="w2-float w2-f1">{ic('devices')}<span><b>Responsive</b>on mobile, tablet &amp; desktop</span></div>
      <div class="w2-float w2-f2">{ic('link')}<span><b>A professional website</b>for your business</span></div>
      <div class="w2-float w2-f3 w2-notify"><i>{ic('wa')}</i><span><b>New enquiry</b>“Do you have this in blue?”</span></div>
      <div class="w2-phone" data-parallax="-0.08" aria-hidden="true"><div class="w2-phone-in">
        <div class="w2-ms-nav"><b>Elegant</b><i></i></div>
        <div class="w2-ms-hero" style="background-image:url({IMG}demo-boutique.webp)"><span>Elegant<br>Ethnic Wear</span><em>Shop now</em></div>
        <div class="w2-ms-row"><i></i><i></i><i></i></div>
      </div></div>
      <svg class="w2-art w2-art-spark" viewBox="0 0 60 60" aria-hidden="true"><path d="M10 30h14M36 30h14M30 10v14M30 36v14M16 16l8 8M36 36l8 8M44 16l-8 8M16 44l8-8"/></svg>
    </div>
  </div>
</section>
'''

inds = [('store', 'Shops &amp; boutiques'), ('cross', 'Clinics &amp; hospitals'), ('cap', 'Schools &amp; colleges'), ('food', 'Restaurants &amp; cafés'), ('rocket', 'Startups &amp; SMEs'), ('building', 'Real estate'), ('scissors', 'Salons &amp; spas'), ('book', 'Coaching institutes'), ('factory', 'Manufacturers'), ('plane', 'Travel agencies')]
chips = ''.join('<li>%s<span>%s</span></li>' % (ic(i), t) for i, t in inds)
industries = f'''
<section class="w2-inds" aria-label="Businesses we build for">
  <div class="w2-wrap w2-inds-in">
    <p class="w2-inds-h"><b>Websites for</b> all kinds of businesses in India</p>
    <div class="w2-marquee"><ul class="w2-mq-track">{chips}</ul><ul class="w2-mq-track" aria-hidden="true">{chips}</ul></div>
  </div>
</section>
'''

probs = [('Move beyond just social media', 'A website you own, that shows up when people search for you.'), ('Look professional and build trust', 'Real photos, clear prices and reviews in one tidy place.'), ('Get more calls, enquiries and visits', 'WhatsApp, call and map buttons on every page.'), ('Give customers a smooth experience', 'Fast pages that work perfectly on any phone.')]
problem = f'''
<section class="w2-sec w2-problem" id="why">
  <div class="w2-wrap w2-split">
    <div class="w2-media" data-r>
      <div class="w2-photo w2-photo-tall"><img src="{IMG}owner.webp" alt="Smiling Indian shopkeeper in his store" width="1100" height="1650" loading="lazy"></div>
      <div class="w2-badge-card" data-r>{ic('search')}<span><b>Customers search first</b>then call the business that looks right.</span></div>
      <svg class="w2-art w2-art-ring" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="92"/><circle cx="100" cy="100" r="70"/></svg>
    </div>
    <div class="w2-copy">
      <p class="w2-eyebrow" data-r>The problem we solve</p>
      <h2 class="w2-h2" data-r>No more <em>missed enquiries</em> or lost customers.</h2>
      <p class="w2-p" data-r>Many businesses in India still rely only on social media or an outdated website: slow, hard to use, and not bringing real leads. We build modern websites that make your business look trustworthy, easy to find and simple to contact.</p>
      <ul class="w2-checks">{''.join('<li data-r><i>%s</i><span><b>%s</b>%s</span></li>' % (ic('check'), a, b) for a, b in probs)}</ul>
      <a class="w2-link" href="#quote" data-lp-ev="cta" data-x="problem">Talk to us about your business {ic('arrow')}</a>
    </div>
  </div>
</section>
'''

svcs = [('monitor', 'Business websites', 'Professional websites that showcase your business, services and build trust.', 'New business website'),
        ('cart', 'Online stores (eCommerce)', 'Sell your products online with a simple, secure, easy-to-manage store.', 'Online store'),
        ('layers', 'Landing pages', 'High-converting pages for offers, ads and specific campaigns.', 'Landing page for ads'),
        ('calendar', 'Booking websites', 'Let customers book appointments, tables or services online.', 'Booking / appointment website'),
        ('refresh', 'Website redesigns', 'Give your current website a modern look, better speed and a stronger experience.', 'Redesign my current website'),
        ('plug', 'CRM / ERP integrations', 'Connect your website with CRM, billing or other tools and save time.', 'Something else')]
services = f'''
<section class="w2-sec w2-services" id="services">
  <div class="w2-wrap">
    <div class="w2-head w2-head-split">
      <div><p class="w2-eyebrow" data-r>Our website services</p><h2 class="w2-h2" data-r>Complete website solutions for <em>growing businesses.</em></h2></div>
      <p class="w2-p" data-r>From simple business websites to online stores and custom web applications, we create the right solution for your goals, industry and budget.</p>
    </div>
    <div class="w2-cards">{''.join('<article class="w2-card" data-r data-tilt><span class="w2-ic-box">%s</span><h3>%s</h3><p>%s</p><a href="#quote" data-lp-ev="cta" data-x="svc-%d" data-need="%s">Get a quote %s</a></article>' % (ic(i), t, d, n, E(need), ic('arrow')) for n, (i, t, d, need) in enumerate(svcs))}</div>
  </div>
</section>
'''

demos = [('demo-boutique', 'Elegant Ethnic Wear', 'Shop now', 'Boutique website', '#7a1846', 'Elegant'),
         ('demo-clinic', 'Your family’s health, our care', 'Book appointment', 'Clinic website', '#0f4c81', 'CareFirst Clinic'),
         ('demo-food', 'Fresh food, great times', 'View menu', 'Restaurant website', '#7c2d12', 'Spice Route'),
         ('demo-furniture', 'Modern living furniture', 'Explore range', 'Furniture store', '#1f2937', 'Nest &amp; Oak'),
         ('demo-doctor2', 'Accurate tests, quick reports', 'Book a test', 'Diagnostics lab', '#134e4a', 'PrimeLab'),
         ('demo-dosa', 'South Indian, made fresh', 'Order online', 'Café website', '#713f12', 'Dosa Corner')]
slides = ''.join(f'''<figure class="w2-slide"><div class="w2-laptop"><div class="w2-scr"><div class="w2-site" style="--c:{c}"><div class="w2-site-nav"><b>{brand}</b><i></i><i></i><i></i><em>{btn}</em></div><div class="w2-site-hero" style="background-image:url({IMG}{img}.webp)"><div><span>{title}</span><em>{btn}</em></div></div><div class="w2-site-row"><i></i><i></i><i></i></div></div></div><div class="w2-base"></div></div><figcaption>{label} <small>(demo)</small></figcaption></figure>''' for img, title, btn, label, c, brand in demos)
work = f'''
<section class="w2-sec w2-work" id="work">
  <div class="w2-wrap">
    <div class="w2-head w2-head-row">
      <div><p class="w2-eyebrow" data-r>Examples / demos</p><h2 class="w2-h2" data-r>See what your <em>website can look like.</em></h2><p class="w2-p" data-r>Ready-to-explore examples that give you a clear idea of design, layout and features for your type of business.</p></div>
      <div class="w2-car-ctl" data-r><button type="button" class="w2-car-btn" data-car-prev aria-label="Previous examples">{ic('left')}</button><button type="button" class="w2-car-btn" data-car-next aria-label="Next examples">{ic('right')}</button></div>
    </div>
  </div>
  <div class="w2-car" data-car tabindex="0" aria-label="Example websites"><div class="w2-car-track">{slides}</div></div>
  <div class="w2-wrap w2-work-foot"><div class="w2-car-dots" data-car-dots></div><a class="w2-btn w2-btn-line" href="/digital-solutions/showcase/" data-lp-ev="cta" data-x="showcase">See 40 live website demos {ic('arrow')}</a></div>
</section>
'''

steps = [('chat', 'Understand', 'A free 15-minute call to understand your business, customers and goals.'),
         ('layout', 'Plan &amp; design', 'A clear page plan and design direction, with a fixed quote in writing.'),
         ('code', 'Build', 'A fast, mobile-first, secure website. You see progress and give feedback.'),
         ('rocket', 'Launch &amp; grow', 'We go live, connect Google and WhatsApp, and stay available for changes.')]
process = f'''
<section class="w2-sec w2-process" id="process">
  <div class="w2-wrap w2-split w2-split-sticky">
    <div class="w2-sticky">
      <p class="w2-eyebrow" data-r>Our simple process</p>
      <h2 class="w2-h2" data-r>A clear, collaborative process from <em>idea to live website.</em></h2>
      <p class="w2-p" data-r>We keep it simple, transparent and focused on getting your business online quickly, usually in about 1–2 weeks once we have your content.</p>
      <div class="w2-photo w2-photo-wide" data-r><img src="{IMG}team.webp" alt="Indian web developer smiling while working on a laptop" width="1100" height="733" loading="lazy"></div>
    </div>
    <ol class="w2-steps" data-steps>{''.join('<li class="w2-step" data-r><span class="w2-step-n">0%d</span><span class="w2-ic-box">%s</span><div><h3>%s</h3><p>%s</p></div></li>' % (n + 1, ic(i), t, d) for n, (i, t, d) in enumerate(steps))}</ol>
  </div>
</section>
'''

incl = [('mobile', 'Clean, modern and mobile-friendly design'), ('bolt', 'Fast, secure and reliable website'), ('edit', 'Easy content updates, no technical skills needed'), ('wa', 'Enquiry forms, click-to-call and WhatsApp'), ('search', 'Basic on-page SEO to help you get found on Google'), ('headset', 'Guidance and support after launch')]
included = f'''
<section class="w2-sec w2-included">
  <div class="w2-wrap w2-split w2-split-rev">
    <div class="w2-copy">
      <p class="w2-eyebrow" data-r>What’s included</p>
      <h2 class="w2-h2" data-r>A complete website, <em>ready to grow</em> your business.</h2>
      <p class="w2-p" data-r>More than just a good design: you get a well-built, easy-to-manage website that helps you get enquiries, customers and sales.</p>
      <ul class="w2-incl">{''.join('<li data-r><span class="w2-ic-box sm">%s</span>%s</li>' % (ic(i), t) for i, t in incl)}</ul>
    </div>
    <div class="w2-media w2-media-laptop" data-r>
      <div class="w2-laptop lg"><div class="w2-scr"><div class="w2-site" style="--c:#1f2937"><div class="w2-site-nav"><b>Nest &amp; Oak</b><i></i><i></i><i></i><em>Visit store</em></div><div class="w2-site-hero" style="background-image:url({IMG}demo-furniture.webp)"><div><span>Modern living furniture</span><em>Explore range</em></div></div><div class="w2-site-row"><i></i><i></i><i></i></div></div></div><div class="w2-base"></div></div>
      <div class="w2-float w2-f4"><i class="ok">{ic('check')}</i><span><b>Speed-optimised</b>pages load fast on 4G</span></div>
      <svg class="w2-art w2-art-wave" viewBox="0 0 300 60" aria-hidden="true"><path d="M0 30c25-20 50-20 75 0s50 20 75 0 50-20 75 0 50 20 75 0"/></svg>
    </div>
  </div>
</section>
'''

pk_ic = ['monitor', 'cart', 'shield']
pk = S['packages']
def pcard(n, p):
    name, price, note, feats, hot = p
    price_html = '<b>%s</b><small>/ %s</small>' % (price, note) if price.startswith('₹') else '<b class="w2-custom">Custom pricing</b><small>%s</small>' % note
    return '<article class="w2-price%s" data-r data-tilt>%s<span class="w2-ic-box">%s</span><h3>%s</h3><div class="w2-amt">%s</div><ul>%s</ul><a class="w2-btn %s" href="#quote" data-lp-ev="cta" data-x="price-%d" data-need="%s">%s %s</a></article>' % (
        ' is-hot' if hot else '', '<span class="w2-ribbon">Most popular</span>' if hot else '', ic(pk_ic[n]), E(name), price_html,
        ''.join('<li>%s%s</li>' % (ic('check'), E(f)) for f in feats), 'w2-btn-pink' if hot else 'w2-btn-line', n,
        E(['New business website', 'Online store', 'Something else'][n]), ['Get started', 'Get a quote', 'Choose care plan'][n], ic('arrow'))
pricing = f'''
<section class="w2-sec w2-pricing" id="pricing">
  <div class="w2-wrap">
    <div class="w2-head w2-head-center"><p class="w2-eyebrow" data-r>Pricing</p><h2 class="w2-h2" data-r>Flexible plans for <em>your business needs.</em></h2><p class="w2-p" data-r>Simple, transparent and value-for-money pricing for Indian businesses. Domain and hosting are quoted separately, in your name.</p></div>
    <div class="w2-prices">{''.join(pcard(n, p) for n, p in enumerate(pk))}</div>
  </div>
</section>
'''

need_opts = ''.join('<option>%s</option>' % E(x) for x in S['need'])
quote = f'''
<section class="w2-sec w2-quote" id="quote">
  <div class="w2-wrap w2-quote-card">
    <div class="w2-quote-side">
      <p class="w2-eyebrow" data-r>Get a quote</p>
      <h2 class="w2-h2" data-r>Tell us about your <em>website requirements.</em></h2>
      <p class="w2-p" data-r>Share a few details and our team will get in touch with the right plan and a clear quote for your business.</p>
      <ul class="w2-contact" data-r>
        <li><span class="w2-ic-box sm g">{ic('wa')}</span><span><small>WhatsApp</small><a href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="quote">{DISP}</a></span></li>
        <li><span class="w2-ic-box sm">{ic('phone')}</span><span><small>Call</small><a href="tel:{TEL}" data-lp-ev="call" data-x="quote">{DISP}</a></span></li>
        <li><span class="w2-ic-box sm p">{ic('clock')}</span><span><small>Working hours</small>Mon–Sat, 10 am–7 pm</span></li>
      </ul>
      <div class="w2-safe" data-r><p>{ic('shield')}<b>You’re in safe hands</b></p><ul><li>{ic('check')}Quick response from our team</li><li>{ic('check')}Clear and honest communication</li><li>{ic('check')}Solutions based on your goals</li><li>{ic('check')}No spam, no unnecessary calls</li></ul></div>
    </div>
    <form class="w2-form" data-lp-form novalidate data-r>
      <div class="w2-fgrid">
        <label><span>Full name <i>*</i></span><input name="name" autocomplete="name" required maxlength="80" placeholder="Your name"></label>
        <label><span>Mobile number <i>*</i></span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel" required maxlength="14" placeholder="10-digit mobile number"></label>
        <label><span>Business / organisation</span><input name="business" autocomplete="organization" maxlength="120" placeholder="e.g. Boutique, Clinic, School"></label>
        <label><span>Your city</span><input name="city" autocomplete="address-level2" maxlength="60" placeholder="e.g. Hyderabad"></label>
        <label><span>What do you need?</span><select name="need"><option value="">Select a service</option>{need_opts}</select></label>
        <label><span>Your budget <small>(optional)</small></span><select name="budget"><option value="">Select budget range</option><option>₹9,999 – ₹15,000</option><option>₹15,000 – ₹30,000</option><option>₹30,000 – ₹60,000</option><option>₹60,000+</option><option>Not sure yet</option></select></label>
        <label class="w2-full"><span>Message <small>(optional)</small></span><textarea name="message" rows="3" maxlength="1000" placeholder="Tell us about your requirements, goals or any specific features you need…"></textarea></label>
      </div>
      <input class="w2-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <button class="w2-btn w2-btn-pink w2-btn-block" type="submit">Send enquiry {ic('arrow')}</button>
      <p class="lp-form-msg" role="status"></p>
      <p class="w2-fine">{ic('lock')} Your details are only used to contact you about this enquiry.</p>
    </form>
  </div>
</section>
'''

faqs = ''.join('<details class="w2-faq" data-r><summary data-lp-ev="faq" data-x="q%d">%s<i aria-hidden="true"></i></summary><div><p>%s</p></div></details>' % (n + 1, E(q), E(a)) for n, (q, a, *_) in enumerate(S['faq']))
faq = f'''
<section class="w2-sec w2-faqs" id="faq">
  <div class="w2-wrap w2-split w2-split-sticky w2-faq-grid">
    <div class="w2-sticky">
      <p class="w2-eyebrow" data-r>FAQ</p>
      <h2 class="w2-h2" data-r>Frequently asked <em>questions.</em></h2>
      <p class="w2-p" data-r>Have a question? Here are some quick answers to help you decide. Still unsure? Ask our assistant or call us.</p>
      <div class="w2-ctas" data-r><button type="button" class="w2-btn w2-btn-line" data-lp-agent-open>{ic('spark')} Ask our assistant</button><a class="w2-btn w2-btn-ghost" href="tel:{TEL}" data-lp-ev="call" data-x="faq">{ic('phone')} {DISP}</a></div>
    </div>
    <div class="w2-faq-list">{faqs}</div>
  </div>
</section>
'''

cta = f'''
<section class="w2-cta">
  <div class="w2-wrap"><div class="w2-cta-in" data-r>
    <svg class="w2-art w2-art-leaf l" viewBox="0 0 220 260" aria-hidden="true"><path d="M30 250C60 170 70 110 150 20"/><path d="M58 186c-30-10-46-34-44-62 26 6 44 30 44 62z"/><path d="M80 140c-26-14-36-40-30-66 24 10 36 36 30 66z"/><path d="M70 170c26-18 56-20 80-6-22 20-54 22-80 6z"/></svg>
    <svg class="w2-art w2-art-leaf r" viewBox="0 0 220 260" aria-hidden="true"><path d="M30 250C60 170 70 110 150 20"/><path d="M58 186c-30-10-46-34-44-62 26 6 44 30 44 62z"/><path d="M80 140c-26-14-36-40-30-66 24 10 36 36 30 66z"/><path d="M70 170c26-18 56-20 80-6-22 20-54 22-80 6z"/></svg>
    <div><h2 class="w2-h2">Ready to get a website that brings <em>more customers?</em></h2><p class="w2-p">Let’s discuss your requirements and create the right website for your business in India.</p></div>
    <div class="w2-ctas"><a class="w2-btn w2-btn-pink" href="#quote" data-lp-ev="cta" data-x="band">Get a free quote {ic('arrow')}</a><a class="w2-btn w2-btn-line" href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="band">{ic('wa')} Chat on WhatsApp</a></div>
  </div></div>
</section>
'''

out = hero + industries + problem + services + work + process + included + pricing + quote + faq + cta
(ROOT / 'lp-core' / 'web2-body.html').write_text(out.strip() + '\n')
print(len(out))
