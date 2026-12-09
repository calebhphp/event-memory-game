// Kiosk behaviour: the board, the clock, the bonus question, the inactivity reset
// and the motion (start screen background, particles, count-up).
// No framework and no inline script, so the page runs under a strict Content-Security-Policy.
(function () {
  'use strict';

  var root = document.documentElement;
  var body = document.body;
  var csrf = body.dataset.csrf;
  var pixel = root.dataset.theme === 'pixel';
  // still: demo-mode screenshots, one final frame. reduce: the visitor's system setting.
  var still = root.classList.contains('is-still');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var calm = still || reduce;
  var EASE_OUT = 'cubic-bezier(.23, 1, .32, 1)';

  var store = {
    get: function (key) { try { return window.sessionStorage.getItem(key); } catch (e) { return null; } },
    set: function (key, value) { try { window.sessionStorage.setItem(key, value); } catch (e) { /* private mode */ } },
    drop: function (key) { try { window.sessionStorage.removeItem(key); } catch (e) { /* private mode */ } }
  };
  if (store.get('secretBack')) { root.classList.add('has-secret'); }

  function post(action, data) {
    var payload = new URLSearchParams(Object.assign({ action: action }, data || {}));
    return fetch('/api.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrf },
      body: payload,
      credentials: 'same-origin'
    }).then(function (response) { return response.json(); });
  }

  // Small seeded generator, so a screenshot of an animated screen is reproducible.
  function seeded(seed) {
    return function () {
      seed = (seed + 0x6D2B79F5) | 0;
      var t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function bump(el) {
    if (calm || !el) { return; }
    el.animate([{ transform: 'scale(1.35)' }, { transform: 'scale(1)' }], { duration: 320, easing: EASE_OUT });
  }

  function toast(text) {
    var el = document.createElement('p');
    el.className = 'toast is-out';
    el.setAttribute('role', 'status');
    el.textContent = text;
    body.appendChild(el);
    requestAnimationFrame(function () { requestAnimationFrame(function () { el.classList.remove('is-out'); }); });
    setTimeout(function () { el.classList.add('is-out'); }, 3200);
    setTimeout(function () { el.remove(); }, 3600);
  }

  // ---- particles: match bursts and the win confetti ---------------------------
  var fx = (function () {
    var canvas = null;
    var ctx = null;
    var parts = [];
    var running = false;
    var rand = seeded(27);
    var colors = pixel
      ? ['#39ff88', '#3de0ff', '#ff3d9a', '#ffd23f', '#eef3ff']
      : ['#c2703f', '#d9a441', '#0f4c45', '#e9b9a0', '#b9a3dc', '#8fcdb9'];

    function size() {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    }
    function ensure() {
      if (canvas) { return; }
      canvas = document.createElement('canvas');
      canvas.id = 'fx';
      canvas.setAttribute('aria-hidden', 'true');
      body.appendChild(canvas);
      ctx = canvas.getContext('2d');
      size();
      window.addEventListener('resize', function () { size(); draw(); });
    }
    function advance() {
      parts = parts.filter(function (p) {
        p.vy += p.g;
        p.vx *= 0.985;
        p.x += p.vx;
        p.y += p.vy;
        p.spin += p.turn;
        p.life -= 1;
        return p.life > 0 && p.y < canvas.height + 40;
      });
    }
    function draw() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      parts.forEach(function (p) {
        ctx.globalAlpha = Math.min(1, p.life / 24);
        ctx.fillStyle = p.color;
        if (pixel) {
          // Squares that stay on a 4 px grid, like sprites.
          ctx.fillRect(Math.round(p.x / 4) * 4, Math.round(p.y / 4) * 4, p.size, p.size);
        } else {
          ctx.save();
          ctx.translate(p.x, p.y);
          ctx.rotate(p.spin);
          ctx.beginPath();
          ctx.ellipse(0, 0, p.size * 0.6, p.size * (p.petal ? 0.28 : 0.6), 0, 0, Math.PI * 2);
          ctx.fill();
          ctx.restore();
        }
      });
      ctx.globalAlpha = 1;
    }
    function loop() {
      advance();
      draw();
      if (parts.length) { requestAnimationFrame(loop); } else { running = false; }
    }

    return {
      // angle and spread in radians, speed in px per frame.
      burst: function (x, y, count, o) {
        if (reduce) { return; }
        ensure();
        o = o || {};
        for (var i = 0; i < count; i++) {
          var angle = (o.angle === undefined ? -Math.PI / 2 : o.angle) + (rand() - 0.5) * (o.spread === undefined ? Math.PI * 2 : o.spread);
          var speed = (o.speed || 6) * (0.45 + rand() * 0.75);
          parts.push({
            x: x + (rand() - 0.5) * (o.width || 0), y: y,
            vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed,
            g: o.gravity === undefined ? 0.22 : o.gravity,
            size: pixel ? (rand() < 0.4 ? 12 : 8) : 5 + rand() * 7,
            petal: rand() < 0.6, spin: rand() * 6, turn: (rand() - 0.5) * 0.3,
            color: colors[Math.floor(rand() * colors.length)],
            life: (o.life || 50) * (0.7 + rand() * 0.6)
          });
        }
        if (!still && !running) { running = true; requestAnimationFrame(loop); }
      },
      // Screenshots: jump ahead and paint one frame.
      freeze: function (frames) {
        if (!canvas) { return; }
        for (var i = 0; i < frames; i++) { advance(); }
        draw();
      }
    };
  })();

  function confetti() {
    var w = window.innerWidth;
    var h = window.innerHeight;
    fx.burst(w * 0.08, h + 10, 70, { angle: -Math.PI * 0.36, spread: 0.7, speed: 26, gravity: 0.34, life: 150 });
    fx.burst(w * 0.92, h + 10, 70, { angle: -Math.PI * 0.64, spread: 0.7, speed: 26, gravity: 0.34, life: 150 });
    fx.freeze(46);
  }

  // ---- start screen: a background that answers to the pointer --------------------
  if (body.classList.contains('screen-attract')) {
    (function () {
      var canvas = document.createElement('canvas');
      canvas.id = 'bg';
      canvas.setAttribute('aria-hidden', 'true');
      body.insertBefore(canvas, body.firstChild);
      var ctx = canvas.getContext('2d');
      var fan = document.getElementById('fan');
      var rand = seeded(2027);
      var w = 0;
      var h = 0;
      var pointer = { x: 0, y: 0, at: -1e9 }; // last real pointer position and when
      var soft = { x: 0, y: 0 };              // eased position the drawing follows
      var ripples = [];
      var CELL = 32;
      var cols = 0;
      var rows = 0;
      var energy = new Float32Array(0);
      var stars = [];
      var blobs = [
        { c: '246, 201, 168', x: 0.86, y: 0.10, r: 0.46, sp: 0.21, ph: 0.0 },
        { c: '191, 230, 216', x: 0.08, y: 0.92, r: 0.50, sp: 0.17, ph: 1.7 },
        { c: '217, 200, 240', x: 0.62, y: 0.96, r: 0.40, sp: 0.26, ph: 3.1 },
        { c: '243, 226, 169', x: 0.40, y: 0.02, r: 0.30, sp: 0.19, ph: 4.4 }
      ];

      function size() {
        w = canvas.width = window.innerWidth;
        h = canvas.height = window.innerHeight;
        cols = Math.ceil(w / CELL);
        rows = Math.ceil(h / CELL);
        energy = new Float32Array(cols * rows);
        stars = [];
        for (var i = 0; i < 40; i++) {
          stars.push({ x: Math.floor(rand() * w / 4) * 4, y: rand() * h, v: 18 + rand() * 60, c: rand() < 0.5 ? '#3de0ff' : '#eef3ff' });
        }
      }

      // With nobody touching, a slow invisible pointer keeps the screen alive.
      function target(now) {
        if (now - pointer.at < 2600) { return pointer; }
        var t = now / 1000;
        return { x: w * (0.56 + 0.34 * Math.sin(t * 0.45)), y: h * (0.46 + 0.3 * Math.sin(t * 0.7 + 1)) };
      }

      function drawAurora(now) {
        var t = now / 1000;
        var unit = Math.max(w, h);
        ctx.clearRect(0, 0, w, h);
        var paint = function (color, x, y, r, alpha) {
          var g = ctx.createRadialGradient(x, y, 0, x, y, r);
          g.addColorStop(0, 'rgba(' + color + ', ' + alpha + ')');
          g.addColorStop(1, 'rgba(' + color + ', 0)');
          ctx.fillStyle = g;
          ctx.fillRect(x - r, y - r, r * 2, r * 2);
        };
        blobs.forEach(function (b) {
          paint(b.c, w * (b.x + 0.09 * Math.sin(t * b.sp + b.ph)), h * (b.y + 0.11 * Math.cos(t * b.sp * 1.3 + b.ph)), unit * b.r, 0.8);
        });
        // The light that follows the finger.
        paint('250, 206, 150', soft.x, soft.y, unit * 0.2, 0.7);
        paint('255, 250, 240', soft.x, soft.y, unit * 0.07, 0.9);
        ripples.forEach(function (r) {
          var p = (now - r.at) / 1100;
          [0, 0.18].forEach(function (lag) {
            var q = p - lag;
            if (q <= 0 || q >= 1) { return; }
            ctx.beginPath();
            ctx.arc(r.x, r.y, 20 + 300 * (1 - Math.pow(1 - q, 3)), 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(164, 80, 44, ' + (0.55 * (1 - q)) + ')';
            ctx.lineWidth = 2;
            ctx.stroke();
          });
        });
      }

      var NEON = ['57, 255, 136', '61, 224, 255', '255, 61, 154'];
      function drawPixel(now, dt) {
        var i;
        for (i = 0; i < energy.length; i++) { energy[i] *= 0.93; }
        // Cells near the pointer light up and leave a trail.
        var px = soft.x / CELL;
        var py = soft.y / CELL;
        for (var cy = Math.max(0, Math.floor(py - 3)); cy < Math.min(rows, py + 3); cy++) {
          for (var cx = Math.max(0, Math.floor(px - 3)); cx < Math.min(cols, px + 3); cx++) {
            var d = Math.hypot(cx + 0.5 - px, cy + 0.5 - py);
            if (d < 2.4) { energy[cy * cols + cx] = Math.max(energy[cy * cols + cx], 1 - d / 2.4); }
          }
        }
        // A touch sends a square wave across the grid.
        ripples.forEach(function (r) {
          var radius = (now - r.at) * 0.016;
          for (var y = 0; y < rows; y++) {
            for (var x = 0; x < cols; x++) {
              var dist = Math.max(Math.abs(x + 0.5 - r.x / CELL), Math.abs(y + 0.5 - r.y / CELL));
              if (Math.abs(dist - radius) < 0.5) { energy[y * cols + x] = 1; }
            }
          }
        });
        for (i = 0; i < 2; i++) { energy[Math.floor(rand() * energy.length)] = 0.7; }

        ctx.clearRect(0, 0, w, h);
        for (i = 0; i < energy.length; i++) {
          var e = energy[i];
          if (e < 0.03) { continue; }
          var x0 = (i % cols) * CELL;
          var y0 = Math.floor(i / cols) * CELL;
          var color = NEON[((i % cols) * 7 + Math.floor(i / cols) * 13) % 3];
          // Kept faint on purpose: text on top of a lit cell must stay readable.
          ctx.fillStyle = 'rgba(' + color + ', ' + (e * 0.22) + ')';
          ctx.fillRect(x0 + 2, y0 + 2, CELL - 2, CELL - 2);
          if (e > 0.5) {
            ctx.fillStyle = 'rgba(' + color + ', ' + (e * 0.7) + ')';
            ctx.fillRect(x0 + 13, y0 + 13, 8, 8);
          }
        }
        stars.forEach(function (s) {
          s.y = (s.y + s.v * dt / 1000) % h;
          ctx.fillStyle = s.c;
          ctx.globalAlpha = 0.5;
          ctx.fillRect(s.x, Math.round(s.y / 4) * 4, 4, 4);
        });
        ctx.globalAlpha = 1;
      }

      function frame(now, dt) {
        var goal = target(now);
        soft.x += (goal.x - soft.x) * 0.12;
        soft.y += (goal.y - soft.y) * 0.12;
        ripples = ripples.filter(function (r) { return now - r.at < 1400; });
        if (pixel) { drawPixel(now, dt); } else { drawAurora(now); }
        if (fan && !calm) {
          fan.style.transform = 'rotateX(' + ((0.5 - soft.y / h) * 12).toFixed(2) + 'deg) rotateY(' + ((soft.x / w - 0.5) * 16).toFixed(2) + 'deg)';
        }
      }

      // Without motion: one composed frame, from a short simulated run with one touch in it.
      function compose() {
        size();
        soft.x = w * 0.7;
        soft.y = h * 0.4;
        ripples = [];
        for (var step = 0; step < 70; step++) {
          if (step === 44) { ripples.push({ x: w * 0.74, y: h * 0.4, at: 4000 + step * 16 }); }
          frame(4000 + step * 16, 16);
        }
      }

      if (calm) {
        compose();
        window.addEventListener('resize', compose);
        return;
      }
      size();
      soft.x = w * 0.7;
      soft.y = h * 0.4;
      window.addEventListener('resize', size);

      window.addEventListener('pointermove', function (event) {
        pointer.x = event.clientX; pointer.y = event.clientY; pointer.at = performance.now();
      }, { passive: true });
      window.addEventListener('pointerdown', function (event) {
        pointer.x = event.clientX; pointer.y = event.clientY; pointer.at = performance.now();
        ripples.push({ x: event.clientX, y: event.clientY, at: performance.now() });
      }, { passive: true });

      var last = performance.now();
      (function loop(now) {
        if (!document.hidden) { frame(now, Math.min(50, now - last)); }
        last = now;
        requestAnimationFrame(loop);
      })(last);
    })();

    // A classic sequence, by keyboard or by swipes and taps, unlocks a secret card back.
    (function () {
      var CODE = 'UUDDLRLRTT';
      var typed = '';
      var KEYS = { ArrowUp: 'U', ArrowDown: 'D', ArrowLeft: 'L', ArrowRight: 'R', b: 'T', a: 'T', B: 'T', A: 'T' };
      var start = null;

      function feed(token) {
        typed = (typed + token).slice(-CODE.length);
        if (typed !== CODE || root.classList.contains('has-secret')) { return; }
        store.set('secretBack', '1');
        root.classList.add('has-secret');
        toast(body.dataset.egg);
        fx.burst(window.innerWidth * 0.72, window.innerHeight * 0.45, 60, { speed: 9, life: 70 });
      }

      document.addEventListener('keydown', function (event) { if (KEYS[event.key]) { feed(KEYS[event.key]); } });
      document.addEventListener('pointerdown', function (event) {
        start = event.target.closest('a, button') ? null : { x: event.clientX, y: event.clientY };
      });
      document.addEventListener('pointerup', function (event) {
        if (!start) { return; }
        var dx = event.clientX - start.x;
        var dy = event.clientY - start.y;
        start = null;
        if (Math.max(Math.abs(dx), Math.abs(dy)) < 40) { feed('T'); return; }
        feed(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? 'R' : 'L') : (dy > 0 ? 'D' : 'U'));
      });
    })();
  }

  // Five quick taps on the event name: a shower of confetti. Any screen.
  (function () {
    var brand = document.querySelector('.brand');
    var taps = [];
    if (!brand) { return; }
    brand.addEventListener('pointerdown', function () {
      var now = Date.now();
      taps = taps.filter(function (t) { return now - t < 2500; });
      taps.push(now);
      if (taps.length >= 5) {
        taps = [];
        fx.burst(window.innerWidth / 2, -10, 140, { angle: Math.PI / 2, spread: 1.6, speed: 9, gravity: 0.12, width: window.innerWidth, life: 170 });
      }
    });
  })();

  // ---- board -----------------------------------------------------------
  var game = document.getElementById('game');
  if (game) {
    var strings = JSON.parse(game.dataset.strings);
    var board = document.getElementById('board');
    var announcer = document.getElementById('announcer');
    var clock = document.getElementById('clock');
    var streak = document.getElementById('streak');
    var left = parseInt(game.dataset.left, 10);
    var inFlight = false; // one flip at a time reaches the server
    var queued = null;    // a tap made meanwhile is kept and played next, never dropped
    var missPair = null;  // the failed attempt still on show
    var missTimer = null;
    var over = false;

    var say = function (key, vars) {
      var text = strings[key];
      Object.keys(vars || {}).forEach(function (name) { text = text.replace('{' + name + '}', vars[name]); });
      return text;
    };
    var cardAt = function (pos) { return board.querySelector('[data-pos="' + pos + '"]'); };
    var label = function (card, key, title) {
      card.setAttribute('aria-label', say(key, { n: parseInt(card.dataset.pos, 10) + 1, title: title || '' }));
    };

    var open = function (card, data) {
      card.querySelector('.card-face').innerHTML = data.face; // server-rendered and escaped
      card.dataset.title = data.title;
      card.classList.add('is-open');
      label(card, 'card.label_open', data.title);
    };
    var close = function (card) {
      card.classList.remove('is-open', 'is-miss');
      label(card, 'card.label_closed');
      // Wait for the flip to finish before removing the content the visitor could still see.
      setTimeout(function () { if (!card.classList.contains('is-open')) { card.querySelector('.card-face').innerHTML = ''; } }, 300);
    };
    // The failed pair closes by itself after a moment, or at once if the visitor taps again.
    var settleMiss = function () {
      if (!missPair) { return; }
      clearTimeout(missTimer);
      missPair.forEach(close);
      missPair = null;
    };

    var finish = function (won) {
      over = true;
      if (won) { setTimeout(function () { board.classList.add('is-won'); }, 500); }
      setTimeout(function () { window.location.href = '/result.php'; }, won ? 1700 : 1400);
    };

    var updateHud = function (data) {
      var errors = document.getElementById('errors');
      var found = document.getElementById('found');
      if (errors.textContent !== String(data.errors)) { errors.textContent = data.errors; bump(errors); }
      if (found.textContent !== String(data.found)) { found.textContent = data.found; bump(found); }
      document.querySelectorAll('#pips .pip').forEach(function (pip, i) { pip.classList.toggle('is-used', i < data.errors); });
      if (data.outcome === 'match' || data.outcome === 'miss') {
        streak.hidden = data.streak < 2;
        document.getElementById('streak-n').textContent = data.streak;
        if (data.streak >= 2) { bump(streak); }
      }
    };

    var showFact = function (data) {
      var latest = document.getElementById('latest');
      latest.classList.remove('is-empty');
      latest.innerHTML = data.face;
      var fact = document.createElement('p');
      fact.textContent = data.fact;
      latest.appendChild(fact);
      if (!calm) {
        latest.animate([{ opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }], { duration: 380, easing: EASE_OUT });
      }

      var item = document.createElement('li');
      item.innerHTML = document.querySelector('.badge-ok svg').outerHTML;
      var name = document.createElement('span');
      name.textContent = data.title;
      item.appendChild(name);
      document.getElementById('found-list').appendChild(item);
    };

    var celebrate = function (cards, combo) {
      cards.forEach(function (card) {
        card.classList.add('just-matched');
        setTimeout(function () { card.classList.remove('just-matched'); }, 1300);
      });
      // The burst waits for the flip to land. Nothing else waits for it.
      setTimeout(function () {
        cards.forEach(function (card) {
          var box = card.getBoundingClientRect();
          fx.burst(box.left + box.width / 2, box.top + box.height / 2, 10 + Math.min(combo, 5) * 5, { speed: 5 + Math.min(combo, 5), life: 42 });
        });
      }, 330);
    };

    var flip = function (card) {
      if (over || card.classList.contains('is-matched')) { return; }
      if (inFlight) { queued = card; return; }
      var wasMiss = card.classList.contains('is-miss');
      settleMiss();
      if (card.classList.contains('is-open') && !wasMiss) { return; }
      inFlight = true;
      card.classList.add('is-pending');

      post('flip', { pos: card.dataset.pos }).then(function (data) {
        card.classList.remove('is-pending');
        if (data.status === 'gone') { window.location.href = '/index.php'; return; }
        if (data.card) { open(card, data.card); }
        updateHud(data);

        if (data.outcome === 'match') {
          var pair = data.positions.map(cardAt);
          pair.forEach(function (matched) {
            matched.classList.add('is-matched');
            matched.setAttribute('aria-disabled', 'true');
            label(matched, 'card.label_matched', data.card.title);
          });
          celebrate(pair, data.streak);
          showFact(data.card);
          announcer.textContent = say('play.say_match', { title: data.card.title, fact: data.card.fact });
        } else if (data.outcome === 'miss') {
          missPair = data.positions.map(cardAt);
          missPair.forEach(function (missed) { missed.classList.add('is-miss'); });
          announcer.textContent = say(data.status === 'lost' ? 'play.say_last_error' : 'play.say_miss');
          missTimer = setTimeout(settleMiss, 1200);
        }
        if (data.status !== 'playing') { finish(data.status === 'won'); }
      }).catch(function () {
        card.classList.remove('is-pending');
        announcer.textContent = say('play.error_network');
      }).then(function () {
        inFlight = false;
        var next = queued;
        queued = null;
        if (next) { flip(next); }
      });
    };

    board.addEventListener('click', function (event) {
      var card = event.target.closest('.card');
      if (card) { flip(card); }
    });

    var timer = setInterval(function () {
      if (over) { clearInterval(timer); return; }
      left = Math.max(0, left - 1);
      clock.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
      document.getElementById('hud-time').classList.toggle('is-low', left <= 15);
      if (left === 0) {
        clearInterval(timer);
        over = true;
        post('timeout').then(function () { window.location.href = '/result.php'; });
      }
    }, 1000);
  }

  // ---- result screen: count-up, confetti, bonus question -------------------------
  var score = document.getElementById('score');
  if (score) {
    store.drop('secretBack'); // the secret card back lasts one game
    var total = parseInt(score.textContent, 10);
    if (!calm && total > 0) {
      var began = performance.now();
      score.textContent = '0';
      (function count(now) {
        var p = Math.min(1, (now - began) / 1100);
        score.textContent = Math.round(total * (1 - Math.pow(1 - p, 3)));
        if (p < 1) { requestAnimationFrame(count); }
      })(began);
    }
    if (document.querySelector('.result.is-won')) {
      if (still) { confetti(); } else { setTimeout(confetti, 350); }
    }
  }

  var quiz = document.getElementById('quiz');
  if (quiz) {
    quiz.addEventListener('click', function (event) {
      var option = event.target.closest('.quiz-option');
      if (!option || quiz.classList.contains('is-answered')) { return; }
      var answer = quiz.dataset.answer;
      var feedback = document.getElementById('quiz-feedback');
      quiz.classList.add('is-answered');
      quiz.querySelectorAll('.quiz-option').forEach(function (button) {
        button.classList.toggle('is-right', button.dataset.index === answer);
        button.classList.toggle('is-wrong', button === option && button.dataset.index !== answer);
        button.setAttribute('aria-disabled', 'true');
      });
      feedback.textContent = option.dataset.index === answer ? feedback.dataset.right : feedback.dataset.wrong;
      if (option.dataset.index === answer) {
        var box = option.getBoundingClientRect();
        fx.burst(box.left + 40, box.top + box.height / 2, 18, { speed: 6, life: 40 });
      }
    });
  }

  // ---- inactivity reset ------------------------------------------------------
  var idleSeconds = parseInt(body.dataset.idle || '0', 10);
  if (idleSeconds > 0) {
    var overlay = document.getElementById('idle');
    var count = document.getElementById('idle-count');
    var idleTimer;
    var countdown;

    var reset = function () {
      // An abandoned game is recorded by index.php when the kiosk lands there.
      window.location.href = '/index.php';
    };
    var arm = function () {
      clearTimeout(idleTimer);
      clearInterval(countdown);
      overlay.hidden = true;
      idleTimer = setTimeout(function () {
        var remaining = 10;
        count.textContent = remaining;
        overlay.hidden = false;
        document.getElementById('idle-stay').focus();
        countdown = setInterval(function () {
          remaining -= 1;
          count.textContent = remaining;
          if (remaining <= 0) { clearInterval(countdown); reset(); }
        }, 1000);
      }, idleSeconds * 1000);
    };
    ['pointerdown', 'keydown', 'input'].forEach(function (type) { document.addEventListener(type, arm, true); });
    arm();
  }
})();
