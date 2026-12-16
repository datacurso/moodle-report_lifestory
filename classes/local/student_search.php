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
 * Student search helper for report_lifestory.
 *
 * @package     report_lifestory
 * @copyright   2025 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory\local;

/**
 * Search utilities for student lookup.
 */
class student_search {
    /**
     * Search students by name or email.
     *
     * Results are limited to students enrolled in at least one course where
     * the current user can view grades, as decided by
     * course_access::grade_viewable_courseids().
     *
     * The email is only selected, matched and returned when the site shows it
     * to the current user in the given context (see can_view_email()); when
     * it is hidden, each student carries an empty email.
     *
     * @param string $query Search text.
     * @param int $limit Max number of users to return.
     * @param int $courseid Course filter: only students enrolled in this course (0 for none).
     * @param \context|null $context Context deciding the email visibility, the system context by default.
     * @return array Array with two keys: 'students' (list of arrays with id int,
     *               fullname string, email string and haspicture bool) and 'hasmore'
     *               (bool, true when more students match beyond the returned results).
     */
    public static function search(string $query, int $limit = 10, int $courseid = 0, ?\context $context = null): array {
        global $DB;

        $showemail = self::can_view_email($context ?? \context_system::instance());

        $query = trim($query);
        if ($query === '') {
            return ['students' => [], 'hasmore' => false];
        }

        $courseids = course_access::grade_viewable_courseids();
        if ($courseid) {
            $courseids = in_array($courseid, $courseids) ? [$courseid] : [];
        }
        if (empty($courseids)) {
            return ['students' => [], 'hasmore' => false];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');

        $searchparam = '%' . $DB->sql_like_escape($query) . '%';
        $params = $inparams + [
            'studentrole' => 'student',
            'search1' => $searchparam,
            'search2' => $searchparam,
            'search4' => $searchparam,
        ];
        $emailselect = '';
        $emailmatch = '';
        if ($showemail) {
            $params['search3'] = $searchparam;
            $emailselect = ', u.email';
            $emailmatch = $DB->sql_like('u.email', ':search3', false) . ' OR ';
        }

        $namefields = implode(', ', array_map(static function (string $field): string {
            return 'u.' . $field;
        }, \core_user\fields::for_name()->get_required_fields()));

        $sql = "SELECT DISTINCT u.id{$emailselect}, u.picture, {$namefields}
                  FROM {user} u
                  JOIN {role_assignments} ra ON ra.userid = u.id
                  JOIN {role} r ON r.id = ra.roleid
                 WHERE r.shortname = :studentrole
                   AND u.deleted = 0
                   AND u.suspended = 0
                   AND EXISTS (
                        SELECT 1
                          FROM {user_enrolments} ue
                          JOIN {enrol} e ON e.id = ue.enrolid
                         WHERE ue.userid = u.id
                           AND e.courseid $insql
                   )
                   AND (
                        " . $DB->sql_like('u.firstname', ':search1', false) . " OR
                        " . $DB->sql_like('u.lastname', ':search2', false) . " OR
                        {$emailmatch}
                        " . $DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':search4', false) . "
                   )
              ORDER BY u.lastname ASC, u.firstname ASC";

        // Fetch one extra row to detect whether more students match beyond the limit.
        $rows = $DB->get_records_sql($sql, $params, 0, $limit + 1);
        $hasmore = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);

        $students = array_values(array_map(static function ($student) use ($showemail): array {
            return [
                'id' => (int)$student->id,
                'fullname' => \fullname($student),
                'email' => $showemail ? (string)$student->email : '',
                'haspicture' => !empty($student->picture),
            ];
        }, $rows));

        return ['students' => $students, 'hasmore' => $hasmore];
    }

    /**
     * Whether the site shows the email of other users to the current user.
     *
     * Follows the showuseridentity setting and moodle/site:viewuseridentity.
     *
     * @param \context $context Context where the email would be shown.
     * @return bool
     */
    public static function can_view_email(\context $context): bool {
        return in_array('email', \core_user\fields::get_identity_fields($context, false), true);
    }

    /**
     * Checks whether a user holds the student role.
     *
     * Applies the same student criterion as the search() SQL: the user must
     * not be deleted and must have at least one role assignment for the role
     * whose shortname is 'student', in any context.
     *
     * @param int $userid The id of the user to check.
     * @return bool True when the user exists, is not deleted and holds the student role.
     */
    public static function is_student(int $userid): bool {
        global $DB;

        $sql = "SELECT 1
                  FROM {user} u
                  JOIN {role_assignments} ra ON ra.userid = u.id
                  JOIN {role} r ON r.id = ra.roleid
                 WHERE u.id = :userid
                   AND u.deleted = 0
                   AND r.shortname = :studentrole";

        return $DB->record_exists_sql($sql, ['userid' => $userid, 'studentrole' => 'student']);
    }
}
