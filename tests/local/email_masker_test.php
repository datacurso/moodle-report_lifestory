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

namespace report_lifestory\local;

/**
 * Tests for the e-mail masking of free text.
 *
 * @package   report_lifestory
 * @category  test
 * @copyright 2026 Datacurso
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \report_lifestory\local\email_masker
 */
final class email_masker_test extends \basic_testcase {
    /**
     * Every address in a text is replaced, accented ones included.
     */
    public function test_every_email_address_is_replaced(): void {
        $this->assertSame(
            'Escribe a [EMAIL], a [EMAIL].',
            email_masker::mask('Escribe a josé.pérez@correo.edu.co, a a_b+c@x-y.org.')
        );
    }

    /**
     * Text without an address is not changed.
     */
    public function test_normal_text_is_unchanged(): void {
        $text = 'Great work @ unit 2: 8/10, see user@host and the 50% rule. ¡Muy bien!';

        $this->assertSame($text, email_masker::mask($text));
        $this->assertSame('', email_masker::mask(''));
    }

    /**
     * A text that cannot be checked is withheld instead of sent as it is.
     */
    public function test_invalid_encoding_is_withheld(): void {
        $this->assertSame(email_masker::WITHHELD, email_masker::mask("\xB1 john@example.com"));
    }
}
