/* RobbottX, pages of robots that are on sale: the figure whose joints move, and the calculators around it.
   The figure is worked out from the maker's own robot file: the place, axis, range and limits of every joint and the mass
   that hangs on it. The shells drawn around the joints are simplified. Each block works without this file as plain text. */
(function () {
  'use strict';

  var root = typeof window === 'undefined' ? globalThis : window;
  var RAD = Math.PI / 180;
  var G = 9.81;
  var f = function (x, d) {
    return Number(x).toLocaleString('en-US', { maximumFractionDigits: d === undefined ? 0 : d });
  };
  var usd = function (x) {
    return '$' + f(Math.round(x));
  };
  var add = function (a, b) {
    return [a[0] + b[0], a[1] + b[1], a[2] + b[2]];
  };
  var dot = function (a, b) {
    return a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
  };
  var mv = function (m, v) {
    return [dot(m[0], v), dot(m[1], v), dot(m[2], v)];
  };
  var mm = function (a, b) {
    return a.map(function (r) {
      return [0, 1, 2].map(function (j) {
        return r[0] * b[0][j] + r[1] * b[1][j] + r[2] * b[2][j];
      });
    });
  };
  var turn = function (a, q) {
    var c = Math.cos(q);
    var s = Math.sin(q);
    return a[0] ? [[1, 0, 0], [0, c, -s], [0, s, c]] : a[1] ? [[c, 0, s], [0, 1, 0], [-s, 0, c]] : [[c, -s, 0], [s, c, 0], [0, 0, 1]];
  };
  var ID = [[1, 0, 0], [0, 1, 0], [0, 0, 1]];

  /* Where every body of the robot is for the joint angles q (degrees, by joint name; q.lean tips the hips forward). */
  function place(rig, q) {
    var at = [];
    at.base = { R: q.lean ? turn([0, 1, 0], q.lean * RAD) : ID, o: [0, 0, 0] };
    rig.joints.forEach(function (j) {
      var P = j.p < 0 ? at.base : at[j.p];
      var S = j.r ? mm(P.R, j.r) : P.R;
      at.push({ S: S, R: mm(S, turn(j.a, (q[j.n] || 0) * RAD)), o: add(P.o, mv(P.R, j.t)) });
    });
    return at;
  }
  var under = function (rig, i, top) {
    while (i > top) {
      i = rig.joints[i].p;
    }
    return i === top;
  };
  /* Mass past a joint, and the torque that holds it still against gravity, with a load in each hand (kg). */
  function hold(rig, at, i, load) {
    var J = rig.joints[i];
    var ax = mv(at[i].S, J.a);
    var kg = 0;
    var nm = 0;
    var pull = function (m, p) {
      var r = [p[0] - at[i].o[0], p[1] - at[i].o[1], p[2] - at[i].o[2]];
      kg += m;
      nm += dot(ax, [-r[1] * m * G, r[0] * m * G, 0]);
    };
    rig.joints.forEach(function (b, k) {
      if (!under(rig, k, i)) {
        return;
      }
      pull(b.m, add(at[k].o, mv(at[k].R, b.c)));
      if (load && rig.hands.indexOf(b.n) !== -1) {
        pull(load, add(at[k].o, mv(at[k].R, rig.grip)));
      }
    });
    return { kg: kg, nm: Math.abs(nm) };
  }

  /* The whole robot on its feet: mass, centre of mass, which feet touch the floor, and whether that centre is over them. */
  function stance(rig, at, load) {
    var kg = 0;
    var c = [0, 0, 0];
    var put = function (m, p) {
      kg += m;
      c = add(c, [p[0] * m, p[1] * m, p[2] * m]);
    };
    put(rig.base.m, mv(at.base.R, rig.base.c));
    rig.joints.forEach(function (b, k) {
      put(b.m, add(at[k].o, mv(at[k].R, b.c)));
      if (load && rig.hands.indexOf(b.n) !== -1) {
        put(load, add(at[k].o, mv(at[k].R, rig.grip)));
      }
    });
    c = [c[0] / kg, c[1] / kg, c[2] / kg];
    var P = rig.sole.map(function (s) {
      return { b: s[0], p: add(at[s[0]].o, mv(at[s[0]].R, s[1])) };
    });
    var floor = Math.min.apply(null, P.map(function (x) {
      return x.p[2];
    }));
    var on = P.filter(function (x) {
      return x.p[2] - floor < 0.012;
    });
    var feet = {};
    on.forEach(function (x) {
      feet[x.b] = (feet[x.b] || []).concat([x.p]);
    });
    var area = on.length > 2 ? hull(on.map(function (x) {
      return [x.p[0], x.p[1]];
    })) : [];
    var gap = Infinity;
    var side = '';
    area.forEach(function (a, i) {
      var b = area[(i + 1) % area.length];
      var n = Math.hypot(b[0] - a[0], b[1] - a[1]);
      if (n < 1e-6) {
        return;
      }
      var d = ((b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0])) / n;
      if (d < gap) {
        gap = d;
        side = Math.abs(b[1] - a[1]) > Math.abs(b[0] - a[0]) ? (b[1] > a[1] ? 'forwards' : 'backwards') : 'sideways';
      }
    });
    return { kg: kg, com: c, floor: floor, feet: feet, up: area.length > 2 && gap > 0, gap: area.length > 2 ? gap : 0, side: side || 'over' };
  }
  /* What a joint has to hold. An arm holds what hangs on it; the leg of a standing robot holds its share of the body. */
  function strain(rig, at, i, load) {
    var foot = -1;
    rig.sole.forEach(function (s) {
      if (under(rig, s[0], i)) {
        foot = s[0];
      }
    });
    var S = foot < 0 ? null : stance(rig, at, load);
    if (!S || !S.feet[foot]) {
      return hold(rig, at, i, load);
    }
    var n = Object.keys(S.feet).length;
    var F = (S.kg * G) / n;
    var y = S.feet[foot].reduce(function (t, p) {
      return t + p[1] / S.feet[foot].length;
    }, 0);
    var ax = mv(at[i].S, rig.joints[i].a);
    var o = at[i].o;
    var nm = 0;
    var push = function (f, p) {
      nm += ax[0] * (p[1] - o[1]) * f - ax[1] * (p[0] - o[0]) * f;
    };
    push(F, [S.com[0], n > 1 ? y : S.com[1]]);
    rig.joints.forEach(function (b, k) {
      if (under(rig, k, i)) {
        push(-b.m * G, add(at[k].o, mv(at[k].R, b.c)));
      }
    });
    return { kg: S.kg / n, nm: Math.abs(nm), stands: true };
  }

  function hull(P) {
    P = P.slice().sort(function (a, b) {
      return a[0] - b[0] || a[1] - b[1];
    });
    var half = function (L) {
      var h = [];
      L.forEach(function (p) {
        while (h.length > 1 && (h[h.length - 1][0] - h[h.length - 2][0]) * (p[1] - h[h.length - 2][1]) - (h[h.length - 1][1] - h[h.length - 2][1]) * (p[0] - h[h.length - 2][0]) <= 0) {
          h.pop();
        }
        h.push(p);
      });
      h.pop();
      return h;
    };
    return half(P).concat(half(P.reverse()));
  }
  var RING = [];
  for (var k = 0; k < 24; k += 1) {
    RING.push([Math.cos(k * 15 * RAD), Math.sin(k * 15 * RAD)]);
  }
  var path = function (P) {
    return 'M' + P.map(function (p) {
      return p[0].toFixed(1) + ' ' + p[1].toFixed(1);
    }).join('L') + 'Z';
  };

  /* One drawing: rig, angles, camera (yaw and pitch in degrees), scale in pixels per metre. Returns shapes from back to front. */
  function draw(rig, q, cam) {
    var at = place(rig, q);
    var A = cam.yaw * RAD;
    var E = cam.pitch * RAD;
    var c = [Math.cos(E) * Math.cos(A), Math.cos(E) * Math.sin(A), Math.sin(E)];
    var r = [-Math.sin(A), Math.cos(A), 0];
    var u = [-Math.sin(E) * Math.cos(A), -Math.sin(E) * Math.sin(A), Math.cos(E)];
    var floor = 0;
    var B = function (b) {
      return b < 0 ? at.base : at[b];
    };
    var world = function (b, v) {
      return add(B(b).o, mv(B(b).R, v));
    };
    rig.sole.forEach(function (s) {
      floor = Math.min(floor, world(s[0], s[1])[2]);
    });
    var flat = function (p) {
      p = [p[0], p[1], p[2] - floor];
      return [cam.x + dot(p, r) * cam.s, cam.y - dot(p, u) * cam.s, dot(p, c)];
    };
    var out = rig.skin.map(function (s) {
      var pts = [];
      var deep = 0;
      var o = { k: s.k, j: s.j, d: '' };
      if (s.k === 'drum') {
        var ax = mv(B(s.b).R, s.a);
        var e1 = Math.abs(ax[2]) < 0.9 ? [-ax[1], ax[0], 0] : [1, 0, 0];
        var n = Math.hypot(e1[0], e1[1], e1[2]);
        e1 = [e1[0] / n, e1[1] / n, e1[2] / n];
        var e2 = [ax[1] * e1[2] - ax[2] * e1[1], ax[2] * e1[0] - ax[0] * e1[2], ax[0] * e1[1] - ax[1] * e1[0]];
        var mid = world(s.b, s.c);
        var side = dot(ax, c) >= 0 ? 1 : -1;
        var ring = function (h, w) {
          return RING.map(function (t) {
            return flat([0, 1, 2].map(function (i) {
              return mid[i] + ax[i] * h + (e1[i] * t[0] + e2[i] * t[1]) * w;
            }));
          });
        };
        pts = ring(s.h / 2, s.r).concat(ring(-s.h / 2, s.r));
        deep = flat(mid)[2];
        o.cap = Math.abs(dot(ax, c)) > 0.12 ? path(ring((side * s.h) / 2, s.r * 0.86)) : '';
        o.pin = Math.abs(dot(ax, c)) > 0.12 ? path(ring((side * s.h) / 2, s.r * 0.34)) : '';
        o.at = flat(mid);
      } else {
        var C = s.s.map(function (v) {
          var p = flat(world(s.b, v));
          RING.forEach(function (t) {
            pts.push([p[0] + t[0] * v[3] * cam.s, p[1] + t[1] * v[3] * cam.s]);
          });
          deep += p[2] / s.s.length;
          return p;
        });
        if (s.f && dot(mv(B(s.b).R, s.f), c) < 0.1) {
          return null;
        }
        var a = C[0];
        var z = C[C.length - 1];
        var w = Math.max.apply(null, s.s.map(function (v) {
          return v[3];
        })) * cam.s;
        var L = Math.hypot(z[0] - a[0], z[1] - a[1]);
        var nx = L > 4 ? -(z[1] - a[1]) / L : -0.8;
        var ny = L > 4 ? (z[0] - a[0]) / L : -0.6;
        if (nx + ny > 0) {
          nx = -nx;
          ny = -ny;
        }
        var mx = (a[0] + z[0]) / 2;
        var my = (a[1] + z[1]) / 2;
        o.g = [mx + nx * w, my + ny * w, mx - nx * w, my - ny * w];
      }
      o.z = deep + (s.z || 0);
      o.d = path(hull(pts));
      return o;
    }).filter(Boolean).sort(function (a, b) {
      return a.z - b.z;
    });
    var hand = rig.hands.map(function (n) {
      for (var i = 0; i < rig.joints.length; i += 1) {
        if (rig.joints[i].n === n) {
          return world(i, rig.grip)[2] - floor;
        }
      }
      return 0;
    });
    return { shapes: out, at: at, hand: hand, flat: flat, floor: floor };
  }

  /* The drawing as markup. `id` keeps gradients of two figures on one page apart; `hot` is the joint in use. */
  function markup(D, id, hot, off) {
    var defs = '';
    var body = '';
    D.shapes.forEach(function (s, i) {
      if (s.k === 'drum') {
        var cls = 'jt' + (s.j === hot ? ' is-hot' : '') + (off && off.indexOf(s.j) !== -1 ? ' is-off' : '');
        body += '<g class="' + cls + '"' + (s.j ? ' data-j="' + s.j + '"' : '') + '><path class="a" d="' + s.d + '"/>' + (s.cap ? '<path class="b" d="' + s.cap + '"/><path class="c" d="' + s.pin + '"/>' : '') + '</g>';
        return;
      }
      if (s.k === 'white' || s.k === 'dark') {
        defs += '<linearGradient id="' + id + i + '" href="#' + id + s.k + '" gradientUnits="userSpaceOnUse" x1="' + s.g[0].toFixed(1) + '" y1="' + s.g[1].toFixed(1) + '" x2="' + s.g[2].toFixed(1) + '" y2="' + s.g[3].toFixed(1) + '"/>';
        body += '<path class="' + s.k + '" fill="url(#' + id + i + ')" d="' + s.d + '"/>';
        return;
      }
      body += '<path class="' + s.k + '" d="' + s.d + '"/>';
    });
    return '<defs><linearGradient id="' + id + 'white"><stop offset="0" stop-color="#fff"/><stop offset=".45" stop-color="#F1F4F4"/><stop offset=".8" stop-color="#C3CCD0"/><stop offset="1" stop-color="#9FABB1"/></linearGradient><linearGradient id="' + id + 'dark"><stop offset="0" stop-color="#6B7780"/><stop offset=".5" stop-color="#39434B"/><stop offset="1" stop-color="#1E252A"/></linearGradient>' + defs + '</defs>' + body;
  }

  /* ---- the sums behind each block, without the page ---- */

  /* Price at the door. Duty on goods and shipping, tax on goods, shipping and duty; fees come last. */
  function landed(o) {
    var packs = o.packs * o.pack;
    var duty = ((o.robot + packs + o.ship) * o.duty) / 100;
    var tax = ((o.robot + packs + o.ship + duty) * o.tax) / 100;
    return { robot: o.robot, ship: o.ship + o.fees, duty: duty, tax: tax, packs: packs, total: o.robot + packs + o.ship + duty + tax + o.fees };
  }

  /* Renting against owning over some years, and the number of days a year at which both cost the same. */
  function rent(o) {
    var own = o.robot + (o.robot * o.care * o.years) / 100;
    return { rent: o.days * o.years * o.rate, own: own, even: o.rate > 0 ? own / (o.years * o.rate) : Infinity };
  }

  /* How hard the arm works with `kg` in its fist: for each named pose, the joint that is nearest to its limit. */
  var REACH = [
    ['Arm straight ahead', { shoulder_pitch: -90, elbow: 90 }],
    ['Elbow bent, load in front', { shoulder_pitch: 0, elbow: 0 }],
    ['Arm hanging down', { shoulder_pitch: 0, elbow: 90 }]
  ];
  function lift(rig, kg, skip) {
    return REACH.map(function (p) {
      var q = {};
      Object.keys(p[1]).forEach(function (n) {
        q['left_' + n] = p[1][n];
      });
      var at = place(rig, q);
      var worst = ['', 0, 0];
      rig.joints.forEach(function (j, i) {
        if (/^left_(shoulder|elbow|wrist)/.test(j.n) && skip.indexOf(j.n) === -1) {
          var nm = hold(rig, at, i, kg).nm;
          if (nm / j.nm > worst[2]) {
            worst = [j.n, nm, nm / j.nm];
          }
        }
      });
      return [p[0]].concat(worst);
    });
  }

  /* The first rule that fits what was ticked: [any of these, none of these, name, price, reason, column].
     A list inside the first list means all of them together. The last rule fits everything. */
  function choose(n, rules) {
    return rules.filter(function (r) {
      return (!r[0].length || r[0].some(function (k) {
        return Array.isArray(k) ? k.every(function (x) {
          return n[x];
        }) : n[k];
      })) && !r[1].some(function (k) {
        return n[k];
      });
    })[0].slice(2);
  }

  /* Packs needed so the robot never waits for a charge, and what each pack does through the day (minutes). */
  function packs(o) {
    var need = Math.round(o.hours * 60);
    var legs = Math.ceil(need / o.run - 1e-9);
    for (var n = 1; n <= legs; n += 1) {
      var free = [];
      var plug = [];
      var rows = [];
      var t = 0;
      var ok = true;
      var i;
      for (i = 0; i < n; i += 1) {
        free.push(0);
        rows.push([]);
      }
      for (i = 0; i < o.chargers; i += 1) {
        plug.push(0);
      }
      for (var k = 0; k < legs; k += 1) {
        var who = free.indexOf(Math.min.apply(null, free));
        if (free[who] > t + 1e-9) {
          ok = false;
          break;
        }
        var end = t + Math.min(o.run, need - k * o.run);
        rows[who].push(['run', t, end]);
        if (k < legs - 1) {
          var c = plug.indexOf(Math.min.apply(null, plug));
          var from = Math.max(end + o.swap, plug[c]);
          plug[c] = from + o.charge;
          free[who] = plug[c];
          rows[who].push(['charge', from, plug[c]]);
        }
        t = end + o.swap;
      }
      if (ok) {
        return { n: n, swaps: legs - 1, end: t - o.swap, rows: rows, kwh: (need / o.run) * o.wh / 1000 };
      }
    }
    return { n: legs, swaps: legs - 1, end: 0, rows: [], kwh: 0 };
  }

  /* One number, several faults: each fault is one bit. */
  function decode(text, bits) {
    var t = String(text).trim().toLowerCase().replace(/[\s_,]/g, '');
    var hex = /^0x[0-9a-f]+$/.test(t) || (/^[0-9a-f]+$/.test(t) && /[a-f]/.test(t));
    if (!hex && !/^\d+$/.test(t)) {
      return null;
    }
    var n = hex ? parseInt(t.replace(/^0x/, ''), 16) : parseInt(t, 10);
    if (!(n <= 0xffffffff)) {
      return null;
    }
    var out = [];
    for (var b = 0; b < 32; b += 1) {
      if (Math.floor(n / Math.pow(2, b)) % 2) {
        var hit = bits.filter(function (x) {
          return x[0] === b;
        })[0];
        out.push(['0x' + Math.pow(2, b).toString(16).toUpperCase(), hit ? hit[1] : 'Not in Unitree\'s list']);
      }
    }
    return out;
  }

  /* A row of gestures: total time, and the program that plays it. A held pose is let go (99) before the next one. */
  function routine(ids, list, robot) {
    var low = (robot || 'R1').toLowerCase();
    var client = low.toUpperCase() + 'ArmActionClient';
    var secs = 0;
    var steps = [];
    ids.forEach(function (id, i) {
      var g = list.filter(function (x) {
        return x[0] === id;
      })[0];
      if (!g) {
        return;
      }
      secs = secs === null || g[2] === null ? null : secs + g[2];
      steps.push([g[0], g[1]]);
      if (g[3] && ids[i + 1] !== id) {
        steps.push([99, 'Let the arms down']);
      }
    });
    var code = (low === 'g1' ? '#include "unitree/robot/g1/arm/g1_arm_action_client.hpp"\nusing namespace unitree::robot;\nusing namespace unitree::robot::g1;\n\n' : '// ' + client + ' comes from\n// ' + low + '_arm_action_example.cpp\n') + 'ChannelFactory::Instance()->Init(0, "eth0");\nauto client = \n    std::make_shared<' + client + '>();\nclient->Init();\nclient->SetTimeout(10.f);\n' + (steps.length ? steps.map(function (s) {
      return 'client->ExecuteAction(' + s[0] + ');' + (s[0] < 100 && s[0] > 9 ? '  ' : '   ') + '// ' + s[1].toLowerCase();
    }).join('\n') : '// tap a gesture');
    return { secs: secs === null ? null : Math.round(secs * 10) / 10, steps: steps, code: code };
  }

  /* A steady walk seen from above: where the robot is after each tenth of a second (metres, degrees). */
  function walk(o) {
    var x = 0;
    var y = 0;
    var a = 0;
    var P = [[0, 0]];
    var dt = 0.05;
    var n = Math.round(o.secs / dt);
    for (var i = 0; i < n; i += 1) {
      var h = (a + (o.w * dt) / 2) * RAD;
      x += (o.vx * Math.cos(h) - o.vy * Math.sin(h)) * dt;
      y += (o.vx * Math.sin(h) + o.vy * Math.cos(h)) * dt;
      a += o.w * dt;
      P.push([x, y]);
    }
    return { path: P, x: x, y: y, turn: a, far: Math.hypot(x, y), long: Math.hypot(o.vx, o.vy) * o.secs };
  }
  function walkCode(o, lang, robot) {
    var low = (robot || 'R1').toLowerCase();
    var n = function (v) {
      return (Math.round(v * 1000) / 1000).toFixed(v % 1 ? 3 : 1).replace(/(\.\d*?[1-9])0+$/, '$1');
    };
    var a = [n(o.vx), n(o.vy), n(o.w * RAD)];
    return lang === 'cpp'
      ? '#include <unitree/robot/' + low + '/loco/' + low + '_loco_client.hpp>\n\nint main() {\n  // the network port the robot is on\n  unitree::robot::ChannelFactory::Instance()->Init(0, "eth0");\n\n  unitree::robot::' + low + '::LocoClient client;\n  client.Init();\n  client.SetTimeout(10.f);\n\n  // forward m/s, left m/s, turn rad/s, seconds\n  client.SetVelocity(' + a.map(function (v) {
        return v + 'f';
      }).join(', ') + ', ' + o.secs + '.f);\n}'
      : 'from unitree_sdk2py.core.channel import ChannelFactoryInitialize\nfrom unitree_sdk2py.' + low + '.loco.' + low + '_loco_client import LocoClient\n\nChannelFactoryInitialize(0, "eth0")  # the network port the robot is on\n\nrobot = LocoClient()\nrobot.SetTimeout(10.0)\nrobot.Init()\n\n# forward m/s, left m/s, turn rad/s, seconds\nrobot.SetVelocity(' + a.join(', ') + ', ' + o.secs + ')';
  }
  /* What a sum buys: the price that is left once the extras are paid, every model at or under it, and the next step up. */
  function spend(list, sum, extra) {
    var most = sum / (1 + extra / 100);
    var L = list.filter(function (r) {
      return r.price !== null;
    }).sort(function (a, b) {
      return a.price - b.price;
    });
    var over = L.filter(function (r) {
      return r.price > most;
    })[0] || null;
    return { most: most, can: L.map(function (r) {
      return [r, r.price <= most];
    }), next: over, short: over ? Math.ceil(over.price * (1 + extra / 100) - sum) : 0 };
  }
  /* Models with a figure for `key`, best first: the lowest price or weight, the highest of everything else. */
  function rank(line, key) {
    var low = key === 'price' || key === 'kg';
    return line.filter(function (r) {
      return r[key] !== null;
    }).map(function (r, i) {
      return [r, i];
    }).sort(function (a, b) {
      return (low ? a[0][key] - b[0][key] : b[0][key] - a[0][key]) || a[1] - b[1];
    }).map(function (x) {
      return x[0];
    });
  }
  /* Where the top of a robot of `h` cm comes on a person of `you` cm. */
  function reaches(h, you) {
    var r = h / you;
    return r >= 1.02 ? 'above your head' : r > 0.97 ? 'level with the top of your head' : r > 0.9 ? 'level with your eyes' : r > 0.84 ? 'level with your chin' : r > 0.78 ? 'level with your shoulders' : r > 0.68 ? 'level with your chest' : r > 0.6 ? 'level with your elbows' : 'level with your waist';
  }

  var api = { place: place, hold: hold, stance: stance, strain: strain, draw: draw, markup: markup, landed: landed, choose: choose, rent: rent, lift: lift, packs: packs, decode: decode, routine: routine, walk: walk, walkCode: walkCode, reaches: reaches, spend: spend, rank: rank };
  root.RobbottXFigure = api;
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  }
  if (typeof document === 'undefined') {
    return;
  }
  /* An adult standing, 1000 units tall, for the scale drawing. */
  var FIGURE = 'M0-1000C13-1000 28-998 38-992C48-986 54-973 57-962C60-951 59-937 58-925C57-913 54-900 50-890C46-880 36-871 33-864C30-857 30-851 31-846C32-841 31-837 40-832C49-827 72-821 84-816C96-811 106-810 114-803C122-796 127-787 131-772C135-757 135-735 137-715C139-695 140-671 142-650C144-629 146-610 149-590C152-570 155-549 157-530C159-511 159-493 161-478C163-463 168-452 169-440C170-428 169-414 167-405C165-396 158-386 155-386C152-386 148-393 146-402C144-411 144-427 143-440C142-453 140-465 138-482C136-499 132-520 128-540C124-560 120-580 117-600C114-620 111-641 108-660C105-679 101-712 101-712C101-712 98-677 96-660C94-643 88-629 86-612C84-595 85-577 87-560C89-543 95-528 97-510C99-492 101-473 101-450C101-427 98-396 95-370C92-344 83-318 81-295C79-272 84-259 82-235C80-211 76-178 72-150C68-122 58-84 56-65C54-46 57-44 60-36C63-28 74-21 76-15C78-9 72 0 72 0C72 0 30 0 30 0C30 0 24-10 24-20C24-30 27-38 27-60C27-82 27-122 26-150C25-178 24-207 23-230C22-253 23-265 21-290C19-315 16-352 13-380C10-408 3-458 3-458C3-458-3-458-3-458C-3-458-10-408-13-380C-16-352-19-315-21-290C-23-265-22-253-23-230C-24-207-25-178-26-150C-27-122-27-82-27-60C-27-38-24-30-24-20C-24-10-30 0-30 0C-30 0-72 0-72 0C-72 0-78-9-76-15C-74-21-63-28-60-36C-57-44-54-46-56-65C-58-84-68-122-72-150C-76-178-80-211-82-235C-84-259-79-272-81-295C-83-318-92-344-95-370C-98-396-101-427-101-450C-101-473-99-492-97-510C-95-528-89-543-87-560C-85-577-84-595-86-612C-88-629-94-643-96-660C-98-677-101-712-101-712C-101-712-105-679-108-660C-111-641-114-620-117-600C-120-580-124-560-128-540C-132-520-136-499-138-482C-140-465-142-453-143-440C-144-427-144-411-146-402C-148-393-152-386-155-386C-158-386-165-396-167-405C-169-414-170-428-169-440C-168-452-163-463-161-478C-159-493-159-511-157-530C-155-549-152-570-149-590C-146-610-144-629-142-650C-140-671-139-695-137-715C-135-735-135-757-131-772C-127-787-122-796-114-803C-106-810-96-811-84-816C-72-821-49-827-40-832C-31-837-32-841-31-846C-30-851-30-857-33-864C-36-871-46-880-50-890C-54-900-57-913-58-925C-59-937-60-951-57-962C-54-973-48-986-38-992C-28-998-13-1000 0-1000Z';
  var page = document.querySelector('[data-rbtx-real]');
  var raw = page && page.querySelector('[data-rbtx-real-data]');
  if (!raw) {
    return;
  }
  var D = JSON.parse(raw.textContent);
  var esc = function (t) {
    return String(t).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  };
  var each = function (box, sel, fn) {
    Array.prototype.forEach.call(box.querySelectorAll(sel), fn);
  };
  var say = function (box, id, text) {
    each(box, '[data-o="' + id + '"]', function (el) {
      el.textContent = text;
    });
  };
  var press = function (box, sel, on) {
    each(box, sel, function (b) {
      b.setAttribute('aria-pressed', b === on ? 'true' : 'false');
    });
  };
  var num = function (box, id) {
    return Number(box.querySelector('[data-i="' + id + '"]').value);
  };
  var show = function (box, id, text) {
    box.querySelector('[data-v="' + id + '"]').textContent = text;
  };
  var block = function (sel, fn) {
    var box = page.querySelector(sel);
    if (box) {
      box.classList.add('is-on');
      fn(box);
    }
  };
  var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* films load only when the reader asks for them */
  each(page, '[data-yt]', function (f0) {
    f0.addEventListener('click', function (e) {
      var a = e.target.closest('a');
      if (!a || !f0.contains(a)) {
        return;
      }
      e.preventDefault();
      var i = document.createElement('iframe');
      i.src = 'https://www.youtube-nocookie.com/embed/' + f0.getAttribute('data-yt') + '?autoplay=1&rel=0';
      i.title = a.getAttribute('aria-label');
      i.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      i.allowFullscreen = true;
      a.replaceWith(i);
      i.focus();
    });
  });
  each(page, '[data-copy]', function (b) {
    var text = b.textContent;
    b.addEventListener('click', function () {
      var t = b.closest('.is-on').querySelector('[data-o="' + b.getAttribute('data-copy') + '"]').textContent;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(t).then(function () {
          b.textContent = 'Copied';
          setTimeout(function () {
            b.textContent = text;
          }, 1600);
        });
      }
    });
  });

  /* price at the door */
  block('[data-landed]', function (box) {
    var V = D.landed.versions;
    var pick = V[D.landed.at === undefined ? 1 : D.landed.at];
    var go = function () {
      var o = { robot: pick[2], ship: num(box, 'ship'), duty: num(box, 'duty'), tax: num(box, 'tax'), fees: num(box, 'fees'), packs: num(box, 'packs'), pack: D.landed.pack };
      var r = landed(o);
      show(box, 'ship', usd(o.ship));
      show(box, 'duty', f(o.duty, 1) + '%');
      show(box, 'tax', f(o.tax, 1) + '%');
      show(box, 'fees', usd(o.fees));
      show(box, 'packs', f(o.packs));
      say(box, 'total', usd(r.total));
      say(box, 'say', pick[1] + (r.total === r.robot ? ', before anything is added' : ' at your door'));
      say(box, 'robot', usd(r.robot));
      say(box, 'ship2', usd(r.ship));
      say(box, 'duty2', usd(r.duty));
      say(box, 'tax2', usd(r.tax));
      say(box, 'packs2', usd(r.packs));
      var gap = pick[3] - (r.total - r.packs);
      say(box, 'against', !pick[3] ? 'We found no dealer in the United States that lists the ' + pick[1] + '.' : D.landed.dealer + ' asks ' + usd(pick[3]) + ' for the ' + pick[1] + ' before tax and freight, ' + (gap > 0 ? usd(gap) + ' more than this' : gap < 0 ? usd(-gap) + ' less than this' : 'the same as this') + (r.packs ? ' without the batteries.' : '.'));
      box.querySelector('[data-stack]').innerHTML = [['a', r.robot], ['b', r.packs], ['c', r.ship], ['d', r.duty], ['e', r.tax]].map(function (s) {
        return s[1] ? '<i class="is-' + s[0] + '" style="flex:' + s[1] + ' 0 0"></i>' : '';
      }).join('');
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pick]');
      if (b) {
        pick = V.filter(function (v) {
          return v[0] === b.getAttribute('data-pick');
        })[0];
        press(box, '[data-pick]', b);
        go();
      }
    });
    go();
  });

  /* rent or own */
  block('[data-rent]', function (box) {
    var V = D.rent.versions;
    var pick = V[0];
    var go = function () {
      var o = { robot: pick[1], days: num(box, 'days'), rate: num(box, 'rate'), years: num(box, 'years'), care: num(box, 'care') };
      var r = rent(o);
      show(box, 'days', f(o.days));
      show(box, 'rate', usd(o.rate));
      show(box, 'years', f(o.years));
      show(box, 'care', o.care + '%');
      var gap = Math.abs(r.rent - r.own);
      say(box, 'verdict', r.rent < r.own ? 'Rent it' : 'Own it');
      say(box, 'why', usd(gap) + ' cheaper over ' + o.years + (o.years === 1 ? ' year' : ' years'));
      say(box, 'renting', usd(r.rent));
      say(box, 'owning', usd(r.own));
      say(box, 'even', isFinite(r.even) ? (r.even > 365 ? 'never within a year' : f(Math.ceil(r.even)) + ' days a year') : 'never, at no rent');
      var W = 460;
      // the axis ends a little after the point where both cost the same, so the crossing is easy to read
      var end = Math.min(60, Math.max(5, Math.ceil(Math.max(isFinite(r.even) ? r.even * 2.5 : 60, o.days * 1.15) / 5) * 5));
      var top = Math.max(r.own, end * o.rate * o.years, r.rent) * 1.08;
      var X = function (d) {
        return 10 + (d / end) * W;
      };
      var Y = function (v) {
        return 180 - (v / top) * 165;
      };
      var cross = r.even <= end ? '<path class="r" d="M' + X(r.even) + ' ' + Y(r.own) + 'V180"/><circle cx="' + X(r.even) + '" cy="' + Y(r.own) + '" r="6"/><text x="' + Math.max(70, X(r.even) - 10) + '" y="' + (Y(r.own) - 12) + '" text-anchor="end">' + f(Math.ceil(r.even)) + ' days</text>' : '';
      box.querySelector('[data-chart]').innerHTML = '<path class="r" d="M10 180H' + (W + 10) + '"/><path class="own" d="M10 ' + Y(r.own) + 'H' + (W + 10) + '"/><path class="hire" d="M10 180L' + X(end) + ' ' + Y(end * o.rate * o.years) + '"/>' + cross + '<path class="now" d="M' + X(o.days) + ' 180V' + Y(r.rent) + '"/><text x="10" y="198">0</text><text x="' + (W + 10) + '" y="198" text-anchor="end">' + end + ' days a year</text>';
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pick]');
      if (b) {
        pick = V[Number(b.getAttribute('data-pick'))];
        press(box, '[data-pick]', b);
        go();
      }
    });
    go();
  });

  /* what the arm holds */
  block('[data-lift]', function (box) {
    var J = {};
    D.rig.joints.forEach(function (j) {
      J[j.n] = j;
    });
    var go = function () {
      var kg = num(box, 'kg');
      show(box, 'kg', f(kg, 2) + ' kg');
      each(box, '[data-thing]', function (b) {
        b.setAttribute('aria-pressed', Number(b.getAttribute('data-thing')) === kg ? 'true' : 'false');
      });
      var ok = D.lift.filter(function (m) {
        return kg <= m[1];
      })[0];
      say(box, 'verdict', ok ? ok[2] : 'Too heavy');
      say(box, 'why', D.lift.map(function (m) {
        return m[0] + ': about ' + m[1] + ' kg on an arm';
      }).join('. ') + '.');
      box.querySelector('[data-arms]').innerHTML = lift(D.rig, kg, D.rig.joints.filter(function (j) {
        return !j.air;
      }).map(function (j) {
        return j.n;
      })).map(function (r) {
        var share = Math.round(r[3] * 100);
        return '<li><b>' + esc(r[0]) + '</b><span>' + f(r[2], 1) + ' of ' + f(J[r[1]].nm) + ' N\u00B7m at the ' + esc((D.labels[r[1].replace('left_', '')] || r[1]).toLowerCase()) + '</span><i aria-hidden="true"><i class="' + (share > 100 ? 'is-over' : '') + '" style="width:' + Math.min(100, share) + '%"></i></i><em>' + share + '%</em></li>';
      }).join('');
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-thing]');
      if (b) {
        box.querySelector('[data-i="kg"]').value = b.getAttribute('data-thing');
        go();
      }
    });
    go();
  });

  /* one item out of a list, shown in full: hands, machine types */
  each(page, '[data-one]', function (box) {
    box.classList.add('is-on');
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-show]');
      if (b) {
        press(box, '[data-show]', b);
        each(box, '[data-card]', function (c) {
          c.classList.toggle('is-shown', c.getAttribute('data-card') === b.getAttribute('data-show'));
        });
      }
    });
  });

  /* which version */
  block('[data-choose]', function (box) {
    var go = function () {
      var n = {};
      each(box, 'input', function (i) {
        n[i.value] = i.checked;
      });
      var r = choose(n, D.rules);
      say(box, 'pick', r[0]);
      say(box, 'cost', r[1]);
      say(box, 'why', r[2]);
      var col = r[3];
      each(box, '[data-marks] tr', function (tr) {
        tr.classList.toggle('is-on', !!n[tr.getAttribute('data-need')]);
        for (var c = 1; c < tr.children.length; c += 1) {
          tr.children[c].classList.toggle('is-pick', c === col);
        }
      });
    };
    box.addEventListener('change', go);
    go();
  });

  /* the figure */
  block('[data-fig]', function (box) {
    var rig = D.rig;
    var svg = box.querySelector('.rbtx-fig-stage svg');
    var sel = box.querySelector('[data-joint]');
    var ang = box.querySelector('[data-i="angle"]');
    var yaw = box.querySelector('[data-i="turn"]');
    var q = {};
    var air = false;
    var hot = 'left_shoulder_pitch';
    var run = 0;
    var byName = {};
    rig.joints.forEach(function (j, i) {
      byName[j.n] = i;
    });
    var off = rig.joints.filter(function (j) {
      return !j.air;
    }).map(function (j) {
      return j.n;
    });
    var label = function (n) {
      var side = /^(left|right)_/.exec(n);
      var t = D.labels[n.replace(/^(left|right)_/, '')] || n;
      return side ? t.replace(/^(\w+)/, function (w) {
        return (side[1] === 'left' ? 'Left ' : 'Right ') + w.toLowerCase();
      }) : t;
    };
    var list = function () {
      sel.innerHTML = rig.joints.filter(function (j) {
        return !air || j.air;
      }).map(function (j) {
        return '<option value="' + j.n + '">' + esc(label(j.n)) + '</option>';
      }).join('');
      sel.value = hot;
    };
    var paint = function () {
      var o = draw(rig, q, { yaw: Number(yaw.value), pitch: 9, x: 300, y: 608, s: rig.scale || 440 });
      svg.innerHTML = '<path class="floor" d="M40 608H560"/>' + markup(o, 'rf', hot, air ? off : null);
      var J = rig.joints[byName[hot]];
      var load = num(box, 'load');
      var h = strain(rig, o.at, byName[hot], load);
      var S = stance(rig, o.at, load);
      var a = Math.round(q[hot] || 0);
      ang.min = J.lo;
      ang.max = J.hi;
      ang.value = a;
      show(box, 'angle', a + '°');
      show(box, 'load', f(load, 2) + ' kg');
      show(box, 'turn', yaw.value + '°');
      say(box, 'nm', f(h.nm, 1) + ' N·m');
      say(box, 'what', (h.stands ? 'to carry its share of the robot, ' : 'to hold this joint still, ') + f((h.nm / J.nm) * 100) + '% of the limit');
      say(box, 'range', J.lo + '° to ' + J.hi + '°');
      say(box, 'limit', f(J.nm) + ' N·m');
      say(box, 'speed', f(J.v / RAD) + '° a second');
      say(box, 'mass', f(h.kg, 1) + ' kg' + (h.stands ? ', half the robot' : ''));
      say(box, 'reach', f(o.hand[0], 2) + ' m left, ' + f(o.hand[1], 2) + ' m right');
      say(box, 'stands', S.up ? 'stays up' : 'tips ' + (S.side === 'over' ? 'over' : S.side) + ' unless it moves');
      var bar = box.querySelector('[data-bar]');
      bar.style.width = Math.min(100, (h.nm / J.nm) * 100) + '%';
      bar.className = h.nm > J.nm ? 'is-over' : '';
    };
    var to = function (goal, ms) {
      cancelAnimationFrame(run);
      var from = {};
      var keys = {};
      Object.keys(q).concat(Object.keys(goal)).forEach(function (k2) {
        keys[k2] = 1;
        from[k2] = q[k2] || 0;
      });
      var t0 = 0;
      var step = function (t) {
        t0 = t0 || t;
        var u = calm ? 1 : Math.min(1, (t - t0) / ms);
        var e = u * u * (3 - 2 * u);
        Object.keys(keys).forEach(function (k2) {
          q[k2] = from[k2] + ((goal[k2] || 0) - from[k2]) * e;
        });
        paint();
        if (u < 1) {
          run = requestAnimationFrame(step);
        }
      };
      run = requestAnimationFrame(step);
    };
    var posed = function (name) {
      var p = {};
      Object.keys(rig.poses[name]).forEach(function (k2) {
        if (!air || off.indexOf(k2) === -1) {
          p[k2] = rig.poses[name][k2];
        }
      });
      return p;
    };
    var take = function (n) {
      if (byName[n] === undefined || (air && off.indexOf(n) !== -1)) {
        return;
      }
      hot = n;
      sel.value = n;
      paint();
    };
    box.addEventListener('input', function (e) {
      if (e.target === ang) {
        cancelAnimationFrame(run);
        q[hot] = Number(ang.value);
        press(box, '[data-pose]', null);
      }
      paint();
    });
    sel.addEventListener('change', function () {
      take(sel.value);
    });
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) {
        return;
      }
      if (b.hasAttribute('data-pose')) {
        press(box, '[data-pose]', b);
        to(posed(b.getAttribute('data-pose')), 700);
      } else if (b.hasAttribute('data-air')) {
        air = b.getAttribute('data-air') === '1';
        press(box, '[data-air]', b);
        if (air) {
          off.forEach(function (n) {
            q[n] = 0;
          });
          if (off.indexOf(hot) !== -1) {
            hot = 'left_shoulder_pitch';
          }
        }
        list();
        paint();
      } else if (b.hasAttribute('data-reset')) {
        press(box, '[data-pose]', box.querySelector('[data-pose="Stand"]'));
        box.querySelector('[data-i="load"]').value = 0;
        yaw.value = 28;
        to(posed('Stand'), 700);
      }
    });
    var grab = null;
    svg.addEventListener('pointerdown', function (e) {
      var g = e.target.closest('[data-j]');
      grab = { x: e.clientX, yaw: Number(yaw.value), j: g && g.getAttribute('data-j'), moved: false };
    });
    window.addEventListener('pointermove', function (e) {
      if (!grab) {
        return;
      }
      var d = e.clientX - grab.x;
      if (Math.abs(d) > 5) {
        grab.moved = true;
      }
      if (grab.moved) {
        yaw.value = ((((grab.yaw + d * 0.6 + 180) % 360) + 360) % 360) - 180;
        paint();
      }
    });
    window.addEventListener('pointerup', function () {
      if (grab && !grab.moved && grab.j) {
        take(grab.j);
      }
      grab = null;
    });
    window.addEventListener('pointercancel', function () {
      grab = null;
    });
    q = posed('Stand');
    list();
    box.querySelector('.rbtx-fig-stage img').hidden = true;
    svg.removeAttribute('hidden');
    paint();
  });

  /* people, doors and robots to one scale */
  block('[data-size]', function (box) {
    var svg = box.querySelector('svg');
    var pose = 'Stand';
    var other = D.others[0];
    var K = 2.2;
    var Y = 486;
    var man = function (x, h, cls) {
      return '<g class="' + cls + '" transform="translate(' + x + ' ' + Y + ') scale(' + (h * K) / 1000 + ')"><path d="' + FIGURE + '"/></g>';
    };
    var tag = function (x, h, a, b) {
      return '<text x="' + x + '" y="' + (Y - h * K - 26) + '" class="n">' + esc(a) + '</text><text x="' + x + '" y="' + (Y - h * K - 9) + '" class="s">' + esc(b) + '</text>';
    };
    var go = function () {
      var you = num(box, 'me');
      show(box, 'me', you + ' cm');
      var o = draw(D.rig, D.rig.poses[pose], { yaw: 24, pitch: 0, x: 520, y: Y, s: K * 100 });
      var top = Math.max(D.cm, o.hand[0] * 100 + 6);
      var ruler = '';
      for (var c = 0; c <= 200; c += 50) {
        ruler += '<path class="r" d="M30 ' + (Y - c * K) + 'H1130"/><text class="m" x="30" y="' + (Y - c * K - 5) + '">' + (c ? c + ' cm' : '') + '</text>';
      }
      svg.innerHTML = ruler
        + '<path class="door" d="M112 ' + Y + 'V' + (Y - 203 * K) + 'h' + 81 * K + 'V' + Y + '"/><circle class="knob" cx="' + (112 + 74 * K) + '" cy="' + (Y - 102 * K) + '" r="5"/><text class="s" x="201" y="' + (Y - 203 * K + 22) + '">door, 203 cm</text>'
        + man(201, you, 'you') + '<text x="201" y="' + (Y - you * K * 0.6) + '" class="n is-in">You</text>'
        + '<path class="top" d="M640 ' + (Y - 90 * K) + 'h' + 120 * K + 'v9H640z"/><path class="unit" d="M646 ' + (Y - 90 * K + 9) + 'h' + (120 * K - 12) + 'V' + Y + 'H646z"/><path class="unit" d="M' + (640 + 60 * K) + ' ' + (Y - 90 * K + 9) + 'V' + Y + '"/><text class="s" x="' + (640 + 60 * K) + '" y="' + (Y - 90 * K + 40) + '">worktop, 90 cm</text>'
        + man(1030, other[2], 'other') + tag(1030, other[2], other[1], other[2] + ' cm')
        + markup(o, 'rs', '', null) + tag(520, top, D.name, D.cm + ' cm') + '<path class="floor" d="M30 ' + Y + 'H1130"/>';
      say(box, 'size', 'The top of the ' + D.short + ' is ' + reaches(D.cm, you) + '. ' + (pose === 'Stand' ? 'It sees over a 90 cm worktop, but its fists hang at ' + f(o.hand[0] * 100) + ' cm.' : pose === 'Reach up' ? 'With both arms up its fists come to ' + f(o.hand[0] * 100) + ' cm. A wall cupboard usually starts at about 140 cm.' : 'It holds things at ' + f(o.hand[0] * 100) + ' cm, just ' + (o.hand[0] < 0.9 ? 'under' : 'over') + ' a 90 cm worktop.') + ' The ' + other[1] + ' is ' + (other[2] > D.cm ? f(other[2] - D.cm) + ' cm taller.' : f(D.cm - other[2]) + ' cm shorter.'));
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) {
        return;
      }
      if (b.hasAttribute('data-do')) {
        pose = b.getAttribute('data-do');
        press(box, '[data-do]', b);
      } else {
        other = D.others.filter(function (x) {
          return x[0] === b.getAttribute('data-other');
        })[0];
        press(box, '[data-other]', b);
      }
      go();
    });
    svg.removeAttribute('hidden');
    go();
  });

  /* a day on batteries */
  block('[data-batt]', function (box) {
    var go = function () {
      var o = { hours: num(box, 'hours'), run: num(box, 'run'), swap: num(box, 'swap'), chargers: num(box, 'chargers'), charge: D.battery.charge, wh: D.battery.wh };
      var r = packs(o);
      show(box, 'hours', f(o.hours, 1) + ' h');
      show(box, 'run', o.run + ' min');
      show(box, 'swap', o.swap + ' min');
      show(box, 'chargers', f(o.chargers));
      say(box, 'packs', r.n + (r.n === 1 ? ' pack' : ' packs'));
      say(box, 'spend', r.n === 1 ? 'the one in the box is enough' : 'one comes with the robot; ' + usd((r.n - 1) * D.battery.pack) + ' for the other' + (r.n > 2 ? 's' : ''));
      say(box, 'swaps', f(r.swaps));
      say(box, 'rest', f(r.swaps * o.swap) + ' min');
      say(box, 'kwh', 'about ' + f(Math.max(0.1, r.kwh), 1) + ' kWh');
      var more = packs({ hours: o.hours, run: o.run, swap: o.swap, chargers: o.chargers + 1, charge: o.charge, wh: o.wh }).n;
      say(box, 'less', more < r.n ? more + (more === 1 ? ' pack' : ' packs') + ' would do' : 'no difference');
      var full = Math.max(r.end, 1);
      box.querySelector('[data-day]').innerHTML = r.rows.map(function (row, i) {
        return '<div><b>' + (i + 1) + '</b><span>' + row.map(function (s) {
          var a = (s[1] / full) * 100;
          var z = Math.min(100, (s[2] / full) * 100);
          return a < 100 ? '<i class="is-' + s[0] + '" style="left:' + a.toFixed(2) + '%;width:' + (z - a).toFixed(2) + '%"></i>' : '';
        }).join('') + '</span></div>';
      }).join('') + '<p><i class="is-run"></i>in the robot <i class="is-charge"></i>on the charger</p>';
    };
    box.addEventListener('input', go);
    go();
  });

  /* the remote */
  block('[data-remote]', function (box) {
    var pad = box.querySelector('[data-pad]');
    var key = function (n, x, y, w, h, on) {
      return '<g class="key' + (on ? ' is-hot' : '') + '"><rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="' + Math.min(w, h) / (w === h ? 2 : 3) + '"/><text x="' + (x + w / 2) + '" y="' + (y + h / 2 + 5) + '">' + ({ UP: '\u25B2', DOWN: '\u25BC', LEFT: '\u25C0', RIGHT: '\u25B6' }[n] || n) + '</text></g>';
    };
    var go = function (i) {
      var a = D.acts[i];
      var on = a[1].concat([a[2]]);
      var K2 = [['L2', 60, 6, 84, 30], ['L1', 60, 42, 84, 26], ['R2', 336, 6, 84, 30], ['R1', 336, 42, 84, 26], ['UP', 92, 100, 34, 34], ['LEFT', 58, 134, 34, 34], ['RIGHT', 126, 134, 34, 34], ['DOWN', 92, 168, 34, 34], ['SELECT', 178, 104, 58, 26], ['START', 246, 104, 58, 26], ['Y', 355, 98, 36, 36], ['X', 319, 134, 36, 36], ['B', 391, 134, 36, 36], ['A', 355, 170, 36, 36]];
      pad.innerHTML = '<svg viewBox="0 0 480 270" role="img" aria-label="Keys: ' + esc(on.join(' and ')) + '"><path class="case" d="M70 70H410C452 70 470 120 474 176C478 236 456 262 430 262C402 262 392 232 372 216H108C88 232 78 262 50 262C24 262 2 236 6 176C10 120 28 70 70 70Z"/><circle class="stick" cx="186" cy="188" r="24"/><circle class="stick" cx="294" cy="188" r="24"/>' + K2.map(function (k2) {
        return key(k2[0], k2[1], k2[2], k2[3], k2[4], on.indexOf(k2[0]) !== -1);
      }).join('') + '</svg>';
      var word = function (n) {
        return n.length > 2 ? n.charAt(0) + n.slice(1).toLowerCase() : n;
      };
      say(box, 'act', 'Hold ' + a[1].map(word).join(' and ') + ', then press ' + word(a[2]) + '.' + (a[3] ? ' ' + a[3] : ''));
    };
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (b) {
        press(box, '[data-act]', b);
        go(Number(b.getAttribute('data-act')));
      }
    });
    go(1);
  });

  /* gestures in a row */
  block('[data-gest]', function (box) {
    var ids = [27, 25];
    var go = function () {
      var r = routine(ids, D.gestures, D.short);
      say(box, 'secs', r.secs === null ? r.steps.length + ' commands' : f(r.secs, 1) + ' s');
      say(box, 'row', !ids.length ? 'Tap a gesture to begin.' : ids.length + (ids.length === 1 ? ' gesture' : ' gestures') + (r.secs === null ? ', with the arms let down in between' : ', plus the time the arms take to come down'));
      say(box, 'gcode', r.code);
      box.querySelector('[data-list]').innerHTML = r.steps.map(function (s) {
        return '<li' + (s[0] === 99 ? ' class="is-rest"' : '') + '>' + esc(s[1]) + ' <small>' + s[0] + '</small></li>';
      }).join('');
    };
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-g],[data-undo]');
      if (!b) {
        return;
      }
      if (b.hasAttribute('data-undo')) {
        ids.pop();
      } else if (ids.length < 24) {
        ids.push(Number(b.getAttribute('data-g')));
      }
      go();
    });
    go();
  });

  /* a walk from above */
  block('[data-move]', function (box) {
    var lang = 'py';
    var svg = box.querySelector('[data-map]');
    var go = function () {
      var o = { vx: num(box, 'vx'), vy: num(box, 'vy'), w: num(box, 'w'), secs: num(box, 'secs') };
      var r = walk(o);
      show(box, 'vx', f(o.vx, 1) + ' m/s');
      show(box, 'vy', f(o.vy, 1) + ' m/s');
      show(box, 'w', f(o.w) + '°/s');
      show(box, 'secs', o.secs + ' s');
      var X = r.path.map(function (p) {
        return -p[1];
      });
      var Z = r.path.map(function (p) {
        return p[0];
      });
      var lo = [Math.min.apply(null, X), Math.min.apply(null, Z)];
      var hi = [Math.max.apply(null, X), Math.max.apply(null, Z)];
      var k2 = Math.min(400 / Math.max(hi[0] - lo[0], 1.6), 220 / Math.max(hi[1] - lo[1], 1), 130);
      var px = function (p) {
        return [240 + (-p[1] - (lo[0] + hi[0]) / 2) * k2, 150 - (p[0] - (lo[1] + hi[1]) / 2) * k2];
      };
      var grid = '';
      for (var g = -30; g <= 30; g += 1) {
        var c = px([g, -g]);
        if (c[0] > 0 && c[0] < 480) {
          grid += 'M' + c[0].toFixed(1) + ' 0V300';
        }
        if (c[1] > 0 && c[1] < 300) {
          grid += 'M0 ' + c[1].toFixed(1) + 'H480';
        }
      }
      var bot = function (p, a, cls) {
        var c2 = px(p);
        return '<g class="' + cls + '" transform="translate(' + c2[0].toFixed(1) + ' ' + c2[1].toFixed(1) + ') rotate(' + (-a).toFixed(1) + ') scale(' + (k2 / 100).toFixed(3) + ')"><rect x="-18" y="-10" width="36" height="20" rx="8"/><path d="M-9 -12L0 -24L9 -12Z"/></g>';
      };
      var end = r.path[r.path.length - 1];
      svg.innerHTML = '<path class="grid" d="' + grid + '"/><path class="line" d="M' + r.path.map(function (p) {
        return px(p).map(function (v) {
          return v.toFixed(1);
        }).join(' ');
      }).join('L') + '"/>' + bot([0, 0], 0, 'from') + bot(end, r.turn, 'to') + '<text x="12" y="288">one square is 1 m</text>';
      say(box, 'path', 'It covers ' + f(r.long, 1) + ' m and ends ' + f(r.far, 1) + ' m from where it began, turned by ' + f(Math.abs(r.turn)) + '°.');
      say(box, 'mcode', walkCode(o, lang, D.short));
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-lang]');
      if (b) {
        lang = b.getAttribute('data-lang');
        press(box, '[data-lang]', b);
        go();
      }
    });
    go();
  });

  /* error codes */
  block('[data-err]', function (box) {
    var set = 0;
    var hex = box.querySelector('[data-hex]');
    var go = function () {
      var r = decode(hex.value, D.errors[set][2]);
      say(box, 'n', r === null ? 'Not a code' : r.length === 0 ? 'No fault' : r.length + (r.length === 1 ? ' fault' : ' faults'));
      box.querySelector('[data-faults]').innerHTML = (r || []).map(function (x) {
        return '<li><code>' + x[0] + '</code> ' + esc(x[1]) + '</li>';
      }).join('');
    };
    hex.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-set]');
      if (b) {
        set = Number(b.getAttribute('data-set'));
        press(box, '[data-set]', b);
        go();
      }
    });
    go();
  });

  /* beside another robot */
  block('[data-cmp]', function (box) {
    var sel = box.querySelector('select');
    var get = function (id) {
      return D.market.filter(function (r) {
        return r.id === id;
      })[0];
    };
    var me = get(D.me);
    var go = function () {
      var o = get(sel.value);
      say(box, 'cname', o.name);
      box.querySelector('[data-duel]').innerHTML = [['Price from the maker', 'price'], ['Height, cm', 'h'], ['Weight, kg', 'kg'], ['Moving joints', 'dof'], ['Can you buy it?', 'status']].map(function (r) {
        return '<tr><th scope="row">' + r[0] + '</th><td>' + esc(me[r[1]]) + '</td><td>' + esc(o[r[1]]) + '</td></tr>';
      }).join('');
    };
    sel.addEventListener('change', go);
    go();
  });

  /* the maker's page: what the budget buys */
  block('[data-budget]', function (box) {
    var all = D.line.concat(D.code);
    var go = function () {
      var sum = num(box, 'sum');
      var extra = num(box, 'extra');
      var r = spend(all, sum, extra);
      show(box, 'sum', usd(sum));
      show(box, 'extra', extra + '%');
      say(box, 'most', usd(Math.floor(r.most)));
      say(box, 'next', r.next ? 'The next step up is the ' + r.next.name + ' at ' + usd(r.next.price) + '. You are ' + usd(r.short) + ' short of it.' : 'This covers every model that has a public price.');
      box.querySelector('[data-can]').innerHTML = r.can.map(function (x) {
        return '<li' + (x[1] ? ' class="is-in"' : '') + '><b>' + esc(x[0].name) + '</b><span>' + usd(x[0].price) + '</span><small>' + esc(x[0].adds) + '</small></li>';
      }).join('');
      press(box, '[data-quick]', box.querySelector('[data-quick="' + sum + '"]'));
    };
    box.addEventListener('input', go);
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-quick]');
      if (b) {
        box.querySelector('[data-i="sum"]').value = b.getAttribute('data-quick');
        go();
      }
    });
    go();
  });

  /* a person of the reader's height beside the line */
  block('[data-tall]', function (box) {
    var svg = box.querySelector('svg');
    var K = 2.3;
    var Y = 500;
    svg.removeAttribute('hidden');
    svg.querySelector('[data-you] path').setAttribute('d', FIGURE);
    var go = function () {
      var h = num(box, 'you');
      var top = Y - h * K;
      show(box, 'you', h + ' cm');
      svg.querySelector('[data-you]').setAttribute('transform', 'translate(130 ' + Y + ') scale(' + (h * K) / 1000 + ')');
      svg.querySelector('[data-you-n]').setAttribute('y', top - 32);
      svg.querySelector('[data-you-s]').setAttribute('y', top - 11);
      svg.querySelector('[data-you-s]').textContent = h + ' cm';
      svg.querySelector('[data-you-line]').setAttribute('d', 'M20 ' + top + 'H1140');
      var by = function (k) {
        return D.line.filter(function (r) {
          return r.k === k;
        })[0];
      };
      var L = [];
      ['r1', 'g1', 'h2x', 'h2'].map(by).forEach(function (r) {
        var at = reaches(r.h, h);
        var last = L[L.length - 1];
        if (last && last[1] === at) {
          last[0].push('the ' + r.name);
        } else {
          L.push([['the ' + r.name], at]);
        }
      });
      var t = L.map(function (x) {
        return x[0].join(x[0].length > 2 ? ', ' : ' and ') + (x[0].length > 1 ? ' are ' : ' is ') + x[1];
      }).join('; ') + '.';
      say(box, 'tall', t.charAt(0).toUpperCase() + t.slice(1));
    };
    box.addEventListener('input', go);
    go();
  });

  /* bars, best first */
  block('[data-rank]', function (box) {
    var go = function (key) {
      var m = D.measures.filter(function (x) {
        return x[0] === key;
      })[0];
      var L = rank(D.line, key);
      var top = Math.max.apply(null, L.map(function (r) {
        return r[key];
      }));
      var text = function (r) {
        return m[2] === '$' ? usd(r[key]) : f(r[key]) + m[3];
      };
      box.querySelector('[data-bars]').innerHTML = L.map(function (r) {
        return '<li><b>' + esc(r.name) + '</b><i style="--w:' + (r[key] / top) * 100 + '%"></i><span>' + text(r) + '</span></li>';
      }).join('');
      var first = L.filter(function (r) {
        return r[key] === L[0][key];
      }).map(function (r) {
        return r.name;
      });
      var many = first.length > 1;
      var end = { price: many ? ' cost least' : ' costs least', h: many ? ' are the tallest' : ' is the tallest', kg: many ? ' are the lightest' : ' is the lightest', dof: many ? ' have the most joints' : ' has the most joints', hours: many ? ' last longest on a battery' : ' lasts longest on a battery', load: many ? ' hold the most on an arm' : ' holds the most on an arm', leg: many ? ' have the strongest leg joints' : ' has the strongest leg joint' }[key];
      say(box, 'lead', 'The ' + first.join(' and the ') + end + ': ' + text(L[0]) + '.');
    };
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-by]');
      if (b) {
        press(box, '[data-by]', b);
        go(b.getAttribute('data-by'));
      }
    });
    go('price');
  });

  /* any two models */
  block('[data-pair]', function (box) {
    var one = function (side) {
      var k = box.querySelector('[data-side="' + side + '"]').value;
      return D.line.filter(function (r) {
        return r.k === k;
      })[0];
    };
    var or = function (v, before, after) {
      return v === null || v === undefined ? 'not given' : (before || '') + v + (after || '');
    };
    var go = function () {
      var a = one('a');
      var b = one('b');
      say(box, 'an', a.name);
      say(box, 'bn', b.name);
      box.querySelector('[data-duel2]').innerHTML = [
        ['Price', function (r) { return r.price === null ? 'by quote' : usd(r.price); }],
        ['Height', function (r) { return r.h + ' cm'; }],
        ['Weight', function (r) { return or(r.kg, '', ' kg'); }],
        ['Joints', function (r) { return or(r.dof); }],
        ['On one battery', function (r) { return or(r.hours, 'about ', ' h'); }],
        ['Load on an arm', function (r) { return or(r.loadt); }],
        ['Strongest leg joint', function (r) { return or(r.leg, '', ' N·m'); }],
        ['Eyes', function (r) { return r.eyes; }],
        ['Warranty', function (r) { return r.warranty; }],
        ['To order', function (r) { return r.shop; }]
      ].map(function (x) {
        return '<tr><th scope="row">' + x[0] + '</th><td>' + esc(x[1](a)) + '</td><td>' + esc(x[1](b)) + '</td></tr>';
      }).join('');
      var cm = b.h - a.h;
      var size = cm ? Math.abs(cm) + ' cm ' + (cm > 0 ? 'taller' : 'shorter') : 'the same height';
      var gap = a.price !== null && b.price !== null ? b.price - a.price : null;
      say(box, 'gap', a === b ? 'Choose two different models.' : gap === null ? 'The ' + b.name + ' is ' + size + (cm ? ' than the ' : ' as the ') + a.name + '. One of the two has no public price.' : 'The ' + b.name + ' costs ' + (gap ? usd(Math.abs(gap)) + (gap > 0 ? ' more' : ' less') + ' than the ' : 'the same as the ') + a.name + ' and is ' + size + '.');
    };
    box.addEventListener('change', go);
    go();
  });

  /* the line of links follows the reader */
  var nav = page.querySelector('.rbtx-rnav');
  if (nav && 'IntersectionObserver' in window) {
    var links = {};
    each(nav, 'a', function (a) {
      links[a.getAttribute('href').slice(1)] = a;
    });
    var eye = new IntersectionObserver(function (E) {
      E.forEach(function (e) {
        if (e.isIntersecting) {
          each(nav, 'a', function (a) {
            a.removeAttribute('aria-current');
          });
          var a = links[e.target.id];
          a.setAttribute('aria-current', 'true');
          var bar = a.closest('ul');
          bar.scrollTo({ left: a.offsetLeft - bar.clientWidth / 2 + a.clientWidth / 2, behavior: calm ? 'auto' : 'smooth' });
        }
      });
    }, { rootMargin: '-30% 0px -65% 0px' });
    Object.keys(links).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) {
        eye.observe(el);
      }
    });
  }
})();
