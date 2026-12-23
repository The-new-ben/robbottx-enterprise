/* RobbottX catalog: Elin's face slider, the films, open the 3D model on request, filter the parts list as you type. */
(function () {
  'use strict';

  document.documentElement.classList.add('rbtx-js-on');

  /* Elin's face over her mechanics. data-open is where a part page opens her to; without it she stays whole until dragged. */
  var stage = document.querySelector('[data-stage=main]');
  var knob = stage && stage.querySelector('[data-cut]');
  if (knob) {
    var open = Number(knob.getAttribute('data-open')) || 0;
    var moving = open > 0 && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var cut = function (value) {
      stage.style.setProperty('--cut', value + '%');
    };
    var stop = function () {
      moving = false;
    };
    knob.disabled = false;
    cut(knob.value);
    knob.addEventListener('pointerdown', stop);
    knob.addEventListener('input', function () {
      stop();
      cut(knob.value);
    });
    if (moving) {
      var start = null;
      var step = function (now) {
        if (!moving) {
          return;
        }
        start = start === null ? now : start;
        var k = Math.min(1, (now - start) / 1300);
        var value = 4 + (open - 4) * (1 - Math.pow(1 - k, 3));
        cut(value);
        knob.value = String(value);
        if (k < 1) {
          window.requestAnimationFrame(step);
        }
      };
      window.requestAnimationFrame(step);
    }
  }

  document.querySelectorAll('[data-rbtx-viewer]').forEach(function (box) {
    var button = box.querySelector('[data-rbtx-open]');
    if (!button) {
      return;
    }
    button.addEventListener('click', function () {
      button.disabled = true;
      button.textContent = 'Loading the 3D model';
      import(box.getAttribute('data-module')).then(function (mod) {
        mod.mount(box);
      }).catch(function () {
        button.disabled = false;
        button.textContent = 'The 3D model could not load. Try again';
      });
    });
  });

  var filter = document.querySelector('[data-rbtx-filter]');
  var rows = document.querySelector('[data-rbtx-rows]');
  var count = document.querySelector('[data-rbtx-count]');
  if (filter && rows) {
    var all = Array.prototype.slice.call(rows.querySelectorAll('tbody tr'));
    var total = all.length;
    var squash = function (value) {
      return String(value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
    };
    filter.addEventListener('input', function () {
      var needle = squash(filter.value);
      var shown = 0;
      all.forEach(function (row) {
        var hit = !needle || squash(row.getAttribute('data-hay')).indexOf(needle) !== -1;
        row.hidden = !hit;
        if (hit) {
          shown += 1;
        }
      });
      if (count) {
        count.textContent = shown + ' of ' + total + ' part numbers. Tree IDs link to the line on the head page.';
      }
    });
  }

  /* The films. In view they run silent and in a loop, unless the reader asked for less motion or less data; one press
     starts them with sound, and each moment under a wide film is a place to start from. ?t=21 opens a film at 21 seconds. */
  var calm = (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) || (navigator.connection && navigator.connection.saveData);
  var films = [];
  document.querySelectorAll('[data-film]').forEach(function (block) {
    var video = block.querySelector('video');
    var play = block.querySelector('.rbtx-film-play');
    var hold = block.querySelector('.rbtx-film-hold');
    var cues = Array.prototype.slice.call(block.querySelectorAll('[data-at]'));
    var preview = block.hasAttribute('data-preview') && !calm;
    var held = false;
    var seen = false;
    if (!video || !play || !hold) {
      return;
    }
    video.controls = false;
    video.loop = preview;
    hold.hidden = !preview;
    var run = function () {
      var p = video.play();
      if (p && p.catch) {
        p.catch(function () {});
      }
    };
    var silent = function () {
      if (!preview || block.classList.contains('is-live')) {
        return;
      }
      if (seen && !held) {
        video.muted = true;
        run();
      } else {
        video.pause();
      }
    };
    var live = function (at) {
      films.forEach(function (other) {
        if (other !== video) {
          other.pause();
        }
      });
      block.classList.add('is-live');
      video.loop = false;
      video.controls = true;
      video.muted = false;
      video.currentTime = at;
      run();
      video.focus({ preventScroll: true });
    };
    var mark = function () {
      var now = video.currentTime;
      cues.forEach(function (cue, i) {
        var from = Number(cue.getAttribute('data-at'));
        var to = cues[i + 1] ? Number(cues[i + 1].getAttribute('data-at')) : (video.duration || from + 1);
        cue.style.setProperty('--p', String(Math.max(0, Math.min(1, (now - from) / (to - from)))));
        if (now >= from && now < to && !(now === 0 && video.paused)) {
          cue.setAttribute('aria-current', 'true');
        } else {
          cue.removeAttribute('aria-current');
        }
      });
    };
    films.push(video);
    play.addEventListener('click', function () {
      live(0);
    });
    hold.addEventListener('click', function () {
      held = !held;
      hold.setAttribute('aria-pressed', String(held));
      hold.setAttribute('aria-label', held ? 'Play the film without sound' : 'Pause the film');
      silent();
    });
    video.addEventListener('ended', function () {
      if (video.loop) {
        return;
      }
      block.classList.remove('is-live');
      video.controls = false;
      play.textContent = 'Watch again';
      play.focus({ preventScroll: true });
    });
    if (cues.length) {
      video.addEventListener('timeupdate', mark);
      cues.forEach(function (cue) {
        cue.addEventListener('click', function () {
          live(Number(cue.getAttribute('data-at')));
        });
      });
    }
    if (cues.length) {
      document.querySelectorAll('[data-scene]').forEach(function (scene) {
        scene.addEventListener('click', function (event) {
          event.preventDefault();
          block.scrollIntoView({ block: 'start' });
          live(Number(scene.getAttribute('data-scene')));
        });
      });
    }
    if (preview && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        seen = entries[entries.length - 1].isIntersecting;
        silent();
      }, { threshold: 0.35 }).observe(video);
    }
    var asked = cues.length ? /[?&]t=(\d{1,3})(?:&|$)/.exec(window.location.search) : null;
    if (asked) {
      video.addEventListener('loadedmetadata', function () {
        video.currentTime = Math.min(Number(asked[1]), Math.max(0, video.duration - 1));
      }, { once: true });
      video.preload = 'metadata';
      block.scrollIntoView({ block: 'center' });
    }
  });
}());
