// The downloads of the Backup page: for each one, the name of the file and how it starts.
'use strict';

const fs = require('fs');
const { run } = require('./lib');

run('admin1', async (page, input, problems, settled) => {
  const download = async (name) => {
    const [file] = await Promise.all([
      page.waitForEvent('download', { timeout: 120000 }),
      page.getByRole('button', { name }).click(),
    ]);
    const data = fs.readFileSync(await file.path());
    await settled();
    return file.suggestedFilename() + ' ' + data.subarray(0, 2).toString('latin1').replace(/[^ -~]/g, '.');
  };

  await page.goto(input.base + 'index.php?dashboard=backup');
  await page.waitForLoadState('load');
  await settled();
  await page.locator('#app thead input[type=checkbox]').check();
  const result = {
    sheet: await download(/Scarica selezionate/),
    application: await download(/configurazioni/),
    database: await download(/database SQLite/),
  };
  result.problems = problems.slice(0, 5);
  return result;
});
