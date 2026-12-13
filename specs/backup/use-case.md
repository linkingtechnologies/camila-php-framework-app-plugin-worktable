# UC-WT-BACKUP — Download a copy of the data

## Goal
A signed-in user downloads data sheets as Excel files; an administrator can also download the whole application.

## Primary actor
Operator (data sheets); administrator (data sheets and application).

## Preconditions
- The user is signed in and can open the plugin.

## Success postconditions
- The chosen files are on the user's computer. Nothing changes on the server.

## Main success scenario
1. The user opens **Backup**.
2. The system lists the data sheets with their record counts; to an administrator it also shows the **Whole application** box.
3. The user ticks one or more sheets and presses **Download selected**.
4. The system asks each sheet for its Excel export, one at a time, and shows the outcome on its row.
5. One sheet is saved as its own file; several are saved as one `.zip`.

## Extensions
- 2a. No data sheets: the page says so.
- 2b. The session is no longer valid: the page asks to sign out and in again.
- 2c. The list cannot be loaded: the reason and **Retry**.
- 3a. A sheet has no records: it cannot be ticked.
- 4a. A sheet cannot be exported (error, or the answer is not a file): its row says so, the others go on; the archive holds those that worked.
- *a. An administrator presses **Data and configuration (.zip)** or **SQLite database file**: the server builds the file and the browser saves it. A failure shows its reason in the box.
