# Use case — import-wizard

## Identifier

UC-IMP — fill the data sheets with the example files of the installed plugins.

## Goal

An administrator loads ready-made example data into the data sheets, to try an application or to train its operators.

## Primary Actor

Administrator.

## Stakeholders

| Stakeholder | Interest |
|---|---|
| Administrator | load several example files at once and see what went in |
| Operators | the data of a running installation is not changed by mistake |

## Preconditions

- the user is signed in and is an administrator;
- the application has data sheets;
- at least one installed plugin has example files for them.

## Postconditions — success

The rows of the chosen files are added to their data sheets.

## Postconditions — failure or partial failure

The page says, sheet by sheet, how many rows went in and how many did not. Rows already added stay.

## Main Success Scenario

1. The administrator opens the "Import examples" tab.
2. The system lists the data sheets; for each one that has an example file it shows the file name, the plugin and, if the sheet is not empty, the number of records.
3. The administrator selects one or more sheets.
4. If a selected sheet already has records, the system warns that the import adds new ones.
5. The administrator presses "Import".
6. The system imports the sheets one at a time and shows the outcome of each.

## Extensions

- 1a. The user is not an administrator: the page says so and lists nothing.
- 1b. The session is no longer valid: the page says so and offers to sign out.
- 2a. The application has no data sheets: the page says so.
- 2b. No plugin has examples for these sheets: the page says so and tells where the files go.
- 2c. Loading fails: the page shows the reason and a retry button.
- 6a. Some rows of a file do not go in: the sheet is marked with a warning and the number.
- 6b. No row of a file is recognised: the sheet is marked and the page suggests checking the headers.
- 6c. The request fails: the sheet shows the error; the following sheets are imported anyway.
