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
     * An address whose accents are stored decomposed (letter plus combining mark) is masked whole.
     */
    public function test_address_with_decomposed_accents_is_replaced(): void {
        // "jose.perez@dominio.es" with a combining accent after the "e" of "jose", "perez" and "dominio".
        $address = "jose\u{0301}.pe\u{0301}rez@domi\u{0301}nio.es";

        $this->assertSame('Write to [EMAIL] today.', email_masker::mask("Write to {$address} today."));
        $this->assertSame('[EMAIL]', email_masker::mask("jose\u{0301}@x.com"));
    }

    /**
     * Text with combining marks and no address is not changed.
     */
    public function test_text_with_combining_marks_and_no_address_is_unchanged(): void {
        $text = "Jose\u{0301} mejoro\u{0301} mucho @ la unidad 2. \u{0939}\u{093F}\u{0928}\u{094D}\u{0926}\u{0940}";

        $this->assertSame($text, email_masker::mask($text));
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
