// Records the self-playing demo tours to .webm with the installed Chrome (temporary profile, no downloads).
// Needs the local server on :8000. Usage: node tools/record-tours.mjs marketing-videos <loyalty|marketing|engagement> <en|ar>
// Output: marketing-videos/astrea-<bundle>-<lang>.webm (git-ignored). Chrome runs headless with a throwaway profile.
import { spawn } from 'node:child_process';
import { writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';

const [outDir, bundle, lang] = process.argv.slice(2);
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PORT = 9300 + Math.floor(Math.random() * 400);
const profile = join(tmpdir(), `astrea-rec-${PORT}`);
mkdirSync(outDir, { recursive: true });

const chrome = spawn(CHROME, [
  '--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`,
  '--no-first-run', '--no-default-browser-check', '--window-size=1296,815', '--hide-scrollbars', '--disable-features=Translate',
  '--auto-accept-this-tab-capture', '--autoplay-policy=no-user-gesture-required', '--force-device-scale-factor=1',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws; let seq = 0; const pending = new Map();
const send = (method, params = {}) => new Promise((res, rej) => {
  const id = ++seq; pending.set(id, { res, rej }); ws.send(JSON.stringify({ id, method, params }));
});

try {
  let target;
  for (let i = 0; i < 40 && !target; i++) {
    await sleep(250);
    try { target = (await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json()).find((t) => t.type === 'page'); } catch {}
  }
  if (!target) throw new Error('Chrome did not start');
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((r) => ws.addEventListener('open', r));
  ws.addEventListener('message', (m) => {
    const d = JSON.parse(m.data);
    if (d.id && pending.has(d.id)) { const p = pending.get(d.id); pending.delete(d.id); d.error ? p.rej(new Error(d.error.message)) : p.res(d.result); }
  });
  await send('Page.enable');
  const url = `http://localhost:8000/demos?embed=${bundle}${lang === 'ar' ? '&lang=ar' : ''}`;
  await send('Page.navigate', { url });
  await sleep(3500); // fonts, phone and demo ready
  const m = await send('Runtime.evaluate', { expression: '[innerWidth, innerHeight]', returnByValue: true });
  console.log('viewport', m.result.value);
  // Fit the whole demo (caption bar, phone, owner panel) in one frame.
  await send('Runtime.evaluate', { expression: "document.documentElement.style.zoom = String(Math.min(1, innerHeight / 860)); scrollTo(0, 0);" });
  await sleep(500);

  // Start recording this tab, then the tour; stop 2.5 s after the last caption.
  const script = `(async () => {
    const stream = await navigator.mediaDevices.getDisplayMedia({ video: { frameRate: 30, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false, preferCurrentTab: true, selfBrowserSurface: 'include' });
    const rec = new MediaRecorder(stream, { mimeType: 'video/webm;codecs=vp9', videoBitsPerSecond: 4_000_000 });
    const chunks = []; rec.ondataavailable = (e) => e.data.size && chunks.push(e.data);
    rec.start(500);
    await new Promise((r) => setTimeout(r, 800));
    document.querySelector('[data-tour-start="${bundle}"]').click();
    const bar = document.querySelector('[data-tour="${bundle}"]');
    const t0 = Date.now();
    while (!bar.dataset.done && Date.now() - t0 < 90000) await new Promise((r) => setTimeout(r, 200));
    await new Promise((r) => setTimeout(r, 2500));
    const done = new Promise((r) => (rec.onstop = r));
    rec.stop(); stream.getTracks().forEach((t) => t.stop()); await done;
    const buf = new Uint8Array(await new Blob(chunks, { type: 'video/webm' }).arrayBuffer());
    let s = ''; for (let i = 0; i < buf.length; i += 0x8000) s += String.fromCharCode(...buf.subarray(i, i + 0x8000));
    return btoa(s);
  })()`;
  const r = await send('Runtime.evaluate', { expression: script, awaitPromise: true, userGesture: true, returnByValue: true, timeout: 120000 });
  if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
  const file = join(outDir, `astrea-${bundle}-${lang}.webm`);
  writeFileSync(file, Buffer.from(r.result.value, 'base64'));
  console.log('saved', file, Math.round(Buffer.from(r.result.value, 'base64').length / 1024), 'KB');
} catch (e) {
  console.error('FAILED', e.message);
  process.exitCode = 1;
} finally {
  try { ws?.close(); } catch {}
  chrome.kill();
}
