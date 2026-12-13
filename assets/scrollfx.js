/* ============================================================
   Copyclass — scroll and hover motion.
   Additive only: motion.js still owns the reveal contract (.rv
   + .in), this layer picks the direction, the stagger, the word
   masks and the pointer effects. No GSAP, no build step.
   ============================================================ */
(() => {
  const root = document.documentElement;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const hasIO = 'IntersectionObserver' in window;

  /* ---------------- heading word reveal ---------------- */

  const splitWords = (el) => {
    if (el.dataset.wsplit) return;
    el.dataset.wsplit = '1';

    // walk text nodes only, so <span class="hl"> and <br> keep working
    const walk = (node) => {
      [...node.childNodes].forEach((child) => {
        if (child.nodeType === 3) {
          const frag = document.createDocumentFragment();
          child.textContent.split(/(\s+)/).forEach((part) => {
            if (!part.trim()) {
              frag.append(document.createTextNode(part));
              return;
            }
            const word = document.createElement('span');
            word.className = 'w-word';
            const inner = document.createElement('i');
            inner.textContent = part;
            word.append(inner);
            frag.append(word);
          });
          child.replaceWith(frag);
        } else if (child.nodeType === 1 && child.tagName !== 'BR') {
          walk(child);
        }
      });
    };

    walk(el);
    el.classList.add('wsplit');
    [...el.querySelectorAll('.w-word')].forEach((word, i) => {
      word.style.setProperty('--w', String(i));
    });
  };

  const headings = [...document.querySelectorAll('.section .h2, .band .h2, .center > h2, .split h2')];
  headings.forEach(splitWords);

  if (hasIO && !reduced) {
    const wordIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('w-in');
        wordIO.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.15 });

    headings.forEach((el) => wordIO.observe(el));
  } else {
    headings.forEach((el) => el.classList.add('w-in'));
  }

  /* ---------------- direction + stagger for .rv elements ---------------- */

  if (!reduced) {
    const groups = [
      ['.steps', '.step', 'rise', 90],
      ['.feats', '.feat', 'rise', 70],
      ['.faq', 'details', 'up', 55],
      ['.stats', ':scope > div', 'scale', 90],
      ['.checklist', 'li', 'right', 60],
      ['.rows', '.menu-row', 'right', 55],
    ];

    groups.forEach(([containerSel, childSel, variant, step]) => {
      document.querySelectorAll(containerSel).forEach((container) => {
        [...container.querySelectorAll(childSel)].forEach((child, i) => {
          if (child.dataset.fx) return;
          child.dataset.fx = variant;
          child.style.setProperty('--fx-d', Math.min(i, 6) * step + 'ms');
        });
      });
    });

    // lone blocks: alternate sides so a stack of sections does not march
    const singles = [...document.querySelectorAll('.row-between, .panel-shot, .band, .center')];
    singles.forEach((el, i) => {
      if (el.dataset.fx) return;
      el.dataset.fx = i % 2 ? 'blur' : 'up';
      el.style.setProperty('--fx-d', '0ms');
    });
  }

  /* ---------------- pointer spotlight ---------------- */

  const cards = [...document.querySelectorAll('.feat, .step, .panel-shot, .menu-row')];
  cards.forEach((card) => card.classList.add('fx-spot'));
  document.querySelectorAll('.feat .ic, .step .num').forEach((icon) => icon.classList.add('fx-ico'));

  if (fine && !reduced) {
    cards.forEach((card) => {
      card.addEventListener('pointermove', (event) => {
        const box = card.getBoundingClientRect();
        card.style.setProperty('--mx', (event.clientX - box.left) + 'px');
        card.style.setProperty('--my', (event.clientY - box.top) + 'px');
      }, { passive: true });
      card.addEventListener('pointerleave', () => {
        card.style.removeProperty('--mx');
        card.style.removeProperty('--my');
      }, { passive: true });
    });
  }

  /* ---------------- magnetic primary buttons ---------------- */

  if (fine && !reduced) {
    document.querySelectorAll('.btn-primary').forEach((btn) => {
      let raf = 0;
      let tx = 0;
      let ty = 0;
      let cx = 0;
      let cy = 0;

      const tick = () => {
        tx += (cx - tx) * 0.18;
        ty += (cy - ty) * 0.18;
        btn.style.transform = 'translate3d(' + tx.toFixed(2) + 'px,' + ty.toFixed(2) + 'px,0)';
        if (Math.abs(cx - tx) > 0.05 || Math.abs(cy - ty) > 0.05) {
          raf = requestAnimationFrame(tick);
        } else {
          raf = 0;
          btn.style.transform = '';
        }
      };

      btn.addEventListener('pointermove', (event) => {
        const box = btn.getBoundingClientRect();
        cx = ((event.clientX - box.left) / box.width - 0.5) * 8;
        cy = ((event.clientY - box.top) / box.height - 0.5) * 6;
        if (!raf) raf = requestAnimationFrame(tick);
      }, { passive: true });

      btn.addEventListener('pointerleave', () => {
        cx = 0;
        cy = 0;
        if (!raf) raf = requestAnimationFrame(tick);
      }, { passive: true });
    });
  }

  /* ---------------- scroll parallax ---------------- */

  if (!reduced) {
    const layers = [
      ['.mock-wrap', -0.045, 90],
    ].map(([sel, speed, clamp]) => {
      const el = document.querySelector(sel);
      if (!el) return null;
      el.classList.add('fx-par');
      return { el, speed, clamp, y: 0, done: 0 };
    }).filter(Boolean);

    if (layers.length) {
      let queued = false;

      const paint = () => {
        queued = false;
        const vh = window.innerHeight;
        layers.forEach((layer) => {
          if (layer.done >= 2) return;
          const box = layer.el.getBoundingClientRect();
          if (box.bottom < -vh || box.top > vh * 2) return;
          const centre = box.top + box.height / 2 - vh / 2;
          const want = Math.max(-layer.clamp, Math.min(layer.clamp, centre * layer.speed));
          if (Math.abs(want - layer.y) < 0.2) return;
          layer.y = want;
          layer.el.style.transform = 'translate3d(0,' + want.toFixed(2) + 'px,0)';
        });
      };

      addEventListener('scroll', () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(paint);
      }, { passive: true });
      addEventListener('resize', paint, { passive: true });
      paint();
    }
  }

  /* ---------------- a tab-bar jump can skip a reveal ---------------- */

  window.__ccScrollFx = () => {
    const vh = window.innerHeight;
    headings.forEach((el) => {
      const box = el.getBoundingClientRect();
      if (box.bottom > -80 && box.top < vh * 1.15) el.classList.add('w-in');
    });
  };
})();
