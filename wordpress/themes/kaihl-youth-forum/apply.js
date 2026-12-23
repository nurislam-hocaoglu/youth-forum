// Delegate application form (Apply page).
// Checks the fields in the browser first, keeps the three case choices different, then sends the
// application to the address in data-endpoint (the WordPress plugin). Without an address — the static
// preview of the site — nothing is sent and the form says so.
(() => {
  const form = document.querySelector('.apply-form');
  if (!form) return;
  const card = form.closest('.apply-card');
  const done = card && card.querySelector('.apply-done');
  const errorBox = form.querySelector('.apply-error');
  const submit = form.querySelector('.apply-submit');
  const prefs = ['pref1', 'pref2', 'pref3'].map((n) => form.elements[n]).filter(Boolean);

  const MESSAGES = {
    name: 'Please enter your first and last name.',
    school: 'Please enter your school.',
    grade: 'Please choose your grade.',
    phone: 'Please enter a valid phone number.',
    email: 'Please enter a valid e-mail address.',
    pref1: 'Please choose a case.',
    pref2: 'Please choose a case.',
    pref3: 'Please choose a case.',
    consent: 'Please confirm to continue.',
  };

  // a case picked in one choice is greyed out in the other two
  const syncPrefs = () => {
    const picked = prefs.map((s) => s.value);
    prefs.forEach((select, i) => {
      Array.from(select.options).forEach((o) => {
        if (!o.value) return;
        o.disabled = picked.some((v, j) => j !== i && v === o.value);
      });
    });
  };
  prefs.forEach((s) => s.addEventListener('change', syncPrefs));

  const fieldOf = (name) => {
    const el = form.elements[name];
    return el && (el.closest('.apply-field') || el.closest('.apply-consent'));
  };
  const clear = () => {
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    errorBox.hidden = true;
    errorBox.textContent = '';
    errorBox.classList.remove('is-info');
  };
  const fail = (name, message, info) => {
    const field = name && fieldOf(name);
    if (field) field.classList.add('is-invalid');
    errorBox.textContent = message;
    errorBox.classList.toggle('is-info', !!info);
    errorBox.hidden = false;
    const el = name && form.elements[name];
    if (el && el.focus) el.focus({ preventScroll: false });
  };
  form.addEventListener('input', (e) => {
    const field = e.target.closest('.apply-field, .apply-consent');
    if (field) field.classList.remove('is-invalid');
  });

  const check = (data) => {
    if (data.name.trim().length < 3 || !/\S+\s+\S+/.test(data.name.trim())) return 'name';
    if (data.school.trim().length < 3) return 'school';
    if (!data.grade) return 'grade';
    const digits = data.phone.replace(/\D+/g, '');
    if (digits.length < 10 || digits.length > 15) return 'phone';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(data.email.trim())) return 'email';
    for (const p of ['pref1', 'pref2', 'pref3']) if (!data[p]) return p;
    if (!data.consent) return 'consent';
    return '';
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clear();
    const data = {};
    ['name', 'school', 'grade', 'phone', 'email', 'pref1', 'pref2', 'pref3', 'website'].forEach((n) => {
      data[n] = form.elements[n] ? String(form.elements[n].value || '') : '';
    });
    data.consent = form.elements.consent ? form.elements.consent.checked : false;

    const bad = check(data);
    if (bad) { fail(bad, MESSAGES[bad]); return; }
    if (new Set([data.pref1, data.pref2, data.pref3]).size !== 3) { fail('pref2', 'Please choose three different cases.'); return; }

    const endpoint = form.dataset.endpoint;
    if (!endpoint) {
      fail('', 'This is a preview of the site, so the application was not sent. The form works on the live site.', true);
      return;
    }

    submit.disabled = true;
    const label = submit.textContent;
    submit.textContent = 'Sending…';
    try {
      const res = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
        credentials: 'omit',
      });
      const out = await res.json().catch(() => ({}));
      if (!res.ok || !out.ok) {
        fail(out.field || '', out.message || 'Your application could not be sent. Please try again.');
        return;
      }
      const text = (form.dataset.success || 'Thank you! Your application has been received.')
        .replace(/\{name\}/g, out.name || data.name.trim().split(/\s+/)[0])
        .replace(/\{email\}/g, out.email || data.email.trim());
      if (done) {
        done.querySelector('p').textContent = text;
        form.hidden = true;
        done.hidden = false;
        done.focus({ preventScroll: true });
        card.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }
    } catch (err) {
      fail('', 'No connection. Please check your internet and try again.');
    } finally {
      submit.disabled = false;
      submit.textContent = label;
    }
  });
})();
