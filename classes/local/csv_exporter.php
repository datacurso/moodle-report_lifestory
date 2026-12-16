<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * CSV export helper for report_lifestory.
 *
 * @package     report_lifestory
 * @copyright   2025 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory\local;

/**
 * Exports lifestory payloads as CSV.
 */
class csv_exporter {
    /**
     * Escape a value for CSV output.
     *
     * @param mixed $value Value to escape.
     * @return string
     */
    private static function csv_field($value): string {
        $value = (string)($value ?? '');
        return '"' . str_replace('"', '""', $value) . '"';
    }

    /**
     * Neutralise a free text value so a spreadsheet shows it as literal text.
     *
     * Spreadsheet applications evaluate a cell as a formula when its text starts
     * with =, +, -, @, a tab or a carriage return, also after leading spaces.
     * Such values get a leading single quote, which the application treats as a
     * text marker. Used for course, section, activity and feedback texts only:
     * numeric columns keep csv_field() so the '-' placeholder stays as it is.
     *
     * @param mixed $value Text value to neutralise.
     * @return string
     */
    private static function neutralise_text($value): string {
        $value = (string)($value ?? '');
        if (preg_match('/^\s*[=+\-@\t\r]/u', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    /**
     * Escape a free text value for CSV output after neutralising formula prefixes.
     *
     * @param mixed $value Text value to escape.
     * @return string
     */
    private static function csv_text_field($value): string {
        return self::csv_field(self::neutralise_text($value));
    }

    /**
     * Builds the CSV content for the student payload.
     *
     * Original UTF-8 characters are preserved as-is for all languages: no
     * accent stripping or transliteration is applied to any field.
     *
     * @param array $payload Student data payload.
     * @return string CSV content without any byte order mark.
     */
    public static function build_csv(array $payload): string {
        $csv = sprintf(
            "%s,%s,%s,%s,%s,%s\n",
            get_string('course', 'report_lifestory'),
            get_string('section', 'report_lifestory'),
            get_string('activity', 'report_lifestory'),
            get_string('gradepercent', 'report_lifestory'),
            get_string('range', 'report_lifestory'),
            get_string('feedback', 'report_lifestory')
        );

        foreach ($payload['courses'] as $course) {
            $coursename = $course['name'];

            foreach ($course['sections'] as $section) {
                $sectionname = $section['name'];

                foreach ($section['tasks'] as $task) {
                    $csv .= implode(',', [
                        self::csv_text_field($coursename),
                        self::csv_text_field($sectionname),
                        self::csv_text_field($task['name']),
                        self::csv_field($task['percentage'] ?? '-'),
                        self::csv_field($task['range'] ?? '-'),
                        self::csv_text_field($task['feedback'] ?? ''),
                    ]) . "\n";
                }

                if (!empty($section['total']) && !payload_builder::section_repeats_course_total($course, $section)) {
                    $total = $section['total'];
                    $csv .= implode(',', [
                        self::csv_text_field($coursename),
                        self::csv_text_field($sectionname),
                        self::csv_text_field($total['name'] ?? get_string('total', 'report_lifestory')),
                        self::csv_field($total['percentage'] ?? '-'),
                        self::csv_field($total['range'] ?? '-'),
                        self::csv_text_field($total['feedback'] ?? ''),
                    ]) . "\n";
                }
            }

            if (!empty($course['total'])) {
                $total = $course['total'];
                $csv .= implode(',', [
                    self::csv_text_field($coursename),
                    self::csv_field(''),
                    self::csv_text_field($total['name'] ?? get_string('coursetotal', 'report_lifestory')),
                    self::csv_field($total['percentage'] ?? '-'),
                    self::csv_field($total['range'] ?? '-'),
                    self::csv_text_field($total['feedback'] ?? ''),
                ]) . "\n";
            }
        }

        return $csv;
    }

    /**
     * Exports the student payload into a downloadable CSV file.
     *
     * The output is prefixed with a UTF-8 byte order mark, required so
     * spreadsheet applications such as Excel detect the UTF-8 encoding and
     * render international characters correctly.
     *
     * @param array $payload Student data payload.
     * @param int $studentid Moodle id of the student, used only for the local file name.
     * @return void
     */
    public static function export(array $payload, int $studentid): void {
        $csv = self::build_csv($payload);

        $filename = 'history_' . $studentid . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF" . $csv;
    }
}
