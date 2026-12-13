/* ============================================================
   Motion layer — splash, hero timeline, scroll choreography.
   GSAP + ScrollTrigger. If they are missing, everything still
   shows: every animation here is a progressive enhancement.
   ============================================================ */
(() => {
  const root = document.documentElement;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasGsap = typeof window.gsap !== 'undefined';
  const gsap = window.gsap;

  /* ---------- splash ---------- */

  const splash = document.getElementById('splash');
  const finishSplash = () => {
    if (!splash) return;
    splash.style.display = 'none';
    root.classList.remove('is-loading');
  };

  // hard safety: never trap the page behind the splash
  setTimeout(finishSplash, 4200);

  if (!hasGsap || reduced) {
    finishSplash();
    document.querySelectorAll('.reveal').forEach((el) => el.classList.add('in'));
    return;
  }

  const ScrollTrigger = window.ScrollTrigger;
  if (ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

  /* ---------- background tab: no rAF, so no animation ---------- */

  if (document.hidden) {
    finishSplash();
    document.querySelectorAll('.reveal').forEach((el) => el.classList.add('in'));
    return;
  }

  /* ---------- split the display headline into masked lines ---------- */

  const splitLines = (el) => {
    const parts = el.innerHTML.split(/<br\s*\/?>/i);
    if (parts.length < 2) return null;
    el.innerHTML = parts
      .map((p) => `<span class="sl"><span class="sl-i">${p}</span></span>`)
      .join('');
    return [...el.querySelectorAll('.sl-i')];
  };

  const heroLines = [...document.querySelectorAll('[data-split]')].flatMap((el) => splitLines(el) || []);

  /* ---------- intro ---------- */

  const intro = gsap.timeline({
    defaults: { ease: 'expo.out' },
    onComplete: () => {
      if (ScrollTrigger) ScrollTrigger.refresh();
    },
  });

  // if the ticker ever stalls (throttled tab, interrupted load), the page
  // must still end up readable: drop every inline transform and opacity
  setTimeout(() => {
    if (intro.progress() === 1) return;
    intro.progress(1);
    finishSplash();
    gsap.set([...heroLines, ...document.querySelectorAll('[data-hero]')], { clearProps: 'all' });
    if (ScrollTrigger) ScrollTrigger.refresh();
  }, 5200);

  if (splash) {
    intro
      .from('#splash .sp-mark', { scale: 0.7, opacity: 0, duration: 0.7, ease: 'back.out(1.7)' })
      .from('#splash .sp-word', { y: 14, opacity: 0, duration: 0.5 }, '-=0.45')
      .to('#splash .sp-bar i', { width: '100%', duration: 0.75, ease: 'power2.inOut' }, '-=0.35')
      .to('#splash .sp-mark, #splash .sp-word, #splash .sp-bar', { opacity: 0, y: -10, duration: 0.35 }, '+=0.1')
      .to('#splash .sp-panel', { yPercent: -100, duration: 0.75, stagger: 0.09, ease: 'expo.inOut' }, '-=0.1')
      .add(finishSplash);
  }

  const heroBits = document.querySelectorAll('[data-hero]');

  if (heroLines.length) {
    intro.from(heroLines, { yPercent: 115, duration: 1.05, stagger: 0.09, ease: 'expo.out' }, splash ? '-=0.35' : 0);
  }

  if (heroBits.length) {
    intro.from(heroBits, { y: 26, opacity: 0, duration: 0.85, stagger: 0.07, ease: 'power3.out' }, '-=0.75');
  }

  const heroMock = document.querySelector('.mock');
  if (heroMock) {
    intro.from(heroMock, { y: 46, opacity: 0, rotate: -5, scale: 0.97, duration: 1.1, ease: 'expo.out' }, '-=0.85');
  }

  /* ---------- page scroll progress ---------- */

  const bar = document.getElementById('scrollbar');
  if (bar) {
    gsap.to(bar, {
      scaleX: 1,
      ease: 'none',
      scrollTrigger: { trigger: document.body, start: 'top top', end: 'bottom bottom', scrub: 0.2 },
    });
  }

  /* ---------- nav condense ---------- */

  const nav = document.querySelector('.nav');
  if (nav) {
    ScrollTrigger.create({
      start: 40,
      end: 'max',
      onToggle: ({ isActive }) => nav.classList.toggle('compact', isActive),
    });
  }

  /* ---------- section reveals ---------- */

  // Visibility never depends on ScrollTrigger: a plain observer adds `.in`,
  // CSS owns the fade. GSAP is left to the hero, the splash and the parallax.
  const revealables = [...document.querySelectorAll('.reveal, .feat, .step, .faq details')];
  root.classList.add('js');

  let ioFired = false;

  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      // the first delivery proves the observer works, even when every entry
      // says "not intersecting" — which is exactly a landing page at the top
      ioFired = true;
      entries.forEach((e) => {
        if (!e.isIntersecting) return;
        e.target.classList.add('in');
        io.unobserve(e.target);
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.05 });

    revealables.forEach((el, i) => {
      el.classList.add('rv');
      el.style.transitionDelay = (i % 4) * 60 + 'ms';
      io.observe(el);
    });

    // anything already on screen at load shows immediately — a timer, not a
    // frame, so a throttled tab still paints its first screen
    const inView = () => {
      const vh = window.innerHeight;
      revealables.forEach((el) => {
        if (el.getBoundingClientRect().top < vh * 0.95) el.classList.add('in');
      });
    };
    setTimeout(inView, 120);
    requestAnimationFrame(inView);

    // last resort: only when the observer never delivered a single entry.
    // Reading "is anything revealed" instead would fire on any page whose
    // first revealable sits below the fold, and would reveal the whole page
    // before the reader ever scrolled to it.
    setTimeout(() => {
      if (ioFired) return;
      revealables.forEach((el) => el.classList.add('in'));
    }, 2600);
  } else {
    revealables.forEach((el) => el.classList.add('in'));
  }

  // a tab-bar jump can fly past a section faster than the observer settles
  window.__ccReveal = () => {
    const vh = window.innerHeight;
    revealables.forEach((el) => {
      const r = el.getBoundingClientRect();
      if (r.bottom < -140 || r.top > vh * 1.1) return;
      el.classList.add('in');
    });
  };

  /* ---------- named moments ---------- */

  const stats = document.querySelector('.stats');
  if (stats) {
    ScrollTrigger.create({
      trigger: stats,
      start: 'top 85%',
      once: true,
      onEnter: () => {
        stats.querySelectorAll('b').forEach((b) => {
          const raw = b.textContent.trim();
          const num = parseFloat(raw.replace(/[^\d.]/g, ''));
          if (!isFinite(num) || num === 0) return;
          const suffix = raw.replace(/[\d.]/g, '');
          const decimals = (raw.split('.')[1] || '').length;
          const obj = { v: 0 };
          gsap.to(obj, {
            v: num,
            duration: 1.25,
            ease: 'power2.out',
            onUpdate: () => { b.textContent = obj.v.toFixed(decimals) + suffix; },
            onComplete: () => { b.textContent = raw; },
          });
        });
      },
    });
  }

  const panelShot = document.querySelector('.panel-shot');
  if (panelShot) {
    gsap.to(panelShot, {
      y: -22,
      ease: 'none',
      scrollTrigger: { trigger: panelShot, start: 'top bottom', end: 'bottom top', scrub: 0.5 },
    });
  }

  const band = document.querySelector('.band');
  if (band) {
    gsap.to(band.querySelector('h2'), {
      y: -14,
      ease: 'none',
      scrollTrigger: { trigger: band, start: 'top bottom', end: 'bottom top', scrub: 0.4 },
    });
  }

  // hero mock drifts up slightly as the page scrolls away
  if (heroMock) {
    gsap.to(heroMock, {
      y: -56,
      rotate: 0.8,
      ease: 'none',
      scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: 0.6 },
    });
  }

  /* ---------- magnetic buttons ---------- */

  if (window.matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('.btn-primary').forEach((btn) => {
      const strength = 7;
      btn.addEventListener('pointermove', (e) => {
        const r = btn.getBoundingClientRect();
        const dx = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
        const dy = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
        gsap.to(btn, { x: dx * strength, y: dy * strength * 0.7, duration: 0.35, ease: 'power2.out' });
      });
      btn.addEventListener('pointerleave', () => {
        gsap.to(btn, { x: 0, y: 0, duration: 0.5, ease: 'elastic.out(1, 0.45)' });
      });
    });
  }

  /* ---------- in-page links ---------- */

  document.querySelectorAll('a[href^="#"]').forEach((a) => {
    const id = a.getAttribute('href');
    if (!id || id === '#') return;
    const target = document.querySelector(id);
    if (!target) return;
    a.addEventListener('click', (e) => {
      e.preventDefault();
      const top = target.getBoundingClientRect().top + window.scrollY - 78;
      window.scrollTo({ top, behavior: reduced ? 'auto' : 'smooth' });
    });
  });

  /* ---------- reveal helper for programmatic jumps ---------- */

  // A tab-bar tap can land far below the fold in one smooth jump; the batch
  // triggers are not guaranteed to have fired for content that flew past.
  window.__ccReveal = () => {
    const vh = window.innerHeight;
    document.querySelectorAll('.feat, .step, .faq details, .reveal, .panel-shot, .stats, .band, .section h2, .split h2')
      .forEach((el) => {
        const r = el.getBoundingClientRect();
        if (r.bottom < -120 || r.top > vh * 1.15) return;
        gsap.set(el, { opacity: 1, y: 0, overwrite: true });
      });
  };

  window.addEventListener('load', () => { if (ScrollTrigger) ScrollTrigger.refresh(); });
})();