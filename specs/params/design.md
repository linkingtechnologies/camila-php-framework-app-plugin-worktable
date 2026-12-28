# Parameters page: design

`app-params.js` and `views/params/index.js`. The page belongs to no tab of this plugin: another
plugin mounts it from a dashboard of its own.

```php
$camilaUI->mountMiniApp('worktable', '/app-params.js', '/app.css',
    ['i18n' => 'params.', 'config' => ['paramsPlugin' => basename(__DIR__)]]);
```

- `GET /params?plugin=<paramsPlugin>` gives the fields, their order, labels, types, options and
  whether each is writable. The page decides nothing about permissions.
- The plugin's parameters are shown a box per group (`group` of the API), in the order the
  groups first appear; the save button is one for the whole page.
- `PUT /params/<name>` once for each writable field whose value changed. Unchanged fields are
  never sent, so two people editing different fields do not undo each other.
- Errors are told by status, in the words of the page: 400 by type, 403, 404.
- The guide has no floating button (`"floating": false`): the plugin that mounts the page has
  its own guide for it.
