-- ShiftSync database. Created automatically the first time the app runs.

-- One row per team member.
CREATE TABLE staff (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    email       TEXT NOT NULL UNIQUE,   -- must match the person's Teams work email
    department  TEXT NOT NULL           -- becomes the "Group" column in Teams Shifts
);

-- The hours each person can work on each day of the week.
-- weekday: 0 = Sunday ... 6 = Saturday. A day with no row means "not available that day".
CREATE TABLE availability (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    staff_id    INTEGER NOT NULL REFERENCES staff(id) ON DELETE CASCADE,
    weekday     INTEGER NOT NULL CHECK (weekday BETWEEN 0 AND 6),
    start_time  TEXT NOT NULL,          -- 'HH:MM'
    end_time    TEXT NOT NULL,          -- 'HH:MM'; earlier than start_time means it runs past midnight
    UNIQUE (staff_id, weekday)
);

-- Scheduled shifts. A shift whose end_time is earlier than its start_time ends the next day.
CREATE TABLE shifts (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    staff_id             INTEGER NOT NULL REFERENCES staff(id) ON DELETE CASCADE,
    shift_date           TEXT NOT NULL,             -- 'YYYY-MM-DD', the day the shift starts
    start_time           TEXT NOT NULL,             -- 'HH:MM'
    end_time             TEXT NOT NULL,             -- 'HH:MM'
    unpaid_break_minutes INTEGER NOT NULL DEFAULT 0,
    notes                TEXT NOT NULL DEFAULT ''
);

CREATE INDEX idx_shifts_date ON shifts (shift_date);
