# worktable plugin

General tools for any [Camila PHP Framework](https://github.com/linkingtechnologies/camila-php-framework)
application, and the reference for writing plugins.

| Page | What it does |
|---|---|
| Worktable Explorer | browse and edit the data of every sheet |
| Endpoints, MCP Checker | the application's API addresses, and a test of MCP servers |
| Tools | downloadable client scripts |
| Import examples | load the example data of the installed plugins |
| Backup | download the application and its database |
| Server info, Configuration | addresses, system facts, data directory |

Other plugins, such as [segreteria-campo](https://github.com/linkingtechnologies/camila-php-framework-app-plugin-segreteria-campo)
and [preaccreditamenti](https://github.com/linkingtechnologies/camila-php-framework-app-plugin-preaccreditamenti),
link its pages: install it together with them.

## Install

Needs a framework of 2026-12-13 or later. Copy this repository into `app/<app>/plugins/worktable/`, then from
`app/<app>/`:

```
php cli.php init-plugin worktable <lang>
php cli.php generate-plugin-docs worktable <lang>
```

Languages: English and Italian.

## Documentation

* Users: the **Manual** button of the Help tab (`docs/`, `views/*/guide.*.md`).
* Developers: [AGENTS.md](AGENTS.md), `specs/` and the [tests](tests/README.md).
* Writing your own plugin:
  [plugin SPA guidelines](https://github.com/linkingtechnologies/camila-php-framework/blob/master/camila/specs/framework/plugin-spa-guidelines.md).
