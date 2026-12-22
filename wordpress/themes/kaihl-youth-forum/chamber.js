// Agenda chamber: the ten committees seated like an assembly.
// Wide screens: the committee under the pointer takes the chair at the centre of the hemicycle.
// Phones and tablets: a small seat map holds the chair; the committees sit in a swipeable row.
// Swiping moves the chair, tapping a seat brings that committee into view.
(() => {
  const chamber = document.querySelector('.agenda-chamber');
  if (!chamber) return;
  const grid = chamber.querySelector('.agenda-grid');
  const chair = chamber.querySelector('.chamber-chair');
  const no = chamber.querySelector('[data-chair-no]');
  const title = chamber.querySelector('[data-chair-title]');
  if (!grid || !chair || !no || !title) return;
  const rest = { no: no.textContent, title: title.textContent };
  const cards = [...grid.querySelectorAll('.agenda-card')];
  const info = cards.map((card) => ({
    n: card.querySelector('.agenda-no')?.textContent.trim() || '',
    t: (card.querySelector('.agenda-card__title')?.textContent || '').replace(/^Reframing\s+(a\s+)?/i, '').replace(/^./, (c) => c.toUpperCase()),
  }));
  const compact = window.matchMedia('(max-width: 1000px)');
  const still = window.matchMedia('(prefers-reduced-motion: reduce)');

  const show = (n, t) => {
    if (no.textContent === n && title.textContent === t) return;
    // restart the little chair animation on the next frame instead of forcing a layout
    // in the middle of a swipe (reading offsetWidth here made the row stutter)
    chamber.classList.remove('is-switching');
    no.textContent = n; title.textContent = t;
    chamber.classList.toggle('chair-long', t.length > 48);
    requestAnimationFrame(() => requestAnimationFrame(() => chamber.classList.add('is-switching')));
  };

  // seat map (compact only, hidden on wide screens by CSS)
  const seats = document.createElement('div');
  seats.className = 'chamber-seats';
  seats.setAttribute('role', 'group');
  seats.setAttribute('aria-label', 'Case seats');
  const seatBtns = info.map((c, i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'chamber-seat';
    b.style.setProperty('--i', i);
    b.textContent = c.n;
    b.setAttribute('aria-label', `Case ${c.n}: ${c.t}`);
    b.addEventListener('click', () => goTo(i));
    seats.appendChild(b);
    return b;
  });
  chamber.insertBefore(seats, grid);
  // Slide a finger along the seats to move between committees, like scrubbing a dial.
  let scrubbing = false;
  const LAST = info.length - 1;
  const angleAt = (e) => {
    const r = seats.getBoundingClientRect();
    const cx = r.left + r.width / 2, cy = r.top + r.height * .88;
    const a = Math.atan2(cy - e.clientY, e.clientX - cx) * 180 / Math.PI; // 0 right … 180 left
    // keep the finger inside the first and last seat
    return Math.max(180 - LAST * 20, Math.min(180, a < -90 ? 180 : a));
  };
  const scrubTo = (e) => {
    const deg = angleAt(e);
    lens.follow(deg);
    const i = Math.max(0, Math.min(LAST, Math.round((180 - deg) / 20)));
    if (i === current) return;
    goTo(i);
    if (navigator.vibrate) navigator.vibrate(6);
  };
  seats.addEventListener('pointerdown', (e) => {
    if (!compact.matches) return;
    scrubbing = true;
    seats.setPointerCapture?.(e.pointerId);
    seats.classList.add('is-scrubbing');
    lens.lift(true);
    scrubTo(e);
  });
  seats.addEventListener('pointermove', (e) => { if (scrubbing) scrubTo(e); });
  const endScrub = () => {
    if (!scrubbing) return;
    scrubbing = false;
    seats.classList.remove('is-scrubbing');
    lens.lift(false);
    lens.to(current); // let go: the glass springs onto the chosen seat
  };
  seats.addEventListener('pointerup', endScrub);
  seats.addEventListener('pointercancel', endScrub);
  const hint = document.createElement('p');
  hint.className = 'chamber-hint';
  hint.textContent = (window.YF && window.YF.hint) || 'Swipe the cards or tap a seat';
  grid.after(hint);
  const chairHome = { parent: chair.parentNode, next: chair.nextSibling };

  /* ---------- Liquid-glass lens ----------
     One glass drop rides the arc over the chosen seat. It follows the finger continuously,
     stretches along its path with speed, swells while held, and settles with a soft spring. */
  const lens = (() => {
    const el = document.createElement('span');
    el.className = 'chamber-lens';
    el.setAttribute('aria-hidden', 'true');
    const label = document.createElement('span');
    el.appendChild(label);
    seats.appendChild(el);
    seats.classList.add('has-lens');
    let w = 0, h = 0;
    const measure = () => { w = seats.clientWidth; h = seats.clientHeight; };
    new ResizeObserver(() => { measure(); kick(); }).observe(seats);
    const at = (deg) => {
      const a = deg * Math.PI / 180;
      return [w / 2 + Math.cos(a) * w * .44, h * .88 - Math.sin(a) * h * .76];
    };
    let pos = 180, vel = 0, goal = 180;       // along the arc, in degrees
    let size = 1, sizeVel = 0, sizeGoal = 1;  // swell while held
    let raf = 0, last = 0, shown = '', tracking = false;
    const frame = (now) => {
      const dt = Math.min(.032, (now - last) / 1000 || .016);
      last = now;
      // springs: a touch under-damped, so the drop overshoots a hair and settles like liquid
      if (tracking && !scrubbing) {
        // riding with the swiped row: glide straight after it (no spring lag), keep the speed for the stretch
        const next = pos + (goal - pos) * (1 - Math.exp(-dt * 34));
        vel = vel * .6 + ((next - pos) / dt) * .4;
        pos = next;
      } else {
        const k = scrubbing ? 520 : 240, c = scrubbing ? 38 : 21;
        vel += (k * (goal - pos) - c * vel) * dt;
        pos += vel * dt;
      }
      sizeVel += (320 * (sizeGoal - size) - 18 * sizeVel) * dt;
      size += sizeVel * dt;
      const [x, y] = at(pos);
      // stretch along the arc's tangent in proportion to speed, thinning across it
      const speed = Math.abs(vel);
      const stretch = Math.min(.42, speed / 900);
      const tangent = 90 - pos;              // direction of travel along the arc
      el.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px) rotate(${tangent.toFixed(1)}deg) scale(${((1 + stretch) * size).toFixed(3)}, ${((1 - stretch * .45) * size).toFixed(3)})`;
      label.style.transform = `scale(${(1 / (1 + stretch)).toFixed(3)}, ${(1 / (1 - stretch * .45)).toFixed(3)}) rotate(${(-tangent).toFixed(1)}deg)`;
      const n = info[Math.max(0, Math.min(LAST, Math.round((180 - pos) / 20)))].n;
      if (n !== shown) { shown = n; label.textContent = n; }
      const settled = Math.abs(goal - pos) < .05 && speed < .5 && Math.abs(sizeGoal - size) < .002 && Math.abs(sizeVel) < .01;
      if (settled && !scrubbing && !tracking) { raf = 0; el.classList.remove('is-moving'); return; }
      raf = requestAnimationFrame(frame);
    };
    const kick = () => {
      if (still.matches) { pos = goal; vel = 0; size = sizeGoal; last = performance.now(); frame(last); return; }
      if (!raf) { el.classList.add('is-moving'); last = performance.now(); raf = requestAnimationFrame(frame); }
    };
    measure();
    return {
      to: (i) => { goal = 180 - i * 20; kick(); },
      follow: (deg) => { goal = deg; kick(); },
      lift: (on) => { sizeGoal = on ? 1.22 : 1; kick(); },
      jump: (i) => { goal = pos = 180 - i * 20; vel = 0; kick(); },
      // ride along with the card row while it is being swiped, then settle on a seat
      track: (deg) => { tracking = true; goal = deg; kick(); },
      untrack: () => { tracking = false; kick(); },
    };
  })();

  let current = 0;
  const step = () => (cards[1] ? cards[1].offsetLeft - cards[0].offsetLeft : 0) || 1;
  const setCurrent = (i) => {
    current = i;
    seatBtns.forEach((b, k) => b.setAttribute('aria-current', k === i ? 'true' : 'false'));
    cards.forEach((c, k) => c.classList.toggle('is-current', k === i));
    show(info[i].n, info[i].t);
    if (!scrubbing && target !== null) lens.to(i);
    else if (!scrubbing && still.matches) lens.to(i);
  };
  // While a tapped seat glides its card into view, the cards passed on the way must not
  // take the chair: the target stays put until the row comes to rest on it.
  let target = null;
  let releaseTimer = 0;
  const release = () => { target = null; window.clearTimeout(releaseTimer); };
  const goTo = (i, instant = false) => {
    target = i;
    window.clearTimeout(releaseTimer);
    releaseTimer = window.setTimeout(release, 1200); // fallback where scrollend is missing
    setCurrent(i);
    grid.scrollTo({ left: i * step(), behavior: still.matches || instant ? 'auto' : 'smooth' });
  };
  grid.addEventListener('scrollend', release);
  // a finger on the row takes over from a tapped seat straight away
  grid.addEventListener('pointerdown', release, { passive: true });
  grid.addEventListener('touchstart', release, { passive: true });

  let ticking = false;
  let trackEnd = 0;
  const settleLens = () => { window.clearTimeout(trackEnd); lens.untrack(); if (!scrubbing) lens.to(current); };
  // settle a moment after the row stops, so a brief pause mid-swipe doesn't yank the lens
  grid.addEventListener('scrollend', () => { window.clearTimeout(trackEnd); trackEnd = window.setTimeout(settleLens, 70); });
  grid.addEventListener('scroll', () => {
    if (!compact.matches || ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
      ticking = false;
      const at = grid.scrollLeft / step();
      const i = Math.max(0, Math.min(cards.length - 1, Math.round(at) || 0));
      if (target !== null) {
        if (Math.abs(grid.scrollLeft - target * step()) < 2) release();
        return;
      }
      // the lens follows the row continuously instead of hopping when a card snaps over
      if (!scrubbing && !still.matches) {
        lens.track(180 - Math.max(0, Math.min(LAST, at)) * 20);
        window.clearTimeout(trackEnd);
        trackEnd = window.setTimeout(settleLens, 160); // where scrollend is missing
      }
      if (i !== current) setCurrent(i);
    });
  }, { passive: true });

  cards.forEach((card, i) => {
    card.addEventListener('pointerenter', (e) => {
      if (compact.matches || e.pointerType === 'touch') return;
      chamber.classList.add('has-focus'); show(info[i].n, info[i].t);
    });
    card.addEventListener('click', () => { if (compact.matches && i !== current) goTo(i); });
  });
  grid.addEventListener('pointerleave', () => {
    if (compact.matches) return;
    chamber.classList.remove('has-focus'); show(rest.no, rest.title);
  });

  const apply = () => {
    if (compact.matches) {
      seats.appendChild(chair);
      lens.jump(Math.max(0, Math.min(cards.length - 1, Math.round(grid.scrollLeft / step()) || 0)));
      setCurrent(Math.max(0, Math.min(cards.length - 1, Math.round(grid.scrollLeft / step()) || 0)));
    } else {
      chairHome.parent.insertBefore(chair, chairHome.next);
      cards.forEach((c) => c.classList.remove('is-current'));
      chamber.classList.remove('has-focus');
      show(rest.no, rest.title);
    }
  };
  compact.addEventListener('change', apply);
  apply();
})();

// Contact cards: copy an address with one tap.
(() => {
  const status = document.querySelector('.contact-status');
  document.querySelectorAll('.contact-card__copy').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const text = btn.dataset.copy || '';
      let ok = false;
      try { await navigator.clipboard.writeText(text); ok = true; } catch {
        const ta = Object.assign(document.createElement('textarea'), { value: text });
        ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { ok = document.execCommand('copy'); } catch { ok = false; }
        ta.remove();
      }
      const label = btn.querySelector('.copy-label') || btn;
      label.textContent = ok ? 'Copied' : 'Copy failed';
      btn.classList.toggle('is-copied', ok);
      if (status) status.textContent = ok ? `${text} copied` : 'Copy failed';
      window.clearTimeout(btn._t);
      btn._t = window.setTimeout(() => { label.textContent = 'Copy'; btn.classList.remove('is-copied'); }, 1800);
    });
  });
})();

// FAQ: answers open and close with a smooth height animation; the plus turns into a cross.
(() => {
  const still = window.matchMedia('(prefers-reduced-motion: reduce)');
  document.querySelectorAll('.faq-list details').forEach((d) => {
    const summary = d.querySelector('summary');
    const body = d.querySelector('summary ~ *');
    if (!summary) return;
    if (d.open) d.classList.add('is-open');
    let anim = null;
    const EASE = 'cubic-bezier(.2, .7, .2, 1)';
    summary.addEventListener('click', (e) => {
      e.preventDefault();
      const opening = !d.classList.contains('is-open');
      const from = d.offsetHeight;
      anim?.cancel();
      d.classList.toggle('is-open', opening);
      if (opening) d.open = true;
      const to = opening ? d.scrollHeight : summary.offsetHeight + (parseFloat(getComputedStyle(d).borderTopWidth) || 0) + (parseFloat(getComputedStyle(d).borderBottomWidth) || 0);
      if (still.matches) { if (!opening) d.open = false; return; }
      d.style.overflow = 'hidden';
      anim = d.animate([{ height: `${from}px` }, { height: `${to}px` }], { duration: opening ? 420 : 320, easing: EASE });
      if (body) body.animate(opening
        ? [{ opacity: 0, transform: 'translateY(-8px)' }, { opacity: 1, transform: 'none' }]
        : [{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(-6px)' }],
        { duration: opening ? 380 : 220, delay: opening ? 80 : 0, easing: EASE, fill: 'backwards' });
      anim.onfinish = () => {
        if (!opening) d.open = false;
        d.style.overflow = '';
        anim = null;
      };
    });
  });
})();
