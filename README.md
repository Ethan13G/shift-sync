# ShiftSync: enter the store schedule once, send it to Microsoft Teams

**What it is:** a small web app for a grocery store manager. The manager enters the week's staff schedule once, and the rest is made from that.

**The challenge it addresses:** at my Food Basics store (Metro Inc.), the schedule is printed on paper, and then someone retypes every shift into Microsoft Teams by hand. Typing mistakes make the two copies disagree, so people show up at the wrong time or get scheduled into overtime.

**What it does so far:**
- **Weekly schedule:** add and remove shifts, including overnight shifts, and see each person's paid hours.
- **Checks:** flags anyone double-booked, scheduled past Ontario's 44-hour overtime line, or booked outside their availability.

Still to come: an export file for Teams, and a print view.

**How to run it** (needs PHP 8.0 or newer):

```
php -S localhost:8000 -t public
```

Then open <http://localhost:8000>. The first run creates the database with made-up sample data. This week has three planted mistakes for the checks to find.

---

Student portfolio project. All names and schedules are made up. Not affiliated with Metro Inc., Food Basics, or Microsoft.
