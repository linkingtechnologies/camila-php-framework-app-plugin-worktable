# Import examples {#top}

This page fills the data sheets with the example files that the installed plugins ship, to try the application or to train people. It is for administrators. Do not use it on an installation that is already in use: the import adds rows, it does not replace them.

## The list {#list}

There is one row for each data sheet. **Data sheet** is its name, **Example file** the file that will be loaded into it, with the plugin it comes from, and **Status** what happened. A sheet without an example file shows only a dash and cannot be selected.

A label such as **N records** next to a file means that the sheet already has data. When you select such a sheet, a warning lists it: **These sheets already contain data. The import will add new records:**

If no plugin has examples for your sheets, a message says so. A plugin provides them in its `examples/<language>/` folder, one file for each sheet, named `SHEET NAME_description.xlsx`.

## Importing {#import}

Tick the sheets and press **Import**. They are loaded *one at a time*; the ones waiting show **Queued**. For each sheet you see how many rows went in, for example **Imported: N**.

When some rows did not go in, the status says **not imported: N**, or **no rows read out of N: check the file headers** when nothing was recognised (usually the headers of the file do not match the columns of the sheet). In that case empty the sheet, reload the page and import again: importing twice without emptying it adds the rows twice.

## If something goes wrong {#problems}

- **This page is for administrators only.** Sign in with an administrator account;
- **The session is no longer valid. Sign out and in again.** Press **Sign out and in again**: reloading the page is not enough;
- **Could not load the data.** followed by the reason: press **Retry**.
