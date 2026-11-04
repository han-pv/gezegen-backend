/*
 * Shared engine for every Gezegen doc page.
 *   1. Theme button (auto / light / dark)
 *   2. Timeline player:  GezegenDoc.timeline('element-id', [ ...requests ])
 *   3. Chain puzzle:     GezegenDoc.puzzle('element-id', { goal, answer, distractors, explain })
 * A page only writes data; this file does the drawing.
 */
(function () {
  'use strict';

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (text !== undefined) { e.textContent = text; }
    return e;
  }

  function shuffle(list) {
    var a = list.slice();
    for (var i = a.length - 1; i > 0; i--) {
      var j = Math.floor(Math.random() * (i + 1));
      var t = a[i]; a[i] = a[j]; a[j] = t;
    }
    return a;
  }

  /* ---------- 1. theme ---------- */
  function setupTheme() {
    var root = document.documentElement;
    var btn = el('button', '', '');
    btn.id = 'theme';
    btn.type = 'button';
    var order = ['auto', 'light', 'dark'];
    var mode = 'auto';
    try { mode = localStorage.getItem('gezegen-doc-theme') || 'auto'; } catch (e) {}

    function apply() {
      if (mode === 'auto') { root.removeAttribute('data-theme'); } else { root.setAttribute('data-theme', mode); }
      btn.textContent = 'Theme: ' + mode;
    }
    btn.addEventListener('click', function () {
      mode = order[(order.indexOf(mode) + 1) % order.length];
      try { localStorage.setItem('gezegen-doc-theme', mode); } catch (e) {}
      apply();
    });
    document.body.appendChild(btn);
    apply();
  }

  /* ---------- 2. timeline ---------- */
  // request = { label, request, steps: [{ title, file, code, say, state }], result }
  // state: 'ok' (default) or 'stop' (the request ends here, next steps are skipped)
  function timeline(id, requests) {
    var box = document.getElementById(id);
    var pick = el('div', 'tl-pick');
    var reqBox = el('div', 'tl-request');
    var list = el('div', 'tl');
    var controls = el('div', 'row');
    var playBtn = el('button', 'primary', '▶ Play');
    var nextBtn = el('button', '', 'Next step');
    var resetBtn = el('button', '', 'Reset');
    var result = el('div', 'tip');
    controls.appendChild(playBtn); controls.appendChild(nextBtn); controls.appendChild(resetBtn);
    box.appendChild(pick); box.appendChild(reqBox); box.appendChild(list); box.appendChild(controls); box.appendChild(result);

    var current = null, cards = [], pos = -1, timer = null, stopped = false;

    function draw(r) {
      current = r; pos = -1; stopped = false;
      clearInterval(timer);
      reqBox.textContent = r.request;
      list.innerHTML = '';
      cards = r.steps.map(function (s, i) {
        var c = el('div', 'tl-step');
        var head = el('div', 'tl-head');
        head.appendChild(el('span', 'tl-title', (i + 1) + '. ' + s.title));
        if (s.file) { head.appendChild(el('span', 'tl-file', s.file)); }
        c.appendChild(head);
        if (s.code) { var pre = el('pre'); pre.appendChild(el('code', '', s.code)); c.appendChild(pre); }
        var say = el('div', 'tl-say'); say.innerHTML = s.say; c.appendChild(say);
        list.appendChild(c);
        return c;
      });
      result.innerHTML = 'Press <b>Play</b> to watch, or <b>Next step</b> to go one step at a time.';
      playBtn.disabled = false; nextBtn.disabled = false;
      Array.prototype.forEach.call(pick.children, function (b) { b.classList.toggle('on', b._r === r); });
    }

    function next() {
      if (stopped || pos >= cards.length - 1) { finish(); return; }
      if (pos >= 0) { cards[pos].classList.remove('now'); }
      pos++;
      var s = current.steps[pos];
      cards[pos].classList.add('seen', 'now', s.state === 'stop' ? 'stop' : 'ok');
      cards[pos].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      if (s.state === 'stop') {
        stopped = true;
        for (var i = pos + 1; i < cards.length; i++) { cards[i].classList.add('seen', 'skip'); }
      }
      if (stopped || pos === cards.length - 1) { finish(); }
    }

    function finish() {
      clearInterval(timer);
      playBtn.disabled = true; nextBtn.disabled = true;
      result.innerHTML = '<b>Result:</b> ' + current.result;
    }

    playBtn.addEventListener('click', function () {
      playBtn.disabled = true;
      next();
      timer = setInterval(next, 1700);
    });
    nextBtn.addEventListener('click', function () { clearInterval(timer); playBtn.disabled = false; next(); });
    resetBtn.addEventListener('click', function () { draw(current); });

    requests.forEach(function (r) {
      var b = el('button', '', r.label);
      b._r = r;
      b.addEventListener('click', function () { draw(r); });
      pick.appendChild(b);
    });
    draw(requests[0]);
  }

  /* ---------- 3. chain puzzle ---------- */
  // { goal: 'GET /api/cities/istanbul', answer: ['card', ...], distractors: ['wrong card', ...], explain: 'html' }
  function puzzle(id, p) {
    var box = document.getElementById(id);
    box.classList.add('pz');
    box.appendChild(el('div', 'pz-goal', p.goal));
    if (p.hint) { var h = el('div', 'muted small'); h.innerHTML = p.hint; box.appendChild(h); }
    box.appendChild(el('div', 'pz-label', 'Your chain'));
    var chain = el('div', 'pz-chain');
    box.appendChild(chain);
    box.appendChild(el('div', 'pz-label', 'Cards (some of them do not belong!)'));
    var pool = el('div', 'pz-pool');
    box.appendChild(pool);
    var controls = el('div', 'row');
    controls.style.marginTop = '10px';
    var checkBtn = el('button', 'primary', 'Check');
    var answerBtn = el('button', '', 'Show answer');
    var resetBtn = el('button', '', 'Start again');
    controls.appendChild(checkBtn); controls.appendChild(answerBtn); controls.appendChild(resetBtn);
    box.appendChild(controls);
    var result = el('div', 'pz-result');
    box.appendChild(result);
    var explain = el('div', 'tip');
    explain.style.display = 'none';
    explain.innerHTML = p.explain || '';
    box.appendChild(explain);

    function number() {
      Array.prototype.forEach.call(chain.children, function (c, i) { c.setAttribute('data-n', i + 1); });
    }
    function clearMarks() {
      result.textContent = ''; result.className = 'pz-result';
      Array.prototype.forEach.call(box.querySelectorAll('.pz-card'), function (c) { c.classList.remove('right', 'wrong'); });
    }
    function makeCard(text) {
      var c = el('button', 'pz-card', text);
      c.type = 'button';
      c.addEventListener('click', function () {
        clearMarks();
        if (c.parentNode === pool) { chain.appendChild(c); } else { pool.appendChild(c); }
        number();
      });
      return c;
    }
    function reset() {
      chain.innerHTML = ''; pool.innerHTML = ''; clearMarks(); explain.style.display = 'none';
      shuffle(p.answer.concat(p.distractors || [])).forEach(function (t) { pool.appendChild(makeCard(t)); });
    }

    checkBtn.addEventListener('click', function () {
      clearMarks();
      var picked = Array.prototype.map.call(chain.children, function (c) { return c.textContent; });
      var allRight = picked.length === p.answer.length;
      Array.prototype.forEach.call(chain.children, function (c, i) {
        var ok = c.textContent === p.answer[i];
        c.classList.add(ok ? 'right' : 'wrong');
        if (!ok) { allRight = false; }
      });
      if (allRight) {
        result.textContent = 'Correct! You built the whole chain.';
        result.classList.add('good');
        explain.style.display = '';
      } else if (picked.length < p.answer.length) {
        result.textContent = 'Not yet: green = right place, red = wrong. Some steps are still missing.';
        result.classList.add('bad');
      } else {
        result.textContent = 'Not yet: green = right place, red = wrong place or a card that does not belong.';
        result.classList.add('bad');
      }
    });
    answerBtn.addEventListener('click', function () {
      chain.innerHTML = ''; pool.innerHTML = ''; clearMarks();
      p.answer.forEach(function (t) { chain.appendChild(makeCard(t)); });
      (p.distractors || []).forEach(function (t) { pool.appendChild(makeCard(t)); });
      number();
      result.textContent = 'This is the answer. Press "Start again" and try it yourself.';
      explain.style.display = '';
    });
    resetBtn.addEventListener('click', reset);
    reset();
  }

  /* ---------- 4. copy buttons on <pre class="copy"> ---------- */
  function setupCopy() {
    Array.prototype.forEach.call(document.querySelectorAll('pre.copy'), function (pre) {
      var btn = el('button', 'copy-btn', 'Copy');
      btn.type = 'button';
      btn.addEventListener('click', function () {
        var text = pre.querySelector('code') ? pre.querySelector('code').textContent : pre.textContent;
        navigator.clipboard.writeText(text).then(function () {
          btn.textContent = 'Copied!';
          setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
        }, function () { btn.textContent = 'Select and copy by hand'; });
      });
      pre.appendChild(btn);
    });
  }

  /* ---------- 5. step checklist: <section class="step" data-step="1"> ---------- */
  // Each step gets a "Done" checkbox. Progress is remembered in this browser.
  function setupSteps() {
    var steps = document.querySelectorAll('section.step');
    if (!steps.length) { return; }
    var key = 'gezegen-steps-' + location.pathname;
    var done = {};
    try { done = JSON.parse(localStorage.getItem(key) || '{}'); } catch (e) {}
    var bar = document.getElementById('progress');

    function update() {
      var n = 0;
      Array.prototype.forEach.call(steps, function (s) { if (done[s.dataset.step]) { n++; } });
      if (bar) {
        bar.querySelector('.fill').style.width = Math.round(100 * n / steps.length) + '%';
        bar.querySelector('.label').textContent = n + ' / ' + steps.length + ' steps done';
      }
    }

    Array.prototype.forEach.call(steps, function (s) {
      var label = el('label', 'done-box');
      var box = document.createElement('input');
      box.type = 'checkbox';
      box.checked = !!done[s.dataset.step];
      s.classList.toggle('is-done', box.checked);
      box.addEventListener('change', function () {
        done[s.dataset.step] = box.checked;
        s.classList.toggle('is-done', box.checked);
        try { localStorage.setItem(key, JSON.stringify(done)); } catch (e) {}
        update();
      });
      label.appendChild(box);
      label.appendChild(document.createTextNode(' Done'));
      s.querySelector('h2').appendChild(label);
    });
    update();
  }

  window.GezegenDoc = { timeline: timeline, puzzle: puzzle };
  document.addEventListener('DOMContentLoaded', function () {
    setupTheme();
    setupCopy();
    setupSteps();
  });
})();
