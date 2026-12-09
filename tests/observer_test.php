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

namespace report_lifestory;

use report_lifestory\local\feedback_store;

/**
 * Tests for the report_lifestory event observers.
 *
 * @package   report_lifestory
 * @category  test
 * @copyright 2026 Datacurso
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \report_lifestory\observer
 */
final class observer_test extends \advanced_testcase {
    /**
     * LIFESTORY-AUD-004: Deleting a course removes the feedback stored for
     * that course and keeps the feedback of other courses and of all courses.
     */
    public function test_course_deleted_removes_the_course_feedback(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $othercourse = $generator->create_course();
        $student = $generator->create_user();

        feedback_store::save($student->id, $course->id, 'Feedback of the deleted course.');
        feedback_store::save($student->id, $othercourse->id, 'Feedback of another course.');
        feedback_store::save($student->id, 0, 'Feedback of all courses.');

        delete_course($course, false);

        $this->assertFalse($DB->record_exists('report_lifestory_feedback', ['courseid' => $course->id]));
        $this->assertSame('Feedback of another course.', feedback_store::get($student->id, $othercourse->id));
        $this->assertSame('Feedback of all courses.', feedback_store::get($student->id, 0));
    }
}
