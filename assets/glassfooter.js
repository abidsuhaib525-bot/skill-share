/* ===========================================================
   Copyclass — liquid glass wordmark footer
   Vanilla port of the React original: the glass plate, its
   elastic edges, the pointer lens, click ripples, and a real
   three.js glass wordmark. No build step, no framework.
   =========================================================== */

import * as THREE from './vendor/three.module.min.js';
import { FontLoader } from './vendor/FontLoader.js';
import { TextGeometry } from './vendor/TextGeometry.js';

const PADDING = 32;              // overscan the elastic edges pull into
const RIPPLE_DURATION = 1.25;
const CONTROL = 'a,button,input,textarea,select,[contenteditable]';
const NS = 'http://www.w3.org/2000/svg';

const smoothstep = (x) => {
  const t = Math.max(0, Math.min(1, x));
  return t * t * (3 - 2 * t);
};
const round = (n) => Number(n.toFixed(3));

const arrowUpRight = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>';
const arrowRight = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6"/></svg>';

const GROUPS = [
  {
    title: 'Explore',
    links: [
      { label: 'How it works', href: '#how' },
      { label: 'Features', href: '#features' },
      { label: 'Player', href: '#player' },
      { label: 'FAQ', href: '#faq' },
    ],
  },
  {
    title: 'Account',
    links: [
      { label: 'Open the app', href: '/app' },
      { label: 'Log in', href: '/login' },
      { label: 'Create account', href: '/signup' },
    ],
  },
  {
    title: 'This site',
    links: [
      { label: 'Admin panel', href: '/admin' },
      { label: 'Personal use', href: '#faq' },
      { label: 'Back to top', href: '#top' },
    ],
  },
];

/* ---------------------------------------------------------------
   A painted backdrop. The glass needs something behind it to
   magnify, and a canvas costs no request and cannot CORS-block.
   --------------------------------------------------------------- */
function paintBackdrop(w, h, strong) {
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext('2d');
  const base = ctx.createLinearGradient(0, 0, w, h);
  base.addColorStop(0, '#0b3a28');
  base.addColorStop(0.3, '#0f7d4e');
  base.addColorStop(0.58, '#39e58f');
  base.addColorStop(0.8, '#c8ffe4');
  base.addColorStop(1, '#0a2418');
  ctx.fillStyle = base;
  ctx.fillRect(0, 0, w, h);
  const blobs = [
    [0.1, 0.18, 0.4, 'rgba(0, 255, 132, .8)'],
    [0.44, 0.06, 0.28, 'rgba(255, 255, 255, .9)'],
    [0.88, 0.28, 0.36, 'rgba(4, 40, 26, .75)'],
    [0.6, 0.92, 0.44, 'rgba(0, 197, 107, .85)'],
    [0.3, 0.66, 0.22, 'rgba(255, 255, 255, .55)'],
  ];
  const reach = Math.max(w, h) * (strong ? 1.15 : 1);
  for (const [bx, by, br, colour] of blobs) {
    const g = ctx.createRadialGradient(bx * w, by * h, 0, bx * w, by * h, br * reach);
    g.addColorStop(0, colour);
    g.addColorStop(1, 'rgba(255, 255, 255, 0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, w, h);
  }
  return canvas;
}

/* ---------------------------------------------------------------
   Markup
   --------------------------------------------------------------- */
function buildMarkup(host) {
  const group = GROUPS.map((g) => [
    '<nav aria-label="' + g.title + '">',
    '<h3>' + g.title + '</h3>',
    g.links.map((l) => '<a href="' + l.href + '">' + l.label + arrowUpRight + '</a>').join(''),
    '</nav>',
  ].join('')).join('');

  host.classList.add('lgwf');
  host.innerHTML = [
    '<div class="g-footer-frame">',
    '<footer class="g-footer" aria-label="Copyclass">',
    '<div class="g-footer-surface g-material" aria-hidden="true"></div>',
    '<div class="g-footer-content">',
    '<div class="g-footer-intro">',
    '<a class="g-footer-brand" href="/"><span class="g-footer-brand-icon" aria-hidden="true">C</span>Copyclass</a>',
    '<h2>Class ka link. Poora course.</h2>',
    '<p>Skillshare link paste karein &mdash; poora class HD mein dekhein ya download karein. Koi Skillshare plan nahi chahiye.</p>',
    '<a class="g-footer-cta" href="/signup">Start free ' + arrowRight + '</a>',
    '</div>',
    '<div class="g-footer-links g-material">' + group + '</div>',
    '</div>',
    '<div class="g-footer-bottom"><span>&copy; 2026 Copyclass</span><span><i class="g-footer-dot" aria-hidden="true"></i>Personal use</span></div>',
    '<div class="g-wordmark-canvas" aria-hidden="true"><span class="g-wordmark-fallback">Copyclass</span></div>',
    '</footer>',
    '</div>',
  ].join('');
}

/* ---------------------------------------------------------------
   Glass optics: a displacement map built from the element's own
   rounded shape, so the rim bends what is behind it. Chromium
   only; every other engine keeps the plain CSS glass.
   --------------------------------------------------------------- */
function useOptics(el) {
  if (!/Chrome|Chromium|Edg/.test(navigator.userAgent) || /CriOS/.test(navigator.userAgent)) return;
  let frame = 0;
  const build = () => {
    frame = 0;
    const w = Math.round(el.offsetWidth);
    const h = Math.round(el.offsetHeight);
    if (!w || !h) return;
    const strength = parseFloat(getComputedStyle(el).getPropertyValue('--glass-distortion')) || 0;
    const radius = Math.min(parseFloat(getComputedStyle(el).borderTopLeftRadius) || 20, w / 2, h / 2);
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(w * 0.5);
    canvas.height = Math.ceil(h * 0.5);
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    const image = ctx.createImageData(canvas.width, canvas.height);
    const data = image.data;
    const distance = (x, y) => {
      const qx = Math.abs(x - w / 2) - w / 2 + radius;
      const qy = Math.abs(y - h / 2) - h / 2 + radius;
      return Math.hypot(Math.max(qx, 0), Math.max(qy, 0)) + Math.min(Math.max(qx, qy), 0) - radius;
    };
    const bevel = Math.min(16, h * 0.28);
    for (let py = 0; py < canvas.height; py++) {
      for (let px = 0; px < canvas.width; px++) {
        const x = ((px + 0.5) * w) / canvas.width;
        const y = ((py + 0.5) * h) / canvas.height;
        const d = distance(x, y);
        const bend = d < 0 ? Math.sin(Math.min(1, -d / bevel) * Math.PI) : 0;
        const nx = (distance(x + 1, y) - distance(x - 1, y)) * 0.5;
        const ny = (distance(x, y + 1) - distance(x, y - 1)) * 0.5;
        const len = Math.hypot(nx, ny) || 1;
        const i = (py * canvas.width + px) * 4;
        data[i] = 128 + (nx / len) * bend * 110;
        data[i + 1] = 128 + (ny / len) * bend * 110;
        data[i + 2] = 128;
        data[i + 3] = 255;
      }
    }
    ctx.putImageData(image, 0, 0);

    const id = 'gf-optics-' + Math.random().toString(36).slice(2, 8);
    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('width', '0');
    svg.setAttribute('height', '0');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.position = 'absolute';
    svg.style.pointerEvents = 'none';
    const defs = document.createElementNS(NS, 'defs');
    const filter = document.createElementNS(NS, 'filter');
    filter.setAttribute('id', id);
    filter.setAttribute('x', '0');
    filter.setAttribute('y', '0');
    filter.setAttribute('width', '100%');
    filter.setAttribute('height', '100%');
    filter.setAttribute('color-interpolation-filters', 'sRGB');
    const map = document.createElementNS(NS, 'feImage');
    map.setAttribute('href', canvas.toDataURL());
    map.setAttribute('width', '100%');
    map.setAttribute('height', '100%');
    map.setAttribute('preserveAspectRatio', 'none');
    map.setAttribute('result', 'lens');
    const displace = document.createElementNS(NS, 'feDisplacementMap');
    displace.setAttribute('in', 'SourceGraphic');
    displace.setAttribute('in2', 'lens');
    displace.setAttribute('scale', String(strength));
    displace.setAttribute('xChannelSelector', 'R');
    displace.setAttribute('yChannelSelector', 'G');
    filter.append(map, displace);
    defs.append(filter);
    svg.append(defs);
    el.append(svg);
    el.style.setProperty('--glass-refraction', 'url(#' + id + ')');
  };
  const queue = () => {
    if (frame) return;
    frame = requestAnimationFrame(build);
  };
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(queue);
  new ResizeObserver(queue).observe(el);
  return queue;
}

/* ---------------------------------------------------------------
   Elastic edges, pointer lens and click ripples
   --------------------------------------------------------------- */
function motion(frameEl, footerEl, reduced, intensity, rippleStrength, diameter) {
  const surface = frameEl.querySelector('.g-footer-rim');
  const outline = surface.querySelector('.g-footer-wave');
  const clipping = surface.querySelector('clipPath > path');
  const lens = frameEl.querySelector('.g-footer-pointer-lens');
  const rippleNodes = Array.from(surface.querySelectorAll('.g-footer-ripple'));
  const rippleCircles = rippleNodes.map((n) => Array.from(n.querySelectorAll('circle')));
  const waves = rippleNodes.map(() => null);
  let nextWave = 0;

  const edges = Array.from({ length: 4 }, () => ({ value: 0, velocity: 0, target: 0, center: 0 }));
  const pointer = { x: 0, y: 0, tx: 0, ty: 0, visible: 0, tVisible: 0, ready: false };
  const enabled = !reduced && intensity > 0;
  let width = 1;
  let height = 1;
  let radius = 28;
  let raf = 0;
  let last = 0;
  let inView = true;
  let contact = null;
  let hasPointer = false;

  const point = (p) => round(p.x + PADDING) + ' ' + round(p.y + PADDING);

  const bend = (at, length, edge) => {
    const taper = smoothstep((at - radius) / 26) * smoothstep((length - radius - at) / 26);
    return (edge.value * Math.exp(-((at - edge.center) ** 2) / (2 * 55 * 55))) * taper;
  };

  function draw() {
    let d = 'M' + point({ x: radius, y: 0 });
    const curve = (fn, length) => {
      const count = Math.max(12, Math.min(90, Math.ceil(length / 12)));
      const step = 1 / count;
      const tangent = (t) => {
        const a = fn(t - 0.001);
        const b = fn(t + 0.001);
        return { x: (b.x - a.x) / 0.002, y: (b.y - a.y) / 0.002 };
      };
      for (let i = 0; i < count; i++) {
        const t = i * step;
        const a = fn(t);
        const b = fn(t + step);
        const ta = tangent(t);
        const tb = tangent(t + step);
        d += ' C' + point({ x: a.x + (ta.x * step) / 3, y: a.y + (ta.y * step) / 3 })
           + ' ' + point({ x: b.x - (tb.x * step) / 3, y: b.y - (tb.y * step) / 3 })
           + ' ' + point(b);
      }
    };
    curve((t) => { const x = radius + t * (width - 2 * radius); return { x, y: -bend(x, width, edges[0]) }; }, width - 2 * radius);
    d += ' Q' + point({ x: width, y: 0 }) + ' ' + point({ x: width, y: radius });
    curve((t) => { const y = radius + t * (height - 2 * radius); return { x: width + bend(y, height, edges[1]), y }; }, height - 2 * radius);
    d += ' Q' + point({ x: width, y: height }) + ' ' + point({ x: width - radius, y: height });
    curve((t) => { const x = width - radius - t * (width - 2 * radius); return { x, y: height + bend(x, width, edges[2]) }; }, width - 2 * radius);
    d += ' Q' + point({ x: 0, y: height }) + ' ' + point({ x: 0, y: height - radius });
    curve((t) => { const y = height - radius - t * (height - 2 * radius); return { x: -bend(y, height, edges[3]), y }; }, height - 2 * radius);
    d += ' Q' + point({ x: 0, y: 0 }) + ' ' + point({ x: radius, y: 0 }) + ' Z';
    outline.setAttribute('d', d);
    if (clipping) clipping.setAttribute('d', d);
  }

  function targets() {
    const spots = [
      { at: pointer.x, out: -pointer.y, length: width },
      { at: pointer.y, out: pointer.x - width, length: height },
      { at: pointer.x, out: pointer.y - height, length: width },
      { at: pointer.y, out: -pointer.x, length: height },
    ];
    spots.forEach(({ at, out, length }, i) => {
      const edge = edges[i];
      if (hasPointer && at > radius && at < length - radius && Math.abs(out) < 75) {
        edge.center = at;
        const proximity = smoothstep(1 - Math.abs(out) / 75);
        edge.target = Math.max(-12, Math.min(22, 12 + out * 0.8)) * proximity * intensity;
      } else {
        edge.target = 0;
      }
    });
  }

  function locate(event) {
    const box = footerEl.getBoundingClientRect();
    return {
      x: ((event.clientX - box.left) * width) / box.width,
      y: ((event.clientY - box.top) * height) / box.height,
    };
  }

  function ripple(event) {
    if (!enabled || rippleStrength === 0 || !inView || document.hidden) return;
    if (event.button !== 0 || !event.isPrimary) return;
    if (event.target instanceof Element && event.target.closest(CONTROL)) return;
    const at = locate(event);
    if (at.x < 0 || at.x > width || at.y < 0 || at.y > height || !waves.length) return;
    const slot = nextWave++ % waves.length;
    waves[slot] = { ...at, age: 0, reach: Math.max(100, Math.min(270, width * 0.3)) };
    rippleNodes[slot].setAttribute('transform', 'translate(' + (at.x + PADDING) + ' ' + (at.y + PADDING) + ')');
    rippleNodes[slot].style.opacity = '0';
    wake();
  }

  function drawRipples(dt) {
    waves.forEach((wave, i) => {
      if (!wave) return;
      wave.age += dt;
      const progress = Math.min(1, wave.age / RIPPLE_DURATION);
      const r = 18 + wave.reach * (1 - (1 - progress) ** 2);
      const fadeIn = smoothstep(wave.age / 0.09);
      rippleNodes[i].style.opacity = String(Math.min(1, rippleStrength * 0.8 * fadeIn * (1 - progress) ** 1.4));
      rippleCircles[i].forEach((circle) => circle.setAttribute('r', String(round(r))));
      if (progress === 1) {
        waves[i] = null;
        rippleNodes[i].style.opacity = '0';
      }
    });
  }

  function tick(now) {
    raf = 0;
    if (!enabled || !inView || document.hidden) {
      last = 0;
      return;
    }
    const dt = Math.min(0.05, Math.max(0.001, (now - (last || now - 16.67)) / 1000));
    last = now;
    const follow = 1 - Math.exp(-18 * dt);
    const fade = 1 - Math.exp(-16 * dt);
    pointer.x += (pointer.tx - pointer.x) * follow;
    pointer.y += (pointer.ty - pointer.y) * follow;
    pointer.visible += (pointer.tVisible - pointer.visible) * fade;
    targets();
    const steps = Math.ceil(dt / (1 / 120));
    const h = dt / steps;
    for (let s = 0; s < steps; s++) {
      for (const edge of edges) {
        edge.velocity += (-260 * (edge.value - edge.target) - 18 * edge.velocity) * h;
        edge.value += edge.velocity * h;
        if (Math.abs(edge.value) > 29) {
          edge.value = Math.sign(edge.value) * 29;
          edge.velocity = 0;
        }
      }
    }
    draw();
    drawRipples(dt);
    lens.style.transform = 'translate3d(' + round(pointer.x - diameter / 2) + 'px,' + round(pointer.y - diameter / 2) + 'px,0)';
    lens.style.opacity = String(round(pointer.visible));
    const unsettled = edges.some((e) => Math.abs(e.value - e.target) > 0.015 || Math.abs(e.velocity) > 0.05)
      || Math.abs(pointer.x - pointer.tx) + Math.abs(pointer.y - pointer.ty) > 0.1
      || Math.abs(pointer.visible - pointer.tVisible) > 0.002
      || waves.some(Boolean);
    if (unsettled) {
      wake();
    } else {
      edges.forEach((e) => { e.value = e.target; e.velocity = 0; });
      draw();
      pointer.visible = pointer.tVisible;
      lens.style.opacity = String(pointer.visible);
      last = 0;
    }
  }

  function wake() {
    if (enabled && inView && !document.hidden && !raf) raf = requestAnimationFrame(tick);
  }

  function reset(immediate) {
    hasPointer = false;
    contact = null;
    pointer.tVisible = 0;
    edges.forEach((e) => { e.target = 0; });
    if (immediate) {
      cancelAnimationFrame(raf);
      raf = 0;
      last = 0;
      pointer.visible = 0;
      pointer.ready = false;
      waves.fill(null);
      rippleNodes.forEach((n) => { n.style.opacity = '0'; });
      edges.forEach((e) => { e.value = 0; e.velocity = 0; });
      lens.style.opacity = '0';
      draw();
    } else {
      wake();
    }
  }

  function update(event) {
    if (!enabled || !inView || document.hidden) return;
    const at = locate(event);
    const near = at.x > -75 && at.x < width + 75 && at.y > -75 && at.y < height + 75;
    if (!near) {
      if (hasPointer) reset(false);
      return;
    }
    const control = event.target instanceof Element && !!event.target.closest(CONTROL);
    if (!pointer.ready) {
      pointer.x = at.x;
      pointer.y = at.y;
      pointer.ready = true;
    }
    pointer.tx = at.x;
    pointer.ty = at.y;
    pointer.tVisible = control ? 0.18 : 1;
    hasPointer = true;
    wake();
  }

  function resize() {
    width = Math.max(1, footerEl.offsetWidth);
    height = Math.max(1, footerEl.offsetHeight);
    radius = Math.min(parseFloat(getComputedStyle(footerEl).borderTopLeftRadius) || 28, width / 2, height / 2);
    surface.setAttribute('viewBox', '0 0 ' + (width + PADDING * 2) + ' ' + (height + PADDING * 2));
    // an SVG has no definite height of its own, so the CSS percentages
    // collapse to the intrinsic 20px box and the rim disappears
    surface.style.width = width + PADDING * 2 + 'px';
    surface.style.height = height + PADDING * 2 + 'px';
    reset(true);
  }

  const resizeObserver = new ResizeObserver(resize);
  resizeObserver.observe(footerEl);
  resize();

  if (typeof IntersectionObserver === 'function') {
    new IntersectionObserver(([entry]) => {
      inView = entry.isIntersecting;
      if (!inView) reset(true);
    }).observe(footerEl);
  }

  if (!enabled) return;

  window.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'touch' && e.pointerId !== contact) return;
    update(e);
  }, { passive: true });

  window.addEventListener('pointerdown', (e) => {
    ripple(e);
    if (e.pointerType !== 'touch') { update(e); return; }
    if (e.target instanceof Element && e.target.closest(CONTROL)) return;
    const at = locate(e);
    if (at.x < -24 || at.x > width + 24 || at.y < -24 || at.y > height + 24) return;
    contact = e.pointerId;
    update(e);
  }, { passive: true });

  const release = (e) => {
    if (e.type === 'pointercancel') { reset(true); return; }
    if (e.pointerId === contact) reset(false);
  };
  window.addEventListener('pointerup', release, { passive: true });
  window.addEventListener('pointercancel', release, { passive: true });
  document.addEventListener('pointerout', (e) => { if (!e.relatedTarget) reset(false); }, { passive: true });
  window.addEventListener('scroll', () => { if (hasPointer || waves.some(Boolean)) reset(true); }, { passive: true, capture: true });
  window.addEventListener('blur', () => reset(true));
  document.addEventListener('visibilitychange', () => { if (document.hidden) reset(true); });
}

/* ---------------------------------------------------------------
   The wordmark: real extruded glass, refracted over a painted
   backdrop, composited through a mask so the page shows through.
   --------------------------------------------------------------- */
function wordmark(hostEl, text, reduced) {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
  } catch (error) {
    return;
  }
  hostEl.innerHTML = '';
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
  renderer.setClearColor(0, 0);
  renderer.toneMapping = THREE.NoToneMapping;
  renderer.domElement.setAttribute('aria-hidden', 'true');
  hostEl.append(renderer.domElement);

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(28, 1, 0.1, 100);
  const material = new THREE.MeshPhysicalMaterial({
    color: 'white',
    metalness: 0,
    roughness: 0.015,
    transmission: 1,
    thickness: 1.15,
    ior: 1.5,
    clearcoat: 0,
    envMapIntensity: 0.75,
    attenuationColor: '#b9f5d6',
    attenuationDistance: 1.6,
  });

  const group = new THREE.Group();
  const letters = [];
  const pivot = new THREE.Group();
  pivot.rotation.x = -0.055;
  pivot.add(group);
  scene.add(pivot);

  const colorTarget = new THREE.WebGLRenderTarget(1, 1, { type: THREE.HalfFloatType, samples: 2 });
  const maskTarget = new THREE.WebGLRenderTarget(1, 1, { samples: 2 });
  const maskMaterial = new THREE.MeshBasicMaterial({ color: 0xffffff, toneMapped: false });
  const composite = new THREE.Scene();
  const quadMaterial = new THREE.ShaderMaterial({
    uniforms: { color: { value: colorTarget.texture }, mask: { value: maskTarget.texture } },
    vertexShader: 'varying vec2 vUv; void main(){ vUv = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }',
    fragmentShader: [
      'uniform sampler2D color;',
      'uniform sampler2D mask;',
      'varying vec2 vUv;',
      'void main(){',
      '  gl_FragColor = vec4(texture2D(color, vUv).rgb, texture2D(mask, vUv).r);',
      '  #include <colorspace_fragment>',
      '}',
    ].join('\n'),
    transparent: true,
    depthWrite: false,
    depthTest: false,
  });
  const quad = new THREE.Mesh(new THREE.PlaneGeometry(2, 2), quadMaterial);
  composite.add(quad);
  const quadCamera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);

  const backdrop = paintBackdrop(512, 512, true);
  const photo = new THREE.CanvasTexture(backdrop);
  photo.colorSpace = THREE.SRGBColorSpace;
  scene.background = photo;

  const env = new THREE.CanvasTexture(paintBackdrop(1024, 512, false));
  env.colorSpace = THREE.SRGBColorSpace;
  env.mapping = THREE.EquirectangularReflectionMapping;
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromEquirectangular(env).texture;

  let frame = 0;
  let advance = 0;
  let ready = false;
  let model = new THREE.Vector3(1, 1, 1);

  function render() {
    if (frame) return;
    frame = requestAnimationFrame(() => {
      frame = 0;
      renderer.setRenderTarget(colorTarget);
      renderer.render(scene, camera);
      const background = scene.background;
      scene.background = new THREE.Color(0);
      scene.overrideMaterial = maskMaterial;
      renderer.setRenderTarget(maskTarget);
      renderer.render(scene, camera);
      scene.background = background;
      scene.overrideMaterial = null;
      renderer.setRenderTarget(null);
      renderer.render(composite, quadCamera);
    });
  }

  function resize() {
    const box = hostEl.getBoundingClientRect();
    if (!box.width || !box.height || !ready) return;
    renderer.setSize(box.width, box.height);
    const dpr = renderer.getPixelRatio();
    colorTarget.setSize(Math.round(box.width * dpr), Math.round(box.height * dpr));
    maskTarget.setSize(Math.round(box.width * dpr), Math.round(box.height * dpr));
    camera.aspect = box.width / box.height;
    // fit the measured model, not a guess from the advance width
    const half = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
    const fitHeight = model.y / 2 / half;
    const fitWidth = model.x / 2 / (half * camera.aspect);
    // 1.3 leaves room for the perspective flare of the front face and the
    // lean animation, which would otherwise push the outer letters past the plate
    camera.position.set(0, 0, Math.max(fitHeight, fitWidth) * 1.22 + model.z / 2 + 0.1);
    camera.lookAt(0, 0, 0);
    camera.updateProjectionMatrix();
    render();
  }

  new FontLoader().load('/assets/fonts/helvetiker-bold.typeface.json', (font) => {
    for (const character of (text || 'Copyclass').slice(0, 12)) {
      const geometry = new TextGeometry(character, {
        font,
        size: 1,
        // this build of TextGeometry reads 'height'; 'depth' is ignored and
        // silently falls back to 50, which turns the letters into shards
        height: 0.3,
        depth: 0.3,
        curveSegments: 16,
        bevelEnabled: true,
        bevelSegments: 6,
        bevelSize: 0.035,
        bevelThickness: 0.065,
      });
      geometry.computeBoundingBox();
      const size = geometry.boundingBox.getSize(new THREE.Vector3());
      const mesh = new THREE.Mesh(geometry, material);
      mesh.position.set(advance, -0.5, 0);
      advance += size.x + 0.155;
      letters.push(mesh);
      group.add(mesh);
    }
    // centre on the real bounding box so the fit is exact for any word
    const bounds = new THREE.Box3().setFromObject(group);
    const middle = bounds.getCenter(new THREE.Vector3());
    group.position.x -= middle.x;
    group.position.y -= middle.y;
    bounds.getSize(model);
    ready = true;
    new ResizeObserver(resize).observe(hostEl);
    resize();
    requestAnimationFrame(resize);

    letters.forEach((letter) => {
      letter.rotation.y = -0.27;
      letter.rotation.x = 0.12;
      letter.position.z = -0.5;
    });
    render();

    if (reduced || typeof IntersectionObserver !== 'function') {
      letters.forEach((letter) => { letter.rotation.set(0, 0, 0); letter.position.z = 0; });
      render();
      return;
    }
    const watcher = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      watcher.disconnect();
      const started = performance.now();
      const step = (now) => {
        let moving = false;
        letters.forEach((letter, i) => {
          const p = Math.min(1, Math.max(0, (now - started - i * 65) / 1400));
          const eased = p === 1 ? 1 : 1 - Math.pow(2, -10 * p);
          letter.rotation.y = -0.27 * (1 - eased);
          letter.rotation.x = 0.12 * (1 - eased);
          letter.position.z = -0.5 * (1 - eased);
          if (p < 1) moving = true;
        });
        render();
        if (moving) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    }, { threshold: 0.12 });
    watcher.observe(hostEl);
  }, undefined, () => {
    hostEl.innerHTML = '<span class="g-wordmark-fallback">' + text + '</span>';
  });

  if (reduced) return;

  // the whole word leans toward the pointer, then settles back on its own
  const lean = { x: -0.055, y: 0, tx: -0.055, ty: 0 };
  let leaning = 0;
  const leanTick = () => {
    leaning = 0;
    const dx = lean.ty - lean.y;
    const dy = lean.tx - lean.x;
    lean.y += dx * 0.14;
    lean.x += dy * 0.14;
    pivot.rotation.y = lean.y;
    pivot.rotation.x = lean.x;
    render();
    if (Math.abs(dx) > 0.0005 || Math.abs(dy) > 0.0005) leaning = requestAnimationFrame(leanTick);
  };
  const nudge = () => { if (!leaning) leaning = requestAnimationFrame(leanTick); };
  hostEl.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;
    const box = hostEl.getBoundingClientRect();
    lean.ty = ((event.clientX - box.x) / box.width - 0.5) * 0.18;
    lean.tx = -0.055 + ((event.clientY - box.y) / box.height - 0.5) * 0.16;
    nudge();
  });
  hostEl.addEventListener('pointerleave', () => {
    lean.ty = 0;
    lean.tx = -0.055;
    nudge();
  });
}

/* ---------------------------------------------------------------
   Mount
   --------------------------------------------------------------- */
function init(host) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  buildMarkup(host);

  const frameEl = host.querySelector('.g-footer-frame');
  const footerEl = host.querySelector('.g-footer');
  const linksEl = host.querySelector('.g-footer-links');
  const markEl = host.querySelector('.g-wordmark-canvas');

  // the socket the surface is clipped to, and the rim path drawn on top
  const svg = document.createElementNS(NS, 'svg');
  svg.setAttribute('class', 'g-footer-rim g-footer-liquid');
  svg.setAttribute('aria-hidden', 'true');
  svg.setAttribute('preserveAspectRatio', 'none');
  const defs = document.createElementNS(NS, 'defs');
  const clipPath = document.createElementNS(NS, 'clipPath');
  clipPath.setAttribute('id', 'gf-clip');
  clipPath.setAttribute('clipPathUnits', 'userSpaceOnUse');
  clipPath.append(document.createElementNS(NS, 'path'));
  defs.append(clipPath);
  const rippleLayer = document.createElementNS(NS, 'g');
  rippleLayer.setAttribute('clip-path', 'url(#gf-clip)');
  for (let i = 0; i < 3; i++) {
    const g = document.createElementNS(NS, 'g');
    g.setAttribute('class', 'g-footer-ripple');
    g.setAttribute('opacity', '0');
    for (const cls of ['g-footer-ripple-shadow', 'g-footer-ripple-highlight']) {
      const circle = document.createElementNS(NS, 'circle');
      circle.setAttribute('class', cls);
      circle.setAttribute('r', '0');
      circle.setAttribute('vector-effect', 'non-scaling-stroke');
      if (cls.endsWith('shadow')) circle.setAttribute('cy', '1.5');
      g.append(circle);
    }
    rippleLayer.append(g);
  }
  const rimPath = document.createElementNS(NS, 'path');
  rimPath.setAttribute('class', 'g-footer-wave');
  rimPath.setAttribute('vector-effect', 'non-scaling-stroke');
  svg.append(defs, rippleLayer, rimPath);
  frameEl.append(svg);

  const surface = host.querySelector('.g-footer-surface');
  surface.style.clipPath = 'url(#gf-clip)';

  const lens = document.createElement('div');
  lens.className = 'g-footer-pointer-lens g-material';
  lens.setAttribute('aria-hidden', 'true');
  frameEl.append(lens);

  useOptics(linksEl);
  motion(frameEl, footerEl, reduced, 1, 1, 32);
  wordmark(markEl, 'Copyclass', reduced);

  if (typeof IntersectionObserver === 'function') {
    const watcher = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return;
      watcher.disconnect();
      host.classList.add('is-in');
    }, { threshold: 0.1 });
    watcher.observe(footerEl);
  } else {
    host.classList.add('is-in');
  }
}

const host = document.getElementById('glass-footer');
if (host) init(host);
