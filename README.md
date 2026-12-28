# worktable plugin

General tools for any [Camila PHP Framework](https://github.com/linkingtechnologies/camila-php-framework)
application, and the reference for writing plugins.

| Section | Pages |
|---|---|
| Data | Worktable Explorer (browse and edit every sheet), Import examples, Backup |
| Integrations (administrators) | API addresses, a test of MCP servers, downloadable client scripts |
| System | addresses of the application, system facts, data directory |
| Help | the manual |

Other plugins, such as [segreteria-campo](https://github.com/linkingtechnologies/camila-php-framework-app-plugin-segreteria-campo)
and [preaccreditamenti](https://github.com/linkingtechnologies/camila-php-framework-app-plugin-preaccreditamenti),
link its pages: install it together with them. They can also mount its parameters page, to edit their own
settings (`specs/params/`); it needs a framework with `GET /params`, later than 2026-12-28.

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
