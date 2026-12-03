#!/usr/bin/env python3
"""Builds the editable bodies of the CRM and ERP landing pages (r104) in the same design system as the website page.
Output: lp-core/crm2-body.html and lp-core/erp2-body.html (seeded into Admin > Pages, slugs crm-development / erp-development).
All screens are illustrations with sample data."""
import json, subprocess, urllib.parse, html, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[1]
ALL = json.loads(subprocess.check_output(['php', '-r', 'function e($s){return $s;} require "%s/lp-core/content.php"; echo json_encode(lp_services(), JSON_UNESCAPED_UNICODE);' % ROOT]))
PH = '917075146751'; TEL = '+917075146751'; DISP = '+91 70751 46751'
E = html.escape
def ic(n, c='ic'): return '<svg class="%s" aria-hidden="true"><use href="#i-%s"/></svg>' % (c, n)
def g(t): return '<span class="w2-grad">%s</span>' % t
def eb(t): return '<p class="w2-eyebrow" data-r><span></span>%s</p>' % t
def wa_link(S): return 'https://wa.me/%s?text=%s' % (PH, urllib.parse.quote('Hi H View 👋 I need help with: %s (from: %s page) [%s]' % (S['wa'], S['name'], S['tag'])))
def checks(items): return ''.join('<li>%s%s</li>' % (ic('check'), x) for x in items)
def win(title, body, right='Sample data', side=True, active=1):
    sb = '<div class="ui-side">%s</div>' % ''.join('<i%s></i>' % (' class="on"' if n == active else '') for n in range(6)) if side else ''
    return '<div class="ui"><div class="ui-bar"><i></i><i></i><i></i><b>%s</b><span>%s</span></div><div class="ui-body"%s>%s<div class="ui-main">%s</div></div></div>' % (title, right, '' if side else ' style="grid-template-columns:1fr"', sb, body)
def kpis(items): return '<div class="ui-kpis">%s</div>' % ''.join('<div class="ui-kpi"><small>%s</small><b>%s</b>%s</div>' % (a, b, ('<em%s>%s</em>' % (' class="dn"' if c.startswith('▼') else '', c)) if c else '') for a, b, c in items)

def strip(n, S, kick, title, sub, btn, need=''):
    return f'''
<section class="w2-strip-wrap" aria-label="{E(title)}"><div class="w2-wrap"><div class="w2-strip w2-strip-{n}" data-r>
  <i class="w2-strip-art" aria-hidden="true"></i><div class="w2-strip-ic">{ic(['spark', 'layers', 'rocket'][(n - 1) % 3])}</div>
  <div class="w2-strip-copy"><small>{kick}</small><h3>{title}</h3><p>{sub}</p></div>
  <div class="w2-strip-cta"><a class="w2-btn" href="#quote" data-lp-ev="cta" data-x="strip{n}"{(' data-need="%s"' % E(need)) if need else ''}>{btn} {ic('arrow')}</a><a class="w2-btn w2-btn-wa w2-btn-icon" href="{E(wa_link(S))}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="strip{n}" aria-label="Chat on WhatsApp">{ic('wa')}</a></div>
</div></div></section>
'''

def quick(S):
    return f'''<form class="w2-quick" data-w2-quick novalidate data-r>
        <label class="w2-sr" for="q-name">Your name</label><input id="q-name" name="name" autocomplete="name" placeholder="Your name" maxlength="80" required>
        <label class="w2-sr" for="q-phone">Mobile number</label><input id="q-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" placeholder="Mobile number" maxlength="14" required>
        <input class="w2-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="w2-btn" type="submit">Get a free quote {ic('arrow')}</button>
        <p class="w2-quick-msg" role="status"></p>
      </form>
      <p class="w2-hero-alt" data-r>or <a href="{E(wa_link(S))}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="hero">{ic('wa')} chat on WhatsApp</a> · <a href="tel:{TEL}" data-lp-ev="call" data-x="hero">{ic('phone')} {DISP}</a></p>'''

def facts(items):
    return '<section class="w2-facts" aria-label="Key facts"><div class="w2-wrap"><ul class="w2-facts-in">%s</ul></div></section>' % ''.join('<li data-r><span class="w2-ic-box">%s</span><span><b>%s</b>%s</span></li>' % (ic(i), a, b) for i, a, b in items)

IND_IC = {'Real estate': 'building', 'Education & coaching': 'cap', 'Clinics & hospitals': 'cross', 'Insurance & finance': 'shield', 'Travel agencies': 'plane', 'Interior design': 'layout', 'Automobile dealers': 'truck', 'B2B sales teams': 'users', 'Gyms & fitness': 'bolt', 'Service businesses': 'headset',
          'Traders & distributors': 'truck', 'Wholesalers': 'box', 'Manufacturers': 'factory', 'Retail chains': 'store', 'Pharma distributors': 'cross', 'FMCG agencies': 'cart', 'Hardware & electricals': 'plug', 'Textiles & garments': 'scissors', 'Food processing': 'food', 'Service companies': 'headset'}
def marquee(S, label):
    chips = ''.join('<li>%s<span>%s</span></li>' % (ic(IND_IC.get(x, 'store')), E(x)) for x in S['industries'])
    return f'<section class="w2-inds" aria-label="Industries"><p class="w2-inds-h" data-r>{label}</p><div class="w2-marquee"><ul class="w2-mq-track">{chips}</ul><ul class="w2-mq-track" aria-hidden="true">{chips}</ul></div></section>'

def pricing(S, title, sub):
    icons = ['rocket', 'layers', 'shield']; needs = [S['need'][0], S['need'][-2], 'Something else']; btns = ['Get started', 'Get a quote', 'Ask about plans']
    cards = ''
    for n, (name, price, note, feats, hot) in enumerate(S['packages']):
        amt = '<b>%s</b><small>%s</small>' % (price, note) if price.startswith('₹') else '<b class="w2-custom">%s</b><small>%s</small>' % (price, note)
        cards += '<article class="w2-price%s" data-r data-tilt>%s<span class="w2-ic-box">%s</span><h3>%s</h3><div class="w2-amt">%s</div><ul>%s</ul><a class="w2-btn%s" href="#quote" data-lp-ev="cta" data-x="price-%d" data-need="%s">%s %s</a></article>' % (
            ' is-hot' if hot else '', '<span class="w2-ribbon">Most popular</span>' if hot else '', ic(icons[n]), E(name), amt, checks(E(f) for f in feats), '' if hot else ' w2-btn-ghost', n, E(needs[n]), btns[n], ic('arrow'))
    return f'''
<section class="w2-sec w2-pricing" id="pricing"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('Pricing')}<h2 class="w2-h2" data-r>{title}</h2><p class="w2-p" data-r>{sub}</p></div>
  <div class="w2-prices">{cards}</div>
</div></section>
'''

def quote(S, title, sub, budgets):
    need = ''.join('<option>%s</option>' % E(x) for x in S['need'])
    bud = ''.join('<option>%s</option>' % b for b in budgets)
    return f'''
<section class="w2-sec w2-quote" id="quote"><div class="w2-wrap"><div class="w2-quote-card">
  <div class="w2-shapes" aria-hidden="true"><i class="s-qblob1"></i><i class="s-qblob2"></i><i class="s-qring"></i><i class="s-qdots"></i></div>
  <div class="w2-quote-side">
    <p class="w2-eyebrow light" data-r><span></span>Get a quote</p>
    <h2 class="w2-h2 light" data-r>{title}</h2>
    <p class="w2-p light" data-r>{sub}</p>
    <ul class="w2-contact" data-r>
      <li><span class="w2-ic-box sm g">{ic('wa')}</span><span><small>WhatsApp</small><a href="{E(wa_link(S))}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="quote">{DISP}</a></span></li>
      <li><span class="w2-ic-box sm">{ic('phone')}</span><span><small>Call</small><a href="tel:{TEL}" data-lp-ev="call" data-x="quote">{DISP}</a></span></li>
      <li><span class="w2-ic-box sm p">{ic('clock')}</span><span><small>Working hours</small>Mon–Sat, 10 am–7 pm</span></li>
    </ul>
    <ul class="w2-safe" data-r><li>{ic('check')}Free consultation, no obligation</li><li>{ic('check')}Fixed quote in writing</li><li>{ic('check')}No spam, no unnecessary calls</li></ul>
  </div>
  <form class="w2-form" data-lp-form novalidate data-r>
    <div class="w2-form-h"><b>Free consultation</b><span>Takes about 1 minute</span></div>
    <div class="w2-fgrid">
      <label><span>Full name <i>*</i></span><input name="name" autocomplete="name" required maxlength="80" placeholder="Your name"></label>
      <label><span>Mobile number <i>*</i></span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel" required maxlength="14" placeholder="10-digit mobile number"></label>
      <label><span>Business / organisation</span><input name="business" autocomplete="organization" maxlength="120" placeholder="Your business name"></label>
      <label><span>Your city</span><input name="city" autocomplete="address-level2" maxlength="60" placeholder="e.g. Hyderabad"></label>
      <label><span>What do you need?</span><select name="need"><option value="">Select an option</option>{need}</select></label>
      <label><span>Your budget <small>(optional)</small></span><select name="budget"><option value="">Select budget range</option>{bud}<option>Not sure yet</option></select></label>
      <label class="w2-full"><span>Message <small>(optional)</small></span><textarea name="message" rows="3" maxlength="1000" placeholder="Tell us how you work today, team size, or features you need…"></textarea></label>
    </div>
    <input class="w2-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <button class="w2-btn w2-btn-block" type="submit">Send enquiry {ic('arrow')}</button>
    <p class="lp-form-msg" role="status"></p>
    <p class="w2-fine">{ic('lock')} Your details are only used to contact you about this enquiry.</p>
  </form>
</div></div></section>
'''

def faq(S, help_text):
    items = ''.join('<details class="w2-faq" data-r><summary data-lp-ev="faq" data-x="q%d">%s<i aria-hidden="true"></i></summary><div><p>%s</p></div></details>' % (n + 1, E(q), E(a)) for n, (q, a, *_) in enumerate(S['faq']))
    return f'''
<section class="w2-sec w2-faqs" id="faq"><div class="w2-wrap w2-split w2-split-sticky w2-faq-grid">
  <div class="w2-sticky">{eb('FAQ')}<h2 class="w2-h2" data-r>Frequently asked {g('questions.')}</h2><p class="w2-p" data-r>{help_text}</p>
    <div class="w2-faq-help" data-r><button type="button" class="w2-btn" data-lp-agent-open>{ic('spark')} Ask our assistant</button><a class="w2-btn w2-btn-ghost" href="tel:{TEL}" data-lp-ev="call" data-x="faq">{ic('phone')} {DISP}</a></div></div>
  <div class="w2-faq-list">{items}</div>
</div></section>
'''

def final(S, title, sub):
    return f'''
<section class="w2-final"><div class="w2-wrap"><div class="w2-final-in" data-r>
  <div class="w2-shapes" aria-hidden="true"><i class="s-fblob1"></i><i class="s-fblob2"></i><i class="s-fring"></i><i class="s-fdots"></i></div>
  <p class="w2-badge light"><span class="w2-dot"></span>Free consultation · Mon–Sat, 10 am–7 pm</p>
  <h2 class="w2-h2 light">{title}</h2><p class="w2-p light">{sub}</p>
  <div class="w2-ctas"><a class="w2-btn w2-btn-white" href="#quote" data-lp-ev="cta" data-x="final">Get a free quote {ic('arrow')}</a><a class="w2-btn w2-btn-wa" href="{E(wa_link(S))}" target="_blank" rel="noopener" data-lp-ev="wa" data-x="final">{ic('wa')} Chat on WhatsApp</a></div>
</div></div></section>
'''

def steps_h(S, title, sub):
    icons = ['chat', 'layout', 'code', 'rocket']
    lis = ''.join('<li data-r><span class="w2-ic-box">%s</span><h3>%s</h3><p>%s</p></li>' % (ic(icons[n]), E(a), E(b)) for n, (a, b) in enumerate(S['process']))
    return f'''
<section class="w2-sec" id="process"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('How we work')}<h2 class="w2-h2" data-r>{title}</h2><p class="w2-p" data-r>{sub}</p></div>
  <ol class="w2-steps-h">{lis}</ol>
</div></section>
'''

def zrow(n, rev, title, text, bullets, art, cta_need, cta='Get a quote for this', floats=''):
    return f'''<div class="w2-zrow{' rev' if rev else ''}">
    <div class="w2-zcopy" data-r><span class="w2-num">0{n}</span><h3>{title}</h3><p>{text}</p><ul>{checks(bullets)}</ul><a class="w2-link" href="#quote" data-lp-ev="cta" data-x="feature-{n}" data-need="{E(cta_need)}">{cta} {ic('arrow')}</a></div>
    <div class="w2-zart{' r-left' if rev else ' r-right'}" data-r>{art}{floats}</div>
  </div>'''

def fl(cls, icon, b, t, notify=False):
    if notify: return '<div class="w2-float %s w2-notify"><i>%s</i><span><b>%s</b>%s</span></div>' % (cls, ic('wa'), b, t)
    return '<div class="w2-float %s">%s<span><b>%s</b>%s</span></div>' % (cls, ic(icon), b, t)

# =====================================================================================  CRM
C = ALL['crm']
pipe = win('H View CRM · Sales pipeline', kpis([('New leads today', '12', '▲ 4'), ('Follow-ups due', '5', ''), ('Quotes sent', '9', ''), ('Won this month', '18', '▲ 22%')]) + '''
<div class="ui-board">
 <div class="ui-col"><small>New <span>3</span></small><div class="ui-lead"><b>Priya S.</b><span><i class="ui-chip">Website</i>₹45k</span></div><div class="ui-lead"><b>Rahul M.</b><span><i class="ui-chip g">WhatsApp</i>₹18k</span></div><div class="ui-lead"><b>Anita K.</b><span><i class="ui-chip p">Insta ad</i>₹26k</span></div></div>
 <div class="ui-col"><small>Contacted <span>2</span></small><div class="ui-lead mv"><b>Vikram T.</b><span><i class="ui-chip v">Call</i>₹60k</span></div><div class="ui-lead"><b>Meena R.</b><span><i class="ui-chip">Website</i>₹22k</span></div></div>
 <div class="ui-col"><small>Quoted <span>2</span></small><div class="ui-lead"><b>Suresh P.</b><span><i class="ui-chip k">Referral</i>₹1.2L</span></div><div class="ui-lead"><b>Kavya N.</b><span><i class="ui-chip g">WhatsApp</i>₹32k</span></div></div>
 <div class="ui-col"><small>Won <span>1</span></small><div class="ui-lead"><b>Arjun D.</b><span><i class="ui-chip g">Won ✓</i>₹45k</span></div></div>
</div>''')
crm_hero = f'''
<!-- hv:full -->
<section class="w2-hero" id="top"><div class="w2-wrap w2-hero-grid">
  <div class="w2-hero-copy">
    <p class="w2-badge" data-r><span class="w2-dot"></span>Custom CRM development · starting from <b>₹19,999</b></p>
    <h1 class="w2-h1" data-r>Never {g('lose a lead')} in WhatsApp chats or Excel again.</h1>
    <p class="w2-lead" data-r>{E(C['sub'])}</p>
    {quick(C)}
    <ul class="w2-hero-feats" data-r><li>{ic('layers')}<span>Visual sales<br>pipeline</span></li><li>{ic('bell')}<span>Follow-up<br>reminders</span></li><li>{ic('chart')}<span>Reports by<br>source &amp; person</span></li></ul>
  </div>
  <div class="w2-hero-ui" data-r>{pipe}
    {fl('w2-f1', 'bell', 'Follow-up due', 'Call Priya S. at 4:00 pm')}
    {fl('w2-f3', '', 'New lead from WhatsApp', '“Need a 2BHK near Kondapur”', True)}
  </div>
</div></section>
'''
crm_facts = facts([('tag', 'From ₹19,999', 'starter CRM: leads, pipeline, reminders, reports'), ('users', 'No per-user fees', 'pay for the build + a monthly plan'), ('wa', 'WhatsApp-friendly', 'templates and one-tap WhatsApp'), ('shield', 'Secure &amp; backed up', 'daily backups, only your team logs in')])
crm_vs = f'''
<section class="w2-sec" id="why"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('The problem we solve')}<h2 class="w2-h2" data-r>From scattered chats to {g('one clear pipeline.')}</h2><p class="w2-p" data-r>Most growing businesses don’t lose customers to competitors. They lose them to missed follow-ups.</p></div>
  <div class="w2-vs">
    <div class="w2-vs-card w2-vs-bad" data-r><h3>{ic('close')} Without a CRM</h3><ul>
      <li><i>×</i>Enquiries scattered across WhatsApp, calls and notebooks</li><li><i>×</i>Hot leads go cold because nobody called back on time</li><li><i>×</i>No idea which source, salesperson or offer brings sales</li><li><i>×</i>Customer history leaves when a staff member leaves</li></ul></div>
    <div class="w2-vs-mid" aria-hidden="true"><span>{ic('arrow')}</span></div>
    <div class="w2-vs-card w2-vs-good" data-r><h3>{ic('check')} With an H View CRM</h3><ul>
      <li><i>✓</i>Every lead in one list, with its source recorded</li><li><i>✓</i>A daily follow-up list and reminders for every user</li><li><i>✓</i>Reports by source, person and month in seconds</li><li><i>✓</i>Full history of calls, chats and quotes, kept in your CRM</li></ul></div>
  </div>
</div></section>
'''
inbox = win('Leads · All sources', '''<div class="ui-h"><b>Lead inbox</b><span class="ui-btn">+ Add lead</span></div>
<div class="ui-row ui-th" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><span>Name</span><span>Source</span><span>Assigned</span><span>Status</span></div>
<div class="ui-row" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><b>Priya Sharma</b><span><i class="ui-chip">Website form</i></span><span>Ravi</span><span><i class="ui-chip p">New</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><b>Rahul Mehta</b><span><i class="ui-chip g">WhatsApp</i></span><span>Divya</span><span><i class="ui-chip v">Contacted</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><b>Anita Kapoor</b><span><i class="ui-chip p">Instagram ad</i></span><span>Ravi</span><span><i class="ui-chip p">New</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><b>Vikram Tiwari</b><span><i class="ui-chip v">Phone call</i></span><span>Sana</span><span><i class="ui-chip">Quoted</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr 1fr 1fr .9fr"><b>Meena Rao</b><span><i class="ui-chip k">Walk-in</i></span><span>Divya</span><span><i class="ui-chip g">Won</i></span></div>''', active=1)
follow = win('Follow-ups · This week', '''<div class="ui-days"><span>Mon<b>8</b></span><span>Tue<b>9</b></span><span class="on">Wed<b>10</b></span><span>Thu<b>11</b></span><span>Fri<b>12</b></span><span>Sat<b>13</b></span><span>Sun<b>14</b></span></div>
<div class="ui-h"><b>Today · 5 follow-ups</b><small>Ravi</small></div>
<div class="ui-row" style="grid-template-columns:20px 54px 1fr auto"><i class="ui-check on"></i><small>10:30</small><span><b>Rahul M.</b> · send price list</span><span class="ui-btn g">WhatsApp</span></div>
<div class="ui-row" style="grid-template-columns:20px 54px 1fr auto"><i class="ui-check on"></i><small>12:00</small><span><b>Meena R.</b> · confirm visit</span><span class="ui-btn l">Call</span></div>
<div class="ui-row" style="grid-template-columns:20px 54px 1fr auto"><i class="ui-check"></i><small>16:00</small><span><b>Priya S.</b> · first call</span><span class="ui-btn l">Call</span></div>
<div class="ui-row" style="grid-template-columns:20px 54px 1fr auto"><i class="ui-check"></i><small>17:30</small><span><b>Kavya N.</b> · quote reminder</span><span class="ui-btn g">WhatsApp</span></div>''', active=2)
team = win('Team · This month', '''<div class="ui-row ui-th" style="grid-template-columns:1.6fr .9fr .6fr .6fr 1fr"><span>Member</span><span>Role</span><span>Leads</span><span>Won</span><span>Target</span></div>
<div class="ui-row" style="grid-template-columns:1.6fr .9fr .6fr .6fr 1fr"><span style="display:flex;gap:8px;align-items:center"><i class="ui-av b">R</i><b>Ravi K.</b></span><span><i class="ui-chip">Sales</i></span><span>42</span><span>9</span><div class="ui-meter"><i style="--w:78%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.6fr .9fr .6fr .6fr 1fr"><span style="display:flex;gap:8px;align-items:center"><i class="ui-av p">D</i><b>Divya S.</b></span><span><i class="ui-chip">Sales</i></span><span>36</span><span>7</span><div class="ui-meter"><i style="--w:64%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.6fr .9fr .6fr .6fr 1fr"><span style="display:flex;gap:8px;align-items:center"><i class="ui-av v">S</i><b>Sana A.</b></span><span><i class="ui-chip">Sales</i></span><span>28</span><span>5</span><div class="ui-meter"><i style="--w:50%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.6fr .9fr .6fr .6fr 1fr"><span style="display:flex;gap:8px;align-items:center"><i class="ui-av">M</i><b>Manager</b></span><span><i class="ui-chip v">Admin</i></span><span>All</span><span>21</span><div class="ui-meter"><i style="--w:84%"></i></div></div>''', active=3)
reports = win('Reports · November', kpis([('Leads', '186', '▲ 14%'), ('Won', '21', '▲ 3'), ('Conversion', '11.3%', ''), ('Avg. deal', '₹38k', '')]) + '''
<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:12px"><div class="ui-card"><div class="ui-h"><b style="font-size:13px">Leads by source</b></div><div class="ui-bars"><i style="--h:82%"></i><i style="--h:64%"></i><i style="--h:46%"></i><i style="--h:30%"></i><i style="--h:22%"></i></div><div class="ui-legend"><span>Website</span><span>WhatsApp</span><span>Ads</span><span>Calls</span><span>Referral</span></div></div>
<div class="ui-card" style="display:flex;flex-direction:column;align-items:center;gap:8px"><b style="font-size:13px;color:#0e1a4a">Won by person</b><div class="ui-donut"></div></div></div>''', active=4)
crm_zz = f'''
<section class="w2-sec" id="features"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('What your CRM does')}<h2 class="w2-h2" data-r>Everything your sales team needs, {g('nothing they don’t.')}</h2><p class="w2-p" data-r>Built around how your team sells today. Every screen below is an example; yours follows your own stages, fields and reports.</p></div>
  <div class="w2-zz">
  {zrow(1, False, 'All your leads in one place', 'Website forms, landing pages, WhatsApp enquiries, calls and walk-ins land in one list, with the source recorded so you know what works.', ['Website &amp; landing page forms flow in automatically', 'Import your existing leads from Excel or Sheets', 'Assign leads to the right person'], inbox, 'Connect website & WhatsApp leads', floats=fl('w2-zf1', 'users', 'Auto-assigned', 'New lead → Ravi'))}
  {zrow(2, True, 'Follow-ups that actually happen', 'Each person gets a daily follow-up list with reminders, and one tap to call or send a WhatsApp template. No more “I forgot to call back”.', ['Daily to-do list for every user', 'WhatsApp message templates', 'Notes and history on every lead'], follow, 'Sales pipeline & follow-ups', floats=fl('w2-zf2', 'bell', 'Reminder', '4 calls due today'))}
  {zrow(3, False, 'Your team, organised', 'Give salespeople their own leads and targets, while managers see everything. Roles and permissions keep data where it belongs.', ['Role-based access for staff', 'Targets and performance per person', 'Lead history stays when staff change'], team, 'Lead management CRM')}
  {zrow(4, True, 'Reports that matter', 'See leads by source, conversion, sales by person and month in seconds, so you spend money on what actually brings customers.', ['Leads by source and campaign', 'Conversion and sales by person', 'Export to Excel any time'], reports, 'Lead management CRM', floats=fl('w2-zf1', 'chart', 'Best source', 'Website form'))}
  </div>
</div></section>
'''
journey = [('chat', 'Enquiry arrives', 'website, WhatsApp, call'), ('users', 'Auto-assigned', 'to the right person'), ('bell', 'Follow-up reminder', 'nobody forgets'), ('doc', 'Quote sent', 'from the CRM'), ('trophy', 'Deal won', 'payment recorded'), ('refresh', 'Repeat &amp; referrals', 'history for next time')]
crm_journey = f'''
<section class="w2-sec" id="journey"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('Lead journey')}<h2 class="w2-h2" data-r>Every lead follows a {g('clear journey.')}</h2><p class="w2-p" data-r>From the first message to a repeat customer, each step is tracked, so nothing falls through the cracks.</p></div>
  <ol class="w2-htl" data-htl style="--n:6">{''.join('<li><span class="w2-ic-box">%s</span><b>%s</b><small>%s</small></li>' % (ic(i), a, b) for i, a, b in journey)}</ol>
</div></section>
'''
crm_inds = [('building', 'Real estate', 'Track site visits and bookings for every enquiry.', ['Enquiry', 'Site visit', 'Negotiation', 'Booked']),
            ('cap', 'Education &amp; coaching', 'Follow every student from enquiry to admission.', ['Enquiry', 'Counselling', 'Demo class', 'Admitted']),
            ('cross', 'Clinics &amp; hospitals', 'Patient enquiries, appointments and follow-ups.', ['Enquiry', 'Appointment', 'Consulted', 'Follow-up']),
            ('shield', 'Insurance &amp; finance', 'Needs calls, proposals and renewals in one place.', ['Lead', 'Needs call', 'Proposal', 'Policy issued']),
            ('layout', 'Interior design', 'From site measurement to signed design.', ['Enquiry', 'Site measure', 'Design', 'Signed']),
            ('users', 'B2B sales teams', 'Meetings, proposals and orders for every account.', ['Lead', 'Meeting', 'Proposal', 'Order']),
            ('plane', 'Travel agencies', 'Itineraries and quotes that convert to bookings.', ['Enquiry', 'Itinerary', 'Quote', 'Booked']),
            ('bolt', 'Gyms &amp; fitness', 'Trials and plans that turn into memberships.', ['Enquiry', 'Trial', 'Plan sent', 'Member'])]
crm_car = f'''
<section class="w2-sec" id="industries">
  <div class="w2-wrap"><div class="w2-head w2-head-row">
    <div>{eb('Made for your industry')}<h2 class="w2-h2" data-r>A pipeline that matches {g('how you sell.')}</h2><p class="w2-p" data-r>Examples of stages we set up for different businesses. Yours will use your own words and steps.</p></div>
    <div class="w2-car-ctl" data-r><button type="button" class="w2-car-btn" data-car-prev aria-label="Previous">{ic('left')}</button><button type="button" class="w2-car-btn" data-car-next aria-label="Next">{ic('right')}</button></div>
  </div></div>
  <div class="w2-car" data-car tabindex="0" aria-label="Industries"><div class="w2-car-track">{''.join('<div class="w2-slide"><article class="w2-icard"><span class="w2-ic-box">%s</span><h3>%s</h3><p>%s</p><div class="w2-stages">%s</div></article></div>' % (ic(i), t, d, ''.join('<span>%s</span>' % s for s in st)) for i, t, d, st in crm_inds)}</div></div>
  <div class="w2-wrap"><div class="w2-car-dots" data-car-dots></div></div>
</section>
'''
integ = [('monitor', 'Website &amp; landing pages', 'Enquiry forms go straight into the CRM'), ('wa', 'WhatsApp', 'One-tap chat and message templates'), ('phone', 'Calls', 'Click-to-call and call notes'), ('spark', 'Meta &amp; Google lead ads', 'Can be connected to bring ad leads in'),
         ('download', 'Excel &amp; Google Sheets', 'Import existing data, export any time'), ('mail', 'Email alerts', 'New-lead and follow-up notifications'), ('doc', 'Quotes &amp; invoices', 'Add as a module when you are ready'), ('rupee', 'Payments', 'Track payments against each deal')]
crm_integ = f'''
<section class="w2-sec" id="integrations"><div class="w2-wrap">
  <div class="w2-head w2-head-split"><div>{eb('Connects with what you use')}<h2 class="w2-h2" data-r>Leads from everywhere, {g('in one CRM.')}</h2></div><p class="w2-p" data-r>Start with the essentials and add connections as you grow. We confirm exactly what we connect for you in the written quote.</p></div>
  <div class="w2-grid4">{''.join('<div class="w2-tile" data-r><span class="w2-ic-box sm">%s</span><span><b>%s</b><small>%s</small></span></div>' % (ic(i), a, b) for i, a, b in integ)}</div>
</div></section>
'''
crm_body = (crm_hero + crm_facts + marquee(C, 'CRMs for <b>sales teams across India</b>') + crm_vs + crm_zz
    + strip(1, C, 'Free consultation', 'Still managing leads in Excel or WhatsApp?', 'We’ll import your existing sheet and set up a pipeline that fits your team.', 'Get a CRM quote', 'Replace Excel / Google Sheets')
    + crm_journey + crm_car + crm_integ
    + steps_h(C, f'From first call to {g("a CRM your team uses.")}', 'We map your process, build it, import your data and train your team.')
    + pricing(C, f'Pay once to build, {g("no per-user fees.")}', 'Start with a starter CRM and add modules like quotes, billing or automation later.')
    + strip(2, C, 'See it for your business', 'Want to see how your CRM could look?', 'Book a free call and we’ll sketch your pipeline and screens with you.', 'Book a free call', 'Lead management CRM')
    + quote(C, f'Tell us how your <span class="w2-grad-light">team sells today.</span>', 'Share a few details and we’ll call you with a plan and a clear, written quote.', ['₹19,999 – ₹35,000', '₹35,000 – ₹75,000', '₹75,000 – ₹1,50,000', '₹1,50,000+'])
    + faq(C, 'Quick answers about cost, timelines, data and training. Still unsure? Ask our assistant or call us.')
    + final(C, 'Ready to stop losing leads?', 'Tell us how your team works and we’ll suggest the right CRM, with a clear written quote.'))

# =====================================================================================  ERP
R = ALL['erp']
LINE = '<svg class="ui-line" viewBox="0 0 400 120" preserveAspectRatio="none"><defs><linearGradient id="uiG" x1="0" x2="1"><stop offset="0" stop-color="#1e4cff"/><stop offset=".5" stop-color="#6553d9"/><stop offset="1" stop-color="#d81b76"/></linearGradient><linearGradient id="uiA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6553d9" stop-opacity=".22"/><stop offset="1" stop-color="#6553d9" stop-opacity="0"/></linearGradient></defs><path class="a" d="M0 92 L57 80 L114 86 L171 58 L228 64 L285 36 L342 44 L400 18 L400 120 L0 120Z"/><path class="l" d="M0 92 L57 80 L114 86 L171 58 L228 64 L285 36 L342 44 L400 18"/></svg>'
dash = win('H View ERP · Owner dashboard', kpis([('Today’s sales', '₹84,250', '▲ 12%'), ('Receivables', '₹1,26,400', '▼ 8 overdue'), ('Low-stock items', '3', ''), ('Purchases due', '₹42,800', '')]) + f'''
<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:12px;margin-bottom:12px"><div class="ui-card"><div class="ui-h"><b style="font-size:13px">Sales this week</b><small>Mon – Sun</small></div>{LINE}</div>
<div class="ui-card"><div class="ui-h"><b style="font-size:13px">Top products</b></div>
<div class="ui-row" style="grid-template-columns:1fr 70px"><span>Steel pipe 2"</span><div class="ui-meter"><i style="--w:86%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1fr 70px"><span>PVC fittings</span><div class="ui-meter"><i style="--w:64%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1fr 70px"><span>Elbow joints</span><div class="ui-meter"><i style="--w:48%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1fr 70px"><span>Ball valves</span><div class="ui-meter lo"><i style="--w:18%"></i></div></div></div></div>
<div class="ui-card ui-hide-s"><div class="ui-h"><b style="font-size:13px">Recent invoices</b><span class="ui-btn">+ New invoice</span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .8fr"><b>INV-0482</b><span>Sri Balaji Traders</span><span class="r">₹32,096</span><span><i class="ui-chip g">Paid</i></span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .8fr"><b>INV-0481</b><span>Lakshmi Hardware</span><span class="r">₹18,640</span><span><i class="ui-chip p">Due</i></span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .8fr"><b>INV-0480</b><span>Om Sai Builders</span><span class="r">₹54,300</span><span><i class="ui-chip v">Part paid</i></span></div></div>''', active=0)
erp_hero = f'''
<!-- hv:full -->
<section class="w2-hero w2-hero-c" id="top"><div class="w2-wrap">
  <div class="w2-hero-copy">
    <p class="w2-badge" data-r><span class="w2-dot"></span>ERP &amp; GST billing software · starting from <b>₹29,999</b></p>
    <h1 class="w2-h1" data-r>Billing, stock and accounts in {g('one system')} built for you.</h1>
    <p class="w2-lead" data-r>{E(R['sub'])}</p>
    {quick(R)}
  </div>
  <div class="w2-hero-dash" data-r>{dash}
    {fl('w2-hd1', 'doc', 'GST invoice INV-0482', 'shared on WhatsApp')}
    {fl('w2-hd2', 'rupee', 'Payment received', '₹32,096 · Sri Balaji Traders')}
  </div>
</div></section>
'''
erp_facts = facts([('tag', 'From ₹29,999', 'first module: GST billing, payments, sales reports'), ('layers', 'Start small, grow', 'add stock, purchases, accounts later'), ('download', 'Works with Tally', 'export data for your accountant'), ('shield', 'No per-user licence fees', 'one-time build + monthly plan')])

inv = '''<div class="ui"><div class="ui-bar"><i></i><i></i><i></i><b>Tax invoice · INV-0482</b><span>Sample data</span></div><div class="ui-inv">
<div class="ui-inv-h"><div><b>Sri Balaji Traders</b><small>GSTIN 36ABCDE1234F1Z5 · Hyderabad</small></div><div style="text-align:right"><b style="font-size:13px">INV-0482</b><small>03 Dec 2026</small></div></div>
<div class="ui-row ui-th" style="grid-template-columns:2fr .7fr .5fr 1fr"><span>Item</span><span>HSN</span><span>Qty</span><span style="text-align:right">Amount</span></div>
<div class="ui-row" style="grid-template-columns:2fr .7fr .5fr 1fr"><b>Steel pipe 2"</b><span>7306</span><span>40</span><span class="r">₹18,400</span></div>
<div class="ui-row" style="grid-template-columns:2fr .7fr .5fr 1fr"><b>Elbow joints</b><span>7307</span><span>80</span><span class="r">₹3,200</span></div>
<div class="ui-row" style="grid-template-columns:2fr .7fr .5fr 1fr"><b>PVC fittings</b><span>3917</span><span>140</span><span class="r">₹5,600</span></div>
<div class="ui-tot"><span>Taxable value</span><b>₹27,200</b><span>CGST 9%</span><b>₹2,448</b><span>SGST 9%</span><b>₹2,448</b><span class="big">Total</span><b class="big">₹32,096</b></div>
<span class="ui-stamp">PAID</span></div></div>'''
stock = win('Inventory · All godowns', '''<div class="ui-h"><b>Stock</b><span class="ui-btn l">Transfer</span></div>
<div class="ui-row ui-th" style="grid-template-columns:1.5fr 1fr .6fr 1fr"><span>Item</span><span>Godown</span><span>Qty</span><span>Level</span></div>
<div class="ui-row" style="grid-template-columns:1.5fr 1fr .6fr 1fr"><b>Steel pipe 2"</b><span>Main</span><span>420</span><div class="ui-meter"><i style="--w:82%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.5fr 1fr .6fr 1fr"><b>PVC fittings</b><span>Main</span><span>1,260</span><div class="ui-meter"><i style="--w:70%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.5fr 1fr .6fr 1fr"><b>Elbow joints</b><span>Godown 2</span><span>310</span><div class="ui-meter"><i style="--w:52%"></i></div></div>
<div class="ui-row" style="grid-template-columns:1.5fr 1fr .6fr 1fr"><b>Ball valves <i class="ui-chip r">Low</i></b><span>Godown 2</span><span>18</span><div class="ui-meter lo"><i style="--w:14%"></i></div></div>''', active=2)
purch = win('Purchases · Orders', '''<div class="ui-h"><b>Purchase orders</b><span class="ui-btn">+ New PO</span></div>
<div class="ui-row ui-th" style="grid-template-columns:.8fr 1.6fr 1fr .9fr"><span>PO</span><span>Supplier</span><span>Amount</span><span>Status</span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .9fr"><b>PO-118</b><span>Jindal Steel Agencies</span><span class="r">₹2,10,000</span><span><i class="ui-chip g">Received</i></span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .9fr"><b>PO-119</b><span>Supreme Pipes Dist.</span><span class="r">₹86,500</span><span><i class="ui-chip v">In transit</i></span></div>
<div class="ui-row" style="grid-template-columns:.8fr 1.6fr 1fr .9fr"><b>PO-120</b><span>Valve House</span><span class="r">₹42,800</span><span><i class="ui-chip p">Bill due</i></span></div>''', active=3)
dues = win('Payments · Outstanding', '''<div class="ui-h"><b>Customer dues</b><small>Total ₹1,26,400</small></div>
<div class="ui-row" style="grid-template-columns:1.6fr 1fr .9fr auto"><b>Lakshmi Hardware</b><span class="r">₹18,640</span><span><i class="ui-chip p">12 days</i></span><span class="ui-btn g">Remind</span></div>
<div class="ui-row" style="grid-template-columns:1.6fr 1fr .9fr auto"><b>Om Sai Builders</b><span class="r">₹27,150</span><span><i class="ui-chip r">34 days</i></span><span class="ui-btn g">Remind</span></div>
<div class="ui-row" style="grid-template-columns:1.6fr 1fr .9fr auto"><b>Ganesh Electricals</b><span class="r">₹9,800</span><span><i class="ui-chip k">4 days</i></span><span class="ui-btn g">Remind</span></div>
<div class="ui-row" style="grid-template-columns:1.6fr 1fr .9fr auto"><b>Vijaya Constructions</b><span class="r">₹70,810</span><span><i class="ui-chip p">21 days</i></span><span class="ui-btn g">Remind</span></div>''', active=4)
rep = win('Reports · November', kpis([('Sales', '₹18.4L', '▲ 9%'), ('Gross profit', '₹3.1L', ''), ('GST payable', '₹1.2L', ''), ('Collections', '₹15.9L', '')]) + '''<div class="ui-card"><div class="ui-h"><b style="font-size:13px">Sales by month</b></div><div class="ui-bars"><i style="--h:48%"></i><i style="--h:56%"></i><i style="--h:52%"></i><i style="--h:66%"></i><i style="--h:72%"></i><i style="--h:88%"></i></div><div class="ui-legend"><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span></div></div>''', active=5)
branches = win('Settings · Branches &amp; users', '''<div class="ui-row ui-th" style="grid-template-columns:1.4fr .8fr .8fr 1fr"><span>Branch</span><span>Users</span><span>Today</span><span>Access</span></div>
<div class="ui-row" style="grid-template-columns:1.4fr .8fr .8fr 1fr"><b>Head office</b><span>4</span><span class="r">₹52,400</span><span><i class="ui-chip v">Owner, accounts</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr .8fr .8fr 1fr"><b>Branch 2 · Kukatpally</b><span>3</span><span class="r">₹21,850</span><span><i class="ui-chip">Billing only</i></span></div>
<div class="ui-row" style="grid-template-columns:1.4fr .8fr .8fr 1fr"><b>Godown · Patancheru</b><span>2</span><span class="r">—</span><span><i class="ui-chip k">Stock only</i></span></div>''', active=1)
mods = [('doc', 'Billing &amp; GST', inv, 'GST invoices with HSN codes and tax breakups, shared on WhatsApp in a tap.', ['GST invoices &amp; credit notes', 'Ready for e-way bills and e-invoicing', 'Your logo, terms and bank details'], 'GST billing software'),
        ('box', 'Inventory', stock, 'Stock in, stock out, godown-wise balances and low-stock alerts, updated with every bill.', ['Godown-wise stock &amp; transfers', 'Low-stock alerts', 'Batches or serial numbers if you need them'], 'Stock / inventory management'),
        ('truck', 'Purchases', purch, 'Purchase orders, goods received and supplier bills, with what you owe always up to date.', ['Purchase orders &amp; GRN', 'Supplier bills &amp; payments', 'Purchase vs sales comparison'], 'Purchases & suppliers'),
        ('rupee', 'Payments &amp; dues', dues, 'Customer outstanding with ageing, one-tap WhatsApp reminders and collection tracking.', ['Outstanding with ageing', 'WhatsApp payment reminders', 'Part payments &amp; receipts'], 'Accounts & reports'),
        ('chart', 'Reports', rep, 'Sales, profit, GST and collections in seconds, the reports you actually look at.', ['Daily, monthly &amp; yearly reports', 'GST summaries for filing', 'Export to Excel'], 'Accounts & reports'),
        ('branch', 'Branches &amp; users', branches, 'Multiple branches and godowns with role-based access for every user.', ['Branch-wise sales &amp; stock', 'Role-based user access', 'Owner sees everything'], 'Full ERP for my business')]
mtabs = ''.join('<button type="button" role="tab" class="w2-dtab%s" data-demo="%d" aria-selected="%s">%s%s</button>' % (' is-on' if n == 0 else '', n, 'true' if n == 0 else 'false', ic(m[0]), m[1]) for n, m in enumerate(mods))
mpanels = ''.join(f'''<div class="w2-demo{' is-on' if n == 0 else ''}" data-demo-panel="{n}" role="tabpanel"{'' if n == 0 else ' hidden'}>
  <div class="w2-demo-stage">{art}</div>
  <div class="w2-demo-info"><span class="w2-tag">Module {n + 1} of 6</span><h3>{t}</h3><p>{d}</p><ul>{checks(b)}</ul><a class="w2-btn" href="#quote" data-lp-ev="cta" data-x="module-{n}" data-need="{E(need)}">Get a quote for {t.split(' &amp;')[0].lower()} {ic('arrow')}</a></div>
</div>''' for n, (i, t, art, d, b, need) in enumerate(mods))
erp_mods = f'''
<section class="w2-sec w2-mods" id="modules"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('Modules')}<h2 class="w2-h2" data-r>Start with billing. {g('Add the rest as you grow.')}</h2><p class="w2-p" data-r>Every module below is an example screen. Yours follows your item types, schemes, godowns and reports.</p></div>
  <div class="w2-demos" data-demos>
    <div class="w2-dtabs" role="tablist" aria-label="ERP modules" data-r>{mtabs}</div>
    {mpanels}
    <div class="w2-demo-foot"><div class="w2-demo-prog"><i data-demo-bar></i></div><a class="w2-link" href="#quote" data-lp-ev="cta" data-x="modules">Plan my modules {ic('arrow')}</a></div>
  </div>
</div></section>
'''
flow = [('cart', 'Purchase order', 'Raise a PO to your supplier in seconds.'), ('truck', 'Goods received', 'Check in what arrived against the PO.'), ('box', 'Stock updated', 'Godown balances update automatically.'), ('doc', 'Sale &amp; GST invoice', 'Bill the customer and share on WhatsApp.'), ('rupee', 'Payment collected', 'Record payments and chase dues.'), ('chart', 'Reports &amp; GST data', 'Profit, stock and GST summaries ready.')]
erp_flow = f'''
<section class="w2-sec w2-process" id="workflow"><div class="w2-wrap w2-split w2-split-sticky">
  <div class="w2-sticky">{eb('How it flows')}<h2 class="w2-h2" data-r>One entry, {g('everything updates.')}</h2><p class="w2-p" data-r>No more entering the same thing in three registers. Each step feeds the next, from the purchase order to the GST summary.</p>
    <div class="w2-ctas" data-r><a class="w2-btn" href="#quote" data-lp-ev="cta" data-x="workflow" data-need="Full ERP for my business">Map my workflow {ic('arrow')}</a></div></div>
  <ol class="w2-steps" data-steps>{''.join('<li class="w2-step" data-r><span class="w2-ic-box">%s</span><div><span class="w2-step-n">Step 0%d</span><h3>%s</h3><p>%s</p></div></li>' % (ic(i), n + 1, t, d) for n, (i, t, d) in enumerate(flow))}</ol>
</div></section>
'''
rows = [('Fits your process', 'You adjust to standard screens', 'Built around how you already work'),
        ('Your item types, schemes &amp; godowns', 'Limited to built-in fields', 'Your own fields and rules'),
        ('Reports', 'Standard reports', 'The exact reports you look at'),
        ('Licence fees', 'Licence or subscription fees', 'No per-user licence fees'),
        ('Your accountant', 'Usually separate', 'Export to Tally for your accountant'),
        ('Growing later', 'Switch plans or products', 'Add modules one by one')]
erp_compare = f'''
<section class="w2-sec" id="why"><div class="w2-wrap">
  <div class="w2-head w2-head-center">{eb('Why custom')}<h2 class="w2-h2" data-r>Ready-made software, or {g('built for you?')}</h2><p class="w2-p" data-r>Ready-made software is great for standard accounting. When your business has its own way of working, a custom ERP fits it instead of forcing your team to change.</p></div>
  <div class="w2-table" data-r><table><thead><tr><th></th><th>Ready-made software</th><th>H View custom ERP</th></tr></thead><tbody>{''.join('<tr><td>%s</td><td data-l="Ready-made">%s</td><td data-l="H View custom ERP">%s%s</td></tr>' % (a, b, ic('check'), c) for a, b, c in rows)}</tbody></table></div>
</div></section>
'''
phone = '<div class="ui-phone"><div class="ui"><div class="ui-bar" style="justify-content:center"><b style="margin:0">Owner · Today</b></div><div class="ui-body" style="grid-template-columns:1fr"><div class="ui-main">' + kpis([('Sales', '₹84,250', '▲ 12%'), ('Dues', '₹1.26L', ''), ('Low stock', '3', ''), ('Cash in', '₹61,900', '')]) + '<div class="ui-card"><div class="ui-row" style="grid-template-columns:1fr auto"><b>INV-0482</b><i class="ui-chip g">Paid</i></div><div class="ui-row" style="grid-template-columns:1fr auto"><b>INV-0481</b><i class="ui-chip p">Due</i></div><div class="ui-row" style="grid-template-columns:1fr auto"><b>Ball valves</b><i class="ui-chip r">Low stock</i></div></div></div></div></div></div>'
tally = win('Export · Tally', '''<div class="ui-h"><b>Export to Tally</b><small>November 2026</small></div>
<div class="ui-row" style="grid-template-columns:20px 1fr auto"><i class="ui-check on"></i><span><b>Sales vouchers</b> · 312 invoices</span><i class="ui-chip g">Ready</i></div>
<div class="ui-row" style="grid-template-columns:20px 1fr auto"><i class="ui-check on"></i><span><b>Purchase vouchers</b> · 46 bills</span><i class="ui-chip g">Ready</i></div>
<div class="ui-row" style="grid-template-columns:20px 1fr auto"><i class="ui-check on"></i><span><b>Receipts &amp; payments</b> · 205 entries</span><i class="ui-chip g">Ready</i></div>
<div class="ui-row" style="grid-template-columns:20px 1fr auto"><i class="ui-check on"></i><span><b>Party ledgers</b> · 128 parties</span><i class="ui-chip g">Ready</i></div>
<div style="margin-top:12px;text-align:right"><span class="ui-btn">Download export</span></div>''', active=5)
erp_zz = f'''
<section class="w2-sec"><div class="w2-wrap"><div class="w2-zz">
  {zrow(1, False, 'Your business on your phone', 'Check today’s sales, dues, cash and stock from your phone browser, wherever you are. No need to call the shop for numbers.', ['Owner dashboard on mobile', 'Sales, dues &amp; low stock at a glance', 'Share invoices on WhatsApp'], phone, 'Full ERP for my business', 'Get a quote', fl('w2-zf1', 'bell', 'Low-stock alert', 'Ball valves · 18 left'))}
  {zrow(2, True, 'Works with Tally and your accountant', 'Keep your accountant happy. We can export sales, purchases and payments to Tally so filing continues exactly as before.', ['Export vouchers &amp; ledgers to Tally', 'GST summaries for filing', 'Import your existing data at the start'], tally, 'Accounts & reports', 'Get a quote', fl('w2-zf2', 'check', 'Export ready', 'Nov 2026 · 691 entries'))}
</div></div></section>
'''
erp_ind = [('truck', 'Traders &amp; distributors', 'Dealer pricing, schemes and route-wise dues'), ('factory', 'Manufacturers', 'Raw material, production and finished stock'), ('store', 'Retail chains', 'Branch billing, stock transfers and offers'), ('cross', 'Pharma distributors', 'Batches, expiry dates and GST'),
           ('cart', 'FMCG agencies', 'Beat plans, salesman orders and collections'), ('plug', 'Hardware &amp; electricals', 'Thousands of items, sizes and brands'), ('scissors', 'Textiles &amp; garments', 'Sizes, colours and wholesale pricing'), ('food', 'Food processing', 'Batches, recipes and dispatch')]
erp_inds = f'''
<section class="w2-sec" id="industries"><div class="w2-wrap">
  <div class="w2-head w2-head-split"><div>{eb('Built for your trade')}<h2 class="w2-h2" data-r>ERP for {g('how your business works.')}</h2></div><p class="w2-p" data-r>Each business has its own way of pricing, stocking and billing. These are a few we design for.</p></div>
  <div class="w2-grid4">{''.join('<div class="w2-tile" data-r><span class="w2-ic-box sm">%s</span><span><b>%s</b><small>%s</small></span></div>' % (ic(i), a, b) for i, a, b in erp_ind)}</div>
</div></section>
'''
erp_body = (erp_hero + erp_facts + marquee(R, 'ERP &amp; billing for <b>businesses across India</b>') + erp_mods
    + strip(1, R, 'Free consultation', 'Still billing by hand or in Excel?', 'Start with a GST billing module from ₹29,999 and add the rest when you’re ready.', 'Get a billing quote', 'GST billing software')
    + erp_flow + erp_compare + erp_zz
    + strip(2, R, 'Your data comes with you', 'We move your items, customers and opening stock for you', 'Import from Excel or your current software during setup, then train your staff.', 'Plan my migration', 'Full ERP for my business')
    + erp_inds
    + steps_h(R, f'From first call to {g("go-live.")}', 'We study your process, build module by module, migrate your data and train your staff.')
    + pricing(R, f'Pay for what you use, {g("module by module.")}', 'Start with the first module and add stock, purchases, accounts or payroll later.')
    + quote(R, f'Tell us how you <span class="w2-grad-light">bill and stock today.</span>', 'Share a few details and we’ll call you with the right modules and a clear, written quote.', ['₹29,999 – ₹50,000', '₹50,000 – ₹1,00,000', '₹1,00,000 – ₹2,50,000', '₹2,50,000+'])
    + faq(R, 'Quick answers about cost, GST, Tally, data and training. Still unsure? Ask our assistant or call us.')
    + final(R, 'Ready to run your business from one screen?', 'Tell us how you bill, stock and collect today, and we’ll suggest the right modules with a clear written quote.'))

(ROOT / 'lp-core' / 'crm2-body.html').write_text(crm_body.strip() + '\n')
(ROOT / 'lp-core' / 'erp2-body.html').write_text(erp_body.strip() + '\n')
print(len(crm_body), len(erp_body))
