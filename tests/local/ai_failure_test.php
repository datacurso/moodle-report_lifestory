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
 * Tests for the presentation of AI request failures.
 *
 * @package   report_lifestory
 * @category  test
 * @copyright 2026 Datacurso
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace report_lifestory\local;

/**
 * Unit tests for ai_failure.
 *
 * @package   report_lifestory
 * @category  test
 * @covers    \report_lifestory\local\ai_failure
 */
final class ai_failure_test extends \advanced_testcase {
    /**
     * Failure the provider raises when the user reached the request limit.
     *
     * @return \moodle_exception
     */
    private static function limit_failure(): \moodle_exception {
        return new \moodle_exception('error_ratelimit_exceeded', 'aiprovider_datacurso', '', '1 January 2027, 10:00 AM');
    }

    /**
     * Messages of the notifications waiting to be shown.
     *
     * @return string[]
     */
    private static function pending_messages(): array {
        return array_map(static fn($n) => $n->get_message(), \core\notification::fetch());
    }

    /**
     * The provider refusal is told apart from any other failure.
     */
    public function test_only_the_provider_limit_error_is_a_rate_limit(): void {
        $this->assertTrue(ai_failure::is_rate_limit(self::limit_failure()));
        $this->assertFalse(ai_failure::is_rate_limit(new \moodle_exception('error_airequest', 'report_lifestory')));
        $this->assertFalse(ai_failure::is_rate_limit(new \moodle_exception('error_ratelimit_exceeded', 'moodle')));
        $this->assertFalse(ai_failure::is_rate_limit(new \RuntimeException('error_ratelimit_exceeded')));
    }

    /**
     * Reaching the limit is a plain notification with the retry time and no developer debugging.
     */
    public function test_limit_refusal_is_a_notification_without_debugging(): void {
        $this->resetAfterTest();

        ai_failure::notify(self::limit_failure());

        $this->assertDebuggingNotCalled();
        $messages = self::pending_messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('1 January 2027, 10:00 AM', $messages[0]);
        $this->assertStringNotContainsString(get_string('error_airequest', 'report_lifestory', ''), $messages[0]);
    }

    /**
     * A request that is still running is told apart too, and is shown as a plain notification.
     */
    public function test_request_in_progress_is_a_notification_without_debugging(): void {
        $this->resetAfterTest();
        $failure = new \aiprovider_datacurso\local\request_in_progress(time() + 5);

        $this->assertTrue(ai_failure::is_rate_limit($failure));
        $this->assertFalse(ai_failure::is_rate_limit(new \moodle_exception('error_request_in_progress', 'moodle')));

        ai_failure::notify($failure);

        $this->assertDebuggingNotCalled();
        $messages = self::pending_messages();
        $this->assertSame([$failure->getMessage()], $messages);
    }

    /**
     * Any other provider failure still leaves its developer debugging line and the generic notification.
     */
    public function test_other_failures_keep_the_developer_debugging_line(): void {
        $this->resetAfterTest();

        ai_failure::notify(new \moodle_exception('error_airequest', 'report_lifestory', '', 'boom'));
        $message = get_string('error_airequest', 'report_lifestory', 'boom');
        $this->assertDebuggingCalled(get_string('error_ai_service', 'report_lifestory', $message));

        ai_failure::notify(new \RuntimeException('boom'));
        $this->assertDebuggingCalled(get_string('unexpected_ai_error', 'report_lifestory', 'boom'));

        $this->assertCount(2, self::pending_messages());
    }
}
