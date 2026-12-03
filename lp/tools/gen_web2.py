#!/usr/bin/env python3
"""Builds lp-core/web2-body.html: the editable body of the Website development page (r102).
Stored in Admin > Pages (slug website-development); the shell (header, footer, SEO, scripts) is lp-core/web2.php."""
import json, subprocess, urllib.parse, html, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[1]
S = json.loads(subprocess.check_output(['php', '-r', 'function e($s){return $s;} require "%s/lp-core/content.php"; echo json_encode(lp_services()["web"], JSON_UNESCAPED_UNICODE);' % ROOT]))
PH = '917075146751'; TEL = '+917075146751'; DISP = '+91 70751 46751'
IMG = '/uploads/lp/web/'
WA = 'https://wa.me/%s?text=%s' % (PH, urllib.parse.quote('Hi H View 👋 I need help with: a new website for my business (from: Website development page) [web]'))
E = html.escape
def ic(name, cls='ic'): return '<svg class="%s" aria-hidden="true"><use href="#i-%s"/></svg>' % (cls, name)
def eyebrow(t, tone=''): return '<p class="w2-eyebrow%s" data-r><span></span>%s</p>' % (' ' + tone if tone else '', t)
def g(t): return '<span class="w2-grad">%s</span>' % t
def shapes(*names): return '<div class="w2-shapes" aria-hidden="true">%s</div>' % ''.join('<i class="s-%s"></i>' % n for n in names)

def strip(n, kick, title, sub, btn, need=''):
    return f'''
<section class="w2-strip-wrap" aria-label="{E(title)}"><div class="w2-wrap"><div class="w2-strip w2-strip-{n}" data-r>
  <i class="w2-strip-art" aria-hidden="true"></i>
  <div class="w2-strip-ic">{ic(['spark', 'layers', 'rocket'][n - 1])}</div>
  <div class="w2-strip-copy"><small>{kick}</small><h3>{title}</h3><p>{sub}</p></div>
  <div class="w2-strip-cta"><a class="w2-btn" href="#quote" data-lp-ev="cta" data-x="strip{n}"{(' data-need="%s"' % E(need)) if need else ''}>{btn} {ic('arrow')}</a><a class="w2-btn w2-btn-wa w2-btn-icon" href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="strip{n}" aria-label="Chat on WhatsApp">{ic('wa')}</a></div>
</div></div></section>
'''

# ------------------------------------------------------------------ hero
hero = f'''
<!-- hv:full -->
<section class="w2-hero" id="top">
  {shapes('blob1', 'blob2', 'ring', 'dots', 'pill')}
  <div class="w2-wrap w2-hero-grid">
    <div class="w2-hero-copy">
      <p class="w2-badge" data-r><span class="w2-dot"></span>Website design &amp; development · starting from <b>₹9,999</b></p>
      <h1 class="w2-h1" data-r>Websites that bring {g('more customers')} to your business.</h1>
      <p class="w2-lead" data-r>Fast, mobile-first websites for Indian shops, clinics, schools, restaurants and startups, designed to look trustworthy and turn visitors into real enquiries on your phone and WhatsApp.</p>
      <form class="w2-quick" data-w2-quick novalidate data-r>
        <label class="w2-sr" for="q-name">Your name</label><input id="q-name" name="name" autocomplete="name" placeholder="Your name" maxlength="80" required>
        <label class="w2-sr" for="q-phone">Mobile number</label><input id="q-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="Mobile number" maxlength="14" required>
        <input class="w2-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="w2-btn" type="submit">Get a free quote {ic('arrow')}</button>
        <p class="w2-quick-msg" role="status"></p>
      </form>
      <p class="w2-hero-alt" data-r>or <a href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="hero">{ic('wa')} chat on WhatsApp</a> · <a href="tel:{TEL}" data-lp-ev="call" data-x="hero">{ic('phone')} {DISP}</a></p>
      <ul class="w2-hero-feats" data-r>
        <li>{ic('mobile')}<span>Mobile-first<br>&amp; fast</span></li>
        <li>{ic('users')}<span>More enquiries<br>&amp; walk-ins</span></li>
        <li>{ic('search')}<span>Google-ready<br>SEO basics</span></li>
      </ul>
    </div>
    <div class="w2-hero-art" data-r>
      <span class="w2-hero-blob" aria-hidden="true"></span>
      <span class="w2-hero-blob b2" aria-hidden="true"></span>
      <div class="w2-arch" data-parallax="0.06"><img src="{IMG}hero.webp" alt="Indian shop owner who could reach more customers with a business website" width="1500" height="1000" fetchpriority="high"></div>
      <div class="w2-float w2-f1">{ic('devices')}<span><b>Responsive</b>on mobile, tablet &amp; desktop</span></div>
      <div class="w2-float w2-f2">{ic('link')}<span><b>A professional website</b>for your business</span></div>
      <div class="w2-float w2-f3 w2-notify"><i>{ic('wa')}</i><span><b>New enquiry</b>“Is this available in blue?”</span></div>
      <div class="w2-phone" data-parallax="-0.08" aria-hidden="true"><div class="w2-phone-in">
        <div class="w2-ms-nav"><b>Elegant</b><i></i></div>
        <div class="w2-ms-hero" style="background-image:url({IMG}demo-boutique.webp)"><span>Elegant<br>Ethnic Wear</span><em>Shop now</em></div>
        <div class="w2-ms-row"><i></i><i></i><i></i></div>
      </div></div>
    </div>
  </div>
</section>
'''

facts = [('clock', 'Ready in about 1–2 weeks', 'for a business website, once we have your content'),
         ('tag', 'From ₹9,999', 'up to 5 pages, written quote before we start'),
         ('wa', 'Enquiries on WhatsApp', 'plus call buttons and an enquiry form'),
         ('shield', 'Yours to keep', 'domain and hosting set up in your name')]
facts_html = f'''
<section class="w2-facts" aria-label="What you get">
  <div class="w2-wrap"><ul class="w2-facts-in">{''.join('<li data-r><span class="w2-ic-box">%s</span><span><b>%s</b>%s</span></li>' % (ic(i), a, b) for i, a, b in facts)}</ul></div>
</section>
'''

inds = [('store', 'Shops &amp; boutiques'), ('cross', 'Clinics &amp; hospitals'), ('cap', 'Schools &amp; colleges'), ('food', 'Restaurants &amp; cafés'), ('rocket', 'Startups &amp; SMEs'), ('building', 'Real estate'), ('scissors', 'Salons &amp; spas'), ('book', 'Coaching institutes'), ('factory', 'Manufacturers'), ('plane', 'Travel agencies')]
chips = ''.join('<li>%s<span>%s</span></li>' % (ic(i), t) for i, t in inds)
industries = f'''
<section class="w2-inds" aria-label="Businesses we build for">
  <p class="w2-inds-h" data-r>Websites for <b>all kinds of businesses</b> in India</p>
  <div class="w2-marquee"><ul class="w2-mq-track">{chips}</ul><ul class="w2-mq-track" aria-hidden="true">{chips}</ul></div>
</section>
'''

probs = [('Move beyond just social media', 'A website you own, that shows up when people search for you.'), ('Look professional and build trust', 'Real photos, clear prices and details in one tidy place.'), ('Get more calls, enquiries and visits', 'WhatsApp, call and map buttons on every page.'), ('Give customers a smooth experience', 'Fast pages that work properly on any phone.')]
problem = f'''
<section class="w2-sec w2-problem" id="why">
  {shapes('blob3', 'ring2', 'dots2')}
  <div class="w2-wrap w2-split">
    <div class="w2-media" data-r>
      <span class="w2-media-back" aria-hidden="true"></span>
      <div class="w2-photo w2-photo-tall"><img src="{IMG}owner.webp" alt="Smiling Indian shopkeeper in his store" width="1100" height="1650" loading="lazy"></div>
      <div class="w2-badge-card">{ic('search')}<span><b>Customers search first</b>then call the business that looks right.</span></div>
    </div>
    <div class="w2-copy">
      {eyebrow('The problem we solve')}
      <h2 class="w2-h2" data-r>No more {g('missed enquiries')} or lost customers.</h2>
      <p class="w2-p" data-r>Many businesses in India still rely only on social media or an outdated website: slow, hard to use, and not bringing real leads. We build modern websites that make your business look trustworthy, easy to find and simple to contact.</p>
      <ul class="w2-checks">{''.join('<li data-r><i>%s</i><span><b>%s</b>%s</span></li>' % (ic('check'), a, b) for a, b in probs)}</ul>
    </div>
  </div>
</section>
'''

svcs = [('monitor', 'Business websites', 'Professional websites that present your business and services and build trust.', 'New business website', ['Up to 5 pages', 'Enquiry form + WhatsApp']),
        ('cart', 'Online stores', 'Sell online with a catalogue, cart, UPI and card payments and order alerts.', 'Online store', ['UPI & card checkout', 'Order notifications']),
        ('layers', 'Landing pages', 'Focused pages for offers, ads and campaigns that turn clicks into leads.', 'Landing page for ads', ['One clear action', 'Ads tracking ready']),
        ('calendar', 'Booking websites', 'Let customers book appointments, tables, classes or services online.', 'Booking / appointment website', ['Slot booking', 'Reminders']),
        ('refresh', 'Website redesigns', 'A modern, faster version of your current site, keeping your domain and Google ranking safe.', 'Redesign my current website', ['Faster pages', 'Same domain']),
        ('plug', 'CRM & billing integrations', 'Connect your website to CRM, billing or other tools so leads and orders flow in.', 'Something else', ['Leads into CRM', 'Less manual work'])]
services = f'''
<section class="w2-sec w2-services" id="services">
  {shapes('blob4', 'pill2', 'dots')}
  <div class="w2-wrap">
    <div class="w2-head w2-head-split">
      <div>{eyebrow('Our website services')}<h2 class="w2-h2" data-r>Complete website solutions for {g('growing businesses.')}</h2></div>
      <p class="w2-p" data-r>From simple business websites to online stores and custom web applications, we build the right solution for your goals, industry and budget.</p>
    </div>
    <div class="w2-cards">{''.join('<article class="w2-card" data-r data-tilt><span class="w2-ic-box">%s</span><h3>%s</h3><p>%s</p><ul>%s</ul><a href="#quote" data-lp-ev="cta" data-x="svc-%d" data-need="%s">Get a quote for this %s</a></article>' % (ic(i), t, d, ''.join('<li>%s%s</li>' % (ic('check'), E(b)) for b in bl), n, E(need), ic('arrow')) for n, (i, t, d, need, bl) in enumerate(svcs))}</div>
  </div>
</section>
'''

# ------------------------------------------------------------------ demos: six different mini-sites
def win(url, body, theme):
    return f'<div class="dw" data-theme="{theme}"><div class="dw-bar"><i></i><i></i><i></i><span>{ic("lock", "ic xs")}{url}</span></div><div class="dw-scr"><div class="ms">{body}</div></div></div>'

demo_sites = [
  ('boutique', 'Boutique &amp; fashion store', 'elegantethnic.in', 'Online store with product catalogue, sizes, UPI checkout and WhatsApp orders.', ['Product catalogue &amp; offers', 'UPI / card checkout', 'Order alerts on WhatsApp'], 'Online store', f'''
<div class="ms-ann">Free shipping above ₹1,999 · Festive sale live</div>
<div class="ms-nav"><b class="ms-logo serif">Elegant</b><nav><i>Sarees</i><i>Lehengas</i><i>Kurtis</i><i>Sale</i></nav><span class="ms-cart">{ic('cart', 'ic xs')}<em>2</em></span></div>
<div class="ms-b-hero"><div><small>Festive collection</small><h4 class="serif">Handpicked sarees for every celebration</h4><span class="ms-btn">Shop sarees</span></div><img src="{IMG}demo-boutique.webp" alt="" loading="lazy"></div>
<div class="ms-b-grid"><div><i class="sw1"></i><b>Kanjivaram silk</b><span>₹8,499</span></div><div><i class="sw2"></i><b>Banarasi weave</b><span>₹6,999</span></div><div><i class="sw3"></i><b>Cotton handloom</b><span>₹1,899</span></div><div><i class="sw4"></i><b>Organza floral</b><span>₹3,250</span></div></div>'''),
  ('clinic', 'Clinic &amp; hospital', 'carefirstclinic.in', 'Appointment booking, doctor profiles, timings and directions, built to build trust.', ['Online appointment booking', 'Doctor profiles &amp; timings', 'Google Maps &amp; call button'], 'Booking / appointment website', f'''
<div class="ms-nav"><b class="ms-logo">{ic('cross', 'ic xs')} CareFirst</b><nav><i>Doctors</i><i>Departments</i><i>Contact</i></nav><span class="ms-btn sm">Call clinic</span></div>
<div class="ms-c-hero"><div class="ms-c-copy"><small>Family &amp; child care · Mon–Sat</small><h4>Your family’s health, our care</h4><div class="ms-c-book"><span>Department<b>General medicine ▾</b></span><span>Date<b>Fri, 12 Dec</b></span><div class="ms-slots"><i>10:30</i><i class="on">11:00</i><i>11:30</i><i>5:00</i></div><span class="ms-btn">Book appointment</span></div></div><div class="ms-c-pic"><img src="{IMG}demo-clinic.webp" alt="" loading="lazy"></div></div>
<div class="ms-c-depts"><span>{ic('users', 'ic xs')}Paediatrics</span><span>{ic('cross', 'ic xs')}General</span><span>{ic('shield', 'ic xs')}Diabetes care</span><span>{ic('calendar', 'ic xs')}Health checks</span></div>'''),
  ('restaurant', 'Restaurant &amp; café', 'spiceroute.in', 'Mood-setting menu website with table booking and WhatsApp orders.', ['Menu with photos &amp; prices', 'Table booking', 'Order on WhatsApp'], 'Booking / appointment website', f'''
<div class="ms-r-hero" style="background-image:url({IMG}demo-food.webp)"><div class="ms-nav dark"><b class="ms-logo serif">Spice Route</b><nav><i>Menu</i><i>Reserve</i><i>Visit</i></nav></div><div class="ms-r-copy"><small>Andhra &amp; South Indian kitchen</small><h4 class="serif">Fresh food, great times</h4><div><span class="ms-btn gold">View menu</span><span class="ms-btn ghost">Order on WhatsApp</span></div></div></div>
<div class="ms-r-menu"><div><i class="veg"></i><b>Veg thali</b><span>₹249</span></div><div><i class="nv"></i><b>Andhra chicken curry</b><span>₹329</span></div><div><i class="veg"></i><b>Ghee podi dosa</b><span>₹149</span></div></div>'''),
  ('furniture', 'Furniture &amp; home décor', 'nestandoak.in', 'Showroom-style catalogue with categories, enquiry for custom sizes and store visit booking.', ['Category catalogue', 'Custom size enquiry', 'Store visit booking'], 'New business website', f'''
<div class="ms-nav light"><b class="ms-logo serif">Nest &amp; Oak</b><nav><i>Living</i><i>Bedroom</i><i>Dining</i><i>Décor</i></nav><span class="ms-btn sm dark">Visit store</span></div>
<div class="ms-f-grid"><div class="ms-f-main" style="background-image:url({IMG}demo-furniture.webp)"><div><small>New season</small><h4 class="serif">Crafted for Indian homes</h4><span class="ms-btn dark">Explore range</span></div></div>
<div class="ms-f-cats"><span><i>{ic('layers', 'ic xs')}</i>Sofas</span><span><i>{ic('building', 'ic xs')}</i>Beds</span><span><i>{ic('food', 'ic xs')}</i>Dining</span><span><i>{ic('spark', 'ic xs')}</i>Décor</span></div></div>'''),
  ('lab', 'Diagnostics lab', 'primelabdiagnostics.in', 'Test packages with prices, home sample collection booking and report download.', ['Test search &amp; packages', 'Home collection booking', 'Reports on WhatsApp'], 'Booking / appointment website', f'''
<div class="ms-nav"><b class="ms-logo">{ic('shield', 'ic xs')} PrimeLab</b><nav><i>Tests</i><i>Packages</i><i>Reports</i></nav><span class="ms-btn sm teal">Book home visit</span></div>
<div class="ms-l-hero"><div><h4>Accurate tests, quick reports</h4><div class="ms-search">{ic('search', 'ic xs')}Search tests, e.g. CBC, thyroid</div><small>Home sample collection · reports on WhatsApp</small></div><img src="{IMG}demo-doctor2.webp" alt="" loading="lazy"></div>
<div class="ms-l-pk"><div><b>Full body check-up</b><span>72 tests</span><em>₹1,999</em></div><div><b>Thyroid profile</b><span>3 tests</span><em>₹499</em></div><div><b>Diabetes care</b><span>8 tests</span><em>₹799</em></div></div>'''),
  ('grocery', 'Grocery &amp; local store', 'srilakshmistores.in', 'Local store website with categories, daily offers and orders on WhatsApp for home delivery.', ['Categories &amp; daily offers', 'WhatsApp ordering', 'Delivery area &amp; timings'], 'New business website', f'''
<div class="ms-ann green">Home delivery in your area · 8 am – 9 pm</div>
<div class="ms-nav"><b class="ms-logo">{ic('store', 'ic xs')} Sri Lakshmi Stores</b><nav><i>Offers</i><i>Categories</i></nav><span class="ms-btn sm green">{ic('wa', 'ic xs')} Order</span></div>
<div class="ms-g-hero"><img src="{IMG}shop2.webp" alt="" loading="lazy"><div><h4>Fresh groceries, delivered to your door</h4><div class="ms-chips"><i>Vegetables</i><i>Dairy</i><i>Staples</i><i>Snacks</i></div></div></div>
<div class="ms-g-offers"><div><b>Toor dal 1 kg</b><s>₹180</s><em>₹159</em></div><div><b>Sunflower oil 1 L</b><s>₹165</s><em>₹149</em></div><div><b>Basmati rice 5 kg</b><s>₹699</s><em>₹629</em></div></div>'''),
]
tabs = ''.join('<button type="button" role="tab" class="w2-dtab%s" data-demo="%d" aria-selected="%s">%s</button>' % (' is-on' if n == 0 else '', n, 'true' if n == 0 else 'false', t.split(' &amp;')[0]) for n, (k, t, *_) in enumerate(demo_sites))
stages = ''.join(f'''<div class="w2-demo{' is-on' if n == 0 else ''}" data-demo-panel="{n}" role="tabpanel"{'' if n == 0 else ' hidden'}>
  <div class="w2-demo-stage" data-r><div class="w2-device">{win(url, body, k)}</div></div>
  <div class="w2-demo-info"><span class="w2-tag">Sample design</span><h3>{t} website</h3><p>{desc}</p><ul>{''.join('<li>%s%s</li>' % (ic('check'), f) for f in feats)}</ul><a class="w2-btn" href="#quote" data-lp-ev="cta" data-x="demo-{k}" data-need="{E(need)}">Get a website like this {ic('arrow')}</a></div>
</div>''' for n, (k, t, url, desc, feats, need, body) in enumerate(demo_sites))
work = f'''
<section class="w2-sec w2-work" id="work">
  {shapes('blob5', 'ring', 'dots2')}
  <div class="w2-wrap">
    <div class="w2-head w2-head-row">
      <div>{eyebrow('Examples / demos')}<h2 class="w2-h2" data-r>See what your {g('website can look like.')}</h2><p class="w2-p" data-r>Sample designs for six kinds of businesses, each with its own layout and features. Switch between desktop and mobile to see both.</p></div>
      <div class="w2-view" role="group" aria-label="Preview size" data-r><button type="button" class="is-on" data-view="desktop">{ic('monitor')}Desktop</button><button type="button" data-view="mobile">{ic('mobile')}Mobile</button></div>
    </div>
    <div class="w2-demos" data-demos>
      <div class="w2-dtabs" role="tablist" aria-label="Business type" data-r>{tabs}</div>
      {stages}
      <div class="w2-demo-foot"><div class="w2-demo-prog"><i data-demo-bar></i></div><a class="w2-link" href="/digital-solutions/showcase/" data-lp-ev="cta" data-x="showcase">See 40 live website demos {ic('arrow')}</a></div>
    </div>
  </div>
</section>
'''

steps = [('chat', 'Understand', 'A free 15-minute call to understand your business, customers and goals.'),
         ('layout', 'Plan &amp; design', 'A clear page plan and design direction, with a fixed quote in writing.'),
         ('code', 'Build', 'A fast, mobile-first, secure website. You see progress and give feedback.'),
         ('rocket', 'Launch &amp; grow', 'We go live, connect Google and WhatsApp, and stay available for changes.')]
process = f'''
<section class="w2-sec w2-process" id="process">
  {shapes('blob6', 'pill', 'dots')}
  <div class="w2-wrap w2-split w2-split-sticky">
    <div class="w2-sticky">
      {eyebrow('Our simple process')}
      <h2 class="w2-h2" data-r>A clear process from {g('idea to live website.')}</h2>
      <p class="w2-p" data-r>Simple, transparent and focused on getting your business online quickly: usually about 1–2 weeks once we have your content.</p>
      <div class="w2-media w2-media-sm" data-r><span class="w2-media-back pink" aria-hidden="true"></span><div class="w2-photo w2-photo-wide"><img src="{IMG}team.webp" alt="Web developer building a business website on a laptop" width="1100" height="733" loading="lazy"></div></div>
    </div>
    <ol class="w2-steps" data-steps>{''.join('<li class="w2-step" data-r><span class="w2-ic-box">%s</span><div><span class="w2-step-n">Step 0%d</span><h3>%s</h3><p>%s</p></div></li>' % (ic(i), n + 1, t, d) for n, (i, t, d) in enumerate(steps))}</ol>
  </div>
</section>
'''

incl = [('mobile', 'Clean, modern, mobile-friendly design'), ('bolt', 'Fast, secure and reliable'), ('edit', 'Easy content updates, no coding'), ('wa', 'Enquiry form, click-to-call &amp; WhatsApp'), ('search', 'Basic on-page SEO for Google'), ('headset', 'Guidance &amp; support after launch')]
included = f'''
<section class="w2-sec w2-included">
  {shapes('blob7', 'ring2')}
  <div class="w2-wrap w2-split w2-split-rev">
    <div class="w2-copy">
      {eyebrow('What’s included')}
      <h2 class="w2-h2" data-r>A complete website, {g('ready to grow')} your business.</h2>
      <p class="w2-p" data-r>More than a good design: a well-built, easy-to-manage website that brings enquiries, customers and sales.</p>
      <ul class="w2-incl">{''.join('<li data-r><span class="w2-ic-box sm">%s</span>%s</li>' % (ic(i), t) for i, t in incl)}</ul>
    </div>
    <div class="w2-media w2-media-laptop" data-r>
      <span class="w2-media-back wide" aria-hidden="true"></span>
      <div class="w2-laptop">{win('nestandoak.in', demo_sites[3][6], 'furniture')}<div class="w2-base"></div></div>
      <div class="w2-float w2-f4"><i class="ok">{ic('check')}</i><span><b>Speed-optimised</b>light pages for 4G</span></div>
    </div>
  </div>
</section>
'''

pk_ic = ['monitor', 'cart', 'shield']
def pcard(n, p):
    name, price, note, feats, hot = p
    price_html = '<b>%s</b><small>%s</small>' % (price, note) if price.startswith('₹') else '<b class="w2-custom">Custom</b><small>%s</small>' % note
    return '<article class="w2-price%s" data-r data-tilt>%s<span class="w2-ic-box">%s</span><h3>%s</h3><div class="w2-amt">%s</div><ul>%s</ul><a class="w2-btn%s" href="#quote" data-lp-ev="cta" data-x="price-%d" data-need="%s">%s %s</a></article>' % (
        ' is-hot' if hot else '', '<span class="w2-ribbon">Most popular</span>' if hot else '', ic(pk_ic[n]), E(name), price_html,
        ''.join('<li>%s%s</li>' % (ic('check'), E(f)) for f in feats), '' if hot else ' w2-btn-ghost', n,
        E(['New business website', 'Online store', 'Something else'][n]), ['Get started', 'Get a quote', 'Choose care plan'][n], ic('arrow'))
pricing = f'''
<section class="w2-sec w2-pricing" id="pricing">
  {shapes('blob8', 'blob9', 'dots2')}
  <div class="w2-wrap">
    <div class="w2-head w2-head-center">{eyebrow('Pricing')}<h2 class="w2-h2" data-r>Flexible plans for {g('your business needs.')}</h2><p class="w2-p" data-r>Simple, transparent pricing for Indian businesses. Domain and hosting are quoted separately, in your name.</p></div>
    <div class="w2-prices">{''.join(pcard(n, p) for n, p in enumerate(S['packages']))}</div>
  </div>
</section>
'''

need_opts = ''.join('<option>%s</option>' % E(x) for x in S['need'])
quote = f'''
<section class="w2-sec w2-quote" id="quote">
  <div class="w2-wrap"><div class="w2-quote-card">
    {shapes('qblob1', 'qblob2', 'qring', 'qdots')}
    <div class="w2-quote-side">
      <p class="w2-eyebrow light" data-r><span></span>Get a quote</p>
      <h2 class="w2-h2 light" data-r>Tell us about your <span class="w2-grad-light">website requirements.</span></h2>
      <p class="w2-p light" data-r>Share a few details and our team will call you with the right plan and a clear, written quote.</p>
      <ul class="w2-contact" data-r>
        <li><span class="w2-ic-box sm g">{ic('wa')}</span><span><small>WhatsApp</small><a href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="quote">{DISP}</a></span></li>
        <li><span class="w2-ic-box sm">{ic('phone')}</span><span><small>Call</small><a href="tel:{TEL}" data-lp-ev="call" data-x="quote">{DISP}</a></span></li>
        <li><span class="w2-ic-box sm p">{ic('clock')}</span><span><small>Working hours</small>Mon–Sat, 10 am–7 pm</span></li>
      </ul>
      <ul class="w2-safe" data-r><li>{ic('check')}Quick response from our team</li><li>{ic('check')}Clear and honest communication</li><li>{ic('check')}No spam, no unnecessary calls</li></ul>
    </div>
    <form class="w2-form" data-lp-form novalidate data-r>
      <div class="w2-form-h"><b>Free consultation</b><span>Takes about 1 minute</span></div>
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
      <button class="w2-btn w2-btn-block" type="submit">Send enquiry {ic('arrow')}</button>
      <p class="lp-form-msg" role="status"></p>
      <p class="w2-fine">{ic('lock')} Your details are only used to contact you about this enquiry.</p>
    </form>
  </div></div>
</section>
'''

faqs = ''.join('<details class="w2-faq" data-r><summary data-lp-ev="faq" data-x="q%d">%s<i aria-hidden="true"></i></summary><div><p>%s</p></div></details>' % (n + 1, E(q), E(a)) for n, (q, a, *_) in enumerate(S['faq']))
faq = f'''
<section class="w2-sec w2-faqs" id="faq">
  {shapes('blob3', 'pill2')}
  <div class="w2-wrap w2-split w2-split-sticky w2-faq-grid">
    <div class="w2-sticky">
      {eyebrow('FAQ')}
      <h2 class="w2-h2" data-r>Frequently asked {g('questions.')}</h2>
      <p class="w2-p" data-r>Quick answers to help you decide. Still unsure? Ask our assistant or call us.</p>
      <div class="w2-faq-help" data-r>
        <button type="button" class="w2-btn" data-lp-agent-open>{ic('spark')} Ask our assistant</button>
        <a class="w2-btn w2-btn-ghost" href="tel:{TEL}" data-lp-ev="call" data-x="faq">{ic('phone')} {DISP}</a>
      </div>
    </div>
    <div class="w2-faq-list">{faqs}</div>
  </div>
</section>
'''

final = f'''
<section class="w2-final">
  <div class="w2-wrap"><div class="w2-final-in" data-r>
    {shapes('fblob1', 'fblob2', 'fring', 'fdots')}
    <p class="w2-badge light"><span class="w2-dot"></span>Free consultation · Mon–Sat, 10 am–7 pm</p>
    <h2 class="w2-h2 light">Ready to get a website that brings more customers?</h2>
    <p class="w2-p light">Tell us about your business and we’ll suggest the right website, with a clear written quote.</p>
    <div class="w2-ctas"><a class="w2-btn w2-btn-white" href="#quote" data-lp-ev="cta" data-x="final">Get a free quote {ic('arrow')}</a><a class="w2-btn w2-btn-wa" href="{E(WA)}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="final">{ic('wa')} Chat on WhatsApp</a></div>
  </div></div>
</section>
'''

out = (hero + facts_html + industries + problem + services
       + strip(1, 'Free consultation', 'Not sure which website fits your business?', 'Tell us what you do. We’ll suggest the right pages, features and a clear quote.', 'Get free advice')
       + work
       + strip(2, 'Made for your industry', 'Want a website like these for your business?', 'We design around your products, photos and customers, not a template.', 'Get a website like this')
       + process + included + pricing
       + strip(3, 'Quick start', 'Ready to start this week?', 'Send your details now and our team will call you during working hours.', 'Start my website', 'New business website')
       + quote + faq + final)
(ROOT / 'lp-core' / 'web2-body.html').write_text(out.strip() + '\n')
print(len(out))
