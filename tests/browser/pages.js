// Opens every page of the menu: for each one, what went wrong.
'use strict';

const { run } = require('./lib');
const input = JSON.parse(process.env.BROWSER_TEST);

run(input.user, async (page, input, problems, settled) => {
  const result = {};
  for (const name of input.dashboards) {
    problems.length = 0;
    await page.goto(input.base + 'index.php?dashboard=' + name);
    await page.waitForLoadState('load');
    await settled();

    let found = [...problems];
    if (input.user !== 'admin1') {
      // some pages ask for what only administrators get, and say so
      found = found.filter((p) => !/^status 403|status of 403/.test(p));
    }
    const app = page.locator('#app');
    if (await app.count()) {
      if (!(await app.innerText()).trim()) found.push('the page drew nothing');
    }
    if (input.user === 'admin1') {
      for (const text of await page.locator('.notification.is-danger, article.message.is-danger').allInnerTexts()) {
        // the test server, unlike nginx, serves the data folder: the page rightly warns
        if (name !== 'config') found.push('message: ' + text.replace(/\s+/g, ' ').slice(0, 200));
      }
    }
    result[name] = found.slice(0, 5);
  }
  return result;
});
