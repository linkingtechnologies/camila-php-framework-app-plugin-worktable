# Design — import-wizard

Moved here from the `segreteria-campo` plugin (2026-12-13), where it imported only that plugin's files.

## 1. Structure

```
dashboard-import-wizard.inc.php   mount: APP_CONFIG + I18N
app-import-wizard.js              shell around app-boot.js
views/import-wizard/index.js      the view
api/handlers.inc.php              GET /worktable/import/examples
lang/{en,it}.lang.php             importWizard.* keys
```

Single view, no wizard steps.

## 2. State shape

```js
{
  loading:   true,
  error:     null,        // { status, code, message }
  tables:    [],          // [{ name, short_title, count }]
  examples:  {},          // { short_title: { filename, filepath, plugin } }
  selected:  new Set(),   // table names
  importing: new Set(),
  queued:    new Set(),
  results:   {},          // { name: { ok, imported, failed, total } | { ok: false, error } }
}
```

## 3. API

| Method | Route | Purpose |
|---|---|---|
| GET | `/tables?metadata=1&count=1` | data sheets with name, `short_title` and record count |
| GET | `/worktable/import/examples` | example files of the installed plugins, by sheet — administrators only |
| POST | `/tables/{name}/import` | framework route; body `{ filepath }` — administrators only |

### GET /worktable/import/examples

```json
{
  "byTable": {
    "SERVIZI": {
      "filename": "SERVIZI_Dati esempio - Servizi.xlsx",
      "filepath": "/plugins/segreteria-campo/examples/it/SERVIZI_Dati esempio - Servizi.xlsx",
      "plugin": "segreteria-campo"
    }
  }
}
```

## 4. Where the example files are

`CAMILA_APP_PATH/plugins/<plugin>/examples/<lang>/<SHEET NAME>_<description>.xlsx` (or `.xls`).

- The sheet is the part of the name before the first `_` and must equal the sheet's `short_title`.
- Each plugin uses one language folder: that of the page, or else `en`, or else `it`.
- With two files for one sheet, the first plugin and file name win.
- The server accepts for import only paths inside `plugins/`.

These files are in the web root, so they are public: they must hold only invented data.

## 5. Importing one at a time

`runImports()` imports **one sheet at a time**, in the order of the list, waiting for each. Sheets still to do are in `queued`; the button and the checkboxes stay disabled while `importing` or `queued` are not empty. Started together, the imports write to the database together, and SQLite takes one writer at a time: rows were lost at random.

The API reports rows it could not insert in `failed`, and the page shows it: with only `imported`, a sheet that lost rows looks like a sheet with nothing to import. A sheet with a result cannot be imported again without reloading the page.

## 6. Permissions

Both routes answer `403` to users who are not administrators; the page then says that it is for administrators. The tab is visible to every user (totem users have no tab bar).
