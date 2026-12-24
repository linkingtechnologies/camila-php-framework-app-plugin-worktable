// The MCP checker, on the endpoint of the application.
'use strict';

const { run } = require('./lib');

run('admin1', async (page, input, problems, settled) => {
  await page.goto(input.base + 'index.php?dashboard=mcp-checker');
  await page.waitForLoadState('load');
  await settled();
  // the page proposes this address on the first server of the tests, which is busy with the page
  await page.locator('#app input').first().fill(input.url);
  await page.getByRole('button', { name: 'Connetti' }).click();
  await settled();
  const text = (await page.locator('#app').innerText()).replace(/\s+/g, ' ').slice(0, 600);
  return { text, problems: problems.slice(0, 5) };
});
