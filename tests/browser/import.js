// The import wizard: imports every example it offers.
'use strict';

const { run } = require('./lib');

run('admin1', async (page, input, problems, settled) => {
  await page.goto(input.base + 'index.php?dashboard=import-wizard');
  await page.waitForLoadState('load');
  await settled();
  await page.locator('#app thead input[type=checkbox]').check();
  await page.getByRole('button', { name: /Importa/ }).click();
  await settled();
  const text = (await page.locator('#app').innerText()).replace(/\s+/g, ' ').slice(0, 300);
  return { text, problems: problems.slice(0, 5) };
});
