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
     * Skip the current test when the installed AI provider predates the request limit v2 (2026121800).
     *
     * The CI pipeline does not install declared dependencies, so without this guard the tests that build the
     * refusals of the provider die with "Class not found" instead of reporting that they could not run.
     *
     * @return void
     */
    private function require_request_limit(): void {
        if (!class_exists(\aiprovider_datacurso\local\request_limit_exceeded::class)) {
            $this->markTestSkipped('aiprovider_datacurso with the request limit v2 is not installed.');
        }
    }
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
        $this->require_request_limit();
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
     * Refusals of the request limit the provider words for the user, as it raises them.
     *
     * @return array<string, array{0: string}>
     */
    public static function provider_message_refusals(): array {
        return [
            'license over its site limit' => ['request_site_limit_reached'],
            'request counter unavailable' => ['request_limit_unavailable'],
            'signature not accepted' => ['request_signature_invalid'],
        ];
    }

    /**
     * The other refusals of the request limit are shown as the provider words them, not as the generic error.
     *
     * @dataProvider provider_message_refusals
     * @param string $errorcode Error code the provider raises.
     */
    public function test_other_provider_refusals_are_a_notification_without_debugging(string $errorcode): void {
        $this->resetAfterTest();
        $failure = new \moodle_exception($errorcode, 'aiprovider_datacurso');

        $this->assertTrue(ai_failure::is_rate_limit($failure));
        $this->assertFalse(ai_failure::is_rate_limit(new \moodle_exception($errorcode, 'moodle')));

        ai_failure::notify($failure);

        $this->assertDebuggingNotCalled();
        $this->assertSame([$failure->getMessage()], self::pending_messages());
    }

    /**
     * The provider raises the refusal of an unavailable counter under the code of its generic HTTP error.
     */
    public function test_counter_unavailable_is_recognised_by_its_class(): void {
        $this->require_request_limit();
        $this->resetAfterTest();
        $failure = new \aiprovider_datacurso\local\request_limit_unavailable('Counter is down');

        $this->assertTrue(ai_failure::is_rate_limit($failure));
        $this->assertFalse(ai_failure::is_rate_limit(new \moodle_exception('httperror', 'aiprovider_datacurso', '', 503)));

        ai_failure::notify($failure);

        $this->assertDebuggingNotCalled();
        $this->assertSame(['Counter is down'], self::pending_messages());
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

        $messages = self::pending_messages();
        $this->assertCount(2, $messages);
        $this->assertSame(get_string('error_airequest_unexpected', 'report_lifestory'), $messages[1]);
        $this->assertStringNotContainsString('boom', $messages[1]);
    }

    /**
     * A provider message that carries HTML is shown as text, not as markup.
     */
    public function test_provider_message_with_html_is_escaped(): void {
        $this->require_request_limit();
        $this->resetAfterTest();
        $markup = '<img src=x onerror=alert(1)>';

        ai_failure::notify(new \aiprovider_datacurso\local\request_limit_unavailable($markup));
        $this->assertSame([s($markup)], self::pending_messages());

        ai_failure::notify(new \moodle_exception('error_airequest', 'report_lifestory', '', $markup));
        $this->assertDebuggingCalled();
        $messages = self::pending_messages();
        $this->assertStringNotContainsString('<img', $messages[0]);
        $this->assertStringContainsString('&lt;img', $messages[0]);
    }
}
