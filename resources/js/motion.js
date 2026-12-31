// Site hareketleri. "Hareketi azalt" ayarı açık olan ziyaretçide animasyon oynatılmaz.
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

function initReveal() {
  if (calm || !('IntersectionObserver' in window)) {
    document.querySelectorAll('.np-steps > li').forEach((el) => el.classList.add('np-show'));
    return;
  }
  const items = new Set();
  document.querySelectorAll('[data-stagger], .np-steps').forEach((box) => {
    [...box.children].forEach((el, i) => { el.style.setProperty('--d', `${Math.min(i, 8) * 80}ms`); items.add(el); });
  });
  document.querySelectorAll('main .np-section').forEach((sec) => {
    [...sec.children].forEach((el) => { if (!el.matches('[data-stagger], .np-steps')) items.add(el); });
  });
  document.querySelectorAll('main .rounded-3xl').forEach((el) => { if (!el.closest('.np-stage, [data-stagger], .np-steps, .sticky')) items.add(el); });

  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add('np-show');
      e.target.classList.remove('np-wait');
      io.unobserve(e.target);
      // Bitince sınıfı kaldır ki üzerine gelme geçişleri kendi hızında çalışsın
      setTimeout(() => { if (!e.target.closest('.np-steps')) e.target.classList.remove('np-show'); }, 1700);
    });
  }, { rootMargin: '0px 0px -8% 0px' });
  items.forEach((el) => {
    // İlk ekranda zaten görünenler gizlenmez, titreme olmaz
    if (el.getBoundingClientRect().top < innerHeight * 0.92) { el.classList.add('np-show'); return; }
    el.classList.add('np-wait');
    io.observe(el);
  });
}

function initHeaderShadow() {
  const header = document.querySelector('header.sticky');
  if (!header) return;
  const update = () => header.classList.toggle('np-scrolled', scrollY > 8);
  addEventListener('scroll', update, { passive: true });
  update();
}

function initMap() {
  const svg = document.querySelector('.np-map');
  if (!svg) return;
  const cities = JSON.parse(svg.dataset.map);
  const mode = svg.dataset.mode;
  const known = (n) => (n && Object.hasOwn(cities, n) ? n : '');
  const demo = JSON.parse(svg.dataset.routes).filter((r) => known(r[0]));
  const layer = svg.querySelector('.np-map-live');
  const label = document.querySelector('.np-map-label');
  const from = document.getElementById('hero-nereden');
  const to = document.getElementById('hero-nereye');
  const NS = 'http://www.w3.org/2000/svg';
  let index = 0;
  let timer = null;
  let run = 0;

  const el = (name, attrs, parent) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
    parent.appendChild(node);
    return node;
  };
  const pin = (g, name, showText, below) => {
    const [x, y] = cities[name];
    el('circle', { class: 'np-pulse', cx: x, cy: y, r: 5 }, g);
    el('circle', { class: 'np-end', cx: x, cy: y, r: 4.5 }, g);
    if (showText) {
      const anchor = x > 540 ? 'end' : x < 60 ? 'start' : 'middle';
      el('text', { x, y: below || y < 26 ? y + 24 : y - 12, 'text-anchor': anchor }, g).textContent = name;
    }
  };
  function draw(a, b, chosen) {
    const id = ++run;
    [...layer.children].forEach((old) => {
      if (calm) return old.remove();
      old.animate({ opacity: [1, 0] }, { duration: 350, fill: 'forwards' }).onfinish = () => old.remove();
    });
    const g = el('g', {}, layer);
    if (a) pin(g, a, true);
    if (!a || !b || a === b) { if (b && b !== a) pin(g, b, true); return; }
    const [x1, y1] = cities[a];
    const [x2, y2] = cities[b];
    const dist = Math.hypot(x2 - x1, y2 - y1);
    const lift = Math.min(70, dist * 0.28);
    const path = el('path', { d: `M${x1} ${y1} Q${(x1 + x2) / 2} ${Math.max(4, (y1 + y2) / 2 - lift)} ${x2} ${y2}` }, g);
    if (calm) { pin(g, b, true, y2 > y1); return; }
    const total = path.getTotalLength();
    path.style.strokeDasharray = total;
    path.style.strokeDashoffset = total;
    const truck = el('g', {}, g);
    el('path', { d: 'M-9 -5H3V5H-9ZM3 -2H7L10 1V5H3Z', style: 'fill:#fff;stroke:var(--color-emerald-950);stroke-width:1.5' }, truck);
    const time = 700 + dist * 2.6;
    const start = performance.now();
    const step = (now) => {
      if (id !== run) return;
      const t = Math.min(1, (now - start) / time);
      const k = t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2;
      path.style.strokeDashoffset = total * (1 - k);
      const p = path.getPointAtLength(total * k);
      truck.setAttribute('transform', `translate(${p.x} ${p.y}) scale(${x2 < x1 ? -1 : 1} 1)`);
      if (t < 1) { requestAnimationFrame(step); return; }
      truck.remove();
      pin(g, b, true, y2 > y1);
    };
    requestAnimationFrame(step);
    if (!chosen) timer = setTimeout(next, time + 1900);
  }
  function next() {
    clearTimeout(timer);
    if (mode === 'demo' && (from.value || to.value)) return;
    if (!demo.length) return;
    if (document.hidden) { timer = setTimeout(next, 1500); return; }
    const [a, b] = demo[index++ % demo.length];
    draw(a, known(b), false);
    if (!known(b) || a === b) timer = setTimeout(next, 2600);
  }
  // Kuş uçuşu mesafe: harita koordinatından enlem/boylama geri dönülür
  function km(a, b) {
    const geo = ([x, y]) => [((42.35 - y / 40.5) * Math.PI) / 180, ((x / 31.4 + 25.6) * Math.PI) / 180];
    const [la1, lo1] = geo(cities[a]);
    const [la2, lo2] = geo(cities[b]);
    const h = Math.sin((la2 - la1) / 2) ** 2 + Math.cos(la1) * Math.cos(la2) * Math.sin((lo2 - lo1) / 2) ** 2;
    return Math.round((12742 * Math.asin(Math.sqrt(h))) / 10) * 10;
  }
  function show(a, b) {
    clearTimeout(timer);
    const ka = known(a);
    const kb = known(b);
    if (label) {
      if (ka && kb && ka !== kb) label.textContent = `${a} → ${b}, kuş uçuşu yaklaşık ${km(a, b).toLocaleString('tr-TR')} km`;
      else if (a && b) label.textContent = a === b ? `${a} içinde taşınma` : `${a} → ${b}`;
      else if (a || b) label.textContent = a ? `${a} çıkışlı` : `${b} varışlı`;
      else label.textContent = label.dataset.default;
    }
    draw(ka || kb, ka && kb ? kb : '', true);
  }
  const idle = () => { if (label) label.textContent = label.dataset.default; if (calm) { if (demo[0]) draw(demo[0][0], known(demo[0][1]), true); } else next(); };

  if (mode === 'fixed') { if (demo[0]) setTimeout(() => draw(demo[0][0], known(demo[0][1]), true), calm ? 0 : 700); return; }
  if (mode === 'wizard') { document.addEventListener('np-route', (e) => show(e.detail.from, e.detail.to)); const ready = document.getElementById('wizard-form')?.dataset.route; if (ready && ready !== '|') show(...ready.split('|')); return; }
  if (mode === 'list') {
    document.querySelectorAll('[data-route]').forEach((card) => {
      const go = () => show(...card.dataset.route.split('|'));
      card.addEventListener('mouseenter', go);
      card.addEventListener('focus', go);
    });
    setTimeout(idle, 900);
    return;
  }
  const choose = () => { if (from.value || to.value) show(from.value, to.value); else { clearTimeout(timer); idle(); } };
  from.addEventListener('change', choose);
  to.addEventListener('change', choose);
  if (from.value || to.value) choose();
  else if (calm) idle();
  else setTimeout(next, 1300);
}

// Aynı formun iki kez gönderilmesini önler (çift tıklama, yavaş bağlantı)
function initSubmitGuard() {
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if ((form.method || '').toLowerCase() !== 'post' || form.target === '_blank') return;
    setTimeout(() => {
      if (e.defaultPrevented) return;
      form.querySelectorAll('button[type="submit"], button:not([type])').forEach((b) => { b.disabled = true; b.setAttribute('aria-busy', 'true'); });
    }, 0);
  });
  addEventListener('pageshow', () => document.querySelectorAll('button[aria-busy="true"]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-busy'); }));
}

// Sayılar sıfırdan yerine sayar: <dd data-count="120">
function initCount() {
  if (calm) return;
  document.querySelectorAll('[data-count]').forEach((el) => {
    const goal = Number(el.dataset.count);
    if (!goal) return;
    const start = performance.now();
    const tick = (now) => {
      const t = Math.min(1, Math.max(0, (now - start) / 1100));
      el.textContent = Math.round(goal * (1 - (1 - t) ** 3)).toLocaleString('tr-TR');
      if (t < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  });
}

function start() { initSubmitGuard(); initReveal(); initHeaderShadow(); initMap(); initCount(); }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
