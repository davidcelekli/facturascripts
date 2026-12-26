// Goes through the scenario on the screens, as a user would: customer with a limit, order in pesos, next order.
const { chromium } = require('playwright-core');
const out = process.argv[2], U = 'http://localhost:8000/';
(async () => {
  const b = await chromium.launch({ channel: 'chrome' });
  const p = await b.newPage({ viewport: { width: 1400, height: 1000 }, locale: 'es-ES' });
  p.setDefaultTimeout(12000);
  let n = 0;
  const shot = async t => { await p.screenshot({ path: `${out}-${++n}-${t}.png`, fullPage: true }); };
  const msgs = async () => (await p.locator('.alert:visible, .toast:visible').allInnerTexts()).map(s => s.replace(/\s+/g, ' ').trim()).filter(Boolean);
  const fields = async () => console.log('FIELDS', p.url(), JSON.stringify(await p.$$eval('input,select,textarea,button[onclick],a[onclick]', e => e.filter(x => x.offsetParent).map(x => x.name || x.getAttribute('onclick')).slice(0, 90))));
  try {
    await p.goto(U + 'login');
    await p.fill('input[name=fsNick]', 'admin'); await p.fill('input[name=fsPassword]', 'admin');
    await p.press('input[name=fsPassword]', 'Enter'); await p.waitForTimeout(3000);
    await p.goto(U + 'EditCliente'); await p.waitForTimeout(1000);
    await p.locator('input[name=nombre]:visible').first().fill('Cliente de prueba manual');
    await p.locator('input[name=cifnif]:visible').first().fill('PRUEBA1');
    await p.locator('input[name=riesgomax]').first().fill('5000');
    await shot('cliente-nuevo');
    await p.locator('form:has(input[name=riesgomax]) button[type=submit]:visible').last().click();
    await p.waitForTimeout(2500);
    const code = new URL(p.url()).searchParams.get('code');
    console.log('STEP customer saved, code', code, 'messages', JSON.stringify(await msgs()));
    const risk = async t => {
      await p.goto(U + 'EditCliente?code=' + code); await p.waitForTimeout(1500);
      const v = await p.locator('input[name=riesgoalcanzado]').first().inputValue();
      console.log(`RISK ${t}: ${v} limit ${await p.locator('input[name=riesgomax]').first().inputValue()}`); await shot('riesgo-' + t);
    };
    const order = async (t, cur, rate, price) => {
      await p.goto(U + 'EditPedidoCliente?codcliente=' + code); await p.waitForTimeout(1500);
      if (cur !== 'EUR') {
        const sel = p.locator('select[name=coddivisa]').first(), r = p.locator('input[name=tasaconv]').first();
        if (!await sel.isVisible()) { await p.locator('[data-bs-target="#headerModal"]:visible').first().click(); await p.waitForTimeout(700); }
        await sel.selectOption(cur); await p.waitForTimeout(1200);
        await r.fill(String(rate)); await shot(t + '-divisa');
        const close = p.locator('#headerModal .modal-footer button:visible, #headerModal .btn-close:visible');
        if (await close.count()) await close.last().click(); await p.waitForTimeout(1000);
      }
      await p.locator('[onclick*="new-line"]:visible').first().click(); await p.waitForTimeout(1800);
      await p.locator('textarea[name^=descripcion_]').last().fill('Ejemplo');
      const im = p.locator('select[name^=codimpuesto_]').last();
      if (await im.count()) { const v = await im.locator('option').evaluateAll(o => o.map(x => [x.value, x.text])); const z = v.find(x => /(^|[^0-9])0 ?%|IVA0|^$|---/.test(x[0] + ' ' + x[1])); if (z) await im.selectOption(z[0]); await p.waitForTimeout(1200); }
      const pr = p.locator('input[name^=pvpunitario_]').last(); await pr.fill(''); await pr.pressSequentially(String(price)); await p.waitForTimeout(1800);
      await shot(t + '-antes-de-guardar');
      await p.locator('[onclick*="save-doc"]:visible').first().click(); await p.waitForTimeout(3500);
      console.log(`ORDER ${t}: url ${p.url().replace(U, '')} currency ${await p.locator('select[name=coddivisa]').first().inputValue()} rate ${await p.locator('input[name=tasaconv]').first().inputValue()} total ${await p.locator('.input-group:has([onclick*="save-doc"]) input').first().inputValue().catch(() => '?')} messages ${JSON.stringify(await msgs())}`);
      await shot(t + '-guardado');
    };
    await risk('inicio');
    await order('pedido-mxn', 'MXN', 20, 10000);
    await risk('tras-pedido-mxn');
    await order('pedido-eur', 'EUR', 1, 100);
    await risk('final');
    await p.goto(U + 'ListPedidoCliente'); await p.waitForTimeout(1500);
    console.log('LIST', JSON.stringify(await p.locator('table tbody tr:visible').allInnerTexts()).replace(/\\[nt]/g, ' ').slice(0, 700)); await shot('lista');
  } catch (e) { await fields(); await shot('error'); console.error(e); process.exitCode = 1; }
  await b.close();
})();
