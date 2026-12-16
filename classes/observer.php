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
 * Event observers for report_lifestory.
 *
 * @package     report_lifestory
 * @copyright   2026 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory;

/**
 * Removes the plugin data that loses its purpose when core data is deleted.
 */
class observer {
    /**
     * Delete the stored AI feedback of a course when the course is deleted.
     *
     * Feedback stored for all of a student's courses (courseid 0) is kept.
     *
     * @param \core\event\course_deleted $event The course deleted event.
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;

        $DB->delete_records('report_lifestory_feedback', ['courseid' => $event->objectid]);
    }
}
