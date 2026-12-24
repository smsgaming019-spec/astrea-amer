import { initBack } from './back.js';
// Sign-in, password and renewal screens.

// Show / hide password: an eye button inside every password field.
const L = document.documentElement.dataset;
document.querySelectorAll('.auth input[type="password"]').forEach((input) => {
  const wrap = document.createElement('div');
  wrap.className = 'pw';
  input.before(wrap);
  wrap.append(input);
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'pw-eye';
  b.setAttribute('aria-controls', input.id);
  b.setAttribute('aria-pressed', 'false');
  b.setAttribute('aria-label', L.showPassword);
  b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">'
    + '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="pw-slash" d="M4 4l16 16"/></svg>';
  b.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.setAttribute('aria-pressed', String(show));
    b.setAttribute('aria-label', show ? L.hidePassword : L.showPassword);
    input.focus();
  });
  wrap.append(b);
  // Back to a password field on submit, so password managers still recognise it.
  input.form?.addEventListener('submit', () => { input.type = 'password'; });
});

// Gold NFC rings behind the form (owner choice 2026-12-22), only where
// WebGL works and data is not limited.
const host = document.querySelector('[data-auth-silk]');
if (host && !navigator.connection?.saveData) {
  import('./site/modules/stage/common.js').then(({ canWebGL }) => {
    if (canWebGL()) import('./auth/backdrops.js').then((m) => m.initBackdrop(host, 'rings'));
  });
}

initBack();
