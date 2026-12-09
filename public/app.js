// Kiosk behaviour: the board, the clock, the bonus question and the inactivity reset.
// No framework and no inline script, so the page runs under a strict Content-Security-Policy.
(function () {
  'use strict';

  var csrf = document.body.dataset.csrf;

  function post(action, data) {
    var body = new URLSearchParams(Object.assign({ action: action }, data || {}));
    return fetch('/api.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrf },
      body: body,
      credentials: 'same-origin'
    }).then(function (response) { return response.json(); });
  }

  // ---- board -----------------------------------------------------------
  var game = document.getElementById('game');
  if (game) {
    var strings = JSON.parse(game.dataset.strings);
    var board = document.getElementById('board');
    var announcer = document.getElementById('announcer');
    var clock = document.getElementById('clock');
    var left = parseInt(game.dataset.left, 10);
    var busy = false;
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
      setTimeout(function () { if (!card.classList.contains('is-open')) { card.querySelector('.card-face').innerHTML = ''; } }, 400);
    };

    var finish = function () {
      over = true;
      setTimeout(function () { window.location.href = '/result.php'; }, 1400);
    };

    var updateHud = function (data) {
      document.getElementById('errors').textContent = data.errors;
      document.getElementById('found').textContent = data.found;
      document.querySelectorAll('#pips .pip').forEach(function (pip, i) { pip.classList.toggle('is-used', i < data.errors); });
    };

    var showFact = function (data) {
      var latest = document.getElementById('latest');
      latest.classList.remove('is-empty');
      latest.innerHTML = data.face;
      var fact = document.createElement('p');
      fact.textContent = data.fact;
      latest.appendChild(fact);

      var item = document.createElement('li');
      item.innerHTML = document.querySelector('.badge-ok svg').outerHTML;
      var name = document.createElement('span');
      name.textContent = data.title;
      item.appendChild(name);
      document.getElementById('found-list').appendChild(item);
    };

    board.addEventListener('click', function (event) {
      var card = event.target.closest('.card');
      if (!card || busy || over || card.classList.contains('is-open')) { return; }
      busy = true;

      post('flip', { pos: card.dataset.pos }).then(function (data) {
        if (data.status === 'gone') { window.location.href = '/index.php'; return; }
        if (data.card) { open(card, data.card); }
        updateHud(data);

        if (data.outcome === 'match') {
          data.positions.forEach(function (pos) {
            var matched = cardAt(pos);
            matched.classList.add('is-matched');
            matched.setAttribute('aria-disabled', 'true');
            label(matched, 'card.label_matched', data.card.title);
          });
          showFact(data.card);
          announcer.textContent = say('play.say_match', { title: data.card.title, fact: data.card.fact });
          busy = false;
        } else if (data.outcome === 'miss') {
          var pair = data.positions.map(cardAt);
          pair.forEach(function (missed) { missed.classList.add('is-miss'); });
          announcer.textContent = say(data.status === 'lost' ? 'play.say_last_error' : 'play.say_miss');
          setTimeout(function () { pair.forEach(close); busy = false; }, 1200);
        } else {
          busy = false;
        }
        if (data.status !== 'playing') { finish(); }
      }).catch(function () {
        announcer.textContent = say('play.error_network');
        busy = false;
      });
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

  // ---- bonus question on the result screen ---------------------------------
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
    });
  }

  // ---- inactivity reset ------------------------------------------------------
  var idleSeconds = parseInt(document.body.dataset.idle || '0', 10);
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
