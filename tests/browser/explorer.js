// The Worktable Explorer on the sheet "rubrica", which holds one row at the start.
'use strict';

const fs = require('fs');
const { run } = require('./lib');

run('admin1', async (page, input, problems, settled) => {
  const result = {};
  const click = async (locator) => {
    await locator.click();
    await settled();
  };
  const button = (name) => page.getByRole('button', { name });
  const rows = page.locator('#app tbody tr');
  const editMode = async () => {
    // a reload of the rows leaves it; the icon is part of the name, "Annulla modifica" has a small m
    if (await button(/Modifica/).count()) await click(button(/Modifica/));
  };
  // the columns are id, uuid, nominativo, titolo, ...
  const names = () => rows.locator('td:nth-child(3)').allInnerTexts().then((l) => l.map((t) => t.trim()));

  await page.goto(input.base + 'index.php?dashboard=worktable-explorer');
  await page.waitForLoadState('load');
  await settled();
  await page.locator('#app select').first().selectOption('rubrica');
  await settled();

  await editMode();
  await click(button(/Nuovo/));
  const added = rows.first();
  result.newRowFixed = await added.locator('td').evaluateAll((cells) => cells.slice(0, 2)
    .map((td) => (td.querySelector('input') ? 'input' : td.innerText.trim())));
  await added.locator('td:nth-child(3) input').fill('Alfa New');
  await click(added.locator('button.is-success'));

  // the new row is the second one: change its title
  await editMode();
  const changed = rows.nth(1);
  await changed.locator('input').nth(1).fill('Changed here');
  await click(changed.locator('button[title="Salva"]'));
  if (await button(/Annulla modifica/).count()) await click(button(/Annulla modifica/));

  const byName = page.locator('#app thead th', { hasText: 'nominativo' });
  await click(byName);
  result.sorted = await names();

  await page.locator('#app select').filter({ has: page.locator('option[value="nominativo"]') }).selectOption('nominativo');
  await page.locator('#app select').filter({ has: page.locator('option[value="eq"]') }).selectOption('eq');
  await page.locator('#app input.input').first().fill('Alfa New');
  await click(button(/Applica/));
  result.filtered = await names();

  await rows.first().locator('td').first().dblclick();
  await settled();
  await page.locator('input[type=file]').first().setInputFiles(input.image);
  // the picture is offered for cropping first
  await click(button(/Carica originale/));
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.locator('[title="Scarica allegato"]').click(),
  ]);
  result.downloaded = fs.statSync(await download.path()).size ? download.suggestedFilename() : 'empty file';
  await click(page.locator('[title="Elimina allegato"]'));
  await click(page.locator('button.is-danger:not(.is-light):visible').last());
  result.attachmentsLeft = await page.locator('[title="Scarica allegato"]').count();

  // delete the row that was there at the start
  await page.goto(input.base + 'index.php?dashboard=worktable-explorer');
  await page.waitForLoadState('load');
  await settled();
  await page.locator('#app select').first().selectOption('rubrica');
  await settled();
  const old = rows.filter({ hasText: 'Beta Existing' });
  await click(old.locator('button[title="Elimina"]'));
  await click(old.locator('button.is-danger:not(.is-light)'));

  result.problems = problems.slice(0, 5);
  return result;
});
