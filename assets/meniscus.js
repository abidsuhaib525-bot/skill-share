/* ============================================================
   Meniscus — liquid bottom tab bar, framework-free port.

   The selected tab is a bead; the bar's top edge is a liquid
   surface that dips beneath it. One parametric socket (shoulder
   arc, bowl arc, shoulder arc) is cut into a single SVG path,
   and one critically damped spring drives it. The shoulders
   draw out with speed, so the dip smears behind the bead.

   API:  Meniscus.mount(el, { items, value, onChange })
   ============================================================ */
(() => {
  const clamp = (v, a, b) => (v < a ? a : v > b ? b : v);
  const smooth = (t) => t * t * (3 - 2 * t);

  // Half-width of a socket: a shoulder of radius s tangent to the top edge,
  // a bowl of radius rb centred at (·, by). External tangency.
  const reach = (s, rb, by) => Math.sqrt(Math.max((s + rb) ** 2 - (s - by) ** 2, 1));

  const hexRgb = (s) => {
    const h = s.trim().replace('#', '');
    const n = parseInt(h.length === 3 ? h.replace(/./g, '$&$&') : h, 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
  };
  const mixRgb = (a, b, t) =>
    `${Math.round(a[0] + (b[0] - a[0]) * t)} ${Math.round(a[1] + (b[1] - a[1]) * t)} ${Math.round(a[2] + (b[2] - a[2]) * t)}`;

  /* One closed path. Along the top edge the flat run is interrupted by a
     socket of three tangent arcs: a convex shoulder down, a concave bowl that
     wraps the bead, a shoulder back up. Independent radii = the liquid. */
  function socketPath(g, bx, rb, sL, sR) {
    const { W, H, R } = g;
    const by = 0;
    const wing = (s, side) => {
      const L = s + rb;
      const sx = bx + side * reach(s, rb, by);
      return { sx, tx: sx + ((bx - sx) / L) * s, ty: s + ((by - s) / L) * s };
    };
    const A = wing(sL, -1);
    const B = wing(sR, 1);
    const a0 = Math.atan2(A.ty - by, A.tx - bx);
    const a1 = Math.atan2(B.ty - by, B.tx - bx);
    let sweep = ((a0 - a1) * 180) / Math.PI;
    while (sweep < 0) sweep += 360;
    const large = sweep > 180 ? 1 : 0;
    const n = (v) => v.toFixed(2);
    return (
      `M0 ${n(R)}A${n(R)} ${n(R)} 0 0 1 ${n(R)} 0` +
      `L${n(clamp(A.sx, R, W - R))} 0` +
      `A${n(sL)} ${n(sL)} 0 0 1 ${n(A.tx)} ${n(A.ty)}` +
      `A${n(rb)} ${n(rb)} 0 ${large} 0 ${n(B.tx)} ${n(B.ty)}` +
      `A${n(sR)} ${n(sR)} 0 0 1 ${n(clamp(B.sx, R, W - R))} 0` +
      `L${n(W - R)} 0A${n(R)} ${n(R)} 0 0 1 ${n(W)} ${n(R)}` +
      `L${n(W)} ${n(H - R)}A${n(R)} ${n(R)} 0 0 1 ${n(W - R)} ${n(H)}` +
      `L${n(R)} ${n(H)}A${n(R)} ${n(R)} 0 0 1 0 ${n(H - R)}Z`
    );
  }

  const ICONS = {
    home: '<path d="M3.5 10.6 12 3.9l8.5 6.7"/><path d="M5.7 9.2v9.1a1.6 1.6 0 0 0 1.6 1.6h9.4a1.6 1.6 0 0 0 1.6-1.6V9.2"/><path d="M9.9 19.9v-4.8a1.2 1.2 0 0 1 1.2-1.2h1.8a1.2 1.2 0 0 1 1.2 1.2v4.8"/>',
    steps: '<path d="M4 6.5h9M4 12h13M4 17.5h7"/><circle cx="17.5" cy="6.5" r="1.6"/>',
    grid: '<rect x="3.6" y="3.6" width="7" height="7" rx="1.6"/><rect x="13.4" y="3.6" width="7" height="7" rx="1.6"/><rect x="3.6" y="13.4" width="7" height="7" rx="1.6"/><rect x="13.4" y="13.4" width="7" height="7" rx="1.6"/>',
    play: '<circle cx="12" cy="12" r="8.6"/><path d="M10.2 8.6 16 12l-5.8 3.4Z"/>',
    help: '<circle cx="12" cy="12" r="8.6"/><path d="M9.7 9.4a2.4 2.4 0 1 1 3.3 2.2c-.7.3-1 .9-1 1.6v.3"/><path d="M12 17.1h.01"/>',
  };

  const DEFAULT_ITEMS = [
    { label: 'Top',        icon: ICONS.home,  accent: '#00ff84' },
    { label: 'How it works', icon: ICONS.steps, accent: '#7ef0b0' },
    { label: 'Features',   icon: ICONS.grid,  accent: '#00c56b' },
    { label: 'Player',     icon: ICONS.play,  accent: '#5ff0a8' },
    { label: 'FAQ',        icon: ICONS.help,  accent: '#b9ffd6' },
  ];

  function mount(dock, options = {}) {
    const o = Object.assign({
      items: DEFAULT_ITEMS,
      value: 0,
      stiffness: 150,
      liquid: 1,
      height: 70,
      ariaLabel: 'Sections',
      flip: false,
      inline: false,
      bead: 0,
      gap: 11,
      // how far past the liquid edge the bead hangs; 0 keeps it centred on the edge
      drop: 0,
      onChange: null,
    }, options);

    const items = o.items;
    const accents = items.map((it) => hexRgb(it.accent));

    const uid = 'mn' + Math.random().toString(36).slice(2, 8);
    const geo = { W: 0, H: 0, R: 17, D: 56, RB: 34, S: 12, slots: [], span: 80 };
    const sim = { x: 0, v: 0, target: 0, dragging: false, raf: 0, last: 0 };
    const drag = { pid: -1, startX: 0, suppress: false };
    let index = clamp(o.value | 0, 0, items.length - 1);
    let ready = false;

    const reduce = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- markup ---------- */

    dock.classList.add('mn-dock');
    dock.style.height = o.height + 'px';
    if (o.flip) dock.classList.add('mn-flip');
    if (o.inline) dock.classList.add('mn-inline');

    dock.innerHTML = `
      <span class="mn-ground" aria-hidden="true"></span>
      <svg class="mn-svg" aria-hidden="true" focusable="false" preserveAspectRatio="none">
        <defs>
          <linearGradient id="${uid}-plate" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#ffffff"/>
            <stop offset=".62" stop-color="#f7fbf8"/>
            <stop offset=".58" stop-color="#f6fbf8"/>
            <stop offset="1" stop-color="#ddefe6"/>
          </linearGradient>
          <linearGradient id="${uid}-rim" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#ffffff" stop-opacity="1"/>
            <stop offset=".5" stop-color="#c8e2d4" stop-opacity=".95"/>
            <stop offset="1" stop-color="#a3cdb8" stop-opacity="1"/>
          </linearGradient>
        </defs>
        <g class="mn-mirror">
          <path class="mn-path" fill="url(#${uid}-plate)" stroke="url(#${uid}-rim)" stroke-width="1"/>
        </g>
      </svg>
      <span class="mn-bead" aria-hidden="true">${o.inline ?
        `<svg class="mn-bead-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" ` +
        `stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${items[index].icon}</svg>` : ''}</span>
      <div class="mn-tabs" role="tablist"></div>`;

    const pathEl = dock.querySelector('.mn-path');
    const beadEl = dock.querySelector('.mn-bead');
    const tabsEl = dock.querySelector('.mn-tabs');
    const svgEl = dock.querySelector('.mn-svg');

    tabsEl.setAttribute('aria-label', o.ariaLabel);

    const buttons = items.map((it, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'mn-tab';
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-selected', String(i === index));
      b.tabIndex = i === index ? 0 : -1;
      b.style.setProperty('--mn-accent', it.accent);
      // a horizontal bar has no room for both a glyph and a label, so the
      // glyph lives in the bead and the row is just words
      b.innerHTML = (o.inline ? '' :
        `<svg viewBox="0 0 24 24" class="mn-icon" fill="none" stroke="currentColor" ` +
        `stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${it.icon}</svg>`) +
        `<span class="mn-label">${it.label}</span>`;
      tabsEl.append(b);
      return b;
    });

    /* ---------- paint ---------- */

    const paint = () => {
      if (!geo.slots.length) return;

      // q = signed speed, −1…1. The trailing shoulder draws out long, the
      // leading one tightens: the socket smears behind the weight in it.
      const q = clamp(sim.v / 1100, -1, 1) * (sim.dragging ? 0.5 : 1) * o.liquid;
      const mag = Math.abs(q);
      const sL = clamp(geo.S * (1 + 0.06 * mag + 0.4 * q), geo.S * 0.55, geo.S * 2.1);
      const sR = clamp(geo.S * (1 + 0.06 * mag - 0.4 * q), geo.S * 0.55, geo.S * 2.1);
      pathEl.setAttribute('d', socketPath(geo, sim.x, geo.RB, sL, sR));

      // Volume-preserving squash along the travel.
      const sx = 1 + 0.06 * Math.min(mag, 1);
      beadEl.style.transform = `translate3d(${sim.x.toFixed(2)}px,0,0) scale(${sx.toFixed(3)},${(1 / sx).toFixed(3)})`;

      // Icons rise into the bead as it passes over them.
      let near = 0;
      let nd = Infinity;
      geo.slots.forEach((slot, i) => {
        const dx = Math.abs(sim.x - slot);
        if (dx < nd) { nd = dx; near = i; }
        buttons[i].style.setProperty('--mn-t', smooth(clamp(1 - dx / (geo.span * 0.55), 0, 1)).toFixed(3));
      });
      const side = sim.x >= geo.slots[near] ? 1 : -1;
      const other = clamp(near + side, 0, geo.slots.length - 1);
      const t = other === near ? 0 : clamp(Math.abs(sim.x - geo.slots[near]) / geo.span, 0, 1);
      if (accents[near] && accents[other]) {
        dock.style.setProperty('--mn-glow', mixRgb(accents[near], accents[other], t));
      }
    };

    /* ---------- spring ---------- */

    const loop = (now) => {
      sim.raf = 0;
      const dt = Math.min((now - sim.last) / 1000, 1 / 30);
      sim.last = now;
      // Critically damped (ζ = 1): arrives without overshoot or wobble.
      const K = sim.dragging ? 900 : o.stiffness;
      const C = 2 * Math.sqrt(K);
      let step = dt;
      while (step > 0) {
        const h = Math.min(step, 1 / 240);
        sim.v += (-K * (sim.x - sim.target) - C * sim.v) * h;
        sim.x += sim.v * h;
        step -= h;
      }
      if (Math.abs(sim.x - sim.target) > 0.05 || Math.abs(sim.v) > 0.6 || sim.dragging) {
        paint();
        sim.raf = requestAnimationFrame(loop);
      } else {
        sim.x = sim.target;
        sim.v = 0;
        paint();
      }
    };

    const run = () => {
      if (sim.raf) return;
      sim.last = performance.now();
      sim.raf = requestAnimationFrame(loop);
    };

    // while the page itself is gliding, the bead is not sprung to the finish
    // early — it is placed frame by frame, so bar and content move as one
    let rideFromX = null;

    const rideTo = (to, p) => {
      if (!geo.slots.length || !geo.W) return;
      if (rideFromX === null) rideFromX = sim.x;
      const dest = geo.slots[clamp(to | 0, 0, geo.slots.length - 1)];
      const nx = rideFromX + (dest - rideFromX) * clamp(p, 0, 1);
      if (sim.raf) cancelAnimationFrame(sim.raf);
      sim.raf = 0;
      sim.v = (nx - sim.x) * 60;
      sim.x = sim.target = nx;
      paint();
    };

    const rideEnd = () => {
      rideFromX = null;
    };

    const jumpTo = (to, animate) => {
      rideFromX = null;
      sim.target = to;
      if (!animate || (reduce() && !sim.dragging)) {
        sim.x = to;
        sim.v = 0;
        paint();
        return;
      }
      run();
    };

    /* ---------- measure ---------- */

    const measure = () => {
      const r = dock.getBoundingClientRect();
      const W = Math.round(r.width);
      const H = Math.round(r.height);
      if (W < 40 || H < 30) return false;

      geo.slots = buttons.map((b) => {
        const br = b.getBoundingClientRect();
        return br.left - r.left + br.width / 2;
      });
      geo.span = geo.slots.length > 1 ? geo.slots[1] - geo.slots[0] : W;
      geo.W = W;
      geo.H = H;
      geo.R = clamp(H * 0.2, 13, 20);

      let D = o.bead || Math.min(H * 0.68, geo.span * 0.78);
      // shrink only when the diameter was derived: an explicit bead is a
      // design decision, and its socket shoulders clamp on their own
      const room = geo.slots[0] - geo.R - 6;
      if (!o.bead) {
        for (let i = 0; i < 3; i++) {
          const hw = reach(D * 0.26, D / 2 + o.gap, 0);
          if (hw <= room || room < 8) break;
          D *= room / hw;
        }
      }
      geo.D = Math.max(Math.round(D), 24);
      geo.S = geo.D * 0.26;
      // the bowl has to hold only the part of the bead that sits inside the
      // plate, so a bead that hangs lower needs a shallower bite
      geo.RB = Math.max(6, geo.D / 2 - o.drop + o.gap);

      svgEl.setAttribute('viewBox', `0 0 ${W} ${H}`);
      const mirrorGroup = dock.querySelector('.mn-mirror');
      if (mirrorGroup) {
        mirrorGroup.setAttribute('transform', o.flip ? `translate(0,${H}) scale(1,-1)` : 'translate(0,0)');
      }
      dock.style.setProperty('--mn-bead', `${geo.D}px`);
      dock.style.setProperty('--mn-drop', `${o.drop}px`);
      dock.style.setProperty('--mn-rise', `${(H / 2).toFixed(1)}px`);
      dock.style.setProperty('--mn-r', `${geo.R.toFixed(1)}px`);
      return true;
    };

    const layout = () => {
      if (!measure()) return;
      if (sim.raf) cancelAnimationFrame(sim.raf);
      sim.raf = 0;
      sim.x = sim.target = geo.slots[index];
      sim.v = 0;
      paint();
      if (!ready) {
        ready = true;
        beadEl.style.opacity = '1';
      }
    };

    /* ---------- selection ---------- */

    const beadIcon = dock.querySelector('.mn-bead-icon');

    const select = (i, focus) => {
      const n = (i + items.length) % items.length;
      const changed = n !== index;
      index = n;
      if (beadIcon && changed) beadIcon.innerHTML = items[n].icon;
      buttons.forEach((b, bi) => {
        b.setAttribute('aria-selected', String(bi === n));
        b.tabIndex = bi === n ? 0 : -1;
      });
      // a handler that returns true says "I will walk the bead there myself",
      // so it is not sprung ahead of the content
      const driven = changed && o.onChange?.(n) === true;
      if (!driven) jumpTo(geo.slots[n], true);
      if (focus) buttons[n].focus();
    };

    buttons.forEach((b, i) => {
      b.addEventListener('click', () => {
        if (drag.suppress) return;
        select(i);
      });
    });

    tabsEl.addEventListener('keydown', (e) => {
      const step = ({ ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 })[e.key];
      let next = null;
      if (step) next = index + step;
      else if (e.key === 'Home') next = 0;
      else if (e.key === 'End') next = items.length - 1;
      if (next === null) return;
      e.preventDefault();
      select(next, true);
    });

    /* ---------- drag the bead ---------- */

    dock.addEventListener('pointerdown', (e) => {
      if (e.button !== 0 && e.pointerType === 'mouse') return;
      drag.pid = e.pointerId;
      drag.startX = e.clientX;
      drag.suppress = false;
    });

    dock.addEventListener('pointermove', (e) => {
      if (e.pointerId !== drag.pid) return;
      if (!sim.dragging && Math.abs(e.clientX - drag.startX) < 7) return;
      if (!sim.dragging) {
        sim.dragging = true;
        drag.suppress = true;
        dock.dataset.dragging = '';
        try { dock.setPointerCapture(drag.pid); } catch { /* no live pointer: still drag */ }
      }
      e.preventDefault();
      const r = dock.getBoundingClientRect();
      sim.target = clamp(e.clientX - r.left, geo.slots[0], geo.slots[geo.slots.length - 1]);
      run();
    });

    const release = (e) => {
      if (e.pointerId !== drag.pid) return;
      drag.pid = -1;
      if (!sim.dragging) return;
      sim.dragging = false;
      delete dock.dataset.dragging;
      let near = 0;
      let nd = Infinity;
      geo.slots.forEach((slot, i) => {
        const d = Math.abs(sim.target - slot);
        if (d < nd) { nd = d; near = i; }
      });
      select(near);
      setTimeout(() => { drag.suppress = false; }, 0);
    };

    dock.addEventListener('pointerup', release);
    dock.addEventListener('pointercancel', release);

    /* ---------- boot ---------- */

    layout();
    const ro = new ResizeObserver(layout);
    ro.observe(dock);

    return {
      rideTo,
      rideEnd,
      set(next, animate = true) {
        const n = clamp(next | 0, 0, items.length - 1);
        if (n === index) return;
        index = n;
        rideFromX = null;
        if (beadIcon) beadIcon.innerHTML = items[n].icon;
        buttons.forEach((b, bi) => {
          b.setAttribute('aria-selected', String(bi === n));
          b.tabIndex = bi === n ? 0 : -1;
        });
        jumpTo(geo.slots[n], animate);
      },
      get index() { return index; },
      destroy() {
        ro.disconnect();
        cancelAnimationFrame(sim.raf);
      },
    };
  }

  window.Meniscus = { mount, DEFAULT_ITEMS, socketPath };
})();