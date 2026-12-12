/* Asset IQ public site: nav, reveal-on-scroll, virtual tour (with presentation mode), demo request. */
(function () {
  'use strict';

  /* ------------------------------------------------------------------
   * CONTACT DETAILS — change these to Battle Cloud's real contacts.
   * Leave a value empty ('') to hide it.
   * ------------------------------------------------------------------ */
  var CONTACT = {
    email: 'hello@assetiq.co.ke',
    phone: '',          // e.g. '+254 7xx xxx xxx'
    whatsapp: ''        // digits only, e.g. '2547xxxxxxxx'
  };

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- nav ---------- */
  var nav = $('.nav');
  $('[data-burger]').addEventListener('click', function () { nav.classList.toggle('open'); });
  $$('.links a').forEach(function (a) { a.addEventListener('click', function () { nav.classList.remove('open'); }); });
  var dd = $('[data-dd]');
  $('[data-dd-btn]').addEventListener('click', function (e) { e.stopPropagation(); var o = dd.classList.toggle('open'); this.setAttribute('aria-expanded', o); });
  document.addEventListener('click', function () { dd.classList.remove('open'); });
  $('[data-year]').textContent = new Date().getFullYear();

  /* ---------- reveal ---------- */
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    $$('.reveal').forEach(function (el) { io.observe(el); });
  } else { $$('.reveal').forEach(function (el) { el.classList.add('in'); }); }

  /* ---------- tour data ---------- */
  var IMG = 'site/img/tour/';
  var STEPS = [
    // --- the office ---
    { c: 'office', img: 'pms-today', url: 'pms/?r=dashboard/index', area: 'Today', title: 'Your morning, on one screen',
      text: 'The moment you sign in you see how the month is going: money collected against money billed, what is overdue, receipts still to apply and requests waiting. A prioritised to-do list tells the team what needs attention first.',
      points: ['Collected vs billed this month', 'Arrears by age', '12-month trend', 'Occupancy at a glance'] },
    { c: 'office', img: 'pms-estates', url: 'pms/?r=property/properties', area: 'Estates', title: 'Your whole portfolio',
      text: 'Every estate and block with its houses, occupancy, owners, money billed this month and what is overdue — so you know where to look before anyone asks.',
      points: ['Residential & commercial', 'Occupancy rings', 'Overdue per estate', 'Estate managers'] },
    { c: 'office', img: 'pms-estate', url: 'pms/?r=property/property', area: 'Estates', title: 'One estate, up close',
      text: 'Open an estate for its blocks and houses, owners and management agreements, charges and tariffs, meters, amenities and roles. Billing day, collection accounts and the management fee all live here.',
      points: ['Blocks & houses', 'Owners & agreements', 'Charges & meters', 'Estate statement'] },
    { c: 'office', img: 'pms-tenancy', url: 'pms/?r=billing/lease-new', area: 'Rent & bills', title: 'Start a tenancy in minutes',
      text: 'A guided move-in: choose the house, how it is occupied — managed let, owner-managed, owner-occupied, company let and more — the people on the account, the rent and deposit. Asset IQ works out the first bills.',
      points: ['Every occupancy type', 'Deposits held', 'Rent escalations', 'Agreement from a template'] },
    { c: 'office', img: 'pms-billrun', url: 'pms/?r=billing/runs', area: 'Rent & bills', title: 'Preview the month, then bill everyone',
      text: 'Choose the month, the estates and the charges, then see every bill before anything is sent. Metered water and power come in from approved readings. Or let each tenancy bill itself on its billing day.',
      points: ['Preview first', 'Metered charges', 'SMS & email on send', 'Automatic billing days'] },
    { c: 'office', img: 'phone-reader', phone: true, area: 'Meters', title: 'Meter readings, from a phone',
      text: 'Meter readers get a round of houses on their phone. They snap each meter and type the figure; unusual readings are flagged for approval before anything reaches a bill.',
      points: ['Reading rounds', 'Photo proof', 'Anomaly checks', 'Approve, then bill'] },
    { c: 'office', img: 'pms-channels', url: 'pms/?r=finance/gateways', area: 'Money', title: 'M-Pesa, bank and cards — live',
      text: 'Money arriving on your M-Pesa paybill, Co-op Bank account and Stripe card payments shows up as it happens. Asset IQ reads the account reference — the house number — finds whose money it is and clears their bills.',
      points: ['M-Pesa paybill & STK', 'Co-op Bank feed', 'Stripe cards', 'Test mode before go-live'] },
    { c: 'office', img: 'pms-apply', url: 'pms/?r=finance/consume', area: 'Money', title: 'Nothing gets lost',
      text: 'Anything that cannot be matched on its own waits here. Pick the person, spread the money across their bills, and anything extra is kept as credit for the next bill.',
      points: ['Receipts queue', 'Split across bills', 'Credit carried forward', 'Receipt sent automatically'] },
    { c: 'office', img: 'pms-arrears', url: 'pms/?r=billing/arrears', area: 'Rent & bills', title: 'Who owes what — and for how long',
      text: 'Balances by person and house, broken down by age and by bill type. Filter by estate or block, remind everyone in one go, or export the list.',
      points: ['Aged arrears', 'By bill type', 'Remind all', 'Export'] },
    { c: 'office', img: 'pms-payouts', url: 'pms/?r=finance/remittances', area: 'Money', title: 'Owner payouts, worked out for you',
      text: 'For every owner and period: what was collected, the management fee and costs deducted, and the net payable. Approve, mark paid, and the owner sees the statement in their app.',
      points: ['Fees & costs deducted', 'Draft → approved → paid', 'Owner statements', 'Per estate'] },
    { c: 'office', img: 'pms-care', url: 'pms/?r=crm/tickets', area: 'Care desk', title: 'Every request, followed through',
      text: 'Requests from the resident app, calls and the front desk land in one list with priority, category, estate and the person handling them. Response targets show what is running late; satisfaction is tracked when jobs close.',
      points: ['Priorities & targets', 'Assign to staff', 'Fundis & vendors', 'Planned upkeep & inspections'] },
    { c: 'office', img: 'pms-messages', url: 'pms/?r=comms/campaigns', area: 'Messaging', title: 'Talk to one resident — or a whole estate',
      text: 'Send SMS and email to the right audience, from reusable templates with names, balances and house numbers filled in. Automatic nudges go out before and after due dates, and every message is logged.',
      points: ['Broadcasts', 'Templates', 'Automatic reminders', 'Delivery log'] },
    { c: 'office', img: 'pms-sales', url: 'pms/?r=sales/pipeline', area: 'Sales', title: 'Selling units too? Track every deal',
      text: 'A deal board from first enquiry to site visit, negotiation and sale — with budgets, ratings and the agent on each prospect, and commission on closed deals.',
      points: ['Deal board', 'Prospects', 'Closed deals', 'Commission'] },
    { c: 'office', img: 'pms-stays', url: 'pms/?r=shortstay/calendar', area: 'Stays', title: 'Short stays, next to long lets',
      text: 'Furnished units by the night: a calendar of reservations, occupancy, booked revenue, average daily rate and revenue per available night, with turnovers for housekeeping and calendar sync with booking sites.',
      points: ['Stay calendar', 'Nightly rates', 'Turnovers', 'Calendar sync'] },
    { c: 'office', img: 'pms-briefing', url: 'pms/?r=reports/insights', area: 'Insights', title: 'A smart briefing every morning',
      text: 'Asset IQ reads the books overnight and tells you what changed and what to do: collection rate drops, ageing arrears, big debtors, unapplied payments and vacancies — each with a suggested action.',
      points: ['Signals & actions', 'Top debtors', 'Optional AI write-up', 'Every morning at 6'] },
    { c: 'office', img: 'pms-reports', url: 'pms/?r=reports/index', area: 'Insights', title: 'Reports, ready when you are',
      text: 'Rent roll, occupancy, vacant houses, expiring tenancies, arrears ageing, collections, income by bill type, costs, management fees, owner payouts, meter consumption and more — by estate and period, with charts and export.',
      points: ['Leasing', 'Finance', 'Operations', 'Export'] },
    { c: 'office', img: 'pms-roles', url: 'pms/?r=admin/roles', area: 'Team', title: 'Everyone sees exactly what they should',
      text: 'Build roles like Accountant, Care desk, Meter reader or Estate manager and tick what each can see and do. Who is online and a full activity log keep everyone accountable.',
      points: ['Roles & rights', 'Per-page permissions', 'Online now', 'Activity log'] },
    // --- resident app ---
    { c: 'resident', img: 'phone-home', phone: true, area: 'Resident app', title: 'The resident app — home',
      text: 'Tenants open the app to what matters: what they owe and when, a big Pay with M-Pesa button, their help requests, bills to settle and the latest news from the office.',
      points: ['Balance & due date', 'Pay in two taps', 'Requests & replies', 'Installs like an app'] },
    { c: 'resident', img: 'phone-pay', phone: true, area: 'Resident app', title: 'Every bill, itemised — and paid',
      text: 'Rent, water with the meter figures, service charge and more on one bill, with its history. Paying sends an M-Pesa prompt to the phone, or opens a secure card payment. The receipt arrives straight away.',
      points: ['Itemised bills', 'M-Pesa prompt', 'Card payments', 'Instant receipts'] },
    { c: 'resident', img: 'phone-bills', phone: true, area: 'Resident app', title: 'Bills, payments and statements',
      text: 'What is due now, what is overdue and any credit, with every bill and payment a tap away.',
      points: ['Due & overdue', 'Payment history', 'Credit balance', 'Statements'] },
    { c: 'resident', img: 'phone-help', phone: true, area: 'Resident app', title: 'Ask for help — and follow every reply',
      text: 'Residents pick what the problem is about, describe it and add a photo. The request goes straight to the care desk, and every update comes back to the app — no phone calls needed.',
      points: ['Categories', 'Photos', 'Status updates', 'Replies in the app'] },
    { c: 'resident', img: 'phone-statement', phone: true, area: 'Resident app', title: 'Statements on demand',
      text: 'Any period, for one house or all of them, ready to print or save as PDF — for tenants and owners alike.',
      points: ['Any date range', 'Per house or all', 'Print / PDF'] },
    { c: 'resident', img: 'portal-owner', url: 'portal/?p=revenue', area: 'Owners', title: 'Owners see their earnings',
      text: 'Home owners sign in to the same app and see what their houses earned: collected, costs and fees, net payouts and where the money went, per estate and over time.',
      points: ['Net earnings', 'Costs & fees', 'Payouts & statements', 'Per estate'] }
  ];

  /* ---------- tour engine ---------- */
  var root = $('[data-tour]'); if (!root) return;
  var sec = $('#tour');
  var list = $('[data-tour-list]');
  var laptop = $('[data-frame-laptop]'), phone = $('[data-frame-phone]');
  var img = $('[data-tour-img]'), pimg = $('[data-tour-pimg]');
  var idx = 0, timer = null, playing = false, DUR = 9000;
  var chapter = function () { return STEPS[idx].c; };

  // preload neighbours
  var cache = {};
  function preload(i) { var s = STEPS[i]; if (!s || cache[s.img]) return; var im = new Image(); im.src = IMG + s.img + '.webp'; cache[s.img] = im; }

  function renderList() {
    var c = chapter();
    $$('.tour-tabs button').forEach(function (b) { b.classList.toggle('on', b.dataset.chapter === c); });
    list.innerHTML = '';
    STEPS.forEach(function (s, i) {
      if (s.c !== c) return;
      var li = document.createElement('li');
      li.className = (i === idx ? 'on' : '') + (i < idx ? ' done' : '');
      var n = STEPS.filter(function (x, j) { return x.c === c && j <= i; }).length;
      li.innerHTML = '<button type="button"><span class="no">' + (n < 10 ? '0' + n : n) + '</span><span>' + s.title + '</span></button>';
      li.firstChild.addEventListener('click', function () { go(i); });
      list.appendChild(li);
    });
    var on = $('li.on', list); if (on && on.scrollIntoView) { var lr = list.getBoundingClientRect(), r = on.getBoundingClientRect(); if (r.top < lr.top || r.bottom > lr.bottom || r.left < lr.left || r.right > lr.right) list.scrollTo({ top: on.offsetTop - list.offsetTop - 40, left: on.offsetLeft - list.offsetLeft - 20, behavior: 'smooth' }); }
  }

  function go(i) {
    idx = (i + STEPS.length) % STEPS.length;
    var s = STEPS[idx];
    var src = IMG + s.img + '.webp';
    if (s.phone) {
      laptop.hidden = true; phone.hidden = false;
      pimg.style.animation = 'none'; void pimg.offsetWidth; pimg.style.animation = '';
      pimg.src = src; pimg.alt = s.title; phone.classList.remove('fade'); void phone.offsetWidth; phone.classList.add('fade');
    } else {
      phone.hidden = true; laptop.hidden = false;
      img.style.animation = 'none'; void img.offsetWidth; img.style.animation = '';
      img.src = src; img.alt = s.title; laptop.classList.remove('fade'); void laptop.offsetWidth; laptop.classList.add('fade');
      $('[data-tour-url]').textContent = 'assetiq.co.ke/' + (s.url || '');
    }
    $('[data-tour-step]').textContent = pad(idx + 1) + ' / ' + pad(STEPS.length);
    $('[data-tour-area]').textContent = s.area;
    $('[data-tour-title]').textContent = s.title;
    $('[data-tour-text]').textContent = s.text;
    $('[data-tour-points]').innerHTML = s.points.map(function (p) { return '<li><i class="fa-solid fa-check"></i>' + p + '</li>'; }).join('');
    $('[data-tour-bar]').style.width = ((idx + 1) / STEPS.length * 100) + '%';
    renderList();
    preload(idx + 1); preload(idx + 2);
    if (playing) schedule();
  }
  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function schedule() { clearTimeout(timer); timer = setTimeout(function () { go(idx + 1); }, DUR); }
  function setPlay(on) {
    playing = on; $('[data-tour-play] i').className = on ? 'fa-solid fa-pause' : 'fa-solid fa-play';
    if (on) schedule(); else clearTimeout(timer);
  }

  $('[data-tour-next]').addEventListener('click', function () { go(idx + 1); });
  $('[data-tour-prev]').addEventListener('click', function () { go(idx - 1); });
  $('[data-tour-play]').addEventListener('click', function () { setPlay(!playing); });
  $$('.tour-tabs button').forEach(function (b) { b.addEventListener('click', function () { go(STEPS.findIndex(function (s) { return s.c === b.dataset.chapter; })); }); });

  // presentation mode: fullscreen the tour section (falls back to a fixed overlay)
  function setPresent(on) {
    sec.classList.toggle('present', on);
    document.body.style.overflow = on ? 'hidden' : '';
    $('[data-tour-full]').innerHTML = on ? '<i class="fa-solid fa-compress"></i><span>Exit presentation</span>' : '<i class="fa-solid fa-expand"></i><span>Presentation mode</span>';
  }
  $('[data-tour-full]').addEventListener('click', function () {
    var on = !sec.classList.contains('present');
    if (on) { setPresent(true); if (sec.requestFullscreen) sec.requestFullscreen().catch(function () {}); setPlay(true); }
    else { if (document.fullscreenElement) document.exitFullscreen(); setPresent(false); }
  });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement && sec.classList.contains('present')) setPresent(false); });

  // keyboard, when the tour is on screen
  var visible = false;
  if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; }, { threshold: .3 }).observe(root);
  document.addEventListener('keydown', function (e) {
    if (!(visible || sec.classList.contains('present')) || /input|textarea|select/i.test(e.target.tagName)) return;
    if (e.key === 'ArrowRight') { go(idx + 1); e.preventDefault(); }
    else if (e.key === 'ArrowLeft') { go(idx - 1); e.preventDefault(); }
    else if (e.key === ' ') { setPlay(!playing); e.preventDefault(); }
    else if (e.key === 'Escape' && sec.classList.contains('present')) { setPresent(false); }
  });
  // swipe
  var sx = null; root.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
  root.addEventListener('touchend', function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) go(idx + (dx < 0 ? 1 : -1)); sx = null; });

  // hero + resident buttons
  $$('[data-tour-start]').forEach(function (b) { b.addEventListener('click', function () { go(0); sec.scrollIntoView({ behavior: 'smooth' }); setTimeout(function () { setPlay(true); }, 600); }); });
  $$('[data-tour-chapter]').forEach(function (a) { a.addEventListener('click', function () { go(STEPS.findIndex(function (s) { return s.c === a.dataset.tourChapter; })); }); });

  go(0); preload(1);

  /* ---------- contact ---------- */
  var lines = $('[data-contact-lines]');
  if (CONTACT.email) lines.insertAdjacentHTML('beforeend', '<li><a href="mailto:' + CONTACT.email + '"><i class="fa-solid fa-envelope"></i>' + CONTACT.email + '</a></li>');
  if (CONTACT.phone) lines.insertAdjacentHTML('beforeend', '<li><a href="tel:' + CONTACT.phone.replace(/\s/g, '') + '"><i class="fa-solid fa-phone"></i>' + CONTACT.phone + '</a></li>');
  if (CONTACT.whatsapp) lines.insertAdjacentHTML('beforeend', '<li><a href="https://wa.me/' + CONTACT.whatsapp + '" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i>Chat on WhatsApp</a></li>');
  $('[data-contact-form]').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = new FormData(this), get = function (k) { return (f.get(k) || '').toString().trim(); };
    var body = 'Name: ' + get('name') + '\nCompany: ' + get('company') + '\nPhone: ' + get('phone') + '\nEmail: ' + get('email') + '\nUnits managed: ' + get('units') + '\n\n' + get('message');
    location.href = 'mailto:' + CONTACT.email + '?subject=' + encodeURIComponent('Asset IQ demo request — ' + (get('company') || get('name'))) + '&body=' + encodeURIComponent(body);
  });
})();
