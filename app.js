// Update this date when the final event date is confirmed.
const EVENT_DATE = new Date('2027-05-15T09:00:00+03:00');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Integrated SVG stroke intro: the eagle crest draws, then softly blends into the hero.
const openingSequence = document.querySelector('[data-opening-sequence]');
if (openingSequence) {
  if (reducedMotion) {
    openingSequence.remove();
    document.documentElement.classList.add('opening-complete');
  } else {
    // Normalized pathLength values avoid geometry reads and keep the intro lightweight.
    openingSequence.querySelectorAll('.intro-trace-path').forEach((path) => {
      path.style.strokeDasharray = '1';
      path.style.strokeDashoffset = '1';
    });
    openingSequence.style.display = 'grid';
    document.documentElement.classList.add('opening-active');
    requestAnimationFrame(() => requestAnimationFrame(() => openingSequence.classList.add('is-running')));
    window.setTimeout(() => {
      document.documentElement.classList.add('opening-complete');
      openingSequence.classList.add('is-exiting');
    }, 1120);
    window.setTimeout(() => {
      openingSequence.remove();
      document.documentElement.classList.remove('opening-active');
    }, 1580);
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
  const secondsUnit = fields.seconds?.closest('.time-unit');
  const status = document.querySelector('[data-countdown-status]');
  const pad = (value, size = 2) => String(value).padStart(size, '0');
  let previousSecond = null;
  let countdownInterval = null;
  const writeIfChanged = (element, value) => {
    if (element && element.textContent !== value) element.textContent = value;
  };

  function updateCountdown() {
    const remaining = EVENT_DATE.getTime() - Date.now();
    if (remaining <= 0) {
      writeIfChanged(fields.days, '000');
      writeIfChanged(fields.hours, '00');
      writeIfChanged(fields.minutes, '00');
      writeIfChanged(fields.seconds, '00');
      if (status) writeIfChanged(status, 'ETKİNLİK BAŞLADI');
      return;
    }

    const secondsTotal = Math.floor(remaining / 1000);
    const currentSecond = secondsTotal % 60;
    writeIfChanged(fields.days, pad(Math.floor(secondsTotal / 86400), 3));
    writeIfChanged(fields.hours, pad(Math.floor((secondsTotal % 86400) / 3600)));
    writeIfChanged(fields.minutes, pad(Math.floor((secondsTotal % 3600) / 60)));
    writeIfChanged(fields.seconds, pad(currentSecond));

    if (secondsUnit && previousSecond !== null && currentSecond !== previousSecond && !reducedMotion) {
      // Restart the subtle color cue without measuring layout.
      secondsUnit.classList.remove('is-ticking');
      requestAnimationFrame(() => requestAnimationFrame(() => secondsUnit.classList.add('is-ticking')));
    }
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
  const closeMenu = () => {
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', 'Menüyü aç');
    navigation.classList.remove('is-open');
  };

  menuButton.addEventListener('click', () => {
    const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!isOpen));
    menuButton.setAttribute('aria-label', isOpen ? 'Menüyü aç' : 'Menüyü kapat');
    navigation.classList.toggle('is-open', !isOpen);
  });

  navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu();
  });
}

// Thin reading-progress line. The navigation belongs to the opening scene and scrolls away with it.
let scrollQueued = false;
function updateScrollUI() {
  const scrollTop = window.scrollY || document.documentElement.scrollTop;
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
