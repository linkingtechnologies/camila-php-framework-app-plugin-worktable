# Backup {#top}

Download a copy of the data: the data sheets as Excel files and, for administrators, the whole application.

## Data sheets {#sheets}

There is one row per data sheet, with the number of records. An empty sheet cannot be selected.

Tick the sheets (the box in the heading ticks them all) and press **Download selected**. With one sheet you get its Excel file; with several you get a single `.zip` that holds one file per sheet. The sheets are prepared *one at a time* and each row says **Downloaded** when its file is ready, or **Not downloaded** when it failed.

Each file has all the records and all the columns of its sheet.

## Whole application {#application}

Only an administrator sees this box.

- **Data and configuration (.zip)**: one `.csv` file for each table, users included, and the `templates` folder;
- **SQLite database file**: a consistent copy of the whole database. It is there only when the application uses SQLite.

Attachments are not included, and neither is the program.

## Keep them safe {#safety}

These files contain personal data, and the administrator's ones also hold the users' password hashes. Keep them where only authorised people can read them. Restoring a backup replaces the data in place: it is a job for an administrator.

## When something is wrong {#problems}

- **The session is no longer valid. Sign out and in again.** Press **Sign out and in again**: reloading the page is not enough;
- **Could not load the data.** followed by the reason: press **Retry**.
