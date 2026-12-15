<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Presents the failure of an AI request to the user.
 *
 * @package     report_lifestory
 * @copyright   2025 Datacurso
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory\local;

use core\notification;
use core\output\notification as notification_output;

/**
 * Turns a failed AI request into a notification.
 */
class ai_failure {
    /** @var string[] Error codes of the Datacurso AI provider when a limit is reached or a request is still running. */
    private const RATE_LIMIT_ERRORCODES = ['error_ratelimit_exceeded', 'error_request_in_progress'];

    /** @var string Component that raises that error. */
    private const RATE_LIMIT_MODULE = 'aiprovider_datacurso';

    /**
     * Whether the failure is the provider refusing the request because the user reached the limit, or because
     * a previous request of the user is still running.
     *
     * @param \Throwable $e The failure.
     * @return bool
     */
    public static function is_rate_limit(\Throwable $e): bool {
        return $e instanceof \moodle_exception
            && in_array($e->errorcode, self::RATE_LIMIT_ERRORCODES, true)
            && $e->module === self::RATE_LIMIT_MODULE;
    }

    /**
     * Show the failure to the user as a notification.
     *
     * Reaching the limit is an expected answer, not a fault: the user gets the provider message, which
     * names the time they can try again, and nothing goes through debugging(), so a developer-level site does
     * not turn it into an error page. Any other failure keeps its developer debugging line and the generic
     * notification.
     *
     * @param \Throwable $e The failure.
     * @return void
     */
    public static function notify(\Throwable $e): void {
        if (self::is_rate_limit($e)) {
            notification::add($e->getMessage(), notification_output::NOTIFY_ERROR);
            return;
        }

        $debugstring = $e instanceof \moodle_exception ? 'error_ai_service' : 'unexpected_ai_error';
        debugging(get_string($debugstring, 'report_lifestory', $e->getMessage()), DEBUG_DEVELOPER);

        notification::add(
            get_string('error_airequest', 'report_lifestory', $e->getMessage()),
            notification_output::NOTIFY_ERROR
        );
    }
}
