import { initNav } from './site/modules/nav.js';
import { mountPhones } from './site/modules/scene.js';
import { initLottie } from './site/modules/lottie.js';
import { initSmooth, initMagnetic, initSwitches } from './site/modules/feel.js';
import { initMotions } from './site/modules/motions.js';
import { $ } from './site/modules/env.js';
import { initBack } from './back.js';

initBack();

const page = document.documentElement.dataset.page;

// Phones are drawn first so later modules can animate them.
mountPhones();
initNav();
initSmooth();
initMagnetic();
initSwitches();
initLottie();
initMotions();
// The 3D background behind the page loads on its own; without WebGL (or
// with data saver on) the page keeps its plain dark surfaces.
const stage = document.querySelector('[data-stage]');
// Plans, Demos, About, FAQ and Contact: a slow gold spiral galaxy behind the
// page (owner choice 2026-12-22).
const SKY_PAGES = ['bundles', 'demos', 'about', 'faq', 'contact', 'privacy', 'terms'];
const skyStage = () => Promise.all([import('./site/modules/stage/sky.js'), import('./site/modules/stage/common.js')])
  .then(([s, c]) => s.initSky(stage, 'galaxy', c));
const stages = {
  ...Object.fromEntries(SKY_PAGES.map((p) => [p, skyStage])),
  index: () => import('./site/modules/stage/card-wave.js').then((m) => m.initCardWave(stage, 'warp')),
  'how-it-works': () => import('./site/modules/stage/particles.js').then((m) => m.initParticles(stage)),
  products: () => import('./site/modules/stage/showroom.js').then((m) => m.initShowroom(stage)),
};
if (stage && !navigator.connection?.saveData) {
  import('./site/modules/stage/common.js').then(({ canWebGL }) => {
    if (!canWebGL()) return;
    const run = stages[page] || (() => import('./auth/night-silk.js').then((m) => { m.initNightSilk(stage); return true; }));
    return run().then((ok) => { if (ok !== false) document.documentElement.classList.add('has-stage'); });
  }).catch((e) => console.error(e));
}
document.querySelectorAll('[data-year]').forEach((y) => { y.textContent = new Date().getFullYear(); });

// The footer wordmark inks in once it is seen.
const word = document.querySelector('[data-word]');
if (word) new IntersectionObserver((en, o) => { if (en[0].isIntersecting) { word.classList.add('is-in'); o.disconnect(); } }, { threshold: 0.5 }).observe(word);

async function home() {
  const [{ initHero }, { initStory }, { initStatement, initFlow }] = await Promise.all([
    import('./site/modules/hero.js'),
    import('./site/modules/story.js'),
    import('./site/modules/moments.js'),
  ]);
  const enter = initHero();
  initStatement();
  initFlow();
  initStory();
  enter?.();
}

const pages = {
  index: home,
  products: () => import('./site/modules/pages.js').then((m) => m.initProducts()),
  'how-it-works': () => import('./site/modules/pages.js').then((m) => m.initHow()),
  bundles: () => import('./site/modules/pages.js').then((m) => m.initBundles()),
  about: () => import('./site/modules/pages.js').then((m) => m.initAbout()),
  faq: () => import('./site/modules/pages.js').then((m) => m.initFaq()),
  demos: () => import('./site/modules/demos.js').then((m) => m.initDemos()),
};

(pages[page] || (() => import('./site/modules/pages.js').then((m) => m.initGeneric())))()
  .catch((e) => console.error(e))
  .then(() => import('./site/modules/reveal.js').then((m) => m.initReveal()))
  .finally(() => {
    // Hand control to the page's own heading for in-page anchor jumps on load.
    if (location.hash) $(location.hash)?.scrollIntoView();
  });
