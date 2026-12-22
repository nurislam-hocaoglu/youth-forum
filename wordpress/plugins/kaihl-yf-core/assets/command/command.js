/*
 * YF Command — committee-running app for one case.
 * Chair view (default) and projector view (?screen=1). No libraries.
 *
 * State is one JSON object per case, saved to /wp-json/kyf/v1/command/{case}.
 * Times are stored in seconds; timers as {d: duration s, e: elapsed ms, s: started-at ms | null}.
 */
(function () {
  'use strict';

  var C = window.YFC;
  var app = document.getElementById('app');

  /* ================================================================
   * Helpers
   * ============================================================== */

  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function uid() { return Math.random().toString(36).slice(2, 10); }
  function now() { return Date.now(); }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function clock(ts) { var d = new Date(ts); return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function mmss(sec) { sec = Math.max(0, Math.round(sec)); return Math.floor(sec / 60) + ':' + pad(sec % 60); }
  // clocks count down to 0:00 and stop there
  function fmtLeft(ms) {
    var s = Math.ceil(Math.max(0, ms) / 1000);
    return Math.floor(s / 60) + ':' + pad(s % 60);
  }

  /* timers */
  function T(sec) { return { d: sec || 0, e: 0, s: null }; }
  function tElapsed(t) { return t.e + (t.s ? now() - t.s : 0); }
  function tLeft(t) { return t.d * 1000 - tElapsed(t); }
  function tStart(t) { if (!t.s) t.s = now(); }
  function tPause(t) { if (t.s) { t.e += now() - t.s; t.s = null; } }
  function tToggle(t) { if (t.s) tPause(t); else tStart(t); }
  // in a caucus with speakers (moderated, consultation) the caucus clock runs while someone speaks
  function linked(s) { var m = MODES[s.mode.type]; return !!(m && m.speakers && m.total && s.timers.total.d); }
  function speakerRun(s, on) {
    if (on) tStart(s.timers.speaker); else tPause(s.timers.speaker);
    if (linked(s)) { if (on) tStart(s.timers.total); else tPause(s.timers.total); }
  }

  /* ================================================================
   * Procedure data
   * ============================================================== */

  var MODES = {
    none: { label: 'Session not open', speakers: false, total: false },
    gsl: { label: "General Speakers' List", speakers: true, total: false },
    mod: { label: 'Moderated Caucus', speakers: true, total: true },
    unmod: { label: 'Unmoderated Caucus', speakers: false, total: true },
    rr: { label: 'Round Robin', speakers: true, total: false },
    single: { label: 'Single Speaker', speakers: true, total: false },
    cotw: { label: 'Consultation of the Whole', speakers: true, total: true, free: true },
    presentation: { label: "Author's Presentation", speakers: true, total: false },
    voting: { label: 'Voting Procedure', speakers: false, total: false },
    suspended: { label: 'Meeting Suspended', speakers: false, total: true },
    adjourned: { label: 'Meeting Adjourned', speakers: false, total: false }
  };

  // key, label, majority, rank (lower = more disruptive, voted first), fields
  var MOTIONS = [
    ['suspend', 'Suspend the Meeting', 'simple', 1, ['duration']],
    ['adjourn', 'Adjourn the Meeting', 'simple', 2, []],
    ['adjourn_debate', 'Adjourn Debate', 'twothirds', 3, []],
    ['close_debate', 'Close Debate', 'twothirds', 4, []],
    ['voting', 'Move into Voting Procedure', 'simple', 5, []],
    ['reconsider', 'Reconsider a Proposal', 'twothirds', 6, ['topic']],
    ['divide', 'Divide the Question', 'simple', 7, ['resolution']],
    ['roll_call', 'Roll Call Vote', 'simple', 8, []],
    ['introduce_dr', 'Introduce a Draft Resolution', 'simple', 9, ['resolution']],
    ['introduce_am', 'Introduce an Amendment', 'simple', 10, ['amendment']],
    ['presentation', "Author's Presentation", 'simple', 11, ['resolution', 'speakerTime']],
    ['unmod', 'Unmoderated Caucus', 'simple', 12, ['duration']],
    ['mod', 'Moderated Caucus', 'simple', 13, ['topic', 'duration', 'speakerTime']],
    ['extend', 'Extend the Previous Caucus', 'simple', 14, ['duration']],
    ['cotw', 'Consultation of the Whole', 'simple', 15, ['topic', 'duration']],
    ['rr', 'Round Robin', 'simple', 16, ['speakerTime']],
    ['single', 'Single Speaker', 'simple', 17, ['speakerTime']],
    ['speaking_time', 'Set the Speaking Time', 'simple', 18, ['speakerTime']],
    ['open_sl', "Open the Speakers' List", 'simple', 19, []],
    ['close_sl', "Close the Speakers' List", 'twothirds', 20, []],
    ['set_agenda', 'Set the Agenda', 'simple', 21, ['topic']]
  ];
  var MOTION = {};
  MOTIONS.forEach(function (m) { MOTION[m[0]] = { key: m[0], label: m[1], majority: m[2], rank: m[3], fields: m[4] }; });

  var PRE = ['Acknowledging', 'Affirming', 'Alarmed by', 'Aware of', 'Bearing in mind', 'Believing', 'Concerned by', 'Considering', 'Deeply concerned', 'Deeply disturbed', 'Emphasizing', 'Expressing its appreciation', 'Fully aware', 'Guided by', 'Having considered', 'Having examined', 'Keeping in mind', 'Noting', 'Noting with concern', 'Observing', 'Reaffirming', 'Realizing', 'Recalling', 'Recognizing', 'Seeking', 'Taking into account', 'Welcoming'];
  var OPS = ['Accepts', 'Affirms', 'Approves', 'Authorizes', 'Calls upon', 'Condemns', 'Declares accordingly', 'Designates', 'Encourages', 'Endorses', 'Expresses its hope', 'Further invites', 'Further recommends', 'Invites', 'Notes', 'Proclaims', 'Reaffirms', 'Recommends', 'Regrets', 'Requests', 'Solemnly affirms', 'Strongly condemns', 'Supports', 'Takes note of', 'Trusts', 'Urges'];

  var MAJ = { simple: 'Simple majority', twothirds: 'Two-thirds majority', consensus: 'Consensus' };
  var MAJ_RULE = {
    simple: 'more than 50% of the votes cast',
    twothirds: 'at least two-thirds of the votes cast',
    consensus: 'no delegation objects'
  };
  function majOptions(selected) {
    return Object.keys(MAJ).map(function (k) { return '<option value="' + k + '"' + (k === selected ? ' selected' : '') + '>' + MAJ[k] + '</option>'; }).join('');
  }

  /* ================================================================
   * State
   * ============================================================== */

  function fresh() {
    return {
      v: 1,
      settings: { veto: false, quorum: 33, speakerTime: 90 },
      topic: C.topic || '',
      delegations: [],
      roll: {},
      rollAt: null,
      mode: { type: 'none' },
      gsl: { open: true, queue: [], speakerTime: 90 },
      list: { queue: [], done: [] },
      current: null,
      timers: { speaker: T(90), total: T(0) },
      lastCaucus: null,
      nextRollCall: false,
      motions: [],
      votes: [],
      vote: null,
      resolutions: [],
      speeches: [],
      log: []
    };
  }

  function normalize(st) {
    var base = fresh();
    Object.keys(base).forEach(function (k) { if (st[k] === undefined) st[k] = base[k]; });
    Object.keys(base.settings).forEach(function (k) { if (st.settings[k] === undefined) st.settings[k] = base.settings[k]; });
    if (Array.isArray(st.roll)) st.roll = {};
    if (st.vote && Array.isArray(st.vote.ballots)) st.vote.ballots = {};
    return st;
  }

  var S = {
    st: null,
    rev: 0,
    tab: 'session',
    status: 'loading',   // saved | saving | offline | loading
    timer: null,
    inflight: false,
    again: false,
    res: null,           // resolution open in the editor
    toastT: null
  };
  try { S.tab = sessionStorage.getItem('yfc-tab-' + C.caseId) || 'session'; } catch (e) { /* ignore */ }
  if (S.tab === 'resolutions') S.tab = 'session'; // the Resolutions page was removed

  function st() { return S.st; }
  function dn(id) {
    var d = st().delegations.find(function (x) { return x.id === id; });
    return d ? d.name : 'Unknown';
  }
  function isPresent(id) { var r = st().roll[id]; return r === 'present' || r === 'voting'; }
  function presentIds() { return st().delegations.filter(function (d) { return isPresent(d.id); }).map(function (d) { return d.id; }); }
  function rollTaken() { return st().delegations.some(function (d) { return st().roll[d.id]; }); }
  /* who can be added to a list: present delegations once roll call is taken, everyone before */
  function eligible() { return rollTaken() ? presentIds() : st().delegations.map(function (d) { return d.id; }); }

  function counts() {
    var s = st(), total = s.delegations.length, p = 0, v = 0;
    s.delegations.forEach(function (d) { if (isPresent(d.id)) p++; if (s.roll[d.id] === 'voting') v++; });
    var need = Math.max(1, Math.ceil(total * (s.settings.quorum || 0) / 100));
    return { total: total, present: p, voting: v, need: need, quorum: total > 0 && p >= need, simple: Math.floor(p / 2) + 1, two: Math.ceil(p * 2 / 3) };
  }

  /* Votes cast = in favour + against. Abstentions are not counted. */
  function passes(majority, yes, no) {
    if (majority === 'consensus') return no === 0 && yes > 0;   // no objection
    if (yes + no === 0) return false;
    return majority === 'twothirds' ? yes * 3 >= (yes + no) * 2 : yes * 2 > yes + no;
  }
  /* In favour votes needed out of the votes cast. */
  function needed(majority, cast) {
    if (majority === 'twothirds') return Math.ceil(cast * 2 / 3);
    if (majority === 'consensus') return cast;
    return Math.floor(cast / 2) + 1;
  }
  function verdictText(majority, yes, no) {
    var ok = passes(majority, yes, no), cast = yes + no;
    if (majority === 'consensus') return (ok ? 'Passes' : 'Does not pass') + ' — ' + (no ? no + ' objection' + (no > 1 ? 's' : '') : (yes ? 'no objection' : 'no votes yet'));
    if (!cast) return 'No votes cast yet';
    return (ok ? 'Passes' : 'Does not pass') + ' — ' + yes + ' of ' + cast + ' votes cast in favour (needs ' + needed(majority, cast) + ')';
  }

  function log(text) { st().log.push({ at: now(), text: text }); if (st().log.length > 3000) st().log.shift(); }

  /* ================================================================
   * Saving
   * ============================================================== */

  function api(method, body) {
    return fetch(C.rest, {
      method: method,
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
      body: body ? JSON.stringify(body) : undefined
    }).then(function (r) {
      return r.json().then(function (j) { return { status: r.status, body: j }; });
    });
  }

  var chan = null;
  try { chan = new BroadcastChannel('yfc-' + C.caseId); } catch (e) { /* older browsers: the screen polls */ }

  function backup() { try { localStorage.setItem('yfc-backup-' + C.caseId, JSON.stringify(S.st)); } catch (e) { /* full */ } }

  // quiet: save without redrawing (text fields), so a click right after typing is not lost.
  function commit(fn, message, quiet) {
    fn(S.st);
    if (message) log(message);
    if (!quiet) render();
    backup();
    if (chan) chan.postMessage(S.st);
    clearTimeout(S.timer);
    S.timer = setTimeout(save, 400);
    setStatus('saving');
  }

  function save() {
    if (S.inflight) { S.again = true; return; }
    S.inflight = true;
    api('POST', { rev: S.rev, state: S.st }).then(function (r) {
      S.inflight = false;
      if (r.status === 200) {
        S.rev = r.body.rev;
        setStatus('saved');
      } else if (r.status === 409) {
        S.rev = r.body.rev;
        S.st = normalize(r.body.state || fresh());
        render();
        toast('Another device changed this session. Its latest version is now shown.');
        setStatus('saved');
      } else {
        throw new Error(r.body && r.body.message ? r.body.message : 'Save failed');
      }
      if (S.again) { S.again = false; save(); }
    }).catch(function () {
      S.inflight = false;
      setStatus('offline');
      clearTimeout(S.timer);
      S.timer = setTimeout(save, 4000);
    });
  }

  function poll() {
    if (S.inflight || S.status === 'saving' || document.hidden) return;
    api('GET').then(function (r) {
      if (r.status === 200 && r.body.rev > S.rev && S.status !== 'saving') {
        S.rev = r.body.rev;
        S.st = normalize(r.body.state || fresh());
        render();
      }
      if (S.status === 'offline') setStatus('saved');
    }).catch(function () { if (!C.screen) setStatus('offline'); });
  }

  function setStatus(s) {
    S.status = s;
    var el = document.getElementById('yfc-sync');
    if (!el) return;
    el.className = 'yfc-sync is-' + s;
    el.textContent = { saved: 'Saved', saving: 'Saving…', offline: 'Offline — retrying', loading: 'Loading…' }[s];
  }

  function toast(text) {
    var el = document.getElementById('yfc-toast');
    if (!el) return;
    el.textContent = text;
    el.classList.add('is-on');
    clearTimeout(S.toastT);
    S.toastT = setTimeout(function () { el.classList.remove('is-on'); }, 3800);
  }

  /* ================================================================
   * Procedure actions
   * ============================================================== */

  function queue(s) { return s.mode.type === 'gsl' ? s.gsl.queue : s.list.queue; }
  function modeSpeakerTime(s) { return s.mode.type === 'gsl' ? s.gsl.speakerTime : (s.mode.speakerTime || s.gsl.speakerTime); }

  function finishSpeech(s, yieldTo) {
    if (!s.current) return;
    var secs = Math.round(tElapsed(s.timers.speaker) / 1000);
    speakerRun(s, false);
    s.speeches.push({ id: uid(), del: s.current, mode: s.mode.type, secs: secs, at: now(), yield: yieldTo || '' });
    if (s.mode.type !== 'gsl') s.list.done.push(s.current);
    s.current = null;
  }

  function setMode(s, type, p) {
    p = p || {};
    // the General Speakers' List is never closed by another mode: its speaker and time
    // are put on hold and come back exactly as they were when the committee returns to it
    if (s.mode.type === 'gsl' && type !== 'gsl') {
      speakerRun(s, false);
      s.gsl.hold = s.current ? { current: s.current, timer: clone(s.timers.speaker) } : null;
      s.current = null;
    } else {
      finishSpeech(s);
    }
    tPause(s.timers.total);
    s.mode = Object.assign({ type: type, at: now() }, p);
    s.list = { queue: [], done: [] };
    s.current = null;
    s.timers.speaker = T(type === 'gsl' ? s.gsl.speakerTime : (p.speakerTime || s.gsl.speakerTime));
    s.timers.total = T(p.duration || 0);
    if (type === 'gsl' && s.gsl.hold) {
      s.current = s.gsl.hold.current;
      s.timers.speaker = s.gsl.hold.timer;
      s.gsl.hold = null;
    }
    if (type === 'rr') s.list.queue = presentIds().length ? presentIds() : s.delegations.map(function (d) { return d.id; });
    if (type === 'single' && p.by) s.list.queue = [p.by];
    if (type === 'presentation' && p.resolution) {
      var r = s.resolutions.find(function (x) { return x.id === p.resolution; });
      if (r) s.list.queue = r.sponsors.slice();
    }
    if (type === 'mod' || type === 'unmod' || type === 'cotw') s.lastCaucus = { type: type, topic: p.topic || '', speakerTime: p.speakerTime || 0 };
    if (type === 'voting' || type === 'adjourned' || type === 'suspended') s.motions.forEach(function (m) { if (m.status === 'pending') m.status = 'dropped'; });
  }

  function modeSummary(m) {
    var bits = [MODES[m.type] ? MODES[m.type].label : m.type];
    if (m.topic) bits.push('“' + m.topic + '”');
    if (m.duration) bits.push(mmss(m.duration));
    if (m.speakerTime && m.type !== 'gsl') bits.push(m.speakerTime + 's per speaker');
    return bits.join(' · ');
  }

  function introduceRes(s, id) {
    var r = s.resolutions.find(function (x) { return x.id === id; });
    if (!r || r.number) return r;
    var n = s.resolutions.filter(function (x) { return x.number; }).length + 1;
    r.number = C.code + '/DR/' + n;
    r.status = 'introduced';
    r.introducedAt = now();
    return r;
  }

  function findAmendment(s, id) {
    var out = null;
    s.resolutions.forEach(function (r) { (r.amendments || []).forEach(function (a) { if (a.id === id) out = { r: r, a: a }; }); });
    return out;
  }

  function amendmentLabel(r, a) { return (r.number || r.title || 'Draft') + ' / A' + a.no; }

  function applyMotion(s, m) {
    var p = m.p || {};
    switch (m.type) {
      case 'suspend': setMode(s, 'suspended', { duration: p.duration || 600 }); break;
      case 'adjourn': setMode(s, 'adjourned'); break;
      case 'adjourn_debate': setMode(s, 'none'); break;
      case 'close_debate':
      case 'voting': setMode(s, 'voting'); break;
      case 'roll_call': s.nextRollCall = true; break;
      case 'introduce_dr': var r = introduceRes(s, p.resolution); if (r) log(r.number + ' introduced: ' + (r.title || 'Untitled')); break;
      case 'introduce_am': var f = findAmendment(s, p.amendment); if (f) { f.a.status = 'introduced'; } break;
      case 'presentation': setMode(s, 'presentation', { resolution: p.resolution, speakerTime: p.speakerTime || 180 }); break;
      case 'unmod': setMode(s, 'unmod', { duration: p.duration || 600 }); break;
      case 'mod': setMode(s, 'mod', { topic: p.topic || '', duration: p.duration || 600, speakerTime: p.speakerTime || 60 }); break;
      case 'extend':
        var last = s.lastCaucus || { type: 'unmod' };
        setMode(s, last.type, { topic: last.topic, speakerTime: last.speakerTime, duration: p.duration || 300, extended: true });
        break;
      case 'cotw': setMode(s, 'cotw', { topic: p.topic || '', duration: p.duration || 900 }); break;
      case 'rr': setMode(s, 'rr', { speakerTime: p.speakerTime || 60 }); break;
      case 'single': setMode(s, 'single', { speakerTime: p.speakerTime || 120, by: m.by }); break;
      case 'speaking_time':
        s.gsl.speakerTime = p.speakerTime || s.gsl.speakerTime;
        if (s.mode.type === 'gsl' && !s.timers.speaker.s && !s.current) s.timers.speaker = T(s.gsl.speakerTime);
        break;
      case 'open_sl': s.gsl.open = true; break;
      case 'close_sl': s.gsl.open = false; break;
      case 'set_agenda': s.topic = p.topic || s.topic; setMode(s, 'gsl'); break;
      default: break;
    }
  }

  function motionText(m) {
    var d = MOTION[m.type], p = m.p || {}, bits = [];
    if (p.topic) bits.push('“' + p.topic + '”');
    if (p.duration) bits.push(mmss(p.duration));
    if (p.speakerTime) bits.push(p.speakerTime + 's speakers');
    if (p.resolution) { var r = st().resolutions.find(function (x) { return x.id === p.resolution; }); if (r) bits.push(r.number || r.title || 'Draft'); }
    if (p.amendment) { var f = findAmendment(st(), p.amendment); if (f) bits.push(amendmentLabel(f.r, f.a)); }
    return d.label + (bits.length ? ' — ' + bits.join(', ') : '');
  }

  function pendingMotions() {
    return st().motions.filter(function (m) { return m.status === 'pending'; }).sort(function (a, b) {
      var ra = MOTION[a.type].rank, rb = MOTION[b.type].rank;
      if (ra !== rb) return ra - rb;
      var da = (a.p && a.p.duration) || 0, db = (b.p && b.p.duration) || 0;
      if (da !== db) return db - da;               // longer caucus is more disruptive
      var sa = (a.p && a.p.speakerTime) || 0, sb = (b.p && b.p.speakerTime) || 0;
      if (sa !== sb) return sb - sa;
      return a.at - b.at;
    });
  }

  function applyAmendment(r, a) {
    var i = Math.max(0, (parseInt(a.clause, 10) || 1) - 1);
    var tops = [];
    r.ops.forEach(function (c, idx) { if (!c.level) tops.push(idx); });
    var at = tops[i];
    if (a.kind === 'add') {
      var insertAt = at === undefined ? r.ops.length : at;
      r.ops.splice(insertAt, 0, { id: uid(), phrase: a.phrase || '', text: a.text, level: 0 });
    } else if (at !== undefined && a.kind === 'modify') {
      r.ops[at].text = a.text;
      if (a.phrase) r.ops[at].phrase = a.phrase;
    } else if (at !== undefined && a.kind === 'strike') {
      var end = at + 1;
      while (end < r.ops.length && r.ops[end].level) end++;
      r.ops.splice(at, end - at);
    }
  }

  /* ================================================================
   * Rendering — chair view
   * ============================================================== */

  var TABS = [
    ['session', 'Session'],
    ['gsl', "General Speakers' List"],
    ['roll', 'Roll Call'],
    ['motions', 'Motions'],
    ['voting', 'Voting'],
    ['stats', 'Statistics'],
    ['settings', 'Settings']
  ];

  function render() {
    if (C.screen) { renderScreen(); return; }
    var focus = document.activeElement && document.activeElement.id;
    var sel = focus && document.activeElement.selectionStart;
    // keep the scroll position while working in a section; start at the top of a newly opened one
    var place = S.tab + '|' + (S.res || '');
    var scroll = place === S.place ? ((document.querySelector('.yfc-main') || {}).scrollTop || 0) : 0;
    var entering = place !== S.place;
    S.place = place;
    var c = counts(), s = st();
    var pend = pendingMotions().length;
    var nav = TABS.map(function (t) {
      var badge = '';
      if (t[0] === 'motions' && pend) badge = '<span class="yfc-badge">' + pend + '</span>';
      if (t[0] === 'voting' && s.vote) badge = '<span class="yfc-badge">●</span>';
      return '<button type="button" class="yfc-tab' + (S.tab === t[0] ? ' is-on' : '') + '" data-act="tab" data-arg="' + t[0] + '">' + t[1] + badge + '</button>';
    }).join('');

    app.innerHTML =
      '<header class="yfc-top">' +
        '<a class="yfc-mark" href="' + esc(C.urls.panel) + '" title="Back to the panel">' + (C.brand.emblem ? '<img src="' + esc(C.brand.emblem) + '" alt="">' : '') + '<span><strong>YF Command</strong><em>Case ' + pad(C.caseNo) + '</em></span></a>' +
        '<div class="yfc-case"><span class="yfc-kicker">' + esc(C.prefix ? C.prefix + ' ' : '') + 'Case ' + pad(C.caseNo) + '</span><span class="yfc-case__title">' + esc(C.title) + '</span></div>' +
        '<div class="yfc-chips">' +
          '<span class="yfc-chip yfc-chip--mode">' + esc(MODES[s.mode.type].label) + '</span>' +
          '<span class="yfc-chip ' + (c.quorum ? 'is-ok' : 'is-warn') + '" title="Present / total · quorum ' + c.need + '">' + c.present + '/' + c.total + ' present · ' + (c.quorum ? 'Quorum' : 'No quorum') + '</span>' +
          '<span id="yfc-sync" class="yfc-sync is-' + S.status + '"></span>' +
        '</div>' +
        '<div class="yfc-actions">' +
          '<a class="yfc-btn yfc-btn--ghost yfc-btn--sm" href="' + esc(C.urls.screen) + '" target="yfc-screen-' + C.caseId + '">Projector view ↗</a>' +
          '<button type="button" class="yfc-icon" data-act="theme" title="Light / dark" aria-label="Switch light / dark">' +
            '<svg class="i-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M5.3 18.7 7 17M17 7l1.7-1.7"/></svg>' +
            '<svg class="i-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.6A8.2 8.2 0 0 1 9.4 4a8.2 8.2 0 1 0 10.6 10.6Z"/></svg></button>' +
          '<details class="yfc-menu"><summary class="yfc-icon" title="Menu" aria-label="Menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary><div class="yfc-menu__list">' +
            (C.urls.edit ? '<a href="' + esc(C.urls.edit) + '">Edit case content</a>' : '') +
            (C.urls.cases ? '<a href="' + esc(C.urls.cases) + '">Other cases</a>' : '') +
            '<a href="' + esc(C.urls.panel) + '">Panel</a>' +
            '<a href="' + esc(C.urls.logout) + '">Log out</a>' +
          '</div></details>' +
        '</div>' +
      '</header>' +
      '<nav class="yfc-nav" aria-label="Sections">' + nav + '<span class="yfc-nav__ind" aria-hidden="true"></span></nav>' +
      '<main class="yfc-main" id="yfc-main">' + renderTab() + '</main>' +
      '<div id="yfc-toast" class="yfc-toast" role="status"></div>';

    setStatus(S.status);
    tick();
    if (focus) {
      var el = document.getElementById(focus);
      if (el) { el.focus({ preventScroll: true }); try { if (sel != null) el.setSelectionRange(sel, sel); } catch (e) { /* not text */ } }
    }
    var main = document.querySelector('.yfc-main');
    if (main) main.scrollTop = scroll;
    motion(entering, s, pend);
  }

  /* ================================================================
   * Motion — interface animations
   * The app redraws its HTML on every change, so animations are only started
   * for what actually changed: a newly opened section, a new speaker, a new
   * row in a list, a new motion count. Nothing moves for people who ask for less motion.
   * ============================================================== */

  var calm = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  function motion(entering, s, pend) {
    placeIndicator();
    var main = document.querySelector('.yfc-main');
    if (!main || calm.matches) { S.mv = snapshot(s, pend); return; }
    var was = S.mv || {};
    if (entering) {
      main.classList.add('yfc-enter');
      main.querySelectorAll('.yfc-card').forEach(function (c, i) { c.style.setProperty('--i', Math.min(i, 8)); });
    } else {
      if (was.current !== s.current) pop(main.querySelector('.yfc-floor__speaker'), 'is-new');
      if (was.mode !== s.mode.type) pop(main.querySelector('.yfc-card--floor'), 'is-switch');
      main.querySelectorAll('.yfc-q, .yfc-motions, .yfc-hist').forEach(function (list, n) {
        var key = 'len' + n, len = list.children.length;
        if (was[key] != null && len > was[key]) pop(list.classList.contains('yfc-hist') ? list.firstElementChild : list.lastElementChild, 'is-new');
      });
    }
    if (was.pend != null && pend > was.pend) document.querySelectorAll('.yfc-tab .yfc-badge').forEach(function (b) { pop(b, 'is-pop'); });
    if (was.running !== !!s.timers.speaker.s) pop(main.querySelector('.yfc-timer[data-timer="speaker"]'), s.timers.speaker.s ? 'is-go' : 'is-hold');
    S.mv = snapshot(s, pend);
  }
  function snapshot(s, pend) {
    var o = { current: s.current, mode: s.mode.type, pend: pend, running: !!s.timers.speaker.s };
    document.querySelectorAll('.yfc-main .yfc-q, .yfc-main .yfc-motions, .yfc-main .yfc-hist').forEach(function (list, n) { o['len' + n] = list.children.length; });
    return o;
  }
  function pop(el, cls) { if (el) { el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls); } }

  // the gold line under the open section glides from the last one
  function placeIndicator() {
    var ind = document.querySelector('.yfc-nav__ind'), on = document.querySelector('.yfc-tab.is-on');
    if (!ind || !on) return;
    var to = { x: on.offsetLeft + 14, w: on.offsetWidth - 28 };
    var from = S.ind || to;
    ind.style.transition = 'none';
    ind.style.transform = 'translateX(' + from.x + 'px)';
    ind.style.width = from.w + 'px';
    if (from.x !== to.x || from.w !== to.w) {
      void ind.offsetWidth;
      ind.style.transition = '';
      ind.style.transform = 'translateX(' + to.x + 'px)';
      ind.style.width = to.w + 'px';
    }
    S.ind = to;
  }
  window.addEventListener('resize', function () { S.ind = null; placeIndicator(); });

  // a row slides away before the list is redrawn without it
  var LEAVE = { voteMotion: 1, motionStatus: 1, qDel: 1, gDel: 1 };
  function leaveThen(el, fn) {
    var row = el.closest('li');
    if (!row || calm.matches) { fn(); return; }
    row.classList.add('is-leaving');
    setTimeout(fn, 230);
  }

  function renderTab() {
    switch (S.tab) {
      case 'gsl': return viewGsl();
      case 'roll': return viewRoll();
      case 'motions': return viewMotions();
      case 'voting': return viewVoting();
      case 'stats': return viewStats();
      case 'settings': return viewSettings();
      default: return viewSession();
    }
  }

  function delOptions(ids, selected, placeholder) {
    return '<option value="">' + esc(placeholder || 'Choose a delegation') + '</option>' + ids.map(function (id) {
      return '<option value="' + esc(id) + '"' + (id === selected ? ' selected' : '') + '>' + esc(dn(id)) + '</option>';
    }).join('');
  }

  function card(title, body, cls) {
    return '<section class="yfc-card ' + (cls || '') + '">' + (title ? '<h2 class="yfc-h2">' + title + '</h2>' : '') + body + '</section>';
  }

  function empty(text) { return '<p class="yfc-empty">' + text + '</p>'; }

  /* ---------- Session ---------- */

  function viewSession() {
    var s = st(), m = MODES[s.mode.type], q = queue(s);
    if (!s.delegations.length) {
      return card('Welcome', '<p class="yfc-lead">Start by adding the delegations of this case and taking the roll call.</p><button type="button" class="yfc-btn" data-act="tab" data-arg="roll">Go to Roll Call</button>');
    }
    var floor = floorHtml(s, m, q);

    var listCard = '';
    if (m.speakers) {
      var title = s.mode.type === 'gsl' ? 'Speakers\' List <span class="yfc-pill ' + (s.gsl.open ? 'is-ok' : 'is-warn') + '">' + (s.gsl.open ? 'Open' : 'Closed') + '</span>' : 'Speakers';
      var canAdd = s.mode.type !== 'gsl' || s.gsl.open;
      var addable = eligible().filter(function (id) { return q.indexOf(id) < 0 && id !== s.current; });
      var rows = q.map(function (id, i) {
        return '<li><span class="yfc-q__no">' + (i + 1) + '</span><span class="yfc-q__name">' + esc(dn(id)) + '</span>' +
          '<span class="yfc-q__tools"><button type="button" class="yfc-mini" data-act="qUp" data-arg="' + i + '" title="Move up">↑</button><button type="button" class="yfc-mini" data-act="qDown" data-arg="' + i + '" title="Move down">↓</button><button type="button" class="yfc-mini" data-act="qDel" data-arg="' + i + '" title="Remove">✕</button></span></li>';
      }).join('');
      listCard = card(title,
        (canAdd ? '<div class="yfc-row"><select id="yfc-add-speaker" class="yfc-input">' + delOptions(addable, '', 'Add a speaker…') + '</select><button type="button" class="yfc-btn yfc-btn--ghost" data-act="qAdd" id="yfc-add-speaker-btn">Add</button></div>' : '<p class="yfc-muted">The list is closed.</p>') +
        (rows ? '<ol class="yfc-q">' + rows + '</ol>' : empty('No speakers waiting.')) +
        (s.mode.type === 'gsl' ? '<p class="yfc-row"><button type="button" class="yfc-link" data-act="gslOpen">' + (s.gsl.open ? 'Close the list' : 'Open the list') + '</button><span class="yfc-muted">Speaking time ' + s.gsl.speakerTime + 's</span></p>' : ''));
    }

    var pend = pendingMotions();
    var motionsCard = card('Motions on the floor' + (pend.length ? ' <span class="yfc-badge">' + pend.length + '</span>' : ''),
      (pend.length ? '<ol class="yfc-mlist">' + pend.slice(0, 4).map(function (mo) { return '<li><strong>' + esc(motionText(mo)) + '</strong><span class="yfc-muted">' + esc(dn(mo.by)) + '</span></li>'; }).join('') + '</ol>' : empty('No motions.')) +
      '<button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="tab" data-arg="motions">Open Motions</button>');

    return '<div class="yfc-grid yfc-grid--session"><div>' + card('', floor, 'yfc-card--floor') + '</div><div>' + listCard + motionsCard + '</div></div>';
  }

  function floorHtml(s, m, q) {
    var floor = '<div class="yfc-floor">' +
      '<p class="yfc-kicker">' + esc(m.label) + (s.mode.extended ? ' · extended' : '') + '</p>' +
      (s.mode.topic ? '<p class="yfc-floor__topic">' + esc(s.mode.topic) + '</p>' : (s.topic && s.mode.type === 'gsl' ? '<p class="yfc-floor__topic">' + esc(s.topic) + '</p>' : ''));

    if (m.speakers) {
      floor += '<p class="yfc-floor__speaker">' + (s.current ? esc(dn(s.current)) : '<span class="yfc-muted">No speaker</span>') + '</p>' +
        '<p class="yfc-timer" data-timer="speaker"></p>' +
        '<div class="yfc-bar"><span data-bar="speaker"></span></div>' +
        '<div class="yfc-row yfc-row--center">' +
          '<button type="button" class="yfc-btn" data-act="speakerToggle" id="yfc-start"' + (s.current ? '' : ' disabled') + '>' + (s.timers.speaker.s ? 'Pause' : 'Start') + '</button>' +
          '<button type="button" class="yfc-btn yfc-btn--ghost" data-act="next" id="yfc-next">' + (q.length ? 'Next: ' + esc(dn(q[0])) : (s.current ? 'End speech' : 'Next speaker')) + '</button>' +
          '<button type="button" class="yfc-btn yfc-btn--ghost" data-act="speakerReset"' + (s.current ? '' : ' disabled') + '>Reset</button>' +
        '</div>';
      if (s.mode.type === 'gsl' && s.current) {
        floor += '<div class="yfc-row yfc-row--center yfc-yield"><span class="yfc-muted">Yield</span>' +
          '<select id="yfc-yield-del" class="yfc-input yfc-input--sm">' + delOptions(eligible().filter(function (id) { return id !== s.current; }), '', 'to a delegate…') + '</select>' +
        '</div>';
      }
    }
    if (m.total) {
      floor += '<div class="yfc-total"><span class="yfc-label">' + (s.mode.type === 'suspended' ? 'Suspension' : 'Caucus time') + '</span>' +
        '<p class="yfc-timer yfc-timer--total" data-timer="total"></p>' +
        '<div class="yfc-row yfc-row--center"><button type="button" class="yfc-btn yfc-btn--ghost" data-act="totalToggle" id="yfc-total-start">' + (s.timers.total.s ? 'Pause' : 'Start') + '</button>' +
        '<button type="button" class="yfc-btn yfc-btn--ghost" data-act="totalReset">Reset</button></div></div>';
    }
    if (s.mode.type === 'none' || s.mode.type === 'adjourned') {
      floor += '<p class="yfc-lead">' + (s.mode.type === 'none' ? 'Open the session with the General Speakers\' List, or entertain a motion.' : 'The meeting is adjourned.') + '</p>' +
        '<button type="button" class="yfc-btn" data-act="startMode" data-arg="gsl" id="yfc-open-gsl">Open General Speakers\' List</button>';
    }
    if (s.mode.type === 'voting') {
      floor += '<p class="yfc-lead">The committee is in voting procedure. Run the votes from the Voting section.</p><button type="button" class="yfc-btn" data-act="tab" data-arg="voting">Go to Voting</button>';
    }
    if (s.mode.type !== 'gsl' && s.mode.type !== 'none' && s.mode.type !== 'adjourned') {
      floor += '<p class="yfc-floor__end"><button type="button" class="yfc-link" data-act="startMode" data-arg="gsl" id="yfc-back-gsl">End ' + esc(m.label.toLowerCase()) + ' and return to the General Speakers\' List</button></p>';
    }
    floor += '</div>';
    return floor;
  }

  /* ---------- General Speakers' List ---------- */

  function viewGsl() {
    var s = st(), g = s.gsl, on = s.mode.type === 'gsl';
    if (!s.delegations.length) {
      return card("General Speakers' List", '<p class="yfc-lead">Add the delegations of this case first.</p><button type="button" class="yfc-btn" data-act="tab" data-arg="roll">Go to Roll Call</button>');
    }
    var left;
    if (on) {
      left = card('', floorHtml(s, MODES.gsl, g.queue), 'yfc-card--floor');
    } else {
      left = card('', '<div class="yfc-floor"><p class="yfc-kicker">' + esc(MODES[s.mode.type].label) + '</p>' +
        (g.hold ? '<p class="yfc-floor__speaker">' + esc(dn(g.hold.current)) + '</p><p class="yfc-timer yfc-timer--total">' + fmtLeft(tLeft(g.hold.timer)) + '</p><p class="yfc-muted">On hold while the committee is in ' + esc(MODES[s.mode.type].label) + '. The speech continues from here when you return.</p>'
          : '<p class="yfc-lead">' + (s.mode.type === 'none' ? 'The session has not been opened yet.' : 'The list stays open while the committee is in ' + esc(MODES[s.mode.type].label) + '. Keep adding speakers; it continues when you return.') + '</p>') +
        '<button type="button" class="yfc-btn" data-act="startMode" data-arg="gsl" id="yfc-gsl-open">' + (s.mode.type === 'none' ? 'Open General Speakers\' List' : 'Return to the General Speakers\' List') + '</button></div>', 'yfc-card--floor');
    }
    var addable = eligible().filter(function (id) { return g.queue.indexOf(id) < 0 && !(on && id === s.current) && !(g.hold && id === g.hold.current); });
    var rows = g.queue.map(function (id, i) {
      return '<li><span class="yfc-q__no">' + (i + 1) + '</span><span class="yfc-q__name">' + esc(dn(id)) + '</span>' +
        '<span class="yfc-q__tools"><button type="button" class="yfc-mini" data-act="gUp" data-arg="' + i + '" title="Move up">↑</button><button type="button" class="yfc-mini" data-act="gDown" data-arg="' + i + '" title="Move down">↓</button><button type="button" class="yfc-mini" data-act="gDel" data-arg="' + i + '" title="Remove">✕</button></span></li>';
    }).join('');
    var list = card('Speakers <span class="yfc-pill ' + (g.open ? 'is-ok' : 'is-warn') + '">' + (g.open ? 'Open' : 'Closed') + '</span>',
      (g.open ? '<div class="yfc-row"><select id="yfc-gsl-add" class="yfc-input">' + delOptions(addable, '', 'Add a speaker…') + '</select><button type="button" class="yfc-btn yfc-btn--ghost" data-act="gAdd">Add</button></div>' : '<p class="yfc-muted">The list is closed.</p>') +
      (rows ? '<ol class="yfc-q">' + rows + '</ol>' : empty('No speakers waiting.')) +
      '<div class="yfc-row yfc-gsl-tools"><button type="button" class="yfc-link" data-act="gslOpen">' + (g.open ? 'Close the list' : 'Open the list') + '</button>' +
      (g.queue.length ? '<button type="button" class="yfc-link" data-act="gClear">Clear the list</button>' : '') +
      '<label class="yfc-field yfc-field--inline"><span>Speaking time (s)</span><input class="yfc-input yfc-input--num" type="number" min="10" step="5" id="yfc-gsl-speaker" data-field="speakerTime" value="' + g.speakerTime + '"></label></div>');
    var spoken = s.speeches.filter(function (x) { return x.mode === 'gsl'; }).slice().reverse().slice(0, 40).map(function (x) {
      var y = x.yield === 'chair' ? ' · yielded to the Chair' : x.yield === 'questions' ? ' · yielded to questions' : x.yield === 'delegate' ? ' · yielded to a delegate' : '';
      return '<li><strong>' + esc(dn(x.del)) + '</strong> <span class="yfc-muted">' + mmss(x.secs) + y + ' · ' + clock(x.at) + '</span></li>';
    }).join('');
    return '<div class="yfc-grid yfc-grid--session"><div>' + left + (spoken ? card('Spoken', '<ul class="yfc-hist">' + spoken + '</ul>', 'yfc-card--quiet') : '') + '</div><div>' + list + '</div></div>';
  }

  /* ---------- Roll call ---------- */

  function viewRoll() {
    var s = st(), c = counts();
    var rows = s.delegations.map(function (d) {
      var r = s.roll[d.id] || '';
      function b(val, label) {
        return '<button type="button" class="yfc-seg__b' + (r === val ? ' is-on' : '') + '" data-act="roll" data-arg="' + d.id + '|' + val + '">' + label + '</button>';
      }
      return '<li class="yfc-del"><span class="yfc-del__name">' + esc(d.name) + (s.settings.veto && d.veto ? ' <span class="yfc-pill is-gold">Veto</span>' : '') + '</span>' +
        '<span class="yfc-seg">' + b('', 'Absent') + b('present', 'Present') + b('voting', 'Present &amp; voting') + '</span></li>';
    }).join('');
    var summary = '<div class="yfc-stats">' +
      stat(c.present + '/' + c.total, 'Present') + stat(c.voting, 'Present & voting') + stat(c.quorum ? 'Yes' : 'No', 'Quorum (' + c.need + ')') +
      stat(c.simple, 'Simple majority') + stat(c.two, 'Two-thirds') + '</div>' +
      (s.rollAt ? '<p class="yfc-muted">Last roll call ' + clock(s.rollAt) + '</p>' : '');
    var list = s.delegations.length ? '<ul class="yfc-dels">' + rows + '</ul>' +
      '<div class="yfc-row"><button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="rollAll" data-arg="present">Mark all present</button>' +
      '<button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="rollAll" data-arg="">Clear</button>' +
      '<button type="button" class="yfc-btn yfc-btn--sm" data-act="rollDone" id="yfc-roll-done">Record roll call</button></div>'
      : empty('No delegations yet. Add them on the right.');
    var manage = '<div class="yfc-form">' +
      '<label class="yfc-field"><span>Add delegations — one per line</span><textarea id="yfc-new-dels" class="yfc-input" rows="6" placeholder="Ottoman Empire&#10;United Kingdom&#10;France"></textarea></label>' +
      '<button type="button" class="yfc-btn" data-act="addDels" id="yfc-add-dels">Add</button></div>' +
      (s.delegations.length ? '<ul class="yfc-plain">' + s.delegations.map(function (d, i) {
        return '<li><input class="yfc-input yfc-input--sm" type="text" data-field="delName" data-arg="' + d.id + '" value="' + esc(d.name) + '" aria-label="Delegation name">' +
          (s.settings.veto ? '<label class="yfc-check"><input type="checkbox" data-field="delVeto" data-arg="' + d.id + '"' + (d.veto ? ' checked' : '') + '> Veto</label>' : '') +
          '<button type="button" class="yfc-mini" data-act="delUp" data-arg="' + i + '" title="Move up">↑</button><button type="button" class="yfc-mini" data-act="delRemove" data-arg="' + d.id + '" title="Remove">✕</button></li>';
      }).join('') + '</ul>' : '');
    return '<div class="yfc-grid"><div>' + card('Roll call', summary + list) + '</div><div>' + card('Delegations', manage, 'yfc-card--quiet') + '</div></div>';
  }

  function stat(v, label) { return '<div class="yfc-stat"><strong>' + esc(v) + '</strong><span>' + esc(label) + '</span></div>'; }

  /* ---------- Motions ---------- */

  function viewMotions() {
    var s = st(), pend = pendingMotions(), c = counts();
    var types = MOTIONS.filter(function (m) { return m[4].indexOf('resolution') < 0 && m[4].indexOf('amendment') < 0; }).map(function (m) { return '<option value="' + m[0] + '">' + esc(m[1]) + '</option>'; }).join('');
    var resOpts = s.resolutions.map(function (r) { return '<option value="' + r.id + '">' + esc((r.number ? r.number + ' · ' : '') + (r.title || 'Untitled draft')) + '</option>'; }).join('');
    var amOpts = [];
    s.resolutions.forEach(function (r) { (r.amendments || []).forEach(function (a) { if (a.status === 'pending' || a.status === 'introduced') amOpts.push('<option value="' + a.id + '">' + esc(amendmentLabel(r, a)) + '</option>'); }); });
    var form = '<div class="yfc-form" id="yfc-motion-form">' +
      '<label class="yfc-field"><span>Motion</span><select id="yfc-m-type" class="yfc-input" data-act-change="motionType">' + types + '</select></label>' +
      '<label class="yfc-field"><span>Proposed by</span><select id="yfc-m-by" class="yfc-input">' + delOptions(eligible(), '', 'Delegation') + '</select></label>' +
      '<label class="yfc-field" data-f="topic"><span>Topic</span><input id="yfc-m-topic" class="yfc-input" type="text"></label>' +
      '<div class="yfc-row"><label class="yfc-field" data-f="duration"><span>Duration (min)</span><input id="yfc-m-duration" class="yfc-input" type="number" min="0.5" step="0.5" value="10"></label>' +
      '<label class="yfc-field" data-f="speakerTime"><span>Speaker (s)</span><input id="yfc-m-speaker" class="yfc-input" type="number" min="10" step="5" value="60"></label></div>' +
      '<label class="yfc-field" data-f="resolution"><span>Draft resolution</span><select id="yfc-m-res" class="yfc-input"><option value="">Choose…</option>' + resOpts + '</select></label>' +
      '<label class="yfc-field" data-f="amendment"><span>Amendment</span><select id="yfc-m-am" class="yfc-input"><option value="">Choose…</option>' + amOpts.join('') + '</select></label>' +
      '<button type="button" class="yfc-btn" data-act="addMotion" id="yfc-add-motion">Add to the floor</button></div>';

    var floor = pend.length ? '<ol class="yfc-motions">' + pend.map(function (m, i) {
      var d = MOTION[m.type], maj = m.majority || d.majority;
      var count = maj === 'consensus'
        ? '<button type="button" class="yfc-btn yfc-btn--sm" data-act="voteMotion" data-arg="' + m.id + '|passed">No objection — passes</button>' +
          '<button type="button" class="yfc-btn yfc-btn--sm yfc-btn--ghost" data-act="voteMotion" data-arg="' + m.id + '|failed">Objection — fails</button>'
        : '<label class="yfc-field yfc-field--inline"><span>In favour</span><input class="yfc-input yfc-input--num" type="number" min="0" id="mfor-' + m.id + '" data-motion="' + m.id + '"></label>' +
          '<label class="yfc-field yfc-field--inline"><span>Against</span><input class="yfc-input yfc-input--num" type="number" min="0" id="magainst-' + m.id + '" data-motion="' + m.id + '"></label>' +
          '<button type="button" class="yfc-btn yfc-btn--sm" data-act="countMotion" data-arg="' + m.id + '">Record vote</button>' +
          '<span class="yfc-muted yfc-live" id="mlive-' + m.id + '">Procedural vote: in favour or against, no abstentions.</span>';
      return '<li class="yfc-motion' + (i === 0 ? ' is-first' : '') + '" id="motion-' + m.id + '">' +
        '<div class="yfc-motion__head"><span class="yfc-q__no">' + (i + 1) + '</span><div><strong>' + esc(motionText(m)) + '</strong><span class="yfc-muted">' + esc(dn(m.by)) + '</span></div>' +
        '<label class="yfc-motion__maj"><span class="yfc-label">Majority</span><select class="yfc-input yfc-input--sm" data-field="motionMaj" data-arg="' + m.id + '">' + majOptions(maj) + '</select></label></div>' +
        '<div class="yfc-motion__vote">' + count + '</div>' +
        '<div class="yfc-motion__vote yfc-motion__quick"><span class="yfc-muted">Chair\'s call:</span>' +
        '<button type="button" class="yfc-btn yfc-btn--sm yfc-btn--pass" data-act="voteMotion" data-arg="' + m.id + '|passed">Passed</button>' +
        '<button type="button" class="yfc-btn yfc-btn--sm yfc-btn--fail" data-act="voteMotion" data-arg="' + m.id + '|failed">Failed</button>' +
        '<button type="button" class="yfc-btn yfc-btn--sm yfc-btn--ghost" data-act="motionStatus" data-arg="' + m.id + '|withdrawn">Withdrawn</button>' +
        '<button type="button" class="yfc-btn yfc-btn--sm yfc-btn--ghost" data-act="motionStatus" data-arg="' + m.id + '|dilatory">Out of order</button></div></li>';
    }).join('') + '</ol><p class="yfc-muted">Ordered from most to least disruptive; vote from the top. Motions are procedural: delegates vote in favour or against, abstention is not permitted. Simple majority: more than 50% of the votes cast · Two-thirds: at least 2/3 of the votes cast · Consensus: no delegation objects. When a motion passes, the others fall.</p>'
      : empty('No motions on the floor.');

    var hist = s.motions.filter(function (m) { return m.status !== 'pending'; }).slice().reverse().slice(0, 30).map(function (m) {
      var cls = m.status === 'passed' ? 'is-ok' : (m.status === 'failed' ? 'is-warn' : '');
      return '<li><span class="yfc-pill ' + cls + '">' + esc(m.status) + '</span> ' + esc(motionText(m)) + ' <span class="yfc-muted">' + esc(dn(m.by)) + (m.votes && m.votes.for != null ? ' · ' + m.votes.for + '–' + m.votes.against : '') + (m.majority ? ' · ' + esc(MAJ[m.majority]) : '') + ' · ' + clock(m.at) + '</span></li>';
    }).join('');

    return '<div class="yfc-grid"><div>' + card('Motions on the floor', floor) + (hist ? card('Decided', '<ul class="yfc-hist">' + hist + '</ul>', 'yfc-card--quiet') : '') + '</div><div>' + card('Entertain a motion', form, 'yfc-card--quiet') + '</div></div>';
  }

  /* ---------- Voting ---------- */

  function voteSubjects() {
    var s = st(), out = [];
    s.resolutions.forEach(function (r) {
      (r.amendments || []).forEach(function (a) { if (a.status === 'introduced' || (a.status === 'pending' && !a.friendly)) out.push({ kind: 'amendment', id: a.id, label: 'Amendment ' + amendmentLabel(r, a) }); });
      if (r.status === 'introduced') out.push({ kind: 'resolution', id: r.id, label: 'Draft resolution ' + r.number + (r.title ? ' — ' + r.title : '') });
    });
    return out;
  }

  function tally(v) {
    var t = { yes: 0, no: 0, abstain: 0, pass: 0, missing: 0, veto: [] };
    v.voters.forEach(function (id) {
      var b = v.ballots[id];
      if (b === 'yes') t.yes++; else if (b === 'no') t.no++; else if (b === 'abstain') t.abstain++; else if (b === 'pass') t.pass++; else t.missing++;
      if (b === 'no' && v.veto && v.veto.indexOf(id) >= 0) t.veto.push(id);
    });
    t.passes = passes(v.majority || 'simple', t.yes, t.no) && !t.veto.length;
    return t;
  }

  function viewVoting() {
    var s = st(), v = s.vote;
    if (!v) {
      var subs = voteSubjects();
      var opts = subs.map(function (x) { return '<option value="' + x.kind + '|' + x.id + '">' + esc(x.label) + '</option>'; }).join('');
      var start = '<div class="yfc-form">' +
        '<label class="yfc-field"><span>Vote on</span><select id="yfc-v-subject" class="yfc-input"><option value="other|">Other (type below)</option>' + opts + '</select></label>' +
        '<label class="yfc-field"><span>Description (for "Other")</span><input id="yfc-v-label" class="yfc-input" type="text" placeholder="e.g. Division of operative clause 3"></label>' +
        '<div class="yfc-row"><label class="yfc-field"><span>Type</span><select id="yfc-v-type" class="yfc-input"><option value="substantive">Substantive (in favour / against / abstain)</option><option value="procedural">Procedural (in favour / against)</option></select></label>' +
        '<label class="yfc-field"><span>Majority</span><select id="yfc-v-majority" class="yfc-input">' + majOptions('simple') + '</select></label></div><div class="yfc-row">' +
        '<label class="yfc-check"><input type="checkbox" id="yfc-v-roll"' + (s.nextRollCall ? ' checked' : '') + '> Roll call vote</label></div>' +
        (s.settings.veto ? '<p class="yfc-muted">Veto powers are on: a "No" from a veto delegation defeats the proposal.</p>' : '') +
        '<button type="button" class="yfc-btn" data-act="openVote" id="yfc-open-vote">Open the vote</button></div>';
      var hist = s.votes.slice().reverse().slice(0, 30).map(function (x) {
        return '<li><span class="yfc-pill ' + (x.result === 'passed' ? 'is-ok' : 'is-warn') + '">' + esc(x.result) + '</span> ' + esc(x.label) +
          ' <span class="yfc-muted">' + (x.kind === 'procedural' ? (x.yes != null ? x.yes + ' in favour · ' + x.no + ' against' : 'procedural') : x.yes + ' in favour · ' + x.no + ' against · ' + x.abstain + ' abst.') + (x.majority ? ' · ' + esc(MAJ[x.majority] || x.majority) : '') + (x.vetoBy && x.vetoBy.length ? ' · vetoed by ' + esc(x.vetoBy.map(dn).join(', ')) : '') + ' · ' + clock(x.at) + '</span></li>';
      }).join('');
      var rules = '<dl class="yfc-rules">' +
        '<dt>Substantive voting</dt><dd>On the content of the committee, especially draft resolutions. Delegates vote in favour, against or abstain. Abstentions are not counted when the majority is calculated. A draft resolution needs a simple majority unless the Rules of Procedure say otherwise.</dd>' +
        '<dt>Procedural voting</dt><dd>On how the committee works, such as motions. Delegates vote in favour or against; abstention is not permitted.</dd>' +
        '<dt>Majorities</dt><dd>Simple: more than 50% of the votes cast · Two-thirds: at least 2/3 of the votes cast · Consensus: no delegation objects.</dd></dl>';
      return '<div class="yfc-grid"><div>' + card('Open a vote', (s.mode.type !== 'voting' ? '<p class="yfc-muted">Tip: substantive votes are usually taken in voting procedure (motion to close debate).</p>' : '') + start) + '</div><div>' +
        card('Voting rules', rules, 'yfc-card--quiet') +
        card('Results', hist ? '<ul class="yfc-hist">' + hist + '</ul>' : empty('No votes yet.'), 'yfc-card--quiet') + '</div></div>';
    }

    var t = tally(v);
    var rows = v.voters.map(function (id) {
      var b = v.ballots[id] || '';
      var canAbstain = v.type !== 'procedural' && s.roll[id] !== 'voting';
      function btn(val, label) {
        var dis = (val === 'abstain' && !canAbstain) || (val === 'pass' && !v.rollCall);
        return '<button type="button" class="yfc-seg__b' + (b === val ? ' is-on is-' + val : '') + '" data-act="ballot" data-arg="' + id + '|' + val + '"' + (dis ? ' disabled' : '') + '>' + label + '</button>';
      }
      return '<li class="yfc-del"><span class="yfc-del__name">' + esc(dn(id)) + (v.veto.indexOf(id) >= 0 ? ' <span class="yfc-pill is-gold">Veto</span>' : '') + '</span><span class="yfc-seg">' +
        btn('yes', 'In favour') + btn('no', 'Against') + (v.type === 'procedural' ? '' : btn('abstain', 'Abstain')) + (v.rollCall ? btn('pass', 'Pass') : '') + '</span></li>';
    }).join('');
    var result = '<div class="yfc-stats">' + stat(t.yes, 'In favour') + stat(t.no, 'Against') + (v.type === 'procedural' ? '' : stat(t.abstain, 'Abstain')) + (v.rollCall ? stat(t.pass, 'Pass') : '') + stat(t.missing, 'Not voted') + '</div>' +
      '<p class="yfc-verdict ' + (t.passes ? 'is-ok' : 'is-warn') + '">' + (t.veto.length ? 'Vetoed by ' + esc(t.veto.map(dn).join(', ')) : esc(verdictText(v.majority, t.yes, t.no))) + '</p>' +
      '<p class="yfc-muted">' + esc(MAJ[v.majority]) + ': ' + esc(MAJ_RULE[v.majority]) + '.' + (v.type === 'procedural' ? ' Procedural vote: no abstentions.' : ' Abstentions are not counted.') + '</p>' +
      (t.pass ? '<p class="yfc-muted">Delegations that passed must vote Yes or No in the second round.</p>' : '') +
      '<div class="yfc-row"><button type="button" class="yfc-btn" data-act="closeVote" id="yfc-close-vote">Close the vote</button><button type="button" class="yfc-btn yfc-btn--ghost" data-act="cancelVote">Cancel</button>' +
      '<button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="ballotAll" data-arg="yes">All yes</button></div>';
    return '<div class="yfc-grid"><div>' + card(esc(v.label) + ' <span class="yfc-pill">' + (v.type === 'procedural' ? 'Procedural' : 'Substantive') + '</span>' + (v.rollCall ? ' <span class="yfc-pill">Roll call</span>' : ''), '<ul class="yfc-dels">' + rows + '</ul>') + '</div><div>' + card('Tally', result) + '</div></div>';
  }

  /* ---------- Resolutions ---------- */

  function viewResolutions() {
    var s = st();
    var r = S.res && s.resolutions.find(function (x) { return x.id === S.res; });
    if (r) return viewResolution(r);
    var list = s.resolutions.map(function (x) {
      var cls = { adopted: 'is-ok', failed: 'is-warn', introduced: 'is-gold' }[x.status] || '';
      return '<li><button type="button" class="yfc-reslink" data-act="openRes" data-arg="' + x.id + '"><span class="yfc-pill ' + cls + '">' + esc(x.status) + '</span><strong>' + esc(x.number || 'Working paper') + '</strong><span>' + esc(x.title || 'Untitled draft') + '</span><span class="yfc-muted">' + esc(x.sponsors.map(dn).join(', ')) + '</span></button></li>';
    }).join('');
    return card('Draft resolutions', (list ? '<ul class="yfc-reslist">' + list + '</ul>' : empty('No drafts yet.')) +
      '<button type="button" class="yfc-btn" data-act="newRes" id="yfc-new-res">New draft resolution</button>');
  }

  function clauseRows(r, key, locked) {
    var arr = r[key], phrases = key === 'pre' ? 'yfc-pre' : 'yfc-ops', topNo = 0, subNo = 0;
    return arr.map(function (c, i) {
      var label = '';
      if (key === 'ops') {
        if (!c.level) { topNo++; subNo = 0; label = topNo + '.'; } else { subNo++; label = String.fromCharCode(96 + subNo) + ')'; }
      }
      return '<li class="yfc-clause' + (c.level ? ' is-sub' : '') + '">' +
        (key === 'ops' ? '<span class="yfc-clause__no">' + label + '</span>' : '') +
        '<input class="yfc-input yfc-clause__phrase" list="' + phrases + '" type="text" placeholder="Opening phrase" data-field="clause" data-arg="' + r.id + '|' + key + '|' + c.id + '|phrase" value="' + esc(c.phrase) + '"' + (locked ? ' readonly' : '') + '>' +
        '<textarea class="yfc-input yfc-clause__text" rows="2" data-field="clause" data-arg="' + r.id + '|' + key + '|' + c.id + '|text"' + (locked ? ' readonly' : '') + '>' + esc(c.text) + '</textarea>' +
        (locked ? '' : '<span class="yfc-clause__tools">' +
          (key === 'ops' ? '<button type="button" class="yfc-mini" data-act="clauseLevel" data-arg="' + r.id + '|' + c.id + '" title="Sub-clause on/off">⇥</button>' : '') +
          '<button type="button" class="yfc-mini" data-act="clauseMove" data-arg="' + r.id + '|' + key + '|' + i + '|-1" title="Up">↑</button>' +
          '<button type="button" class="yfc-mini" data-act="clauseMove" data-arg="' + r.id + '|' + key + '|' + i + '|1" title="Down">↓</button>' +
          '<button type="button" class="yfc-mini" data-act="clauseDel" data-arg="' + r.id + '|' + key + '|' + c.id + '" title="Remove">✕</button></span>') +
        '</li>';
    }).join('');
  }

  function chips(r, key, locked) {
    var s = st();
    return '<div class="yfc-chipset">' + r[key].map(function (id) {
      return '<span class="yfc-tag">' + esc(dn(id)) + (locked ? '' : '<button type="button" data-act="resDelRemove" data-arg="' + r.id + '|' + key + '|' + id + '" aria-label="Remove">✕</button>') + '</span>';
    }).join('') + (locked ? '' : '<select class="yfc-input yfc-input--sm" data-field="resDelAdd" data-arg="' + r.id + '|' + key + '">' + delOptions(s.delegations.map(function (d) { return d.id; }).filter(function (id) { return r.sponsors.indexOf(id) < 0 && r.signatories.indexOf(id) < 0; }), '', 'Add…') + '</select>') + '</div>';
  }

  function viewResolution(r) {
    var locked = r.status !== 'draft';
    var head = '<div class="yfc-row yfc-row--between"><button type="button" class="yfc-link" data-act="closeRes">← All drafts</button>' +
      '<span class="yfc-row"><button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="printRes" data-arg="' + r.id + '">Print / PDF</button>' +
      (r.status === 'draft' ? '<button type="button" class="yfc-btn yfc-btn--sm" data-act="introduceRes" data-arg="' + r.id + '" id="yfc-introduce">Introduce (assign number)</button><button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="deleteRes" data-arg="' + r.id + '">Delete</button>' : '') + '</span></div>';
    var meta = '<div class="yfc-form">' +
      '<p class="yfc-kicker">' + esc(r.number || 'Working paper') + ' · ' + esc(r.status) + '</p>' +
      '<label class="yfc-field"><span>Title</span><input class="yfc-input" type="text" id="yfc-res-title" data-field="resTitle" data-arg="' + r.id + '" value="' + esc(r.title) + '"' + (locked ? ' readonly' : '') + '></label>' +
      '<div class="yfc-field"><span>Sponsors</span>' + chips(r, 'sponsors', locked) + '</div>' +
      '<div class="yfc-field"><span>Signatories</span>' + chips(r, 'signatories', locked) + '</div>' +
      (locked ? '<p class="yfc-muted">Introduced drafts are locked; change them through amendments.</p>' : '') + '</div>';
    var pre = '<ol class="yfc-clauses">' + clauseRows(r, 'pre', locked) + '</ol>' + (locked ? '' : '<button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="clauseAdd" data-arg="' + r.id + '|pre" id="yfc-add-pre">+ Preambulatory clause</button>');
    var ops = '<ol class="yfc-clauses">' + clauseRows(r, 'ops', locked) + '</ol>' + (locked ? '' : '<button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="clauseAdd" data-arg="' + r.id + '|ops" id="yfc-add-op">+ Operative clause</button>');

    var ams = (r.amendments || []).map(function (a) {
      var cls = { adopted: 'is-ok', failed: 'is-warn', introduced: 'is-gold' }[a.status] || '';
      return '<li><span class="yfc-pill ' + cls + '">' + esc(a.status) + '</span> <strong>A' + a.no + '</strong> ' + esc(a.kind) + ' clause ' + esc(a.clause) + (a.friendly ? ' · friendly' : '') +
        ' <span class="yfc-muted">' + esc(dn(a.by)) + '</span><br><em>' + esc((a.phrase ? a.phrase + ' ' : '') + (a.text || '')) + '</em>' +
        (a.status === 'pending' && a.friendly ? ' <button type="button" class="yfc-link" data-act="friendly" data-arg="' + r.id + '|' + a.id + '">Accept as friendly</button>' : '') + '</li>';
    }).join('');
    var amForm = locked && r.status === 'introduced' ? '<div class="yfc-form">' +
      '<div class="yfc-row"><label class="yfc-field"><span>Type</span><select id="yfc-am-kind" class="yfc-input"><option value="modify">Modify clause</option><option value="add">Add clause</option><option value="strike">Strike clause</option></select></label>' +
      '<label class="yfc-field"><span>Operative clause no.</span><input id="yfc-am-clause" class="yfc-input" type="number" min="1" value="1"></label></div>' +
      '<label class="yfc-field"><span>Proposed by</span><select id="yfc-am-by" class="yfc-input">' + delOptions(eligible(), '', 'Delegation') + '</select></label>' +
      '<div class="yfc-row"><label class="yfc-field"><span>Opening phrase</span><input id="yfc-am-phrase" class="yfc-input" list="yfc-ops" type="text"></label></div>' +
      '<label class="yfc-field"><span>Text</span><textarea id="yfc-am-text" class="yfc-input" rows="3"></textarea></label>' +
      '<label class="yfc-check"><input type="checkbox" id="yfc-am-friendly"> Friendly (all sponsors agree)</label>' +
      '<button type="button" class="yfc-btn yfc-btn--ghost" data-act="addAmendment" data-arg="' + r.id + '" id="yfc-add-am">Submit amendment</button></div>' : '';

    return '<datalist id="yfc-pre">' + PRE.map(function (p) { return '<option value="' + p + '">'; }).join('') + '</datalist>' +
      '<datalist id="yfc-ops">' + OPS.map(function (p) { return '<option value="' + p + '">'; }).join('') + '</datalist>' +
      head + '<div class="yfc-grid"><div>' + card('', meta) + card('Preambulatory clauses', pre) + card('Operative clauses', ops) + '</div><div>' +
      (locked ? card('Amendments', (ams ? '<ul class="yfc-hist">' + ams + '</ul>' : empty('No amendments.')) + amForm, 'yfc-card--quiet') :
        card('How it works', '<p class="yfc-muted">Write the draft here with its sponsors and signatories. When it is ready, a delegation moves to introduce it (Motions) or the Chair introduces it: it gets its number (' + esc(C.code) + '/DR/1 …) and is locked. After that, changes go through amendments and the draft is voted in Voting.</p>', 'yfc-card--quiet')) +
      '</div></div>';
  }

  function printResolution(r) {
    var topNo = 0, sub = 0;
    var pre = r.pre.map(function (c) { return '<p class="pre"><em>' + esc(c.phrase) + '</em> ' + esc(c.text) + ',</p>'; }).join('');
    var ops = r.ops.map(function (c, i) {
      var last = i === r.ops.length - 1;
      if (!c.level) { topNo++; sub = 0; return '<p class="op"><span class="n">' + topNo + '.</span> <u>' + esc(c.phrase) + '</u> ' + esc(c.text) + (last ? '.' : ';') + '</p>'; }
      sub++;
      return '<p class="op sub"><span class="n">' + String.fromCharCode(96 + sub) + ')</span> ' + (c.phrase ? '<u>' + esc(c.phrase) + '</u> ' : '') + esc(c.text) + (last ? '.' : ';') + '</p>';
    }).join('');
    var html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' + esc(r.number || 'Working paper') + '</title><style>' +
      'body{font:12pt/1.55 "Times New Roman",Times,serif;color:#111;max-width:720px;margin:40px auto;padding:0 24px}' +
      '.mast{display:flex;justify-content:space-between;border-bottom:3px solid #111;padding-bottom:8px;margin-bottom:6px}.mast b{font-size:15pt}' +
      '.sub{border-bottom:1px solid #111;padding-bottom:6px;margin-bottom:22px;display:flex;justify-content:space-between;font-size:10pt}' +
      'h1{font-size:13pt;margin:18px 0 4px}.meta{font-size:10.5pt;margin:2px 0}.pre{text-indent:2em;margin:0 0 6px}.op{margin:0 0 6px;padding-left:2em;text-indent:-2em}.op.sub{padding-left:4em}.n{display:inline-block;width:2em;text-indent:0}' +
      '@media print{body{margin:0}}</style></head><body>' +
      '<div class="mast"><b>KAIHL Youth Forum</b><b>' + esc(r.number || 'Working paper') + '</b></div>' +
      '<div class="sub"><span>Case ' + pad(C.caseNo) + ' · ' + esc(C.title) + '</span><span>' + new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) + '</span></div>' +
      '<p class="meta"><b>Sponsors:</b> ' + esc(r.sponsors.map(dn).join(', ') || '—') + '</p>' +
      '<p class="meta"><b>Signatories:</b> ' + esc(r.signatories.map(dn).join(', ') || '—') + '</p>' +
      '<h1>' + esc(r.title || 'Draft resolution') + '</h1><p><i>The ' + esc(C.title) + ',</i></p>' + pre + ops + '</body></html>';
    var w = window.open('', '_blank');
    if (!w) { toast('Allow pop-ups to print the draft.'); return; }
    w.document.write(html);
    w.document.close();
    w.focus();
    setTimeout(function () { w.print(); }, 300);
  }

  /* ---------- Statistics ---------- */

  function viewStats() {
    var s = st();
    var per = {};
    s.delegations.forEach(function (d) { per[d.id] = { speeches: 0, secs: 0, motions: 0, passed: 0, yes: 0, no: 0 }; });
    s.speeches.forEach(function (x) { if (per[x.del]) { per[x.del].speeches++; per[x.del].secs += x.secs; } });
    s.motions.forEach(function (m) { if (per[m.by]) { per[m.by].motions++; if (m.status === 'passed') per[m.by].passed++; } });
    var totalSecs = s.speeches.reduce(function (a, x) { return a + x.secs; }, 0);
    var rows = s.delegations.slice().sort(function (a, b) { return per[b.id].speeches - per[a.id].speeches || per[b.id].secs - per[a.id].secs; }).map(function (d) {
      var p = per[d.id];
      return '<tr><td>' + esc(d.name) + '</td><td>' + p.speeches + '</td><td>' + mmss(p.secs) + '</td><td>' + p.motions + '</td><td>' + p.passed + '</td></tr>';
    }).join('');
    var summary = '<div class="yfc-stats">' + stat(s.speeches.length, 'Speeches') + stat(mmss(totalSecs), 'Speaking time') +
      stat(s.motions.filter(function (m) { return m.status === 'passed'; }).length + '/' + s.motions.filter(function (m) { return m.status === 'passed' || m.status === 'failed'; }).length, 'Motions passed') +
      stat(s.votes.length, 'Votes') + stat(s.resolutions.filter(function (r) { return r.status === 'adopted'; }).length, 'Adopted') + '</div>';
    var timeline = s.log.slice().reverse().slice(0, 200).map(function (l) { return '<li><span class="yfc-muted">' + clock(l.at) + '</span> ' + esc(l.text) + '</li>'; }).join('');
    return '<div class="yfc-grid"><div>' + card('Session', summary) +
      card('Delegations', rows ? '<table class="yfc-table"><thead><tr><th>Delegation</th><th>Speeches</th><th>Time</th><th>Motions</th><th>Passed</th></tr></thead><tbody>' + rows + '</tbody></table>' : empty('No delegations.')) + '</div><div>' +
      card('Timeline', timeline ? '<ol class="yfc-timeline">' + timeline + '</ol>' : empty('Nothing yet.'), 'yfc-card--quiet') + '</div></div>';
  }

  /* ---------- Settings ---------- */

  function viewSettings() {
    var s = st();
    return '<div class="yfc-grid"><div>' + card('Committee rules', '<div class="yfc-form">' +
      '<label class="yfc-field"><span>Agenda topic</span><input class="yfc-input" type="text" id="yfc-set-topic" data-field="topic" value="' + esc(s.topic) + '"></label>' +
      '<div class="yfc-row"><label class="yfc-field"><span>GSL speaking time (s)</span><input class="yfc-input" type="number" min="10" step="5" id="yfc-set-speaker" data-field="speakerTime" value="' + s.gsl.speakerTime + '"></label>' +
      '<label class="yfc-field"><span>Quorum (% of delegations)</span><input class="yfc-input" type="number" min="0" max="100" id="yfc-set-quorum" data-field="quorum" value="' + s.settings.quorum + '"></label></div>' +
      '<label class="yfc-check"><input type="checkbox" id="yfc-set-veto" data-field="veto"' + (s.settings.veto ? ' checked' : '') + '> Veto powers (P5-style). Mark veto delegations in Roll Call.</label>' +
      '</div>') + '</div><div>' + card('Session data', '<p class="yfc-muted">Saved on the server for this case. A backup file lets you keep or move a session.</p>' +
      '<div class="yfc-row"><button type="button" class="yfc-btn yfc-btn--ghost yfc-btn--sm" data-act="export">Download backup</button>' +
      '<label class="yfc-btn yfc-btn--ghost yfc-btn--sm yfc-file">Restore backup<input type="file" accept="application/json" data-field="import" hidden></label></div>' +
      '<p class="yfc-muted">Start a new session: keeps the delegations and drafts, clears roll call, lists, motions, votes and statistics.</p>' +
      '<div class="yfc-row"><button type="button" class="yfc-btn yfc-btn--danger yfc-btn--sm" data-act="newSession" id="yfc-new-session">New session</button>' +
      '<button type="button" class="yfc-btn yfc-btn--danger yfc-btn--sm" data-act="wipe">Erase everything</button></div>', 'yfc-card--quiet') + '</div></div>';
  }

  /* ================================================================
   * Rendering — projector view
   * ============================================================== */

  function renderScreen() {
    var s = st(), m = MODES[s.mode.type], c = counts(), q = queue(s);
    var body = '';
    if (s.vote) {
      var t = tally(s.vote);
      body = '<p class="yfs-kicker">Voting</p><h1 class="yfs-title">' + esc(s.vote.label) + '</h1>' +
        '<div class="yfs-tally"><div><strong>' + t.yes + '</strong><span>In favour</span></div><div><strong>' + t.no + '</strong><span>Against</span></div>' + (s.vote.type === 'procedural' ? '' : '<div><strong>' + t.abstain + '</strong><span>Abstain</span></div>') + '</div>' +
        '<p class="yfs-note">' + esc(MAJ[s.vote.majority] + ' — ' + MAJ_RULE[s.vote.majority]) + (t.veto.length ? ' · Vetoed by ' + esc(t.veto.map(dn).join(', ')) : '') + '</p>';
    } else {
      body = '<p class="yfs-kicker">' + esc(m.label) + '</p>' +
        ((s.mode.topic || s.topic) ? '<h1 class="yfs-title">' + esc(s.mode.topic || s.topic) + '</h1>' : '');
      if (m.speakers) {
        body += '<p class="yfs-speaker">' + (s.current ? esc(dn(s.current)) : '&nbsp;') + '</p><p class="yfs-timer" data-timer="speaker"></p><div class="yfc-bar yfs-bar"><span data-bar="speaker"></span></div>';
      }
      if (m.total) body += '<p class="yfs-total">' + (s.mode.type === 'suspended' ? 'Suspension' : 'Caucus') + ' <span data-timer="total"></span></p>';
      if (m.speakers && q.length) body += '<div class="yfs-next"><span class="yfs-kicker">Next</span><ol>' + q.slice(0, 6).map(function (id) { return '<li>' + esc(dn(id)) + '</li>'; }).join('') + '</ol></div>';
    }
    app.innerHTML = '<div class="yfs">' +
      '<header class="yfs-top">' + (C.brand.emblem ? '<img src="' + esc(C.brand.emblem) + '" alt="">' : '') +
      '<div><span class="yfs-kicker">Case ' + pad(C.caseNo) + '</span><strong>' + esc(C.title) + '</strong></div>' +
      '<span class="yfs-roll">' + c.present + ' / ' + c.total + ' present</span></header>' +
      '<main class="yfs-main">' + body + '</main></div>';
    tick();
  }

  /* ================================================================
   * Timers on screen
   * ============================================================== */

  function tick() {
    var s = S.st;
    if (!s) return;
    // a clock that reaches zero stops at 0:00; when the caucus time runs out the speaker stops too
    if (!C.screen) {
      var spk = s.timers.speaker, tot = s.timers.total;
      var spkDone = spk.s && spk.d && tLeft(spk) <= 0, totDone = tot.s && tot.d && tLeft(tot) <= 0;
      if (spkDone || totDone) {
        commit(function (st) {
          var a = st.timers.speaker, b = st.timers.total;
          if (a.s && a.d && tLeft(a) <= 0) { tPause(a); a.e = a.d * 1000; if (linked(st)) tPause(b); }
          if (b.s && b.d && tLeft(b) <= 0) { tPause(b); b.e = b.d * 1000; tPause(a); }
        }, (totDone ? 'Caucus time' : 'Speaking time') + ' ran out');
        return;
      }
    }
    document.querySelectorAll('[data-timer]').forEach(function (el) {
      var t = s.timers[el.getAttribute('data-timer')];
      var left = tLeft(t);
      el.textContent = fmtLeft(left);
      el.classList.toggle('is-running', !!t.s);
      el.classList.toggle('is-low', left > 0 && left <= 10000);
      el.classList.toggle('is-over', left <= 0 && t.d > 0);
    });
    document.querySelectorAll('[data-bar]').forEach(function (el) {
      var t = s.timers[el.getAttribute('data-bar')];
      var f = t.d ? Math.min(1, tElapsed(t) / (t.d * 1000)) : 0;
      el.style.width = (f * 100) + '%';
    });
  }
  setInterval(tick, 200);

  /* ================================================================
   * Events
   * ============================================================== */

  function val(id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }
  function num(id, dflt) { var n = parseFloat(val(id)); return isNaN(n) ? dflt : n; }

  var A = {
    tab: function (arg) { S.tab = arg; S.res = arg === 'resolutions' ? S.res : null; try { sessionStorage.setItem('yfc-tab-' + C.caseId, arg); } catch (e) { /* ignore */ } render(); },
    theme: function (arg, el) {
      var root = document.documentElement, next = root.dataset.theme === 'light' ? 'dark' : 'light';
      var flip = function () { root.dataset.theme = next; try { localStorage.setItem('yf-theme', next); } catch (e) { /* ignore */ } };
      if (!document.startViewTransition || calm.matches || !el) { flip(); return; }
      var b = el.getBoundingClientRect();
      root.style.setProperty('--vt-x', (b.left + b.width / 2) + 'px');
      root.style.setProperty('--vt-y', (b.top + b.height / 2) + 'px');
      document.startViewTransition(flip);
    },

    /* floor */
    speakerToggle: function () { commit(function (s) { speakerRun(s, !s.timers.speaker.s); }); },
    speakerReset: function () { commit(function (s) { if (linked(s)) tPause(s.timers.total); s.timers.speaker = T(s.timers.speaker.d); }); },
    totalToggle: function () { commit(function (s) { tToggle(s.timers.total); }); },
    totalReset: function () { commit(function (s) { s.timers.total = T(s.timers.total.d); }); },
    next: function () {
      var s = st(), name = s.current ? dn(s.current) : '';
      commit(function (s) {
        var secs = s.current ? Math.round(tElapsed(s.timers.speaker) / 1000) : 0;
        finishSpeech(s);
        var q = queue(s);
        if (q.length) { s.current = q.shift(); s.timers.speaker = T(modeSpeakerTime(s)); }
        if (name) log(name + ' spoke ' + mmss(secs) + ' (' + MODES[s.mode.type].label + ')');
      });
    },
    yield: function (arg) {
      var who = dn(st().current);
      commit(function (s) { finishSpeech(s, arg); }, who + ' yielded ' + (arg === 'chair' ? 'to the Chair' : 'to questions'));
    },
    qAdd: function () {
      var id = val('yfc-add-speaker');
      if (!id) return;
      commit(function (s) { queue(s).push(id); }, dn(id) + ' added to the ' + (st().mode.type === 'gsl' ? 'speakers\' list' : 'speakers'));
    },
    qDel: function (i) { commit(function (s) { queue(s).splice(+i, 1); }); },
    qUp: function (i) { i = +i; if (!i) return; commit(function (s) { var q = queue(s); q.splice(i - 1, 0, q.splice(i, 1)[0]); }); },
    qDown: function (i) { i = +i; commit(function (s) { var q = queue(s); if (i < q.length - 1) q.splice(i + 1, 0, q.splice(i, 1)[0]); }); },
    gAdd: function () {
      var id = val('yfc-gsl-add');
      if (!id) return;
      commit(function (s) { if (s.gsl.queue.indexOf(id) < 0) s.gsl.queue.push(id); }, dn(id) + ' added to the speakers\' list');
    },
    gDel: function (i) { commit(function (s) { s.gsl.queue.splice(+i, 1); }); },
    gUp: function (i) { i = +i; if (!i) return; commit(function (s) { var q = s.gsl.queue; q.splice(i - 1, 0, q.splice(i, 1)[0]); }); },
    gDown: function (i) { i = +i; commit(function (s) { var q = s.gsl.queue; if (i < q.length - 1) q.splice(i + 1, 0, q.splice(i, 1)[0]); }); },
    gClear: function () { if (!confirm('Remove everyone from the speakers\' list?')) return; commit(function (s) { s.gsl.queue = []; }, 'Speakers\' list cleared'); },
    gslOpen: function () { commit(function (s) { s.gsl.open = !s.gsl.open; }, 'Speakers\' list ' + (st().gsl.open ? 'closed' : 'opened')); },
    startMode: function (arg) { commit(function (s) { setMode(s, arg); }, MODES[arg].label + ' opened'); },

    /* roll call */
    roll: function (arg) { var b = arg.split('|'); commit(function (s) { if (b[1]) s.roll[b[0]] = b[1]; else delete s.roll[b[0]]; }); },
    rollAll: function (arg) { commit(function (s) { s.delegations.forEach(function (d) { if (arg) s.roll[d.id] = arg; else delete s.roll[d.id]; }); }); },
    rollDone: function () { var c = counts(); commit(function (s) { s.rollAt = now(); }, 'Roll call: ' + c.present + ' of ' + c.total + ' present (' + c.voting + ' present and voting) — ' + (c.quorum ? 'quorum' : 'no quorum')); },
    addDels: function () {
      var names = val('yfc-new-dels').split(/\n+/).map(function (x) { return x.trim(); }).filter(Boolean);
      var have = st().delegations.map(function (d) { return d.name.toLowerCase(); });
      names = names.filter(function (n, i) { return have.indexOf(n.toLowerCase()) < 0 && names.indexOf(n) === i; });
      if (!names.length) return;
      commit(function (s) { names.forEach(function (n) { s.delegations.push({ id: uid(), name: n, veto: false }); }); }, names.length + ' delegation(s) added');
      var ta = document.getElementById('yfc-new-dels'); if (ta) ta.value = '';
    },
    delUp: function (i) { i = +i; if (!i) return; commit(function (s) { s.delegations.splice(i - 1, 0, s.delegations.splice(i, 1)[0]); }); },
    delRemove: function (id) {
      if (!confirm('Remove ' + dn(id) + '? Their past speeches stay in the statistics.')) return;
      commit(function (s) {
        s.delegations = s.delegations.filter(function (d) { return d.id !== id; });
        delete s.roll[id];
        if (s.gsl.hold && s.gsl.hold.current === id) s.gsl.hold = null;
        s.gsl.queue = s.gsl.queue.filter(function (x) { return x !== id; });
        s.list.queue = s.list.queue.filter(function (x) { return x !== id; });
      }, dn(id) + ' removed');
    },

    /* motions */
    addMotion: function () {
      var type = val('yfc-m-type'), by = val('yfc-m-by'), d = MOTION[type], p = {};
      if (!by) { toast('Choose the delegation proposing the motion.'); return; }
      if (d.fields.indexOf('topic') >= 0) p.topic = val('yfc-m-topic');
      if (d.fields.indexOf('duration') >= 0) p.duration = Math.round(num('yfc-m-duration', 10) * 60);
      if (d.fields.indexOf('speakerTime') >= 0) p.speakerTime = Math.round(num('yfc-m-speaker', 60));
      if (d.fields.indexOf('resolution') >= 0) { p.resolution = val('yfc-m-res'); if (!p.resolution) { toast('Choose the draft resolution.'); return; } }
      if (d.fields.indexOf('amendment') >= 0) { p.amendment = val('yfc-m-am'); if (!p.amendment) { toast('Choose the amendment.'); return; } }
      if (type === 'mod' && p.speakerTime > p.duration) { toast('Speaking time cannot be longer than the caucus.'); return; }
      var m = { id: uid(), type: type, by: by, p: p, status: 'pending', at: now() };
      commit(function (s) { s.motions.push(m); }, dn(by) + ' moved: ' + motionText(m));
    },
    countMotion: function (id) {
      var f = num('mfor-' + id, NaN), a = num('magainst-' + id, NaN);
      if (isNaN(f) || isNaN(a) || f < 0 || a < 0) { toast('Enter the votes in favour and against.'); return; }
      var m = st().motions.find(function (x) { return x.id === id; });
      var ok = passes(m.majority || MOTION[m.type].majority, f, a);
      A.voteMotion(id + '|' + (ok ? 'passed' : 'failed'), null, [f, a]);
    },
    voteMotion: function (arg, el, counted) {
      var b = String(arg).split('|'), id = b[0], ok = b[1] === 'passed';
      var m = st().motions.find(function (x) { return x.id === id; });
      if (!m) return;
      commit(function (s) {
        var mo = s.motions.find(function (x) { return x.id === id; });
        mo.status = ok ? 'passed' : 'failed';
        var maj = mo.majority || MOTION[mo.type].majority;
        if (counted) mo.votes = { for: counted[0], against: counted[1] };
        mo.majority = maj;
        s.votes.push({ id: uid(), kind: 'procedural', label: motionText(mo), majority: maj, yes: counted ? counted[0] : null, no: counted ? counted[1] : null, abstain: 0, result: ok ? 'passed' : 'failed', at: now() });
        if (ok) {
          s.motions.forEach(function (x) { if (x.status === 'pending' && x.id !== id) x.status = 'dropped'; });
          applyMotion(s, mo);
        }
      }, motionText(m) + ' — ' + (ok ? 'passed' : 'failed') + (counted ? ' (' + counted[0] + ' in favour, ' + counted[1] + ' against; ' + MAJ[m.majority || MOTION[m.type].majority] + ')' : (m.majority === 'consensus' ? (ok ? ' (no objection)' : ' (objection)') : '')));
      if (ok && ['unmod', 'mod', 'rr', 'single', 'cotw', 'extend', 'set_agenda', 'suspend', 'presentation'].indexOf(m.type) >= 0) A.tab('session');
    },
    motionStatus: function (arg) {
      var b = arg.split('|'), m = st().motions.find(function (x) { return x.id === b[0]; });
      commit(function (s) { s.motions.find(function (x) { return x.id === b[0]; }).status = b[1]; }, motionText(m) + ' — ' + (b[1] === 'dilatory' ? 'ruled out of order' : 'withdrawn'));
    },

    /* voting */
    openVote: function () {
      var subj = val('yfc-v-subject').split('|'), label = '';
      if (subj[0] === 'resolution') { var r = st().resolutions.find(function (x) { return x.id === subj[1]; }); label = 'Draft resolution ' + r.number + (r.title ? ' — ' + r.title : ''); }
      else if (subj[0] === 'amendment') { var f = findAmendment(st(), subj[1]); label = 'Amendment ' + amendmentLabel(f.r, f.a); }
      else { label = val('yfc-v-label') || 'Vote'; }
      var voters = rollTaken() ? presentIds() : st().delegations.map(function (d) { return d.id; });
      if (!voters.length) { toast('Add delegations and take the roll call first.'); return; }
      var veto = st().settings.veto ? st().delegations.filter(function (d) { return d.veto; }).map(function (d) { return d.id; }) : [];
      var v = { id: uid(), kind: subj[0], type: val('yfc-v-type') || 'substantive', target: subj[1], label: label, majority: val('yfc-v-majority') || 'simple', rollCall: !!(document.getElementById('yfc-v-roll') || {}).checked, voters: voters, veto: veto, ballots: {}, at: now() };
      commit(function (s) { s.vote = v; s.nextRollCall = false; }, 'Vote opened: ' + label);
    },
    ballot: function (arg) { var b = arg.split('|'); commit(function (s) { if (s.vote.ballots[b[0]] === b[1]) delete s.vote.ballots[b[0]]; else s.vote.ballots[b[0]] = b[1]; }); },
    ballotAll: function (arg) { commit(function (s) { s.vote.voters.forEach(function (id) { if (!s.vote.ballots[id]) s.vote.ballots[id] = arg; }); }); },
    cancelVote: function () { commit(function (s) { s.vote = null; }, 'Vote cancelled'); },
    closeVote: function () {
      var v = st().vote, t = tally(v);
      if (v.majority === 'consensus' && !t.no && !t.yes && !confirm('No votes recorded. Close the vote as failed?')) return;
      if (t.missing && !confirm(t.missing + ' delegation(s) have not voted. Close anyway?')) return;
      if (t.pass) { toast('Some delegations passed: record their second-round vote first.'); return; }
      var result = t.passes ? 'passed' : 'failed';
      commit(function (s) {
        s.votes.push({ id: v.id, kind: v.type === 'procedural' ? 'procedural' : 'substantive', label: v.label, majority: v.majority, rollCall: v.rollCall, yes: t.yes, no: t.no, abstain: t.abstain, ballots: v.ballots, vetoBy: t.veto, result: result, at: now() });
        if (v.kind === 'resolution') { var r = s.resolutions.find(function (x) { return x.id === v.target; }); if (r) { r.status = t.passes ? 'adopted' : 'failed'; r.result = { yes: t.yes, no: t.no, abstain: t.abstain }; } }
        if (v.kind === 'amendment') { var f = findAmendment(s, v.target); if (f) { f.a.status = t.passes ? 'adopted' : 'failed'; if (t.passes) applyAmendment(f.r, f.a); } }
        s.vote = null;
      }, v.label + ' — ' + (t.veto.length ? 'failed (veto)' : result) + ' (' + MAJ[v.majority] + '; ' + t.yes + ' in favour, ' + t.no + ' against' + (v.type === 'procedural' ? '' : ', ' + t.abstain + ' abstentions') + ')');
    },

    /* resolutions */
    newRes: function () {
      var r = { id: uid(), title: '', sponsors: [], signatories: [], pre: [{ id: uid(), phrase: '', text: '', level: 0 }], ops: [{ id: uid(), phrase: '', text: '', level: 0 }], status: 'draft', number: '', amendments: [], at: now() };
      S.res = r.id;
      commit(function (s) { s.resolutions.push(r); }, 'New draft resolution started');
    },
    openRes: function (id) { S.res = id; render(); },
    closeRes: function () { S.res = null; render(); },
    deleteRes: function (id) { if (!confirm('Delete this draft?')) return; S.res = null; commit(function (s) { s.resolutions = s.resolutions.filter(function (r) { return r.id !== id; }); }, 'Draft deleted'); },
    introduceRes: function (id) {
      var r = st().resolutions.find(function (x) { return x.id === id; });
      if (!r.sponsors.length) { toast('Add at least one sponsor first.'); return; }
      commit(function (s) { var x = introduceRes(s, id); log(x.number + ' introduced by the Chair: ' + (x.title || 'Untitled')); });
    },
    printRes: function (id) { printResolution(st().resolutions.find(function (x) { return x.id === id; })); },
    clauseAdd: function (arg) { var b = arg.split('|'); commit(function (s) { s.resolutions.find(function (r) { return r.id === b[0]; })[b[1]].push({ id: uid(), phrase: '', text: '', level: 0 }); }); },
    clauseDel: function (arg) { var b = arg.split('|'); commit(function (s) { var r = s.resolutions.find(function (x) { return x.id === b[0]; }); r[b[1]] = r[b[1]].filter(function (c) { return c.id !== b[2]; }); }); },
    clauseMove: function (arg) {
      var b = arg.split('|'), i = +b[2], d = +b[3];
      commit(function (s) { var arr = s.resolutions.find(function (x) { return x.id === b[0]; })[b[1]]; var j = i + d; if (j < 0 || j >= arr.length) return; arr.splice(j, 0, arr.splice(i, 1)[0]); });
    },
    clauseLevel: function (arg) { var b = arg.split('|'); commit(function (s) { var c = s.resolutions.find(function (x) { return x.id === b[0]; }).ops.find(function (x) { return x.id === b[1]; }); c.level = c.level ? 0 : 1; }); },
    resDelRemove: function (arg) { var b = arg.split('|'); commit(function (s) { var r = s.resolutions.find(function (x) { return x.id === b[0]; }); r[b[1]] = r[b[1]].filter(function (x) { return x !== b[2]; }); }); },
    addAmendment: function (id) {
      var by = val('yfc-am-by'), text = val('yfc-am-text'), kind = val('yfc-am-kind');
      if (!by) { toast('Choose the delegation proposing the amendment.'); return; }
      if (!text && kind !== 'strike') { toast('Write the text of the amendment.'); return; }
      var friendly = !!(document.getElementById('yfc-am-friendly') || {}).checked;
      commit(function (s) {
        var r = s.resolutions.find(function (x) { return x.id === id; });
        var a = { id: uid(), no: r.amendments.length + 1, by: by, kind: kind, clause: num('yfc-am-clause', 1), phrase: val('yfc-am-phrase'), text: text, friendly: friendly, status: 'pending', at: now() };
        r.amendments.push(a);
        log(dn(by) + ' submitted ' + (friendly ? 'friendly ' : '') + 'amendment A' + a.no + ' to ' + r.number);
      });
    },
    friendly: function (arg) {
      var b = arg.split('|');
      commit(function (s) { var r = s.resolutions.find(function (x) { return x.id === b[0]; }); var a = r.amendments.find(function (x) { return x.id === b[1]; }); a.status = 'adopted'; applyAmendment(r, a); }, 'Friendly amendment accepted');
    },

    /* settings */
    export: function () {
      var blob = new Blob([JSON.stringify(st(), null, 2)], { type: 'application/json' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'case-' + pad(C.caseNo) + '-session-' + new Date().toISOString().slice(0, 10) + '.json';
      a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    },
    newSession: function () {
      if (!confirm('Start a new session? Roll call, lists, motions, votes and statistics are cleared. Delegations and drafts stay.')) return;
      commit(function (s) {
        var keep = { delegations: s.delegations, resolutions: s.resolutions, settings: s.settings, topic: s.topic, gsl: { open: true, queue: [], speakerTime: s.gsl.speakerTime } };
        var f = fresh();
        Object.keys(f).forEach(function (k) { s[k] = keep[k] !== undefined ? keep[k] : f[k]; });
      }, 'New session started');
    },
    wipe: function () {
      if (!confirm('Erase everything in this case, including delegations and drafts? This cannot be undone (download a backup first).')) return;
      S.res = null;
      commit(function (s) { var f = fresh(); Object.keys(s).forEach(function (k) { delete s[k]; }); Object.assign(s, f); }, 'Session erased');
    }
  };

  var F = {
    motionMaj: function (el) { commit(function (s) { s.motions.find(function (x) { return x.id === el.dataset.arg; }).majority = el.value; }); },
    delName: function (el) { var v = el.value.trim(); if (!v) return; commit(function (s) { s.delegations.find(function (d) { return d.id === el.dataset.arg; }).name = v; }, '', true); },
    delVeto: function (el) { commit(function (s) { s.delegations.find(function (d) { return d.id === el.dataset.arg; }).veto = el.checked; }); },
    clause: function (el) {
      var b = el.dataset.arg.split('|');
      commit(function (s) { var c = s.resolutions.find(function (x) { return x.id === b[0]; })[b[1]].find(function (x) { return x.id === b[2]; }); c[b[3]] = el.value; }, '', true);
    },
    resTitle: function (el) { commit(function (s) { s.resolutions.find(function (x) { return x.id === el.dataset.arg; }).title = el.value.trim(); }, '', true); },
    resDelAdd: function (el) {
      var b = el.dataset.arg.split('|'), id = el.value;
      if (!id) return;
      commit(function (s) { s.resolutions.find(function (x) { return x.id === b[0]; })[b[1]].push(id); });
    },
    topic: function (el) { commit(function (s) { s.topic = el.value.trim(); }, 'Agenda topic set: ' + el.value.trim(), true); },
    speakerTime: function (el) { var n = Math.max(10, parseInt(el.value, 10) || 90); commit(function (s) { s.gsl.speakerTime = n; if (s.mode.type === 'gsl' && !s.current) s.timers.speaker = T(n); }, 'GSL speaking time: ' + n + 's', true); },
    quorum: function (el) { var n = Math.min(100, Math.max(0, parseInt(el.value, 10) || 0)); commit(function (s) { s.settings.quorum = n; }, '', true); },
    veto: function (el) { commit(function (s) { s.settings.veto = el.checked; }, 'Veto powers ' + (el.checked ? 'on' : 'off')); },
    import: function (el) {
      var file = el.files && el.files[0];
      if (!file) return;
      file.text().then(function (txt) {
        var data = JSON.parse(txt);
        if (!data || !Array.isArray(data.delegations)) throw new Error('bad');
        if (!confirm('Replace this case\'s session with the backup?')) return;
        commit(function (s) { Object.keys(s).forEach(function (k) { delete s[k]; }); Object.assign(s, normalize(data)); }, 'Session restored from a backup');
      }).catch(function () { toast('That file is not a YF Command backup.'); });
    }
  };

  function showMotionFields() {
    var sel = document.getElementById('yfc-m-type');
    if (!sel) return;
    var f = MOTION[sel.value].fields;
    document.querySelectorAll('#yfc-motion-form [data-f]').forEach(function (el) { el.hidden = f.indexOf(el.getAttribute('data-f')) < 0; });
  }

  app.addEventListener('click', function (e) {
    var el = e.target.closest('[data-act]');
    if (!el || el.disabled) return;
    var act = el.getAttribute('data-act'), fn = A[act];
    if (!fn) return;
    e.preventDefault();
    if (LEAVE[act]) { el.disabled = true; leaveThen(el, function () { fn(el.getAttribute('data-arg'), el); }); return; }
    fn(el.getAttribute('data-arg'), el);
  });
  app.addEventListener('input', function (e) {
    var id = e.target.dataset && e.target.dataset.motion;
    if (!id) return;
    var m = st().motions.find(function (x) { return x.id === id; }), out = document.getElementById('mlive-' + id);
    var f = num('mfor-' + id, 0), a = num('magainst-' + id, 0);
    if (m && out) out.textContent = verdictText(m.majority || MOTION[m.type].majority, f, a);
  });
  app.addEventListener('change', function (e) {
    var el = e.target;
    if (el.id === 'yfc-yield-del' && el.value) {
      var to = el.value, from = dn(st().current);
      commit(function (s) {
        var left = Math.max(0, Math.round(tLeft(s.timers.speaker) / 1000));
        finishSpeech(s, 'delegate');
        s.current = to;
        s.timers.speaker = T(left);
      }, from + ' yielded to ' + dn(to));
      return;
    }
    if (el.id === 'yfc-m-type') { showMotionFields(); return; }
    var fn = el.dataset && F[el.dataset.field];
    if (fn) fn(el);
  });
  document.addEventListener('keydown', function (e) {
    if (C.screen || e.target.closest('input, textarea, select') || e.metaKey || e.ctrlKey || e.altKey) return;
    if (S.tab !== 'session' && !(S.tab === 'gsl' && st().mode.type === 'gsl')) return;
    if (e.code === 'Space' && st().current) { e.preventDefault(); A.speakerToggle(); }
    if (e.key === 'n' || e.key === 'N') { e.preventDefault(); A.next(); }
  });
  new MutationObserver(showMotionFields).observe(app, { childList: true });

  /* ================================================================
   * Start
   * ============================================================== */

  if (C.screen && chan) chan.onmessage = function (e) { S.st = normalize(e.data); render(); };

  api('GET').then(function (r) {
    if (r.status !== 200) throw new Error('load');
    S.rev = r.body.rev;
    S.st = normalize(r.body.state || fresh());
    S.status = 'saved';
    render();
    setInterval(poll, C.screen ? 2500 : 8000);
  }).catch(function () {
    var b = null;
    try { b = JSON.parse(localStorage.getItem('yfc-backup-' + C.caseId)); } catch (e) { /* none */ }
    S.st = normalize(b || fresh());
    S.status = 'offline';
    render();
    toast('Could not reach the server. Showing the copy saved on this device.');
    setInterval(poll, 8000);
  });
})();
