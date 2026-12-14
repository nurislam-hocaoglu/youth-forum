// Update this date when the final event date is confirmed.
const EVENT_DATE = new Date('2027-05-15T09:00:00+03:00');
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
    }, 1320);
    window.setTimeout(() => {
      openingSequence.remove();
      document.documentElement.classList.remove('opening-active');
    }, 1660);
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

// The hero eagle atmosphere is rendered as smooth vector paths and animated in CSS.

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
    setMenuOpen(!isOpen);
  });

  navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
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
    let selectedIndex = 0;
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
    const switcher = navigation?.querySelector('.route-switcher');
    if (switcher && routeLinks.length) {
      const switcherStyle = getComputedStyle(switcher);
      const paddingX = (parseFloat(switcherStyle.paddingLeft) || 0) + (parseFloat(switcherStyle.paddingRight) || 0);
      const paddingY = (parseFloat(switcherStyle.paddingTop) || 0) + (parseFloat(switcherStyle.paddingBottom) || 0);
      const segmentWidth = (switcher.clientWidth - paddingX) / routeLinks.length;
      const segmentHeight = (switcher.clientHeight - paddingY) / routeLinks.length;
      const segmentOffset = window.matchMedia('(max-width: 680px)').matches
        ? selectedIndex * segmentHeight
        : selectedIndex * segmentWidth;
      navigation.style.setProperty('--active-route-position', `${segmentOffset}px`);
      navigation.style.setProperty('--active-route-width', `${segmentWidth}px`);
      navigation.style.setProperty('--active-route-height', `${segmentHeight}px`);
    }
  };
  setHeaderContrast(activePage);
  updateRouteSelection();
  window.addEventListener('resize', updateRouteSelection, { passive: true });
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
      nextPage.querySelectorAll('.reveal').forEach((element) => element.classList.add('is-visible'));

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
  '.section-index, .intro-content, .intro-note, .section-topline, .topics-heading, .topic-row, .topics-bottom, .program-heading, .program-item, .faq-layout > div, .faq-list details, .apply-inner > *, .footer-main > *, .footer-bottom'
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
