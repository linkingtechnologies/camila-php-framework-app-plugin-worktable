# Home — design

## Structure

Single view, no wizard steps: a title box and one card per section of the plugin.

```
┌──────────────────────────────────────────────┐
│  Welcome title / message                     │
└──────────────────────────────────────────────┘
┌ Data ─────┐ ┌ Integrations ┐ ┌ System ┐ ┌ Help ┐
│ buttons   │ │ buttons      │ │ ...    │ │ ...  │
└───────────┘ └──────────────┘ └────────┘ └──────┘
```

## State shape

None.

## Tables involved

None.

## Payload

No network calls. `APP_CONFIG.sections` comes from `wt_sections()` in `nav.inc.php`, which holds only the pages the user may open.

## Sections

`nav.inc.php` is the list of sections and pages. `conf/menu.xml` has the same ones: a tab per section, its first page as `<id>`, the others in `<pages>`, `<admin>` for a section that is only for administrators.
