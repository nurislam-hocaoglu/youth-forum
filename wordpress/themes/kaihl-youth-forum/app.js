// Update this date when the final event date is confirmed.
// WordPress: the date comes from Youth Forum → Forum Ayarları → Etkinlik ve Geri Sayım.
const EVENT_DATE = new Date((window.YF && window.YF.eventDate) || '2027-04-16T08:00:00+03:00');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Animate agenda disclosures with their measured content height for a smooth,
// reliable expansion across browsers while keeping native details semantics.
document.querySelectorAll('.agenda-item').forEach((item) => {
  const summary = item.querySelector('.agenda-summary');
  const panel = item.querySelector('.agenda-detail');
  if (!summary || !panel) return;

  let activeAnimation;
  summary.addEventListener('click', (event) => {
    event.preventDefault();
    const opening = !item.open;
    const fromHeight = panel.getBoundingClientRect().height;
    const fromOpacity = Number.parseFloat(getComputedStyle(panel).opacity) || (opening ? 0 : 1);
    const fromMargin = Number.parseFloat(getComputedStyle(panel).marginBottom) || 0;
    activeAnimation?.cancel();

    if (opening) {
      item.open = true;
      panel.style.height = `${fromHeight}px`;
      panel.style.opacity = `${fromOpacity}`;
    }

    const toHeight = opening ? panel.scrollHeight : 0;
    const toOpacity = opening ? 1 : 0;
    const toMargin = opening ? (window.matchMedia('(max-width: 680px)').matches ? 22 : 26) : 0;
    const finish = () => {
      if (opening) {
        panel.style.height = 'auto';
        panel.style.opacity = '';
      } else {
        item.open = false;
        panel.style.height = '';
        panel.style.opacity = '';
      }
      activeAnimation = undefined;
    };

    if (reducedMotion || typeof panel.animate !== 'function') {
      panel.style.height = opening ? 'auto' : '0px';
      panel.style.opacity = opening ? '' : '0';
      if (!opening) finish();
      return;
    }

    activeAnimation = panel.animate(
      [
        { height: `${fromHeight}px`, opacity: fromOpacity, marginBottom: `${fromMargin}px` },
        { height: `${toHeight}px`, opacity: toOpacity, marginBottom: `${toMargin}px` }
      ],
      { duration: 420, easing: 'cubic-bezier(.22,.75,.2,1)' }
    );
    activeAnimation.onfinish = finish;
  });
});

// Agenda cards: each card opens its brief in one shared dialog.
const agendaDialog = document.querySelector('.agenda-dialog');
if (agendaDialog && typeof agendaDialog.showModal === 'function') {
  const slot = (name) => agendaDialog.querySelector(`[data-dialog-${name}]`);
  const dialogArt = agendaDialog.querySelector('.agenda-dialog__art');
  let lastTrigger = null;
  document.querySelectorAll('.agenda-card').forEach((card) => {
    const trigger = card.querySelector('.agenda-open');
    trigger?.addEventListener('click', () => {
      lastTrigger = trigger;
      slot('no').textContent = card.querySelector('.agenda-no')?.textContent || '';
      slot('title').textContent = trigger.textContent;
      slot('sub').textContent = card.querySelector('.agenda-card__sub')?.textContent || '';
      slot('brief').replaceChildren(card.querySelector('.agenda-brief').content.cloneNode(true));
      // reuse the card's illustration once one is added
      const cardArt = card.querySelector('.agenda-art');
      dialogArt.replaceChildren(...Array.from(cardArt.children).map((node) => node.cloneNode(true)));
      dialogArt.dataset.art = cardArt.dataset.art || '';
      agendaDialog.showModal();
      document.documentElement.classList.add('dialog-open');
    });
  });
  const closeDialog = () => agendaDialog.close();
  agendaDialog.querySelector('.agenda-dialog__close')?.addEventListener('click', closeDialog);
  // a click on the dimmed backdrop (the dialog itself, outside its panel) closes it
  agendaDialog.addEventListener('click', (event) => { if (event.target === agendaDialog) closeDialog(); });
  agendaDialog.addEventListener('close', () => {
    document.documentElement.classList.remove('dialog-open');
    lastTrigger?.focus({ preventScroll: true });
  });
}

// Reveal the purple eagle crest while the page loads.
const openingSequence = document.querySelector('[data-opening-sequence]');
if (openingSequence) {
  if (reducedMotion) {
    openingSequence.remove();
    document.documentElement.classList.add('opening-complete');
  } else {
    openingSequence.style.display = 'grid';
    document.documentElement.classList.add('opening-active');
    requestAnimationFrame(() => requestAnimationFrame(() => openingSequence.classList.add('is-running')));
    window.setTimeout(() => {
      document.documentElement.classList.add('opening-complete');
      openingSequence.classList.add('is-exiting');
    }, 850);
    window.setTimeout(() => {
      openingSequence.remove();
      document.documentElement.classList.remove('opening-active');
    }, 1150);
  }
}

// Live event countdown.
const countdown = document.querySelector('[data-countdown]');
if (countdown) {
  const fields = {
    days: countdown.querySelector('[data-days]'),
    hours: countdown.querySelector('[data-hours]'),
    minutes: countdown.querySelector('[data-minutes]'),
    seconds: countdown.querySelector('[data-seconds]')
  };
  const status = document.querySelector('[data-countdown-status]');
  const pad = (value, size = 2) => String(value).padStart(size, '0');
  let previousSecond = null;
  let countdownInterval = null;
  const writeIfChanged = (element, value, animate = false) => {
    if (!element || element.textContent === value) return;
    element.textContent = value;
    if (animate && !reducedMotion) {
      element.classList.remove('is-changing');
      requestAnimationFrame(() => element.classList.add('is-changing'));
    }
  };
  Object.values(fields).forEach((element) => element?.addEventListener('animationend', () => element.classList.remove('is-changing')));

  function updateCountdown() {
    const remaining = EVENT_DATE.getTime() - Date.now();
    if (remaining <= 0) {
      writeIfChanged(fields.days, '000');
      writeIfChanged(fields.hours, '00');
      writeIfChanged(fields.minutes, '00');
      writeIfChanged(fields.seconds, '00');
      if (status) writeIfChanged(status, 'EVENT HAS BEGUN');
      return;
    }

    const secondsTotal = Math.floor(remaining / 1000);
    const currentSecond = secondsTotal % 60;
    const animateChange = previousSecond !== null;
    writeIfChanged(fields.days, pad(Math.floor(secondsTotal / 86400), 3), animateChange);
    writeIfChanged(fields.hours, pad(Math.floor((secondsTotal % 86400) / 3600)), animateChange);
    writeIfChanged(fields.minutes, pad(Math.floor((secondsTotal % 3600) / 60)), animateChange);
    writeIfChanged(fields.seconds, pad(currentSecond), animateChange);
    previousSecond = currentSecond;
  }

  const startCountdownClock = () => {
    updateCountdown();
    if (!countdownInterval) countdownInterval = window.setInterval(updateCountdown, 1000);
  };
  const stopCountdownClock = () => {
    if (countdownInterval) window.clearInterval(countdownInterval);
    countdownInterval = null;
  };
  if (!document.hidden) startCountdownClock();
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stopCountdownClock();
    else startCountdownClock();
  });
}

// Hero scene — plays once behind the countdown:
// 1) the camera flies into a 3D room where the twelve desks of a round table draw in —
//    chairs rise, delegates take their seats and desk lamps light one by one;
// 3) the camera circles the room, then looks straight down onto the eagle inlaid in the floor,
//    which becomes the emblem again and stays as the backdrop.
const heroScene = document.querySelector('.hero-scene');
const eagleHost = document.querySelector('.eagle-3d');
if (heroScene && eagleHost && !reducedMotion && typeof Element.prototype.animate === 'function') {
  // The intro only plays when the visitor lands on the home page; elsewhere the emblem is simply in place.
  // The intro plays once per browsing session, and only when the visitor lands on the home page.
  let introSeen = false;
  try { introSeen = sessionStorage.getItem('yf-intro-seen') === '1'; } catch { /* storage unavailable */ }
  const landedHome = (!location.hash || location.hash === '#top') && !introSeen;
  if (landedHome) document.documentElement.classList.add('intro-playing');
  // Pace of each intro phase: how many times faster than its authored timing it runs.
  // The seating phase (desks, chairs, delegates) is given room to breathe; the camera moves are brisk.
  const PACE = { room: 1.1, table: 3, emblem: 2.6 };
  let SPEED = PACE.room;
  // A tap, click, key press or wheel turn during the intro jumps straight to the end.
  let skipIntro = false;
  const skipEvents = ['click', 'keydown', 'wheel'];
  const requestSkip = () => { skipIntro = true; };
  if (landedHome) skipEvents.forEach((type) => window.addEventListener(type, requestSkip, { passive: true, once: true }));
  const NS = 'http://www.w3.org/2000/svg';
  const svgEl = (tag, attrs = {}, parent) => {
    const node = document.createElementNS(NS, tag);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
    if (parent) parent.appendChild(node);
    return node;
  };
  const sleep = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
  const clamp01 = (t) => Math.max(0, Math.min(1, t));
  const ease = {
    out: (t) => 1 - Math.pow(1 - t, 3),
    in: (t) => t * t * t,
    inOut: (t) => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2),
    back: (t) => { const c = 1.45; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); },
    sine: (t) => -(Math.cos(Math.PI * t) - 1) / 2,
    expo: (t) => (t >= 1 ? 1 : 1 - Math.pow(2, -10 * t))
  };
  const run = (duration, step) => new Promise((resolve) => {
    const start = performance.now();
    const length = duration / SPEED;
    const tick = (now) => {
      const t = skipIntro ? 1 : clamp01((now - start) / length);
      step(t);
      if (t < 1) requestAnimationFrame(tick); else resolve();
    };
    requestAnimationFrame(tick);
  });
  const rand = (a, b) => a + Math.random() * (b - a);
  // Only touch the DOM when a value really changes: every SVG write repaints its whole plane,
  // which is what makes phones stutter.
  const setA = (el, key, value) => {
    const memo = el.__yf || (el.__yf = {});
    if (memo[key] === value) return;
    memo[key] = value;
    el.setAttribute(key, value);
  };
  const setS = (el, key, value) => {
    const memo = el.__yfs || (el.__yfs = {});
    if (memo[key] === value) return;
    memo[key] = value;
    el.style[key] = value;
  };
  const GOLD = '#B08A35';

  /* ---------- Emblem: one layer per feather ---------- */
  const stage = document.createElement('div');
  stage.className = 'stage';
  eagleHost.appendChild(stage);
  const W = 1120, H = 710;
  const layers = [];
  heroScene.querySelectorAll('.eagle-shapes path').forEach((path) => {
    const group = path.parentNode;
    const box = path.getBBox();
    const cx = box.x + box.width / 2, cy = box.y + box.height / 2;
    const el = document.createElement('div');
    el.className = 'layer';
    el.style.transformOrigin = `${(cx / W) * 100}% ${(cy / H) * 100}%`;
    const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H}` });
    const p = path.cloneNode(true);
    p.setAttribute('fill', group.getAttribute('fill'));
    p.setAttribute('fill-opacity', group.getAttribute('fill-opacity'));
    svg.appendChild(p);
    el.appendChild(svg);
    stage.appendChild(el);
    // Feathers glide in symmetrically from just outside their place, a mirror image left and right.
    const dir = (cx - 560) / 520;
    const from = { x: dir * 220, y: 30 + Math.abs(dir) * 40, z: -520, rz: dir * -14, ry: dir * 18, s: .9 };
    layers.push({ el, cx, cy, from, st: { x: 0, y: 0, z: 0, rz: 0, ry: 0, rx: 0, s: 1, o: 0, b: 0 } });
  });
  const renderEagle = () => layers.forEach(({ el, st }) => {
    el.style.transform = `translate3d(${st.x}px, ${st.y}px, ${st.z}px) rotateX(${st.rx}deg) rotateY(${st.ry}deg) rotateZ(${st.rz}deg) scale(${st.s})`;
    el.style.opacity = st.o;
    el.style.filter = st.b > .05 ? `blur(${st.b.toFixed(2)}px)` : '';
  });
  layers.forEach(({ st, from }) => Object.assign(st, { ...from, o: 0, b: 0 }));
  renderEagle();
  heroScene.classList.add('is-replaced');

  /* ---------- Round-table room ---------- */
  const room = document.createElement('div');
  room.className = 'room';
  eagleHost.appendChild(room);
  const rstage = document.createElement('div');
  rstage.className = 'rstage';
  room.appendChild(rstage);
  const floor = document.createElement('div');
  floor.className = 'rfloor';
  rstage.appendChild(floor);
  const plan = svgEl('svg', { viewBox: '-700 -700 1400 1400' }, floor);
  // The floor's soft glow is a small bitmap stretched over its own plane. Drawn as a vector
  // gradient it cost phones most of each frame: the browser re-rasterised it as the camera moved.
  const glowPlane = document.createElement('div');
  glowPlane.className = 'rfloor';
  glowPlane.style.transform = 'translate3d(0, .5px, 0) rotateX(90deg)';
  {
    const c = document.createElement('canvas');
    c.width = c.height = 128;
    const g2 = c.getContext('2d');
    const grad = g2.createRadialGradient(64, 64, 0, 64, 64, 64 * 680 / 700);
    grad.addColorStop(0, 'rgba(106,95,160,.55)');
    grad.addColorStop(.6, 'rgba(68,60,104,.25)');
    grad.addColorStop(1, 'rgba(25,19,41,0)');
    g2.fillStyle = grad;
    g2.fillRect(0, 0, 128, 128);
    glowPlane.style.background = `url(${c.toDataURL()}) center / 100% 100% no-repeat`;
  }
  rstage.insertBefore(glowPlane, floor);
  // everything except the inlaid emblem fades before the hand-over, so keep the pieces together
  const decor = svgEl('g', {}, plan);
  svgEl('circle', { cx: 0, cy: 0, r: 520, fill: 'none', stroke: GOLD, 'stroke-opacity': .3, 'stroke-width': 2 }, decor);
  svgEl('circle', { cx: 0, cy: 0, r: 540, fill: 'none', stroke: GOLD, 'stroke-opacity': .15, 'stroke-width': 1, 'stroke-dasharray': '6 10' }, decor);
  // the eagle inlaid in the centre of the floor
  // the ring and the emblem each get their own small plane, just above the floor, so they can be
  // faded on the compositor without repainting the 1400px floor every frame
  const smallPlane = (size, lift) => {
    const el = document.createElement('div');
    el.className = 'rfloor';
    Object.assign(el.style, { left: `${-size / 2}px`, top: `${-size / 2}px`, width: `${size}px`, height: `${size}px`, transform: `translate3d(0, ${-lift}px, 0) rotateX(90deg)` });
    rstage.appendChild(el);
    return { el, svg: svgEl('svg', { viewBox: `${-size / 2} ${-size / 2} ${size} ${size}` }, el) };
  };
  const ringPlane = smallPlane(520, .5);
  const inlayRing = svgEl('circle', { cx: 0, cy: 0, r: 250, fill: 'none', stroke: GOLD, 'stroke-opacity': .55, 'stroke-width': 2, pathLength: 1, 'stroke-dasharray': 1, 'stroke-dashoffset': 1 }, ringPlane.svg);
  const INLAY_W = 460, INLAY_H = INLAY_W * 710 / 1120;
  const inlayPlane = smallPlane(480, 1);
  inlayPlane.el.style.opacity = 0;
  const inlay = svgEl('image', { href: ((window.YF && window.YF.assets) || 'assets/') + 'eagle-atmosphere.svg', x: -INLAY_W / 2, y: -INLAY_H / 2, width: INLAY_W, height: INLAY_H, preserveAspectRatio: 'none' }, inlayPlane.svg);
  // twelve desks around the table, one per feather
  const SEATS = layers.length;
  const sector = (r1, r2, a1, a2) => {
    const p = (r, a) => `${(r * Math.cos(a)).toFixed(1)} ${(r * Math.sin(a)).toFixed(1)}`;
    return `M${p(r2, a1)} A${r2} ${r2} 0 0 1 ${p(r2, a2)} L${p(r1, a2)} A${r1} ${r1} 0 0 0 ${p(r1, a1)} Z`;
  };
  // raised table top (a second plane 70px above the floor) carries the desks, lamps and nameplates
  const TABLE_H = 70;
  const tableTop = document.createElement('div');
  tableTop.className = 'rfloor';
  tableTop.style.transform = `translate3d(0, ${-TABLE_H}px, 0) rotateX(90deg)`;
  rstage.appendChild(tableTop);
  const top = svgEl('svg', { viewBox: '-700 -700 1400 1400' }, tableTop);
  svgEl('circle', { cx: 0, cy: 0, r: 335, fill: 'none', stroke: '#0d0916', 'stroke-opacity': .5, 'stroke-width': 90 }, decor); // table's shadow on the floor
  const desks = [], lamps = [], skirts = [], people = [];
  for (let i = 0; i < SEATS; i++) {
    const a = (i / SEATS) * Math.PI * 2 - Math.PI / 2;
    const half = Math.PI / SEATS - .035;
    desks.push(svgEl('path', { d: sector(300, 370, a - half, a + half), fill: '#3d3360', 'fill-opacity': 0, stroke: GOLD, 'stroke-opacity': .8, 'stroke-width': 2, pathLength: 1, 'stroke-dasharray': 1, 'stroke-dashoffset': 1 }, top));
    lamps.push(svgEl('circle', { cx: 335 * Math.cos(a), cy: 335 * Math.sin(a), r: 7, fill: '#e2c785', opacity: 0 }, top));
    svgEl('rect', { x: 335 * Math.cos(a) - 14, y: 335 * Math.sin(a) - 3, width: 28, height: 6, rx: 1, fill: GOLD, 'fill-opacity': .5, transform: `rotate(${(a * 180 / Math.PI + 90).toFixed(1)} ${(335 * Math.cos(a)).toFixed(1)} ${(335 * Math.sin(a)).toFixed(1)})` }, top);
    // the table's outer and inner edge for this desk, so it reads as a solid table
    [[370, 1], [300, -1]].forEach(([r, face]) => {
      const sk = document.createElement('div');
      sk.className = 'skirt';
      const w = 2 * r * Math.sin(half);
      const x = r * Math.cos(half) * Math.cos(a), z = r * Math.cos(half) * Math.sin(a);
      sk.style.width = `${w.toFixed(1)}px`;
      sk.style.left = `${(-w / 2).toFixed(1)}px`;
      sk.style.transform = `translate3d(${x.toFixed(1)}px, ${-TABLE_H}px, ${z.toFixed(1)}px) rotateY(${(-a * 180 / Math.PI - 90 + (face < 0 ? 180 : 0)).toFixed(1)}deg)`;
      rstage.appendChild(sk);
      skirts.push(sk);
    });
    // a delegate seated at this desk, always turned towards the camera
    const person = document.createElement('div');
    person.className = 'person';
    const tone = i % 2 ? '#5b5188' : '#4c437a';
    // the chair back is drawn inside the same figure, behind the delegate, so the two never cut through each other
    person.innerHTML = `<svg viewBox="0 0 80 140" aria-hidden="true">
      <rect x="9" y="62" width="62" height="78" rx="13" fill="#2b2241"/>
      <path d="M22 62 H58" stroke="#B08A35" stroke-opacity=".7" stroke-width="2" stroke-linecap="round"/>
      <path d="M8 118 Q8 78 40 76 Q72 78 72 118 Z" fill="${tone}"/>
      <path d="M14 112 L22 128 M66 112 L58 128" stroke="${tone}" stroke-width="9" stroke-linecap="round"/>
      <g class="head"><circle cx="40" cy="56" r="15" fill="#8f86b8"/></g>
      <path d="M33 80 L40 96 L47 80" fill="none" stroke="#B08A35" stroke-opacity=".7" stroke-width="2"/>
    </svg>`;
    const px = 418 * Math.cos(a), pz = 418 * Math.sin(a);
    person.__pos = `translate3d(${px.toFixed(1)}px, 0, ${pz.toFixed(1)}px)`;
    rstage.appendChild(person);
    people.push(person);
  }

  const roomScale = () => (window.innerWidth < 440 ? .44 : window.innerWidth < 681 ? .5 : window.innerWidth < 1000 ? .75 : 1);
  const cam = { z: -1400, y: 0, rx: -28, ry: -24, o: 0, spin: 0 };
  const renderRoom = () => {
    const k = roomScale(); // room is built at desktop size
    rstage.style.transform = `translate3d(0, ${cam.y * k}px, ${cam.z * k}px) rotateX(${cam.rx}deg) rotateY(${cam.ry}deg) scale3d(${k}, ${k}, ${k})`;
    // delegates always face the camera: only these twelve figures are restyled, not the whole room
    const face = ` rotateY(${(-cam.ry).toFixed(2)}deg) rotateX(${(-cam.rx).toFixed(2)}deg)`;
    people.forEach((p) => setS(p, 'transform', p.__pos + face));
    setS(room, 'opacity', String(cam.o));
  };
  renderRoom();

  /* ---------- Story ---------- */
  async function assemble() {
    const spread = 900, each = 1500;
    // the body first, then the feathers outward in mirrored pairs
    const order = layers.map((l, i) => ({ i, k: Math.abs(l.cx - 560) })).sort((a, b) => a.k - b.k);
    const delays = new Map(order.map(({ i }, n) => [i, (n / (order.length - 1)) * spread]));
    await run(spread + each, (t) => {
      const ms = t * (spread + each);
      layers.forEach((l, i) => {
        const k = clamp01((ms - delays.get(i)) / each);
        const e = ease.expo(k), f = 1 - e;
        Object.assign(l.st, { x: l.from.x * f, y: l.from.y * f, z: l.from.z * f, rz: l.from.rz * f, ry: l.from.ry * f, s: l.from.s + (1 - l.from.s) * e, o: clamp01(k * 1.8), b: 3 * f });
      });
      renderEagle();
    });
  }

  async function becomeRoom() {
    // Feathers tip back and sink, one after another, as the desks they become draw in.
    const each = 1000, gap = 55;
    const total = each + gap * (SEATS - 1) + 700;
    // outer feathers leave first, mirrored, the body last
    const rank = layers.map((l, i) => ({ i, k: -Math.abs(l.cx - 560) })).sort((a, b) => a.k - b.k).map(({ i }) => i);
    const sink = layers.map((l, i) => ({ dx: 0, delay: rank.indexOf(i) * gap }));
    await run(total, (t) => {
      const ms = t * total;
      const r = ease.expo(clamp01(ms / 2100));
      cam.z = -1400 + 1150 * r; cam.ry = -24 + 6 * r; cam.rx = -28; cam.o = ease.inOut(clamp01(ms / 700));
      desks.forEach((d, i) => {
        const k = ease.inOut(clamp01((ms - 350 - i * gap) / 900));
        setA(d, 'stroke-dashoffset', (1 - k).toFixed(2));
        setA(d, 'fill-opacity', (k * .95).toFixed(2));
      });

      skirts.forEach((s, i) => { setS(s, 'opacity', ease.inOut(clamp01((ms - 400 - Math.floor(i / 2) * gap) / 800)).toFixed(3)); });
      people.forEach((p, i) => { const k = ease.out(clamp01((ms - 1100 - i * gap) / 800)); setS(p, 'opacity', k.toFixed(3)); setS(p, 'translate', `0 ${((1 - k) * 26).toFixed(1)}px`); });
      cam.spin = ms / 140;
      renderRoom();
    });
  }

  async function roundTable() {
    const total = 5200;
    [[2, 600], [7, 1500], [10, 2500], [4, 3400], [0, 4200]].forEach(([i, delay]) => {
      people[i]?.querySelector('.head').animate([{ transform: 'translateY(0)' }, { transform: 'translateY(4px)' }, { transform: 'translateY(0)' }, { transform: 'translateY(3px)' }, { transform: 'translateY(0)' }], { duration: 1200 / SPEED, delay: delay / SPEED, easing: 'ease-in-out' });
    });
    const start = { ...cam };
    await run(total, (t) => {
      const ms = t * total;
      cam.ry = start.ry + 30 * ease.inOut(t);
      cam.z = start.z + 50 * ease.inOut(t);
      cam.spin = start.spin + ms / 140;
      // desk lamps light one by one around the table
      lamps.forEach((lamp, i) => {
        const k = ease.out(clamp01((ms - 300 - i * 200) / 600));
        setA(lamp, 'opacity', (k * .85).toFixed(2));
      });
      // the floor emblem and its ring appear
      const g = ease.inOut(clamp01((ms - 1200) / 1800));
      setS(inlayPlane.el, 'opacity', (g * .7).toFixed(3));
      setA(inlayRing, 'stroke-dashoffset', (1 - g).toFixed(3));
      renderRoom();
    });
  }

  // Camera that puts the floor emblem exactly where, and as large as, the hero eagle sits.
  const emblemShot = () => {
    const k = roomScale();
    const p = parseFloat(getComputedStyle(room).perspective) || 1200;
    const H = room.clientHeight;
    const s = stage.offsetWidth / (INLAY_W * k);           // magnification needed
    const z = p - p / s;                                     // depth that gives it
    const originY = H * .3, stageY = H * .58;                // perspective-origin and stage top
    const y = originY + (H * .5 - originY) / s - stageY;     // lands its centre on the hero centre
    return { rx: -90, ry: 0, z: z / k, y: y / k };
  };

  async function downToEmblem() {
    // Rise to look straight down while the room falls away; only the inlaid emblem remains,
    // matched in size, place and strength to the hero eagle, so the hand-over is invisible.
    const start = { ...cam };
    const target = emblemShot();
    const eagleOpacity = parseFloat(getComputedStyle(stage).opacity) || .5;
    const total = 3000;
    await run(total, (t) => {
      const ms = t * total;
      const k = ease.inOut(t);
      cam.rx = start.rx + (target.rx - start.rx) * k;
      cam.ry = start.ry + (target.ry - start.ry) * k;
      cam.z = start.z + (target.z - start.z) * k;
      cam.y = start.y + (target.y - start.y) * k;
      cam.spin = start.spin + ms / 140;
      const away = ease.inOut(clamp01(ms / 1900));
      const keep = (1 - away).toFixed(3);
      setS(floor, 'opacity', keep);
      setS(glowPlane, 'opacity', keep);
      setS(ringPlane.el, 'opacity', keep);
      people.forEach((p) => setS(p, 'opacity', keep));
      skirts.forEach((s) => setS(s, 'opacity', keep));
      setS(tableTop, 'opacity', keep);
      setS(inlayPlane.el, 'opacity', (.7 + .3 * k).toFixed(3));
      cam.o = 1 + (eagleOpacity - 1) * ease.inOut(clamp01((ms - 1200) / 1800));
      renderRoom();
    });
    // swap in the same frame: the emblem layers sit exactly over the floor emblem
    layers.forEach((l) => Object.assign(l.st, { x: 0, y: 0, z: 0, rx: 0, ry: 0, rz: 0, s: 1, o: 1, b: 0 }));
    renderEagle();
    room.remove();
  }

  (async () => {
    const settle = () => {
      // static from here on: the feathers are merged into a single drawing, so the hero keeps
      // one picture instead of a dozen full-size 3D layers to composite on every page change
      const art = svgEl('svg', { viewBox: `0 0 ${W} ${H}`, class: 'stage-art', 'aria-hidden': 'true' });
      layers.forEach(({ el }) => { const path = el.querySelector('path'); if (path) art.appendChild(path); });
      stage.replaceChildren(art);
      eagleHost.classList.add('is-settled');
      skipEvents.forEach((type) => window.removeEventListener(type, requestSkip));
    };
    if (!landedHome) {
      layers.forEach((l) => Object.assign(l.st, { x: 0, y: 0, z: 0, rx: 0, ry: 0, rz: 0, s: 1, o: 1, b: 0 }));
      renderEagle();
      room.remove();
      settle();
      return;
    }
    // Wait until the page is really on screen (a phone may load it in a background tab or
    // an in-app preview), so the intro is not spent while nobody is looking.
    await new Promise((resolve) => {
      let io = null;
      const check = () => {
        if (document.visibilityState !== 'visible') return;
        io = new IntersectionObserver((entries) => {
          if (!entries.some((e) => e.isIntersecting)) return;
          io.disconnect();
          document.removeEventListener('visibilitychange', check);
          resolve();
        });
        io.observe(eagleHost);
      };
      document.addEventListener('visibilitychange', check);
      check();
    });
    SPEED = PACE.room;
    await becomeRoom(); // the intro opens straight on the round table
    SPEED = PACE.table;
    await roundTable();
    SPEED = PACE.emblem;
    await downToEmblem();
    settle();
    try { sessionStorage.setItem('yf-intro-seen', '1'); } catch { /* storage unavailable */ }
    // hand the page back: masthead, title and countdown now enter
    document.documentElement.classList.remove('intro-playing');
  })();
}

// Dark / light theme switch, remembered on this device.
const themeButton = document.querySelector('.theme-toggle');
if (themeButton) {
  const themeMeta = document.querySelector('meta[name="theme-color"]');
  const applyTheme = (theme) => {
    document.documentElement.dataset.theme = theme;
    themeButton.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    themeMeta?.setAttribute('content', theme === 'dark' ? '#191329' : '#ebe0c9');
  };
  applyTheme(document.documentElement.dataset.theme === 'light' ? 'light' : 'dark');
  themeButton.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
    applyTheme(next);
    try { localStorage.setItem('yf-theme', next); } catch { /* storage unavailable */ }
  });
}

// Mobile navigation.
const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.primary-nav');
if (menuButton && navigation) {
  const header = menuButton.closest('.site-header');
  const setMenuOpen = (open) => {
    menuButton.setAttribute('aria-expanded', String(open));
    menuButton.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    navigation.classList.toggle('is-open', open);
    header?.classList.toggle('menu-open', open);
    document.documentElement.classList.toggle('menu-open', open);
  };
  const closeMenu = () => {
    setMenuOpen(false);
  };

  menuButton.addEventListener('click', () => {
    const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
    // Show the live day count in the menu footer.
    const days = document.querySelector('[data-days]')?.textContent;
    const navDays = navigation.querySelector('[data-nav-days]');
    if (navDays && days) navDays.textContent = String(Number(days));
    setMenuOpen(!isOpen);
  });

  navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));

  // Tapping outside the navigator closes it.
  document.addEventListener('click', (event) => {
    if (menuButton.getAttribute('aria-expanded') === 'true' && !navigation.contains(event.target) && !menuButton.contains(event.target)) closeMenu();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu();
  });
}

// Switch the main sections as in-page views without reloading or navigating away.
const pageMain = document.querySelector('main');
const pageViews = pageMain ? Array.from(pageMain.children).filter((node) => node.matches('section')) : [];
const initialRouteId = decodeURIComponent(window.location.hash.slice(1));
let activePage = pageViews.find((page) => page.id === initialRouteId) || pageViews[0] || null;
let pageTransitionRunning = false;
let queuedPage = null;

if (pageMain && pageViews.length > 1 && activePage) {
  pageMain.classList.add('page-router-ready');
  const siteHeader = document.querySelector('.site-header');
  const setHeaderContrast = (page) => {
    siteHeader?.classList.toggle('header-on-light-page', page.matches('.intro-section, .faq-section'));
  };
  const updateRouteSelection = (selectedPage = activePage) => {
    let selectedIndex = -1; // stays -1 on a page that has no menu item (Applications before it opens)
    const routeLinks = Array.from(navigation?.querySelectorAll('.route-switcher a[href^="#"]') || []);
    routeLinks.forEach((link, index) => {
      const hash = link.getAttribute('href');
      const targetId = hash === '#top' ? '' : decodeURIComponent(hash.slice(1));
      const targetPage = targetId ? pageViews.find((page) => page.id === targetId) : pageViews[0];
      if (!targetPage) return;
      const isCurrent = targetPage === selectedPage;
      if (isCurrent) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
      if (isCurrent) selectedIndex = index;
    });
    // the phone side rail mirrors the same selection
    document.querySelectorAll('.side-rail a[href^="#"]').forEach((link) => {
      const hash = link.getAttribute('href');
      const targetId = hash === '#top' ? '' : decodeURIComponent(hash.slice(1));
      const targetPage = targetId ? pageViews.find((page) => page.id === targetId) : pageViews[0];
      if (targetPage === selectedPage) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    // the footer's Explore list leaves out the page being viewed
    document.querySelectorAll('.site-footer nav.footer-col a').forEach((link) => {
      link.hidden = Boolean(link.hash) && decodeURIComponent(link.hash.slice(1)) === selectedPage.id;
    });
    const switcher = navigation?.querySelector('.route-switcher');
    if (switcher && routeLinks.length) {
      const switcherStyle = getComputedStyle(switcher);
      const paddingX = (parseFloat(switcherStyle.paddingLeft) || 0) + (parseFloat(switcherStyle.paddingRight) || 0);
      const paddingY = (parseFloat(switcherStyle.paddingTop) || 0) + (parseFloat(switcherStyle.paddingBottom) || 0);
      const segmentWidth = (switcher.clientWidth - paddingX) / routeLinks.length;
      const segmentHeight = (switcher.clientHeight - paddingY) / routeLinks.length;
      const vertical = window.matchMedia('(max-width: 680px)').matches;
      // across the top bar every page name is as wide as its text, so the highlight takes the
      // position and width of the selected link itself
      const selectedLink = routeLinks[selectedIndex];
      const segmentOffset = vertical
        ? Math.max(0, selectedIndex) * segmentHeight
        : selectedLink ? selectedLink.offsetLeft - (parseFloat(switcherStyle.paddingLeft) || 0) : 0;
      navigation.style.setProperty('--active-route-position', `${segmentOffset}px`);
      navigation.style.setProperty('--active-route-width', `${vertical ? segmentWidth : selectedLink ? selectedLink.offsetWidth : 0}px`);
      navigation.style.setProperty('--active-route-height', `${segmentHeight}px`);
    }
  };
  setHeaderContrast(activePage);
  // first placement (page load or refresh on any page): put the highlight on the current page at once,
  // instead of letting it glide over from Home; transitions come back once layout and fonts have settled
  navigation?.classList.add('route-instant');
  updateRouteSelection();
  const releaseRouteInstant = () => requestAnimationFrame(() => requestAnimationFrame(() => navigation?.classList.remove('route-instant')));
  (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(() => { updateRouteSelection(); releaseRouteInstant(); });
  window.addEventListener('resize', () => updateRouteSelection(), { passive: true });
  pageViews.forEach((page) => {
    const isActive = page === activePage;
    page.hidden = !isActive;
    page.inert = !isActive;
    page.setAttribute('aria-hidden', String(!isActive));
  });

  const showPage = async (nextPage) => {
    if (nextPage === activePage) {
      if (activePage === pageViews[0]) window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
      return;
    }
    if (pageTransitionRunning) {
      queuedPage = nextPage;
      return;
    }

    pageTransitionRunning = true;
    const previousPage = activePage;
    const direction = pageViews.indexOf(nextPage) > pageViews.indexOf(previousPage) ? 1 : -1;
    let exitAnimation = null;
    let enterAnimation = null;
    try {
      const previousScrollBehavior = document.documentElement.style.scrollBehavior;
      document.documentElement.style.scrollBehavior = 'auto';
      window.scrollTo(0, 0);
      requestAnimationFrame(() => {
        document.documentElement.style.scrollBehavior = previousScrollBehavior;
      });

      nextPage.hidden = false;
      nextPage.inert = true;
      nextPage.setAttribute('aria-hidden', 'true');
      nextPage.style.position = 'absolute';
      nextPage.style.top = '0';
      nextPage.style.left = '0';
      nextPage.style.width = '100%';
      pageMain.style.minHeight = `${Math.max(previousPage.offsetHeight, nextPage.offsetHeight)}px`;
      setHeaderContrast(nextPage);
      updateRouteSelection(nextPage);
      updateScrollUI();
      // Replay the staged reveals every time a page slides in.
      const nextReveals = nextPage.querySelectorAll('.reveal');
      nextReveals.forEach((element) => element.classList.remove('is-visible'));
      window.setTimeout(() => nextReveals.forEach((element) => element.classList.add('is-visible')), reducedMotion ? 0 : 260);

      if (!reducedMotion && typeof previousPage.animate === 'function' && typeof nextPage.animate === 'function') {
        const incomingOffset = `${direction * 100}%`;
        const outgoingOffset = `${direction * -100}%`;
        exitAnimation = previousPage.animate(
          [{ transform: 'translate3d(0,0,0)' }, { transform: `translate3d(${outgoingOffset},0,0)` }],
          { duration: 680, easing: 'cubic-bezier(.76,0,.24,1)', fill: 'forwards' }
        );
        enterAnimation = nextPage.animate(
          [{ transform: `translate3d(${incomingOffset},0,0)` }, { transform: 'translate3d(0,0,0)' }],
          { duration: 680, easing: 'cubic-bezier(.76,0,.24,1)', fill: 'forwards' }
        );
        await Promise.all([exitAnimation.finished, enterAnimation.finished]);
      }

      previousPage.hidden = true;
      previousPage.inert = true;
      previousPage.setAttribute('aria-hidden', 'true');
      previousPage.style.transform = '';
      nextPage.style.position = '';
      nextPage.style.top = '';
      nextPage.style.left = '';
      nextPage.style.width = '';
      exitAnimation?.cancel();
      enterAnimation?.cancel();
      pageMain.style.minHeight = '';
      nextPage.inert = false;
      nextPage.setAttribute('aria-hidden', 'false');
      activePage = nextPage;
      updateRouteSelection();

      const heading = nextPage.querySelector('h1, h2');
      if (heading) {
        heading.setAttribute('tabindex', '-1');
        heading.focus({ preventScroll: true });
      }

    } catch {
      exitAnimation?.cancel();
      enterAnimation?.cancel();
      pageViews.forEach((page) => {
        page.style.position = '';
        page.style.top = '';
        page.style.left = '';
        page.style.width = '';
      });
      const fallbackPage = nextPage.hidden ? previousPage : nextPage;
      pageViews.forEach((page) => {
        const isVisible = page === fallbackPage;
        page.hidden = !isVisible;
        page.inert = !isVisible;
        page.setAttribute('aria-hidden', String(!isVisible));
      });
      activePage = fallbackPage;
      pageMain.style.minHeight = '';
      setHeaderContrast(fallbackPage);
      updateRouteSelection();
    } finally {
      pageTransitionRunning = false;
      const queued = queuedPage;
      queuedPage = null;
      if (queued && queued !== activePage) showPage(queued);
    }
  };

  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const hash = link.getAttribute('href');
      const targetId = hash === '#top' ? '' : decodeURIComponent(hash.slice(1));
      const targetPage = targetId
        ? pageViews.find((page) => page.id === targetId)
        : pageViews[0];
      if (!targetPage) return;

      event.preventDefault();
      if (menuButton?.getAttribute('aria-expanded') === 'true') menuButton.click();
      const routeHash = targetPage === pageViews[0] ? '#top' : `#${encodeURIComponent(targetPage.id)}`;
      if (window.location.hash !== routeHash) {
        window.history.pushState({ page: targetPage.id }, '', `${window.location.pathname}${window.location.search}${routeHash}`);
      }
      showPage(targetPage);
    });
  });

  window.addEventListener('popstate', () => {
    const routeId = decodeURIComponent(window.location.hash.slice(1));
    const targetPage = routeId === 'top'
      ? pageViews[0]
      : pageViews.find((page) => page.id === routeId) || pageViews[0];
    if (targetPage && targetPage !== activePage) showPage(targetPage);
  });
}

// Reading progress and compact sticky navigation state.
let scrollQueued = false;
function updateScrollUI() {
  const scrollTop = window.scrollY || document.documentElement.scrollTop;
  document.querySelector('.site-header')?.classList.toggle('is-scrolled', scrollTop > 72);
  const scrollable = document.documentElement.scrollHeight - window.innerHeight;
  const progress = scrollable > 0 ? Math.min(100, (scrollTop / scrollable) * 100) : 0;
  document.documentElement.style.setProperty('--scroll-progress', `${progress}%`);
  scrollQueued = false;
}
window.addEventListener('scroll', () => {
  if (!scrollQueued) {
    window.requestAnimationFrame(updateScrollUI);
    scrollQueued = true;
  }
}, { passive: true });
updateScrollUI();

// Reveal page content only when it enters the viewport.
const revealTargets = document.querySelectorAll(
  '.section-index, .intro-content, .intro-note, .section-topline, .topics-heading, .topic-row, .agenda-card, .topics-bottom, .program-heading, .program-item, .faq-layout > div, .faq-list details, .apply-inner > *, .footer-cta > *, .footer-grid > *, .footer-bottom'
);

if (reducedMotion || !('IntersectionObserver' in window)) {
  revealTargets.forEach((element) => element.classList.add('is-visible'));
} else {
  revealTargets.forEach((element, index) => {
    element.classList.add('reveal');
    const siblingIndex = element.parentElement
      ? Array.from(element.parentElement.children).filter((child) => child.matches('.reveal')).indexOf(element)
      : index;
    element.style.setProperty('--reveal-delay', `${Math.max(0, siblingIndex) * 65}ms`);
  });

  const observer = new IntersectionObserver((entries, currentObserver) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        currentObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.14, rootMargin: '0px 0px -32px 0px' });

  revealTargets.forEach((element) => observer.observe(element));
}

// Keep the animated opening graphic still when the user requests less motion.
if (reducedMotion) document.documentElement.classList.add('reduced-motion');


// Pause the large atmospheric image when the hero is outside the viewport.
const heroAtmosphereSection = document.querySelector('.hero-countdown-focus');
if (heroAtmosphereSection && 'IntersectionObserver' in window) {
  const heroVisibilityObserver = new IntersectionObserver(([entry]) => {
    heroAtmosphereSection.classList.toggle('is-offscreen', !entry.isIntersecting);
  }, { threshold: 0.01 });
  heroVisibilityObserver.observe(heroAtmosphereSection);
}

// Pause decorative motion in background tabs; resume automatically when visible.
const syncDocumentMotion = () => {
  document.documentElement.classList.toggle('is-page-hidden', document.hidden);
};
document.addEventListener('visibilitychange', syncDocumentMotion);
syncDocumentMotion();

// Phone page dial: one small menu button in the corner;
// a tap fans the pages out along a gold arc, a choice (or a tap outside) folds them back.
(() => {
  const dial = document.querySelector('.dial-nav');
  if (!dial) return;
  const toggle = dial.querySelector('.dial-toggle');
  const setOpen = (open) => {
    dial.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Close pages menu' : 'Open pages menu');
  };
  toggle.addEventListener('click', (e) => { e.stopPropagation(); setOpen(!dial.classList.contains('is-open')); });
  dial.querySelectorAll('.dial-items a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
  // any tap that is not on a page or on the button itself (the dimmed backdrop included) folds the dial
  document.addEventListener('click', (e) => { if (dial.classList.contains('is-open') && !e.target.closest('.dial-items a, .dial-toggle')) setOpen(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && dial.classList.contains('is-open')) { setOpen(false); toggle.focus(); } });
})();

// Phone page dial: press and hold the button, slide over the pages and let go to open one.
// A plain tap still opens and closes the dial as before.
(() => {
  const dial = document.querySelector('.dial-nav');
  const toggle = dial?.querySelector('.dial-toggle');
  if (!toggle) return;
  const links = [...dial.querySelectorAll('.dial-items a')];
  let pointer = null, sliding = false, hover = null, holdTimer = 0, swallowClick = false;

  // a round liquid-glass lens rides on a spring from page to page under the finger
  const still = window.matchMedia('(prefers-reduced-motion: reduce)');
  const lens = document.createElement('span');
  lens.className = 'dial-lens';
  lens.setAttribute('aria-hidden', 'true');
  document.body.appendChild(lens);
  const L = { x: 0, y: 0, vx: 0, vy: 0, tx: 0, ty: 0 };
  let finger = null, raf = 0, last = 0;
  const centre = (a) => { const r = a.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2]; };
  const aim = () => {
    if (!hover) return;
    const [cx, cy] = centre(hover);
    // mostly on the page, leaning a little towards the finger like a drop being pulled
    L.tx = finger ? cx + (finger[0] - cx) * .22 : cx;
    L.ty = finger ? cy + (finger[1] - cy) * .3 : cy;
  };
  const draw = () => {
    // stretch along the travel without turning, so the glass highlight stays where it is
    const sy = Math.min(.28, Math.abs(L.vy) / 2600), sx = Math.min(.2, Math.abs(L.vx) / 2600);
    lens.style.transform = `translate3d(${(L.x - 24).toFixed(1)}px,${(L.y - 24).toFixed(1)}px,0) scale(${(1 + sx - sy * .45).toFixed(3)},${(1 + sy - sx * .45).toFixed(3)})`;
  };
  const tick = (now) => {
    const dt = Math.min(.032, (now - last) / 1000 || .016); last = now;
    aim();
    const k = 520, c = 34;
    L.vx += (k * (L.tx - L.x) - c * L.vx) * dt; L.vy += (k * (L.ty - L.y) - c * L.vy) * dt;
    L.x += L.vx * dt; L.y += L.vy * dt;
    draw();
    const busy = sliding || Math.abs(L.vx) + Math.abs(L.vy) > 2 || Math.hypot(L.tx - L.x, L.ty - L.y) > .3;
    raf = busy ? requestAnimationFrame(tick) : 0;
  };
  const run = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } };
  const showLens = (from) => {
    const [x, y] = from;
    L.x = L.tx = x; L.y = L.ty = y; L.vx = L.vy = 0;
    if (still.matches) { aim(); L.x = L.tx; L.y = L.ty; }
    draw(); lens.classList.add('is-on'); run();
  };
  const hideLens = () => { lens.classList.remove('is-on'); dial.classList.remove('is-sliding'); };
  const lensIcon = (a) => {
    const svg = a?.querySelector('.dial-icon svg');
    if (svg) lens.replaceChildren(svg.cloneNode(true));
  };

  const open = () => {
    if (dial.classList.contains('is-open')) return;
    dial.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    toggle.setAttribute('aria-label', 'Close pages menu');
  };
  const close = () => {
    dial.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Open pages menu');
  };
  const setHover = (link) => {
    if (link === hover) return;
    hover?.classList.remove('is-drag-hover');
    hover = link;
    if (hover) {
      hover.classList.add('is-drag-hover'); navigator.vibrate?.(6);
      lensIcon(hover);
      run();
    }
  };
  // nearest page to the finger, within a generous reach so the thumb need not be exact
  const linkAt = (x, y) => {
    let best = null, bestD = 64;
    links.forEach((a) => {
      const r = a.getBoundingClientRect();
      const d = Math.hypot(x - (r.left + r.width / 2), y - (r.top + r.height / 2));
      const label = a.querySelector('.dial-label')?.getBoundingClientRect();
      const onLabel = label && x >= label.left - 8 && x <= r.right && y >= r.top - 6 && y <= r.bottom + 6;
      if (onLabel) { best = a; bestD = -1; } else if (d < bestD) { best = a; bestD = d; }
    });
    return best;
  };
  const startSlide = () => {
    sliding = true; open();
    const current = dial.querySelector('.dial-items a[aria-current="page"]') || links[0];
    // wait for the dial to fan out, then lift the current page's gold disc into the lens
    setTimeout(() => {
      if (!sliding) return;
      dial.classList.add('is-sliding');
      lensIcon(current);
      showLens(centre(current));
      if (!hover) { hover = current; hover.classList.add('is-drag-hover'); }
    }, still.matches ? 0 : 260);
  };

  toggle.addEventListener('pointerdown', (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    pointer = { id: e.pointerId, x: e.clientX, y: e.clientY, wasOpen: dial.classList.contains('is-open') };
    // a long press must not start selecting text or open the iOS callout
    document.documentElement.classList.add('dial-pressing');
    window.getSelection?.().removeAllRanges();
    sliding = false;
    toggle.setPointerCapture?.(e.pointerId);
    clearTimeout(holdTimer);
    if (!pointer.wasOpen) holdTimer = setTimeout(startSlide, 260);   // holding opens the dial
  });
  toggle.addEventListener('pointermove', (e) => {
    if (!pointer || e.pointerId !== pointer.id) return;
    if (!sliding && Math.hypot(e.clientX - pointer.x, e.clientY - pointer.y) > 10) { clearTimeout(holdTimer); startSlide(); }
    if (sliding) { finger = [e.clientX, e.clientY]; setHover(linkAt(e.clientX, e.clientY)); }
  });
  const finish = (e, cancelled) => {
    if (!pointer || e.pointerId !== pointer.id) return;
    clearTimeout(holdTimer);
    document.documentElement.classList.remove('dial-pressing');
    window.getSelection?.().removeAllRanges();
    const target = hover;
    const wasSlide = sliding;
    pointer = null; sliding = false; finger = null;
    if (target && !cancelled) {
      // settle the lens on the chosen page for a beat before the dial folds away
      hover = target; run();
      setTimeout(() => { hideLens(); setHover(null); }, 160);
    } else { hideLens(); setHover(null); }
    if (!wasSlide) return;                 // a plain tap: the dial's own click handler toggles it
    swallowClick = true;                   // the release must not toggle the dial again
    setTimeout(() => { swallowClick = false; }, 400);
    if (cancelled) return;
    if (target) setTimeout(() => { target.click(); close(); }, 150);   // opens that page through the router
    // released on nothing: leave the dial open so a page can still be tapped
  };
  toggle.addEventListener('pointerup', (e) => finish(e, false));
  toggle.addEventListener('pointercancel', (e) => finish(e, true));
  dial.addEventListener('click', (e) => {
    if (swallowClick && toggle.contains(e.target)) { e.stopImmediatePropagation(); e.preventDefault(); swallowClick = false; }
  }, true);
  toggle.addEventListener('contextmenu', (e) => e.preventDefault());
  document.addEventListener('selectstart', (e) => { if (pointer) e.preventDefault(); });
})();

// Leadership: each person arrives as it scrolls into view. The photo opens like a curtain from its
// outer edge and settles, a gold frame traces round it, the name rises out of a mask, the gold rule
// draws and the role fades in. Content stays visible if this script never runs.
(() => {
  const block = document.querySelector('.home-leaders');
  if (!block) return;
  const items = [...block.querySelectorAll('.leaders-kicker, .leader')];
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) return;
  document.documentElement.classList.add('leaders-anim');
  // split each name into letters (kept readable as one word for screen readers)
  block.querySelectorAll('.leader__name-in').forEach((name) => {
    const text = name.textContent;
    name.setAttribute('aria-label', text);
    name.textContent = '';
    [...text].forEach((ch, i) => {
      const span = document.createElement('span');
      span.className = 'ch';
      span.setAttribute('aria-hidden', 'true');
      span.style.setProperty('--c', i);
      span.textContent = ch === ' ' ? '\u00a0' : ch;
      name.append(span);
    });
  });
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      io.unobserve(entry.target);
      // start only once the photo is decoded, so it never opens on an empty frame
      const img = entry.target.querySelector('img');
      const ready = img && img.decode ? img.decode().catch(() => {}) : Promise.resolve();
      ready.then(() => entry.target.classList.add('is-in'));
    });
  }, { threshold: 0.28, rootMargin: '0px 0px -8% 0px' });
  items.forEach((el) => io.observe(el));
})();
