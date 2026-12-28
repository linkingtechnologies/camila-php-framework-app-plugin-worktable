# AGENTS.md — worktable plugin

What one must know to change this plugin. What it is: [README.md](README.md).

**Read first**, in the framework repository:

* [plugin SPA guidelines](https://github.com/linkingtechnologies/camila-php-framework/blob/master/camila/specs/framework/plugin-spa-guidelines.md):
  files, mount, entry points, views, state, data, visibility, errors, texts, interface, specs, guides,
  testing. This plugin is its reference implementation.
* [WorkTableClient](https://github.com/linkingtechnologies/camila-php-framework/blob/master/camila/specs/api/worktable-client.md)
* [plugin endpoints](https://github.com/linkingtechnologies/camila-php-framework/blob/master/camila/specs/framework/plugin-endpoints.md)

Below is only what is specific to this plugin.

## Layout

```
api/handlers.inc.php            custom endpoints (table below)
app.css                         shared SPA styles
conf/menu.xml                   tab bar: one tab per section
nav.inc.php                     sections and pages: buttons on top of each page, cards of the home
conf/repo.json                  GitHub repository metadata
dashboards.inc.php              delegates to the framework dispatcher
dashboard-<id>.inc.php          one mount per SPA (dashboard-help.inc.php: PHP page, no SPA)
app-<id>.js                     entry points
app-boot.js, no-pull-refresh.js shared bootstrap (also copied into other plugins)
views/<id>/                     view and guides of each page
views/shared/guide.js           Markdown parser, "?" panel, manual page
guide.php, guide-version.inc.php  the manual and its cache version
docs/                           general guides, guide.json, check and build scripts
lang/{en,it}.lang.php           texts
specs/<id>/                     specifications
tools/                          Python clients (downloadable) and rotate_vardir.php (command line only)
```

The PHP mount of each page lives in its `dashboard-<id>.inc.php`: there is no separate `<id>.inc.php`.

## Pages

| Tab | Dashboard id | View | Spec |
|---|---|---|---|
| Home | `home` | `views/home/` | `specs/home/` |
| Data | `worktable-explorer` | `views/worktable-explorer/` | `specs/worktable-explorer/` |
| Data | `import-wizard` (admin) | `views/import-wizard/` | `specs/import-wizard/` |
| Data | `backup` | `views/backup/` | `specs/backup/` |
| Integrations (admin) | `endpoints` | `views/endpoints/` | `specs/endpoints/` |
| Integrations (admin) | `mcp-checker` | `views/mcp-checker/` | `specs/mcp-checker/` |
| Integrations (admin) | `tools` | `views/tools/` | `specs/tools/` |
| System | `server-info` | `views/server-info/` | `specs/server-info/` |
| System | `config` (admin) | `views/config/` | `specs/config/` |
| none: mounted by other plugins | `params` | `views/params/` | `specs/params/` |
| Help | `help` | PHP page with the **Manual** button | — |

A page is added both to `conf/menu.xml` and to `nav.inc.php`.

`home` is the default tab because it is first in `conf/menu.xml`.

Other plugins link `import-wizard` and `worktable-explorer` with `?dashboard=worktable--<id>`: keep those ids.

## Endpoints

| Route (under `/worktable`) | Who | Purpose | Spec |
|---|---|---|---|
| `GET /status` | signed in | liveness | |
| `GET /vardir`, `POST /vardir/rotate` | admin | state and renaming of the data directory | `specs/config/` |
| `GET /import/examples` | admin | example spreadsheets of the installed plugins, by sheet | `specs/import-wizard/` |
| `GET /backup/info`, `/application`, `/database` | admin | downloads of the whole application | `specs/backup/` |
| `GET /server/addresses` / `/server/system` | signed in / admin | addresses and system facts | `specs/server-info/` |
| `GET /tools` | signed in | downloadable files of `tools/` (`*.py`, `*.example`) | `specs/tools/` |
| `POST /mcp-proxy` | admin | forwards one JSON-RPC message to an MCP endpoint, with protection against SSRF | `specs/mcp-checker/` |

## What to know

* **Secrets and `tools/`.** `tools/.env.sync` and `tools/.env.locale`, created from the `.example` files,
  hold plain text passwords and must stay **outside** the web root; `.gitignore` does not cover `.env*`.
  The files shipped in `tools/` are public, so the Tools page links them with relative URLs.
* **The data directory.** The server must deny `var/`: with nginx the shipped `.htaccess` does nothing. The
  Configuration page can rename the directory, which only hides it; it also shows the deny rule. The
  framework can run on MySQL or PostgreSQL, where there is no `camila.db`: a check must look for something
  that exists and say "cannot tell" otherwise.
* **Windows and Linux.** Renaming a directory with an open file fails on Windows only. `avvia_server.bat`
  and `ferma_server.bat` exist only in Windows builds: never name them in a translated text.
  `specs/config/` shows the detached process that renames without a restart.
* **Command line texts** use the `cli.` prefix of the lang files; the script turns a literal `\n` into a
  newline, so do not use that escape in keys read by pages.
* **Extra `APP_CONFIG`:** `mcpDefaultUrl`, used by `endpoints` and `mcp-checker`.
* **Destructive endpoints** are tested on a copy, never on live data: refused for non admins, tampered
  parameters rejected before anything is touched, nothing changed after a failure.

## Known divergences

Do not "fix" them as a side effect.

* `views/worktable-explorer/index.js` was ported from `segreteria-campo`: its texts are Italian only, it
  uses inline styles, and it has no `window.I18N`. Its English guide writes the labels in Italian.
* The explorer still has a branch that uploads a file that is not an image; the API always refuses it (the
  file input asks for images, so it is hardly reachable).
* `views/mcp-checker` and `views/config` use a `cancelled` flag to discard stale replies; new code uses a
  sequence number.
* `views/home`, `endpoints`, `tools`, `mcp-checker` and `config` keep module-level `html`, `render`,
  `client`, `root` assigned by the exported function.

## Local conventions

* `app.css`: `.spa-title-box`, `tr.row-selected`, `tr.is-readonly`, `.table.is-vcentered`,
  `.tools-*` columns, no text selection in cells and no pull-to-refresh (touch screens). Add shared rules
  there rather than inline.
* Explorer overlays: record 1000, image 1100, camera 1200, crop 1300.
* Guides are in English and Italian; `guide.json` sets `pagePrefix: "worktable--"`, so "Open the page" works
  from another application. Build with `php docs/build-guide.php --lang=en` and `--lang=it`.
* Specifications are in English.
