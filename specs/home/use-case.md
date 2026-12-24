# UC-HOME1 — Land on the plugin's home tab

## System context

Landing SPA of the **worktable** plugin (tab "Home", dashboard id `home`, the plugin's default tab). Does not read or write any WorkTable table.

## Goal

Give the operator a landing page that leads to the sections of the plugin.

## Primary Actor

CAMILA WorkTable administrator / developer.

## Preconditions

- User is logged into CAMILA WorkTable with access to the worktable plugin.

## Postconditions — Success

- The sections the user may open are shown.

## Main Success Scenario

### Step 1 — Land on the Home tab

1. User opens the "Home" tab (default tab of the plugin), or the plugin with no `dashboard` param.
2. The page shows a card for each section (Data, Integrations, System, Help) with a button for each page the user may open.
3. User presses a button and the page opens.

## Extensions

- 2a. The user is not an administrator: no Integrations card, and no "Import examples" or "Configuration" button.
