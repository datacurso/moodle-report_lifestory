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
    /**
     * @var string[] Error codes of the Datacurso AI provider for the refusals of its request limit: a limit reached, a
     *               request still running, a license over its site limit, a request counter that could not decide and a
     *               signature that was not accepted. The provider words each one for the user.
     */
    private const RATE_LIMIT_ERRORCODES = [
        'error_ratelimit_exceeded',
        'error_request_in_progress',
        'request_site_limit_reached',
        'request_limit_unavailable',
        'request_signature_invalid',
    ];

    /** @var string Component that raises that error. */
    private const RATE_LIMIT_MODULE = 'aiprovider_datacurso';

    /**
     * Whether the failure is the provider refusing the request because of its request limit: the user reached it, a
     * previous request of the user is still running, the license is over its site limit, the request counter could
     * not decide or the signature was not accepted.
     *
     * The provider raises the refusal of an unavailable counter under the code of its generic HTTP error, so it is
     * told apart by its class.
     *
     * @param \Throwable $e The failure.
     * @return bool
     */
    public static function is_rate_limit(\Throwable $e): bool {
        return $e instanceof \moodle_exception
            && $e->module === self::RATE_LIMIT_MODULE
            && (in_array($e->errorcode, self::RATE_LIMIT_ERRORCODES, true)
                || $e instanceof \aiprovider_datacurso\local\request_limit_unavailable);
    }

    /**
     * Show the failure to the user as a notification.
     *
     * Reaching the limit is an expected answer, not a fault: the user gets the provider message, which
     * names the time they can try again, and nothing goes through debugging(), so a developer-level site does
     * not turn it into an error page. Any other failure keeps its developer debugging line and its notification: the
     * provider message for a Moodle exception, a generic text for an unexpected error.
     *
     * @param \Throwable $e The failure.
     * @return void
     */
    public static function notify(\Throwable $e): void {
        if (self::is_rate_limit($e)) {
            notification::add(s($e->getMessage()), notification_output::NOTIFY_ERROR);
            return;
        }

        if (!($e instanceof \moodle_exception)) {
            // Unexpected errors keep their technical detail for developers only.
            debugging(get_string('unexpected_ai_error', 'report_lifestory', $e->getMessage()), DEBUG_DEVELOPER);

            notification::add(
                get_string('error_airequest_unexpected', 'report_lifestory'),
                notification_output::NOTIFY_ERROR
            );
            return;
        }

        debugging(get_string('error_ai_service', 'report_lifestory', $e->getMessage()), DEBUG_DEVELOPER);

        notification::add(
            get_string('error_airequest', 'report_lifestory', s($e->getMessage())),
            notification_output::NOTIFY_ERROR
        );
    }
}
