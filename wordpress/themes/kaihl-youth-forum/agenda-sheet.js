// Agenda details: tapping a committee card grows it into a window, the way an app opens on iOS.
// The window holds the committee's brief and its team; closing shrinks it back into the card.
(() => {
  const cards = [...document.querySelectorAll('.agenda-chamber .agenda-card, .agenda-grid .agenda-card')]
    .filter((c, i, all) => all.indexOf(c) === i);
  if (!cards.length || typeof Element.prototype.animate !== 'function') return;
  const still = window.matchMedia('(prefers-reduced-motion: reduce)');
  const compact = window.matchMedia('(max-width: 1000px)');
  const EASE_OPEN = 'cubic-bezier(.32, .72, 0, 1)';   // fast start, long soft landing
  const EASE_CLOSE = 'cubic-bezier(.4, 0, .2, 1)';

  // ---- the window, built once ----
  const root = document.createElement('div');
  root.className = 'agenda-sheet-root';
  root.hidden = true;
  root.innerHTML = `
    <div class="agenda-sheet-backdrop"></div>
    <div class="agenda-sheet" role="dialog" aria-modal="true" aria-labelledby="agenda-sheet-title" tabindex="-1">
      <button class="agenda-sheet__close" type="button" aria-label="Close">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
      <div class="agenda-sheet__scroll" tabindex="-1">
        <div class="agenda-sheet__art" aria-hidden="true"><span></span></div>
        <div class="agenda-sheet__body">
          <span class="agenda-sheet__no"></span>
          <h2 class="agenda-sheet__title" id="agenda-sheet-title"></h2>
          <div class="agenda-sheet__brief"></div>
          <dl class="agenda-sheet__team"></dl>
        </div>
      </div>
    </div>`;
  document.body.appendChild(root);
  const backdrop = root.querySelector('.agenda-sheet-backdrop');
  const sheet = root.querySelector('.agenda-sheet');
  const scroller = root.querySelector('.agenda-sheet__scroll');
  const closeBtn = root.querySelector('.agenda-sheet__close');
  const art = root.querySelector('.agenda-sheet__art');
  const q = (s) => root.querySelector(s);

  const fill = (card) => {
    const n = card.querySelector('.agenda-no')?.textContent.trim() || '';
    const cardArt = card.querySelector('.agenda-art');
    art.style.background = cardArt ? getComputedStyle(cardArt).backgroundColor : '';
    art.querySelector('span').textContent = n;
    const img = cardArt?.querySelector('img');
    art.querySelector('img')?.remove();
    if (img) {
      const shown = img.cloneNode(true);
      art.prepend(shown);
      // the cards use a lighter copy; the full-size picture takes its place as soon as it is ready
      if (img.dataset.full) {
        const full = new Image();
        full.src = img.dataset.full;
        full.decode().then(() => { shown.src = full.src; }).catch(() => {});
      }
    }
    q('.agenda-sheet__no').textContent = `${(window.YF && window.YF.caseLabel) || 'Case'} ${n}`;
    q('.agenda-sheet__title').textContent = card.querySelector('.agenda-card__title')?.textContent.trim() || '';
    const brief = card.querySelector('template.agenda-brief')?.content;
    q('.agenda-sheet__brief').replaceChildren(...[...(brief?.querySelectorAll('p') || [])].map((p) => p.cloneNode(true)));
    const team = q('.agenda-sheet__team');
    team.replaceChildren();
    const bits = [...(brief?.querySelector('.agenda-team')?.children || [])];
    for (let i = 0; i < bits.length; i += 2) {
      const row = document.createElement('div');
      const dt = document.createElement('dt'); dt.textContent = bits[i].textContent;
      const dd = document.createElement('dd'); dd.textContent = bits[i + 1]?.textContent || '';
      row.append(dt, dd);
      team.appendChild(row);
    }
    team.hidden = !bits.length;
  };

  let current = null;
  let busy = false;
  const radiusOf = (el) => parseFloat(getComputedStyle(el).borderTopLeftRadius) || 0;
  // the transform that lays the window exactly over a card
  const fromCard = (rect, to) => {
    const sx = rect.width / to.width, sy = rect.height / to.height;
    return { transform: `translate(${rect.left - to.left}px, ${rect.top - to.top}px) scale(${sx}, ${sy})`, sx, sy };
  };
  const setInert = (on) => {
    [...document.body.children].forEach((el) => { if (el !== root && el.tagName !== 'SCRIPT') el.inert = on; });
  };

  const open = async (card) => {
    if (busy || current) return;
    busy = true;
    current = card;
    fill(card);
    scroller.scrollTop = 0;
    root.hidden = false;
    document.documentElement.classList.add('agenda-sheet-open');
    setInert(true);
    const rect = card.getBoundingClientRect();
    const to = sheet.getBoundingClientRect();
    const r = radiusOf(card), R = radiusOf(sheet);
    const f = fromCard(rect, to);
    card.classList.add('is-launching');
    // the window gets its own history entry, so the phone's back button closes it
    try { history.pushState({ agendaSheet: true }, '', location.href); } catch { /* history unavailable */ }
    const quick = still.matches;
    const dur = quick ? 1 : 560;
    const anims = [
      backdrop.animate([{ opacity: 0 }, { opacity: 1 }], { duration: quick ? 160 : 420, easing: 'ease-out', fill: 'both' }),
      quick
        ? sheet.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 160, fill: 'both' })
        : sheet.animate([
            { transform: f.transform, borderRadius: `${r / f.sx}px / ${r / f.sy}px` },
            { transform: 'none', borderRadius: `${R}px` }
          ], { duration: dur, easing: EASE_OPEN, fill: 'both' }),
      scroller.animate([{ opacity: 0 }, { opacity: 0, offset: .28 }, { opacity: 1 }], { duration: quick ? 160 : 460, easing: 'ease-out', fill: 'both' })
    ];
    // the close button stays out of the stretched frame, and appears once the window has landed
    closeBtn.style.visibility = 'hidden';
    await Promise.all(anims.map((a) => a.finished.catch(() => {})));
    anims.forEach((a) => a.cancel());
    closeBtn.style.visibility = '';
    if (!quick) closeBtn.animate([{ opacity: 0, transform: 'scale(.7)' }, { opacity: 1, transform: 'none' }], { duration: 220, easing: EASE_OPEN });
    closeBtn.focus({ preventScroll: true });
    busy = false;
  };

  let ignorePop = false;
  const close = async (fromHistory = false) => {
    if (busy || !current) return;
    busy = true;
    // closed with ×, Esc or the backdrop: drop the window's history entry too
    if (!fromHistory && history.state && history.state.agendaSheet) {
      ignorePop = true;
      history.back();
    }
    const card = current;
    const quick = still.matches;
    const rect = card.getBoundingClientRect();
    const to = sheet.getBoundingClientRect();
    const onScreen = rect.bottom > 0 && rect.top < window.innerHeight && rect.right > 0 && rect.left < window.innerWidth;
    const r = radiusOf(card), R = radiusOf(sheet);
    const anims = [
      backdrop.animate([{ opacity: 1 }, { opacity: 0 }], { duration: quick ? 140 : 380, easing: 'ease-in', fill: 'both' }),
      scroller.animate([{ opacity: 1 }, { opacity: 0 }], { duration: quick ? 100 : 160, easing: 'ease-in', fill: 'both' }),
    ];
    closeBtn.style.visibility = 'hidden';
    if (!quick && onScreen) {
      const f = fromCard(rect, to);
      anims.push(sheet.animate([
        { transform: 'none', borderRadius: `${R}px` },
        { transform: f.transform, borderRadius: `${r / f.sx}px / ${r / f.sy}px` }
      ], { duration: 420, easing: EASE_CLOSE, fill: 'both' }));
    } else {
      anims.push(sheet.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'scale(.96)' }], { duration: quick ? 140 : 260, easing: 'ease-in', fill: 'both' }));
    }
    await Promise.all(anims.map((a) => a.finished.catch(() => {})));
    card.classList.remove('is-launching');
    root.hidden = true;
    anims.forEach((a) => a.cancel());
    closeBtn.style.visibility = '';
    document.documentElement.classList.remove('agenda-sheet-open');
    setInert(false);
    current = null;
    busy = false;
    card.focus({ preventScroll: true });
  };

  cards.forEach((card) => {
    const title = card.querySelector('.agenda-card__title')?.textContent.trim() || 'case';
    card.setAttribute('role', 'button');
    card.setAttribute('tabindex', '0');
    card.setAttribute('aria-haspopup', 'dialog');
    card.setAttribute('aria-label', `${title}: open details`);
    card.addEventListener('click', () => {
      // in the swipeable row the first tap on a side card brings it to the centre; the next opens it
      if (compact.matches && card.closest('.agenda-chamber') && !card.classList.contains('is-current')) return;
      open(card);
    });
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(card); }
    });
  });
  closeBtn.addEventListener('click', () => close());
  backdrop.addEventListener('click', () => close());
  window.addEventListener('popstate', () => {
    if (ignorePop) { ignorePop = false; return; }
    if (current) close(true);
  });
  document.addEventListener('keydown', (e) => {
    if (!current) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); }
    if (e.key === 'Tab') { e.preventDefault(); (document.activeElement === closeBtn ? scroller : closeBtn).focus(); }
  });
  // leaving the agenda page (menu, back button) closes the window instantly
  window.addEventListener('hashchange', () => {
    if (!current) return;
    current.classList.remove('is-launching');
    root.hidden = true;
    document.documentElement.classList.remove('agenda-sheet-open');
    setInert(false);
    current = null; busy = false;
  });
})();
