# ShiftSync: enter the store schedule once, send it to Microsoft Teams

**What it is:** a small web app for a grocery store manager. The manager enters the week's staff schedule once. The app checks it for mistakes, creates the file that Microsoft Teams imports, and prints the paper copy from the same data.

**The challenge it addresses:** at my Food Basics store (Metro Inc.), the schedule is printed on paper, and then someone retypes every shift into Microsoft Teams by hand. Typing mistakes make the two copies disagree, so people show up at the wrong time or get scheduled into overtime.

**What it does:**
- **Weekly schedule:** add and remove shifts, including overnight shifts, and see each person's paid hours.
- **Checks:** flags anyone double-booked, scheduled past Ontario's 44-hour overtime line, or booked outside their availability.
- **Export for Teams:** downloads the Excel file that Teams Shifts imports, with the exact columns of Microsoft's template, so nobody retypes the schedule.
- **Print view:** the paper schedule for the staff room, made from the same data.

**How to run it** (needs PHP 8.0 or newer, nothing else to install):

```
git clone https://github.com/Ethan13G/shift-sync.git
cd shift-sync
php -S localhost:8000 -t public
```

(Without Git, use **Code › Download ZIP**, unzip it, and run the last line inside the folder.) Then open <http://localhost:8000>. The first run creates the database with made-up sample data: **this week** has three planted mistakes for the checks to find, and **next week** is clean and ready to export.

---

## Trying each feature

| Feature | Where | What to try |
|---|---|---|
| Weekly schedule | Schedule page | Use the **Add a shift** form. Try an overnight shift such as 10:00 PM to 6:00 AM. Remove a shift with its **×**. |
| Checks | Red box at the top of the Schedule page | This week shows three problems. Remove one of Sofia's overlapping Friday shifts and that problem disappears. |
| Export for Teams | **Export for Teams** button | Go to next week, export, and download the `.xlsx` file. In Teams: **Shifts › More options › Import schedule**. |
| Print view | **Print view** button | Press **Print**. The page prints in landscape. |

The **Staff & availability** page lists each person's Teams work email and the hours they can work. The checks use those hours.

## Project structure

```
public/            Pages the browser opens
  index.php        Weekly schedule, checks, and the add-shift form
  staff.php        Staff and availability
  export.php       Export preview and Excel download
  print.php        Printable schedule
  style.css
src/               Application code
  bootstrap.php    Loads everything below
  db.php           SQLite connection; creates and fills the database on first run
  schema.sql       Tables: staff, availability, shifts
  seed.php         Made-up sample staff and shifts
  schedule.php     Reading and changing shifts
  checks.php       The three schedule checks
  teams_export.php The Teams Shifts columns and rows
  xlsx.php         Writes .xlsx files without libraries or extensions
  helpers.php      Dates, formatting, page layout
data/              The database file is created here (not saved in Git)
```

## How the checks work

- **Double-booked:** two shifts for the same person that overlap in time.
- **Overtime:** more than 44 paid hours in the Sunday-to-Saturday week. In Ontario, hours past 44 are paid at time and a half (*Employment Standards Act, 2000*). Paid hours are the shift length minus the unpaid break.
- **Not available:** a shift on a day the person can't work, or outside the hours they gave.

A shift whose end time is earlier than its start time ends the next day. For example, 10:00 PM to 6:00 AM is 8 hours, not −16.

## Design decisions

- **SQLite instead of MySQL.** It uses real SQL tables and queries, but the database is a single file that PHP creates by itself. Anyone can run the project with one command and no database server. Moving to MySQL would only mean changing the connection in `src/db.php`.
- **Excel import instead of the Teams API.** Teams can import a schedule from an Excel file. That works for any manager today, with no IT approval. Microsoft's Graph API could post shifts directly, but it needs an administrator to grant access to the company's Teams.
- **A hand-written .xlsx writer.** The usual library (PhpSpreadsheet) needs Composer, and PHP's `ZipArchive` needs an extension that is often turned off on Windows. An `.xlsx` file is a zip of XML files, so `src/xlsx.php` writes them itself.

## Limits and next steps

- An Excel import can only **add** shifts to Teams. It can't change or delete them, so a mid-week change still has to be made in Teams. Connecting to Teams through the Microsoft Graph API would remove that step.
- The file follows Microsoft's published template. It hasn't been uploaded to a real store's Teams yet.
- There are no logins. A real version would let only managers edit the schedule.

## Troubleshooting

- **"PHP's SQLite driver is turned off":** open `php.ini`, remove the `;` in front of `extension=pdo_sqlite`, and restart the server. (XAMPP has it turned on already.)
- **Start over with fresh sample data:** stop the server, delete `data/schedule.sqlite`, and start it again.

---

Student portfolio project for CARE10 at St. Lawrence College. All names, emails, and schedules are made up. This project is not affiliated with Metro Inc., Food Basics, or Microsoft.
