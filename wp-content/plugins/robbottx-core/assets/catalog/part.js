/* RobbottX part pages: calculators on the maker's own numbers, the face slider, and the map of Elin's head.
   Each calculator takes one or two choices from the reader and returns: big (number), unit, say (one sentence),
   share (0 to 1 of the limit, optional), rule (0 to 1 mark, optional) and rows (extra lines).
   The page arrives with every calculator already worked out for its starting values, so it reads without this file. */
(function () {
  'use strict';

  const root = typeof window === 'undefined' ? globalThis : window;
  const f = (x, d = 2) => Number(x).toLocaleString('en-US', { maximumFractionDigits: d });
  const lerp = (X, Y, x) => {
    let i = 0;
    while (i < X.length - 2 && x > X[i + 1]) {
      i += 1;
    }
    return Y[i] + ((Y[i + 1] - Y[i]) * (x - X[i])) / (X[i + 1] - X[i]);
  };
  const R = (k, l, min, max, step, v, u) => ({ k, l, min, max, step, v, u });
  const O = (k, l, opts, v) => ({ k, l, opts, v });

  /* Supply volts, stall torque N·m, stall current A, no-load rpm: three rows of each maker table. */
  const SERVO = {
    'xm430-w350-t': { V: [11.1, 12, 14.8], T: [3.8, 4.1, 4.8], N: [43, 46, 57], m: 82, back: 15, v0: 12, load: 900, arm: 120 },
    'xl330-m288-t': { V: [3.7, 5, 6], T: [0.42, 0.52, 0.6], N: [76, 103, 123], m: 18, v0: 5, load: 60, arm: 30 },
    'xc330-m288-t': { V: [3.7, 5, 6], T: [0.69, 0.93, 1.1], N: [59, 81, 97], m: 23, v0: 5, load: 100, arm: 40 }
  };
  /* C and C0 in newtons, limiting speed in r/min, then a starting load and speed. */
  const BEARING = {
    '61804-2rs1': { C: 4030, C0: 2320, lim: 13000, F: 100, n: 46, step: 5 },
    '61800-2rs1': { C: 1720, C0: 830, lim: 22000, F: 80, n: 46, step: 5 },
    '684-2z': { C: 423, C0: 116, lim: 70000, F: 30, n: 40, step: 1 },
    '683zz': { C: 425, C0: 130, lim: 63000, F: 5, n: 30, step: 1 },
    'mr52zz': { C: 206, C0: 58, lim: 85000, F: 3, n: 30, step: 1 }
  };

  const servo = (slug) => {
    const S = SERVO[slug];
    const lo = S.V[0];
    const hi = S.V[2];
    const heavy = S.m > 50;
    return [
      {
        id: 'lift',
        t: 'Can it hold my load?',
        in: [R('m', 'Load', 5, heavy ? 5000 : 600, 5, S.load, 'g'), R('a', 'Arm length', 5, heavy ? 400 : 120, 1, S.arm, 'mm'), R('v', 'Supply', lo, hi, 0.1, S.v0, 'V')],
        run: (i) => {
          const T = (i.m / 1000) * 9.81 * (i.a / 1000);
          const st = lerp(S.V, S.T, i.v);
          const q = T / st;
          return {
            big: f(q * 100, q < 0.1 ? 1 : 0),
            unit: '% of stall torque',
            share: q,
            rule: 0.2,
            say: q <= 0.2 ? 'Inside our rule for holding a load for hours: 20% of stall.' : q < 1 ? 'Fine for a short move. To hold it for long, shorten the arm or use a stronger motor.' : 'It will stall. The load asks for more than the motor has.',
            rows: [['The load asks for', f(T, 3) + ' N·m'], ['Stall torque at ' + f(i.v, 1) + ' V', f(st) + ' N·m']]
          };
        }
      },
      {
        id: 'speed',
        t: 'How fast is the move?',
        in: [R('d', 'Turn', 5, 180, 1, 60, '°'), R('v', 'Supply', lo, hi, 0.1, S.v0, 'V')],
        run: (i) => {
          const n = lerp(S.V, S.N, i.v);
          return { big: f((i.d / (n * 6)) * 1000, 0), unit: 'ms, no load', say: 'At ' + f(n, 0) + ' rpm. A loaded arm is slower, so read this as the best case.', rows: [['Speed', f(n * 6, 0) + ' °/s']] };
        }
      },
      {
        id: 'fine',
        t: 'How exact is the fingertip?',
        in: [R('a', 'Distance from the shaft', 5, 600, 5, S.arm, 'mm')],
        run: (i) => {
          const st = (2 * Math.PI * i.a) / 4096;
          const b = S.back ? (2 * Math.PI * i.a * S.back) / 21600 : 0;
          return {
            big: f(st, 3),
            unit: 'mm per encoder step',
            say: b ? 'The gears add up to ' + f(b, 2) + ' mm of play at that distance, so the gears set the limit, not the encoder.' : 'The maker page we read gives no backlash figure for this model, so gear play is left out.',
            rows: b ? [['Encoder', '4,096 steps a turn'], ['Backlash', '15 arcmin']] : [['Encoder', '4,096 steps a turn']]
          };
        }
      }
    ];
  };

  const bearing = (slug) => {
    const B = BEARING[slug];
    return [
      {
        id: 'life',
        t: 'How long will it last?',
        in: [R('F', 'Load on the bearing', B.step, Math.round((B.C0 * 0.8) / B.step) * B.step, B.step, B.F, 'N'), R('n', 'Speed', 1, 3000, 1, B.n, 'r/min')],
        run: (i) => {
          const h = (Math.pow(B.C / i.F, 3) * 1e6) / (60 * i.n);
          return {
            big: h > 1e6 ? 'over 1 million' : f(h, 0),
            unit: 'hours, basic rating life L10',
            share: i.F / B.C0,
            rule: 0.5,
            say: h > 1e5 ? 'Life is not the limit here. The bore and the static load decide the size.' : 'That is ' + f(h / 8766, 1) + ' years of turning without a stop.',
            rows: [['Static safety, C0 / load', f(B.C0 / i.F, 1)], ['Formula', '(C / P)³ · 10⁶ turns']]
          };
        }
      },
      {
        id: 'lim',
        t: 'How far from its top speed?',
        in: [R('n', 'Speed', 1, B.lim, 1, B.n, 'r/min')],
        run: (i) => ({ big: f((i.n / B.lim) * 100, 2), unit: '% of the speed the maker states', share: i.n / B.lim, rule: 1, say: 'A robot joint turns slowly, so speed is rarely the limit.', rows: [['Speed the maker states', f(B.lim, 0) + ' r/min']] })
      }
    ];
  };

  const CALC = {
    'tps56c215': [
      {
        id: 'bud',
        t: 'Can one converter feed the whole face?',
        in: [R('a', 'XL330 motors pulling', 0, 16, 1, 16, ''), R('b', 'XC330 motors pulling', 0, 4, 1, 4, ''), R('q', 'Share of stall current', 5, 100, 5, 30, '%')],
        run: (i) => {
          const A = ((i.a * 1.47 + i.b * 1.8) * i.q) / 100;
          const q = A / 12;
          return { big: f(A, 1), unit: 'A of 12 A', share: q, rule: 0.8, say: q <= 0.8 ? 'Room to spare on the 5 V rail.' : q <= 1 ? 'Close to the limit of the chip.' : 'Too much. The head software has to stagger the movements.', rows: [['All twenty at full stall', '30.7 A'], ['From 12 V, at an assumed 90%', f((A * 5) / 12 / 0.9, 1) + ' A']] };
        }
      },
      {
        id: 'heat',
        t: 'How much heat in the switches?',
        in: [R('i', 'Output current', 1, 12, 0.5, 8, 'A')],
        run: (i) => {
          const D = 5 / 12;
          return { big: f(i.i * i.i * (0.0078 * D + 0.0032 * (1 - D)), 2), unit: 'W, conduction only', say: 'From the maker’s 7.8 and 3.2 mΩ at 12 V in, 5 V out. Switching loss comes on top.', rows: [['High side conducts', f(D * 100, 0) + '% of the time']] };
        }
      }
    ],
    'csd18540q5b': [
      {
        id: 'loss',
        t: 'How warm does it get?',
        in: [R('i', 'Current', 1, 60, 1, 15, 'A'), O('g', 'Gate drive', [['10 V', 2.2], ['4.5 V', 3.3]], 2.2)],
        run: (i) => {
          const P = (i.i * i.i * i.g) / 1000;
          const d = P * 50;
          return { big: f(P, 2), unit: 'W lost', share: d / 150, rule: 0.5, say: 'About ' + f(d, 0) + ' °C above the air on TI’s test board (50 °C/W).', rows: [['On-resistance, max at 25 °C', f(i.g, 1) + ' mΩ'], ['Voltage drop', f(i.i * i.g, 0) + ' mV']] };
        }
      }
    ],
    'stm32g474ret6': [
      {
        id: 'cyc',
        t: 'Is there time to run every motor?',
        in: [R('h', 'Control loop', 100, 10000, 100, 1000, 'Hz'), R('n', 'Motors', 1, 48, 1, 24, '')],
        run: (i) => {
          const c = 170e6 / i.h / i.n;
          return { big: f(c, 0), unit: 'clock cycles per motor, per loop', share: 1000 / c, rule: 0.7, say: c > 3000 ? 'Plenty. A position loop takes a few hundred to a few thousand cycles.' : 'Getting tight. Lower the loop rate or split the motors over two chips.', rows: [['Clock', '170 MHz'], ['Elin’s head today', '24 motors']] };
        }
      }
    ],
    'bmi270': [
      {
        id: 'raw',
        t: 'Turn a raw reading into g',
        in: [R('r', 'Raw 16-bit value', -32768, 32767, 1, 8192, ''), O('g', 'Range', [['±2 g', 2], ['±4 g', 4], ['±8 g', 8], ['±16 g', 16]], 2)],
        run: (i) => {
          const a = (i.r / 32768) * i.g;
          return { big: f(a, 3), unit: 'g', say: Math.abs(a) <= 1 ? 'Held still, that is a head tilt of ' + f(Math.asin(a) * 57.2958, 1) + '°.' : 'More than gravity alone, so the head is being moved.', rows: [['One step', f((i.g / 32768) * 1000, 3) + ' mg'], ['In m/s²', f(a * 9.80665, 2)]] };
        }
      },
      {
        id: 'dps',
        t: 'Turn a raw reading into °/s',
        in: [R('r', 'Raw 16-bit value', -32768, 32767, 1, 1640, ''), O('g', 'Range', [['±125', 125], ['±500', 500], ['±2000', 2000]], 2000)],
        run: (i) => {
          const a = (i.r / 32768) * i.g;
          return { big: f(a, 1), unit: '° per second', say: f(Math.abs(a) / 6, 1) + ' rpm. The neck motor tops out at 46 rpm with no load.', rows: [['One step', f(i.g / 32768, 4) + ' °/s']] };
        }
      }
    ],
    'max98357a': [
      {
        id: 'pow',
        t: 'How loud can it drive the speaker?',
        in: [R('v', 'Supply', 2.5, 5.5, 0.1, 5, 'V'), O('r', 'Speaker', [['4 Ω', 4], ['8 Ω', 8]], 8)],
        run: (i) => {
          const P = (i.v * i.v) / (2 * i.r);
          return { big: f(P, 2), unit: 'W, clean sine', share: P / 3.2, rule: 1, say: i.r === 8 ? 'Elin’s speaker is 8 Ω. Speech at arm’s length needs a small part of this.' : 'The maker states 3.2 W into 4 Ω at 5 V, a little more because it allows some distortion.', rows: [['Peak current', f(i.v / i.r, 2) + ' A']] };
        }
      }
    ],
    'sn74lvc2g241': [
      {
        id: 'bus',
        t: 'Is it quick enough for the servo bus?',
        in: [O('b', 'Bus speed', [['57.6 kbps', 57600], ['1 Mbps', 1e6], ['4 Mbps', 4e6], ['4.5 Mbps', 4.5e6]], 4e6)],
        run: (i) => {
          const bit = 1e9 / i.b;
          const q = 10 / bit;
          return { big: f(q * 100, 2), unit: '% of one bit', share: q, rule: 0.25, say: 'The buffer’s worst delay is 10 ns, a sliver of a bit even at full speed.', rows: [['One bit lasts', f(bit, 0) + ' ns']] };
        }
      }
    ],
    'iso-4762': [
      {
        id: 'tor',
        t: 'How tight should it be?',
        in: [O('d', 'Size', [['M2.5', '2.5,3.39,2'], ['M3', '3,5.03,2.5'], ['M4', '4,8.78,3']], '3,5.03,2.5'), O('c', 'Class', [['8.8', 580], ['10.9', 830], ['12.9', 970]], 970)],
        run: (i) => {
          const [d, A, k] = String(i.d).split(',').map(Number);
          const F = A * i.c * 0.75;
          return { big: f((0.2 * F * d) / 1000, 2), unit: 'N·m, dry, in steel', say: 'Into brass inserts in printed plastic use far less: the insert gives before the screw.', rows: [['Clamp force', f(F, 0) + ' N'], ['Hex key', f(k, 1) + ' mm'], ['Basis', '75% of proof load, friction factor 0.2']] };
        }
      }
    ],
    'button-screw-7380': [
      {
        id: 'height',
        t: 'How much height does it save?',
        in: [O('d', 'Size', [['M3', '3,1.65,5.7,2,5.5,2.5'], ['M4', '4,2.2,7.6,2.5,7,3'], ['M5', '5,2.75,9.5,3,8.5,4'], ['M6', '6,3.3,10.5,4,10,5'], ['M8', '8,4.4,14,5,13,6']], '3,1.65,5.7,2,5.5,2.5')],
        run: (i) => {
          const [d, k, dk, s, dk2, s2] = String(i.d).split(',').map(Number);
          return { big: f(d - k), unit: 'mm lower than a socket head', share: k / d, rule: 1, say: 'The bar is the button head, ' + f(k) + ' mm high, against a socket head of ' + f(d) + ' mm.', rows: [['Head across', f(dk) + ' mm, socket head ' + f(dk2) + ' mm'], ['Hex key', f(s) + ' mm, socket head ' + f(s2) + ' mm']] };
        }
      },
      {
        id: 'reach',
        t: 'Does an M3 reach far enough?',
        in: [O('L', 'Length under the head', [['6 mm', 6], ['8 mm', 8], ['10 mm', 10], ['12 mm', 12], ['16 mm', 16]], 6), R('t', 'Part it passes through', 0.5, 15, 0.1, 2, 'mm'), O('k', 'Thread is in', [['Steel', 1], ['Aluminium', 1.5]], 1)],
        run: (i) => {
          const g = i.L - i.t;
          const need = 3 * i.k;
          return { big: g > 0 ? f(g / 0.5, 0) : '0', unit: 'turns of thread in the part below', say: g <= 0 ? 'Too short: the screw ends inside the first part.' : g + 1e-9 >= need ? 'Enough by our rule of ' + f(need, 1) + ' mm for this material.' : 'Short of our rule of ' + f(need, 1) + ' mm for this material. Take a longer screw.', rows: [['Reaches in', f(Math.max(0, g), 1) + ' mm'], ['One turn', '0.5 mm'], ['Our rule', '1 x diameter in steel, 1.5 x in aluminium']] };
        }
      }
    ],
    'countersunk-10642': [
      {
        id: 'sink',
        t: 'How wide do I cut the countersink?',
        in: [O('d', 'Size', [['M3', '6.72,5.54,1.86'], ['M4', '8.96,7.53,2.48'], ['M5', '11.2,9.43,3.1'], ['M6', '13.44,11.34,3.72'], ['M8', '17.92,15.24,4.96']], '6.72,5.54,1.86'), R('e', 'Head below the surface', 0, 1, 0.1, 0.1, 'mm')],
        run: (i) => {
          const [dk, lo, k] = String(i.d).split(',').map(Number);
          return { big: f(dk + 2 * i.e), unit: 'mm across at the surface', say: 'A 90° cone gets 2 mm wider for every 1 mm of depth.', rows: [['Head, theoretical sharp edge', f(dk) + ' mm max'], ['Head as made', f(lo) + ' mm at least'], ['Depth the head takes', f(k + i.e) + ' mm']] };
        }
      },
      {
        id: 'din',
        t: 'What if the screw is a DIN 7991?',
        in: [O('d', 'Size', [['M3', '6.72,6'], ['M4', '8.96,8'], ['M5', '11.2,10'], ['M6', '13.44,12'], ['M8', '17.92,16']], '6.72,6')],
        run: (i) => {
          const [a, b] = String(i.d).split(',').map(Number);
          return { big: f((a - b) / 2), unit: 'mm below the surface', say: 'The smaller DIN head slides down the 90° cone until it touches, so it ends lower in a hole cut for ISO 10642.', rows: [['ISO 10642 head', f(a) + ' mm, theoretical max'], ['DIN 7991 head', f(b) + ' mm max']] };
        }
      }
    ],
    'washer-7089': [
      {
        id: 'press',
        t: 'How much does it ease the pressure?',
        in: [O('d', 'Size', [['M3', '3.2,7,5.5'], ['M4', '4.3,9,7'], ['M5', '5.3,10,8.5'], ['M6', '6.4,12,10']], '3.2,7,5.5'), R('F', 'Clamp force', 100, 4000, 50, 1000, 'N')],
        run: (i) => {
          const [h, o, k] = String(i.d).split(',').map(Number);
          const A = (Math.PI / 4) * (o * o - h * h);
          const B = (Math.PI / 4) * (k * k - h * h);
          return { big: f(i.F / A, 1), unit: 'MPa under the washer', share: B / A, rule: 1, say: 'Under the bare head it would be ' + f(i.F / B, 1) + ' MPa. The bar shows how much of the washer the head alone covers.', rows: [['Area with the washer', f(A, 1) + ' mm²'], ['Area under a socket head', f(B, 1) + ' mm²'], ['Assumes', 'the washer stays flat, same hole in both cases']] };
        }
      },
      {
        id: 'mass',
        t: 'What do my washers weigh?',
        in: [O('d', 'Size', [['M2.5', 0.088], ['M3', 0.119], ['M4', 0.308], ['M5', 0.443], ['M6', 1.02], ['M8', 1.83]], 0.119), R('n', 'Washers', 1, 1000, 1, 20, '')],
        run: (i) => ({ big: f(i.d * i.n), unit: 'g in all', say: 'Elin’s head holds twenty M3 washers, 2.38 g together.', rows: [['One washer', f(i.d * 1, 3) + ' g']] })
      }
    ],
    'hex-nut-4032': [
      {
        id: 'len',
        t: 'How long a screw do I need?',
        in: [O('d', 'Size', [['M2.5', '2,0.45,0.5'], ['M3', '2.4,0.5,0.5'], ['M4', '3.2,0.7,0.8'], ['M5', '4.7,0.8,1'], ['M6', '5.2,1,1.6']], '2.4,0.5,0.5'), R('t', 'Parts to clamp', 1, 15, 0.5, 5, 'mm'), O('w', 'Washers', [['None', 0], ['One', 1], ['Two', 2]], 1)],
        run: (i) => {
          const [m, p, h] = String(i.d).split(',').map(Number);
          const sum = i.t * 1 + i.w * h + m + 2 * p;
          const L = [4, 5, 6, 8, 10, 12, 16, 20, 25, 30, 35].find((x) => x + 1e-9 >= sum);
          return { big: f(L, 0), unit: 'mm, the next listed length', say: 'The stack asks for ' + f(sum, 1) + ' mm, with two turns of thread showing past the nut.', rows: [['Nut', f(m, 1) + ' mm high'], ['Washers', f(i.w * h, 1) + ' mm'], ['Two turns of thread', f(2 * p, 1) + ' mm'], ['Lengths from', 'the ISO 4762 table']] };
        }
      },
      {
        id: 'room',
        t: 'Which spanner, and how much room?',
        in: [O('d', 'Size', [['M2', '4,4.32'], ['M2.5', '5,5.45'], ['M3', '5.5,6.01'], ['M4', '7,7.66'], ['M5', '8,8.79'], ['M6', '10,11.05'], ['M8', '13,14.38']], '5.5,6.01')],
        run: (i) => {
          const [s, e] = String(i.d).split(',').map(Number);
          return { big: f(s, 1), unit: 'mm spanner', say: 'The nut turns inside a circle of ' + f((2 * s) / Math.sqrt(3), 1) + ' mm at most. Leave more for the wall of a socket.', rows: [['Across corners', f(e) + ' mm at least']] };
        }
      }
    ],
    'dowel-pin-8734': [
      {
        id: 'fit',
        t: 'Loose or tight in the hole?',
        in: [R('h', 'Hole, above 3 mm', 0, 10, 1, 8, 'µm'), R('p', 'Pin, above 3 mm', 2, 8, 1, 4, 'µm')],
        run: (i) => {
          const c = i.h - i.p;
          return { big: f(Math.abs(c), 0), unit: c > 0 ? 'µm loose' : c < 0 ? 'µm tight' : 'µm: exactly the same size', say: c > 0 ? 'The pin slides in by hand, and the parts can shift by this much.' : 'The pin has to be pressed in. It holds its place.', rows: [['Range for an m6 pin in an H7 hole', '8 µm tight to 8 µm loose'], ['Pin limits', '+2 to +8 µm, McMaster-Carr, 3 mm pins'], ['Hole limits', '0 to +10 µm, H7 up to 3 mm']] };
        }
      },
      {
        id: 'turn',
        t: 'How far can two pins let a part turn?',
        in: [R('c', 'Gap around each pin', 0, 100, 1, 8, 'µm'), R('L', 'Distance between the pins', 5, 150, 1, 40, 'mm'), R('r', 'Distance to the far edge', 10, 300, 5, 100, 'mm')],
        run: (i) => {
          const a = i.c / 1000 / i.L;
          return { big: f(a * i.r * 1000, 0), unit: 'µm of movement at the far edge', say: 'Put the pins further apart and the same gap matters less.', rows: [['The part can turn by', f(a * 57.2958, 4) + '°'], ['Basis', 'two pins, each free to move half its gap to either side']] };
        }
      }
    ],
    'shoulder-bolt-7379': [
      {
        id: 'len',
        t: 'Which shoulder length do I need?',
        in: [O('d', 'Size', [['4-M3', '4,5,6,8,10,12,16,20,25,30'], ['5-M4', '5,6,8,10,12,16,20,25,30,40'], ['6-M5', '10,12,16,20,25,30,35,40,45,50,55,60,65,70,80'], ['8-M6', '16,20,25,30,35,40,45,50,55,60,65,70,80,90,100']], '4,5,6,8,10,12,16,20,25,30'), R('b', 'Bearing or lever', 1, 40, 0.5, 4, 'mm'), R('w', 'Spacers beside it', 0, 20, 0.5, 1, 'mm'), R('c', 'Free play', 0, 1, 0.05, 0.1, 'mm')],
        run: (i) => {
          const sum = i.b * 1 + i.w * 1 + i.c * 1;
          const L = String(i.d).split(',').map(Number).find((x) => x + 1e-9 >= sum);
          return L ? { big: f(L, 0), unit: 'mm shoulder, the next listed length', say: L - sum < 0.05 ? 'It fits as it is.' : 'Fill the ' + f(L - sum) + ' mm that is left with a thin washer, or the part slides sideways.', rows: [['Your parts and play', f(sum) + ' mm'], ['The shoulder can be longer by', 'up to 0.25 mm']] } : { big: '0', unit: 'listed lengths are long enough', say: 'Take a thicker screw: the longer shoulders start there.', rows: [['Your parts and play', f(sum) + ' mm']] };
        }
      },
      {
        id: 'bend',
        t: 'Will the shoulder bend?',
        in: [O('d', 'Shoulder', [['4 mm', 4], ['5 mm', 5], ['6 mm', 6], ['8 mm', 8], ['10 mm', 10]], 4), R('F', 'Load', 5, 1000, 5, 100, 'N'), R('a', 'Distance from the frame', 1, 40, 0.5, 5, 'mm')],
        run: (i) => {
          const s = (32 * i.F * i.a) / (Math.PI * Math.pow(i.d, 3));
          return { big: f(s, 0), unit: 'MPa in the steel', share: s / 1080, rule: 0.5, say: s <= 540 ? 'Under half of what class 12.9 steel takes before it stays bent.' : s < 1080 ? 'Over our rule of half. Move the load closer to the frame or take a thicker shoulder.' : 'It stays bent. Take a thicker shoulder or hold the screw at both ends.', rows: [['Class 12.9 yields at', '1,080 MPa, from the class number'], ['Assumes', 'held at one end; the thinner thread is not checked here']] };
        }
      }
    ],
    'molex-micro-fit': [
      {
        id: 'pins',
        t: 'How many contacts do I need?',
        in: [R('A', 'Current', 1, 40, 0.5, 15, 'A'), O('r', 'Most per contact', [['7 A, tin contact 43030', 7], ['10.5 A, highest in the family', 10.5]], 7), R('s', 'Load each contact to', 50, 100, 5, 80, '%')],
        run: (i) => {
          const n = Math.ceil((i.A * 100) / (i.r * i.s) - 1e-9);
          return { big: f(2 * n, 0), unit: 'contacts: ' + n + ' for plus and ' + n + ' for minus', share: i.A / n / i.r, rule: i.s / 100, say: n === 1 ? 'A two-contact plug is enough.' : 'A two-contact plug is too small for this current.', rows: [['Each contact carries', f(i.A / n) + ' A'], ['With more contacts in use', 'they warm each other, so check the maker’s table for your size']] };
        }
      },
      {
        id: 'drop',
        t: 'How much voltage does the wire lose?',
        in: [O('g', 'Wire', [['20 AWG', 33.2], ['22 AWG', 53], ['24 AWG', 84.2]], 33.2), R('A', 'Current', 0.5, 7, 0.5, 5, 'A'), R('L', 'Length, one way', 0.05, 2, 0.05, 0.5, 'm'), R('V', 'Supply', 5, 48, 1, 12, 'V')],
        run: (i) => {
          const u = (2 * i.L * i.A * i.g) / 1000;
          return { big: f(u), unit: 'V lost, there and back', share: u / i.V, rule: 0.03, say: u / i.V <= 0.03 ? 'Inside our rule of 3% of the supply.' : 'Over our rule of 3% of the supply. Take thicker wire or a shorter run.', rows: [['Left at the plug', f(i.V - u) + ' V'], ['Heat in the wire', f(u * i.A, 1) + ' W'], ['Copper', f(i.g * 1, 1) + ' mΩ per metre at 20 °C, worked out from the wire size']] };
        }
      }
    ],
    'jst-gh': [
      {
        id: 'load',
        t: 'Is GH strong enough for my load?',
        in: [R('V', 'Voltage', 1, 60, 1, 5, 'V'), R('A', 'Current in one wire', 0.05, 5, 0.05, 0.5, 'A')],
        run: (i) => {
          const q = Math.max(i.A / 1, i.V / 50);
          return { big: f(q * 100, 0), unit: '% of what JST allows', share: q, rule: 1, say: q <= 1 ? 'GH carries it.' : i.V > 50 ? 'Over the 50 V limit of GH.' : i.A <= 3 ? 'Too much for GH. JST EH carries 3 A, with contacts 2.5 mm apart.' : 'Too much for GH. A Micro-Fit 3.0 tin contact carries 7 A.', rows: [['Power', f(i.V * i.A) + ' W'], ['Limits', '1 A with AWG 26 wire, 50 V']] };
        }
      },
      {
        id: 'room',
        t: 'How much room do the contacts take?',
        in: [R('n', 'Wires', 2, 15, 1, 5, '')],
        run: (i) => ({ big: f((i.n - 1) * 1.25), unit: 'mm from the first contact to the last, GH', say: 'The plug itself is a little wider than this.', rows: [['JST EH, 2.5 mm pitch', f((i.n - 1) * 2.5, 1) + ' mm'], ['Molex Micro-Fit 3.0, one row', f((i.n - 1) * 3, 1) + ' mm']] })
      }
    ],
    'x3p-cable': [
      {
        id: 'chain',
        t: 'How many motors on one cable?',
        in: [O('m', 'Motor', [['XL330-M288 at 5 V', 1.47], ['XC330-M288 at 5 V', 1.8], ['XM430-W350 at 12 V', 2.3]], 1.47), R('s', 'Each draws, share of its stall current', 10, 100, 5, 50, '%')],
        run: (i) => {
          const a = (i.m * i.s) / 100;
          const n = Math.floor(3 / a + 1e-9);
          return { big: f(n, 0), unit: n === 1 ? 'motor' : 'motors', share: (n * a) / 3, rule: 1, say: 'After that, bring in power at a second point. The data can go on down the same chain.', rows: [['One motor draws', f(a) + ' A'], ['Blocked, it would draw', f(i.m * 1) + ' A'], ['Limit of the plug', '3 A, JST EH with AWG 22 wire']] };
        }
      },
      {
        id: 'last',
        t: 'What voltage reaches the last motor?',
        in: [R('n', 'Motors in the chain', 1, 12, 1, 4, ''), R('A', 'Each draws', 0.05, 2, 0.05, 0.5, 'A'), R('L', 'Each cable', 50, 500, 10, 180, 'mm'), R('V', 'Supply', 3.7, 12, 0.1, 5, 'V')],
        run: (i) => {
          const u = (2 * 0.042 * (i.L / 1000) * i.A * i.n * (i.n * 1 + 1)) / 2;
          const first = i.n * i.A;
          return { big: f(Math.max(0, i.V - u)), unit: 'V at the last motor', share: first / 3, rule: 1, say: first > 3 + 1e-9 ? 'The first cable would carry ' + f(first) + ' A, over the 3 A of the plug.' : 'The first cable carries ' + f(first) + ' A for all of them. The bar shows how much of the plug’s 3 A that is.', rows: [['Lost in the wires', f(u, 3) + ' V'], ['Wire', '21 AWG, 42 mΩ per metre, worked out from the wire size'], ['Not counted', 'the small loss in each plug']] };
        }
      }
    ],
    'ecoflex-00-30': [
      {
        id: 'batch',
        t: 'How much do I mix?',
        in: [R('a', 'Skin area', 50, 3000, 10, 600, 'cm²'), R('h', 'Thickness', 1, 6, 0.5, 2, 'mm')],
        run: (i) => {
          const ml = (i.a * i.h) / 10;
          const g = ml * 1.07;
          return { big: f(g, 0), unit: 'g in all, before what stays in the cup', say: 'Half from A and half from B. Once mixed you have 45 minutes to pour it.', rows: [['Part A', f(g / 2, 1) + ' g'], ['Part B', f(g / 2, 1) + ' g'], ['Volume', f(ml, 0) + ' ml']] };
        }
      },
      {
        id: 'pull',
        t: 'How hard does the skin pull back?',
        in: [R('s', 'Stretch', 1, 100, 1, 20, '%'), R('w', 'Width of the strip', 5, 60, 1, 20, 'mm'), R('h', 'Thickness', 1, 6, 0.5, 2, 'mm')],
        run: (i) => {
          const L = 1 + i.s / 100;
          const N = (0.069 * (L - 1 / (L * L)) * i.w * i.h) / 1.75;
          return { big: f(N, 2), unit: 'N', share: i.s / 900, rule: 1, say: 'The bar shows how little that is of the 900% the maker states at break.', rows: [['One XL330 motor on a 10 mm arm, at stall', '52 N'], ['Basis', 'maker’s 10 psi at 100% stretch, neo-Hookean rubber']] };
        }
      }
    ],
    't5848': [
      {
        id: 'level',
        t: 'What will the microphone read?',
        in: [R('s', 'Sound at the microphone', 30, 135, 1, 65, 'dB SPL'), O('m', 'Mode', [['High quality', 'hq'], ['Low power', 'lp']], 'hq')],
        run: (i) => {
          const M = i.m === 'lp' ? { sens: -26, snr: 64, aop: 119, ua: 120 } : { sens: -37, snr: 68, aop: 133, ua: 310 };
          const noise = 94 - M.snr;
          return { big: f(M.sens + i.s - 94, 0), unit: 'dBFS', share: i.s / M.aop, rule: 1, say: i.s > M.aop ? 'Past the overload point the maker states, so the sound comes out distorted.' : 'That is ' + f(i.s - noise, 0) + ' dB above the microphone’s own noise.', rows: [['Its own noise', f(noise, 0) + ' dBA SPL'], ['Overload point', M.aop + ' dB SPL'], ['Current', M.ua + ' µA']] };
        }
      },
      {
        id: 'side',
        t: 'Which side is the voice on?',
        in: [R('d', 'Distance between two microphones', 10, 200, 1, 120, 'mm'), R('a', 'Angle of the voice from straight ahead', 0, 90, 1, 30, '°')],
        run: (i) => {
          const us = ((i.d / 1000) * Math.sin(i.a / 57.2958) * 1e6) / 343;
          const n = us * 0.048;
          return { big: f(us, 0), unit: 'µs later at the far microphone', share: us / (i.d / 0.343), rule: 1, say: n >= 1 ? 'At 48,000 samples a second that is ' + f(n, 1) + ' samples, enough to tell the side.' : 'Less than one sample at 48,000 a second, so the head has to compare the shape of the wave.', rows: [['Speed of sound in air at 20 °C', '343 m/s'], ['Most it can be at this distance', f(i.d / 0.343, 0) + ' µs']] };
        }
      }
    ],
    'txu0204': [
      {
        id: 'idle',
        t: 'How fast does an idle line fall?',
        in: [R('c', 'Wire and pin capacitance', 5, 100, 1, 20, 'pF'), O('r', 'Added resistor to ground', [['None', 0], ['1 MΩ', 1e6], ['100 kΩ', 1e5]], 1e5)],
        run: (i) => {
          const Rp = i.r ? (5e6 * i.r) / (5e6 + i.r) : 5e6;
          const us = 2.2 * Rp * i.c * 1e-6;
          return { big: f(us, 1), unit: 'µs from 90% to 10%', say: i.r ? 'With the resistor added, beside the 5 MΩ inside the chip.' : 'Through the 5 MΩ inside the chip alone. That is why each microphone data line gets a 100 kΩ resistor.', rows: [['Resistance to ground', Rp >= 1e6 ? f(Rp / 1e6, 2) + ' MΩ' : f(Rp / 1000, 0) + ' kΩ'], ['One clock period at 3.072 MHz', '0.33 µs']] };
        }
      },
      {
        id: 'clk',
        t: 'Is it quick enough for the microphones?',
        in: [O('s', 'Sample rate', [['32 kHz', 32000], ['48 kHz', 48000]], 48000)],
        run: (i) => {
          const c = (i.s * 64) / 1e6;
          return { big: f(c, 3), unit: 'MHz bit clock, 64 bits per sample pair', share: c / 200, rule: 1, say: 'The maker’s 200 Mbps is stated between 3.3 and 5 V. We have not read the figure for a 1.8 V side yet.', rows: [['The T5848 takes', '2.0 to 3.7 MHz, high quality mode']] };
        }
      }
    ],
    'tlv775': [
      {
        id: 'heat',
        t: 'How much turns into heat?',
        in: [R('v', 'Input', 1.9, 5.5, 0.1, 3.3, 'V'), R('i', 'Current', 1, 500, 1, 50, 'mA')],
        run: (i) => {
          const room = i.v - 1.8;
          return { big: f(room * i.i, 0), unit: 'mW of heat, 1.8 V out', say: room < 0.225 ? 'Too little room: the maker states 225 mV typical dropout, so the output may sag.' : 'Everything above 1.8 V turns into heat in a linear regulator.', rows: [['Room above the output', f(room * 1000, 0) + ' mV'], ['Reaches the load', f((1.8 / i.v) * 100, 0) + '%']] };
        }
      },
      {
        id: 'mics',
        t: 'How many microphones can it feed?',
        in: [R('n', 'T5848 microphones', 1, 64, 1, 4, ''), O('m', 'Mode', [['High quality', 310], ['Low power', 120], ['Asleep', 9]], 310)],
        run: (i) => {
          const mA = (i.n * i.m) / 1000;
          return { big: f(mA, 2), unit: 'mA of 500 mA', share: mA / 500, rule: 1, say: 'The regulator is far from its limit. It is chosen for its small size and quiet output.', rows: [['Each microphone', i.m + ' µA'], ['The regulator itself', '89 µA typical']] };
        }
      }
    ]
  };
  Object.keys(SERVO).forEach((slug) => {
    CALC[slug] = servo(slug);
  });
  Object.keys(BEARING).forEach((slug) => {
    CALC[slug] = bearing(slug);
  });

  root.RBTX_PART = { calc: CALC, servo: SERVO, bearing: BEARING, format: f };
  if (typeof document === 'undefined') {
    return;
  }

  const page = document.querySelector('[data-rbtx-part]');
  if (!page) {
    return;
  }
  const slug = page.getAttribute('data-rbtx-part');

  /* Calculators: the page holds the inputs, this fills in the answers. */
  (CALC[slug] || []).forEach((calc) => {
    const box = page.querySelector('[data-calc="' + calc.id + '"]');
    if (!box) {
      return;
    }
    const value = {};
    calc.in.forEach((input) => {
      value[input.k] = input.v;
    });
    const out = (key) => box.querySelector('[data-out="' + key + '"]');
    const draw = () => {
      const r = calc.run(value);
      out('big').textContent = r.big;
      out('unit').textContent = r.unit;
      out('say').textContent = r.say;
      const bar = box.querySelector('[data-bar]');
      if (bar && r.share !== undefined) {
        bar.style.width = Math.min(100, Math.max(0.6, r.share * 100)) + '%';
        bar.classList.toggle('is-over', r.share > 1);
      }
      const rows = out('rows');
      rows.textContent = '';
      r.rows.forEach(([label, text]) => {
        const line = document.createElement('div');
        const dt = document.createElement('dt');
        const dd = document.createElement('dd');
        dt.textContent = label;
        dd.textContent = text;
        line.append(dt, dd);
        rows.append(line);
      });
      calc.in.forEach((input) => {
        if (input.opts) {
          box.querySelectorAll('[data-key="' + input.k + '"] button').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.value === String(value[input.k])));
          });
        } else {
          box.querySelector('[data-val="' + input.k + '"]').textContent = f(value[input.k], 1) + (input.u ? ' ' + input.u : '');
        }
      });
    };
    box.addEventListener('input', (event) => {
      const key = event.target.getAttribute('data-key');
      if (key) {
        value[key] = Number(event.target.value);
        draw();
      }
    });
    box.addEventListener('click', (event) => {
      const button = event.target.closest('[data-key] button');
      if (button) {
        const raw = button.value;
        value[button.parentNode.getAttribute('data-key')] = raw === '' || Number.isNaN(Number(raw)) ? raw : Number(raw);
        draw();
      }
    });
    box.querySelectorAll('input[type=range]').forEach((input) => {
      input.disabled = false;
      input.value = String(value[input.getAttribute('data-key')]);
    });
    draw();
  });

  const main = page.querySelector('[data-stage=main]');

  /* One part with several jobs: press a job to light only that one. */
  const jobs = page.querySelector('[data-jobs]');
  if (jobs) {
    let lit = '';
    jobs.addEventListener('click', (event) => {
      const button = event.target.closest('button');
      if (!button) {
        return;
      }
      lit = lit === button.value ? '' : button.value;
      jobs.querySelectorAll('button').forEach((b) => {
        b.setAttribute('aria-pressed', String(!lit || b.value === lit));
      });
      page.querySelectorAll('.rbtx-stage:not([data-stage=map]) [data-line]').forEach((mark) => {
        mark.hidden = Boolean(lit) && mark.getAttribute('data-line') !== lit;
      });
    });
  }

  /* Strip of parts: bring the current one into view without moving the page. */
  const strip = page.querySelector('[data-strip]');
  const here = strip && strip.querySelector('[aria-current]');
  if (here) {
    strip.scrollLeft = here.offsetLeft - (strip.clientWidth - here.offsetWidth) / 2;
  }

  /* Map of the head: twelve groups, 95 lines. The page carries the part's own group; the rest arrive on the first press. */
  const map = page.querySelector('[data-map]');
  if (map) {
    const list = map.querySelector('[data-lines]');
    const stage = map.querySelector('[data-stage=map] [data-lit]');
    const rings = map.querySelector('[data-stage=map] [data-spots]');
    const tabs = map.querySelector('[data-tabs]');
    const base = map.getAttribute('data-robot');
    let all = null;
    const light = (id) => {
      list.querySelectorAll('button').forEach((b) => {
        b.setAttribute('aria-pressed', String(b.value === id));
      });
      stage.textContent = '';
      if (id) {
        const img = document.createElement('img');
        img.src = base + id.replace(/\./g, '-').toLowerCase() + '.webp';
        img.alt = '';
        stage.append(img);
      }
      if (rings) {
        const row = [...list.querySelectorAll('button')].find((b) => b.value === id);
        rings.textContent = '';
        JSON.parse((row && row.getAttribute('data-s')) || '[]').forEach(([x, y]) => {
          const ring = document.createElement('b');
          ring.style.left = x + '%';
          ring.style.top = y + '%';
          rings.append(ring);
        });
      }
    };
    const el = (tag, cls, text) => {
      const node = document.createElement(tag);
      if (cls) {
        node.className = cls;
      }
      if (text !== undefined) {
        node.textContent = text;
      }
      return node;
    };
    const draw = (key, focus) => {
      const lines = all.filter((line) => line.g === key);
      list.textContent = '';
      lines.forEach((line) => {
        const li = el('li', line.o ? '' : 'is-flat');
        const row = el(line.o ? 'button' : 'div', 'rbtx-ln');
        if (line.o) {
          row.type = 'button';
          row.value = line.id;
          row.setAttribute('data-s', JSON.stringify(line.s || []));
        }
        const name = el('span', 'rbtx-ln-n', line.n);
        name.append(el('small', '', line.pn));
        row.append(el('span', 'rbtx-mono', line.id.slice(4)), name, el('span', 'rbtx-mono', line.q ? '× ' + line.q : ''));
        const link = el('a', '', line.p ? 'Open its page' : 'On the head page');
        link.href = line.u;
        link.setAttribute('aria-label', (line.p ? 'Open the page of ' : 'See on the head page: ') + line.n);
        li.append(row, link);
        list.append(li);
      });
      tabs.querySelectorAll('a').forEach((a) => {
        if (a.getAttribute('data-group') === key) {
          a.setAttribute('aria-current', 'true');
        } else {
          a.removeAttribute('aria-current');
        }
      });
      const first = lines.find((line) => line.id === focus) || lines.find((line) => line.o);
      light(first && first.o ? first.id : '');
    };
    list.addEventListener('click', (event) => {
      const button = event.target.closest('button');
      if (button) {
        light(button.value);
      }
    });
    tabs.addEventListener('click', (event) => {
      const a = event.target.closest('a[data-group]');
      if (!a || event.ctrlKey || event.metaKey || event.shiftKey) {
        return;
      }
      event.preventDefault();
      const key = a.getAttribute('data-group');
      if (all) {
        draw(key);
        return;
      }
      fetch(map.getAttribute('data-lines-url')).then((r) => {
        if (!r.ok) {
          throw new Error(String(r.status));
        }
        return r.json();
      }).then((data) => {
        all = data;
        draw(key);
      }).catch(() => {
        root.location.href = a.href;
      });
    });
  }

  /* On a phone Elin stays in the corner once the big picture is off the screen. */
  const dock = page.querySelector('[data-dock]');
  if (dock && main && 'IntersectionObserver' in root) {
    const seen = new Set();
    const watch = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          seen.add(entry.target);
        } else {
          seen.delete(entry.target);
        }
      });
      dock.classList.toggle('is-on', seen.size === 0 && root.scrollY > 200);
    }, { threshold: 0.05 });
    [main, page.querySelector('[data-stage=map]'), page.querySelector('.rbtx-family'), document.querySelector('.rbtx-foot')].forEach((node) => {
      if (node) {
        watch.observe(node);
      }
    });
  }

  const copy = page.querySelector('[data-copy]');
  if (copy) {
    copy.hidden = false;
    copy.addEventListener('click', () => {
      const text = page.querySelector('[data-urdf]').textContent;
      navigator.clipboard.writeText(text).then(() => {
        copy.textContent = 'Copied';
      }).catch(() => {
        copy.textContent = 'Select the text to copy it';
      });
    });
  }
}());
