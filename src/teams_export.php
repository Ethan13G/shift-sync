<?php
// Turns a week of shifts into the Excel file that Microsoft Teams Shifts imports
// (Shifts > More options > Import schedule).
//
// The columns and their order match Microsoft's import template exactly:
// https://support.microsoft.com/en-us/office/the-excel-template-for-shifts-6fc6a206-e7cc-4907-87b8-a296bae84ce3
// Teams rejects the upload if columns are removed or reordered.

declare(strict_types=1);

const SHIFTS_COLUMNS = [
    'Member', 'Work Email', 'Group', 'Start Date', 'Start Time', 'End Date', 'End Time',
    'Theme Color', 'Custom Label', 'Unpaid Break (minutes)', 'Notes', 'Shared',
];
const TIME_OFF_COLUMNS = [
    'Member', 'Work Email', 'Start Date', 'Start Time', 'End Date', 'End Time',
    'Time Off Reason', 'Theme Color', 'Notes', 'Shared',
];
const OPEN_SHIFTS_COLUMNS = [
    'Group', 'Start Date', 'Start Time', 'End Date', 'End Time', 'Open Slots',
    'Theme Color', 'Custom Label', 'Unpaid Break (minutes)', 'Notes', 'Shared',
];
const DAY_NOTES_COLUMNS = ['Date', 'Note'];

/** One row per shift, in the template's column order (without the header row). */
function shiftsImportRows(array $week): array
{
    $rows = [];
    foreach ($week['shifts'] as $shift) {
        $person = $week['staff'][(int) $shift['staff_id']];
        [$start, $end] = shiftStartEnd($shift);
        $rows[] = [
            $person['name'],                          // Member
            $person['email'],                         // Work Email
            $person['department'],                    // Group
            ['date' => $start],                       // Start Date
            ['time' => $start->format('H:i')],        // Start Time
            ['date' => $end],                         // End Date (the next day for overnight shifts)
            ['time' => $end->format('H:i')],          // End Time
            null,                                     // Theme Color (optional)
            null,                                     // Custom Label (optional)
            (int) $shift['unpaid_break_minutes'],     // Unpaid Break (minutes)
            $shift['notes'] !== '' ? $shift['notes'] : null, // Notes
            'Shared',                                 // Shared: publish it to the team
        ];
    }
    return $rows;
}

/** The finished .xlsx file for the week. */
function buildShiftsWorkbook(array $week): string
{
    $writer = new XlsxWriter();
    $writer->addSheet('Shifts', array_merge([SHIFTS_COLUMNS], shiftsImportRows($week)));
    // The other sheets of the template are kept, with headers only, so the file has the same layout.
    $writer->addSheet('Time Off', [TIME_OFF_COLUMNS]);
    $writer->addSheet('Open Shifts', [OPEN_SHIFTS_COLUMNS]);
    $writer->addSheet('Day Notes', [DAY_NOTES_COLUMNS]);
    return $writer->build();
}
