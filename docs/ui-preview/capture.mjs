// Helper screenshot preview UI (bukan bagian aplikasi).
// Pemakaian: node capture.mjs <url> <out.png> [width=1440] [height=1000] [delayMs=1800] [full=0|1|tinggiMaks] [mobile=auto|0|1] [scrollY=0]
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

const [, , url, out, widthArg = '1440', heightArg = '1000', delayArg = '1800', fullArg = '0', mobileArg = 'auto', scrollYArg = '0'] = process.argv;
const width = Number(widthArg);
const height = Number(heightArg);
const delay = Number(delayArg);
const scrollY = Math.max(0, Number(scrollYArg) || 0);

const port = 9300 + Math.floor(Math.random() * 500);
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'cdp-shot-'));
const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
  '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--no-default-browser-check',
  `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function getWs() {
  for (let i = 0; i < 80; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/list`);
      const list = await res.json();
      const page = list.find((t) => t.type === 'page');
      if (page?.webSocketDebuggerUrl) return page.webSocketDebuggerUrl;
    } catch {}
    await sleep(150);
  }
  throw new Error('CDP tidak siap');
}

try {
  const ws = new WebSocket(await getWs());
  await new Promise((resolve, reject) => {
    ws.addEventListener('open', resolve);
    ws.addEventListener('error', reject);
  });
  let seq = 0;
  const pending = new Map();
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const p = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? p.reject(new Error(msg.error.message)) : p.resolve(msg.result);
    }
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++seq;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });

  await send('Page.enable');
  await send('Runtime.enable');
  const mobile = mobileArg === '1' || (mobileArg === 'auto' && width <= 480);
  const emulation = { width, height, deviceScaleFactor: 1, mobile };
  await send('Emulation.setDeviceMetricsOverride', emulation);
  await send('Emulation.setTouchEmulationEnabled', { enabled: mobile });
  await send('Page.navigate', { url });
  await sleep(delay);
  const clickSelector = process.argv[10] || '';
  if (clickSelector) {
    await send('Runtime.evaluate', { expression: `document.querySelector(${JSON.stringify(clickSelector)})?.click();` });
    await sleep(350);
  }

  const scroll = await send('Runtime.evaluate', {
    expression: `(async () => {
      const h = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
      for (let y = 0; y < h; y += Math.max(360, window.innerHeight * 0.8)) {
        window.scrollTo(0, y);
        await new Promise((r) => setTimeout(r, 140));
      }
      window.scrollTo(0, 0);
      await new Promise((r) => setTimeout(r, 450));
      return { h, sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth };
    })()`,
    awaitPromise: true,
    returnByValue: true,
  });
  const info = scroll.result.value;
  const pageH = Math.ceil(info.h || height);
  let clipH = height;
  if (fullArg === '1') clipH = pageH;
  else if (Number(fullArg) > 0) clipH = Math.min(pageH, Number(fullArg));

  await send('Emulation.setDeviceMetricsOverride', { ...emulation, height: clipH });
  await send('Runtime.evaluate', { expression: `window.scrollTo(0, ${scrollY});` });
  await sleep(600);
  const shot = await send('Page.captureScreenshot', {
    format: 'png',
    fromSurface: true,
    captureBeyondViewport: true,
    clip: { x: 0, y: scrollY, width, height: clipH, scale: 1 },
  });
  fs.writeFileSync(out, Buffer.from(shot.data, 'base64'));
  console.log(JSON.stringify({ ok: true, out, width, height: clipH, contentHeight: pageH, scrollWidth: info.sw, clientWidth: info.cw }));
} catch (err) {
  console.error('CAPTURE_ERROR', err.message);
  process.exitCode = 1;
} finally {
  chrome.kill();
  await sleep(350);
  try { fs.rmSync(profile, { recursive: true, force: true }); } catch {}
}
