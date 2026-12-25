const { chromium } = require('playwright-core');
(async () => {
  const [,, out, ...codes] = process.argv;
  const b = await chromium.launch({ channel: 'chrome' });
  const p = await b.newPage({ viewport: { width: 1400, height: 1100 }, locale: 'es-ES' });
  await p.goto('http://localhost:8000/login');
  await p.fill('input[name=fsNick]', 'admin');
  await p.fill('input[name=fsPassword]', 'admin');
  await Promise.all([p.waitForLoadState('load'), p.press('input[name=fsPassword]', 'Enter')]);
  await p.waitForTimeout(3000);
  for (const c of codes) {
    await p.goto('http://localhost:8000/EditCliente?code=' + c);
    await p.waitForTimeout(1500);
    await p.reload();
    await p.waitForTimeout(2500);
    console.log(p.url(), await p.title());
    await p.screenshot({ path: `${out}-${c}.png`, fullPage: true });
  }
  await b.close();
})().catch(e => { console.error(e); process.exit(1); });
