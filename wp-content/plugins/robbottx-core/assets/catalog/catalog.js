/* RobbottX catalog: Elin's face slider, open the 3D model on request, filter the parts list as you type. */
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
}());
