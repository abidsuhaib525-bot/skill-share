/* Small entrance for the auth pages and the app shell. */
(() => {
  const gsap = window.gsap;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!gsap || reduced) return;

  const box = document.querySelector('.auth .box');
  const side = document.querySelector('.auth .side');
  const shell = document.querySelector('.app-shell');

  if (box) {
    gsap.from(box, { y: 18, opacity: 0, duration: 0.7, ease: 'expo.out', delay: 0.05 });
    gsap.from(box.querySelectorAll('.field, .btn, .tabs, h1, .sub'), {
      y: 12, opacity: 0, duration: 0.55, stagger: 0.05, ease: 'power3.out', delay: 0.12,
    });
  }

  if (side) {
    gsap.from(side.querySelectorAll('h2, p, .mini div, .brand'), {
      y: 16, opacity: 0, duration: 0.7, stagger: 0.07, ease: 'power3.out', delay: 0.1,
    });
  }

  if (shell) {
    gsap.from(shell.querySelectorAll('.page-top, .card'), {
      y: 18, opacity: 0, duration: 0.6, stagger: 0.07, ease: 'power3.out',
    });
  }
})();