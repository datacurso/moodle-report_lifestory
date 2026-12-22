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
        // The address "jose.perez@dominio.es" with a combining accent after the "e" of "jose", "perez" and "dominio".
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
     * An address with any of the usual special characters in its name, or a punycode ending, is masked whole.
     */
    public function test_address_with_special_characters_or_punycode_is_replaced(): void {
        $addresses = [
            "o'brien@correo.com",
            'a#b!c@x.com',
            'a$b%c&d*e+f/g=h?i^j' . chr(96) . 'k{l|m}n~o-p_q.r@x.org',
            'a@b.xn--p1ai',
            'user@xn--bcher-kva.example.XN--VERMGENSBERATER-CTB',
        ];
        foreach ($addresses as $address) {
            $this->assertSame('Write to [EMAIL] today.', email_masker::mask("Write to {$address} today."), $address);
        }
        $this->assertSame('[EMAIL][EMAIL]', email_masker::mask('a@b.com/c@d.com'));
    }

    /**
     * Ordinary prose with apostrophes, hashes and other special characters, but no address, is unchanged.
     */
    public function test_prose_with_special_characters_and_no_address_is_unchanged(): void {
        $text = "It's O'Brien's #1 task: a/b = 50% & {x|y}~? Ask @teacher, c# rocks! Meet @ 3 p.m. user@localhost";

        $this->assertSame($text, email_masker::mask($text));
    }

    /**
     * A text that cannot be checked is withheld instead of sent as it is.
     */
    public function test_invalid_encoding_is_withheld(): void {
        $this->assertSame(email_masker::WITHHELD, email_masker::mask("\xB1 john@example.com"));
    }

    /**
     * An address whose separators are written between brackets is masked whole.
     */
    public function test_address_with_bracketed_separators_is_replaced(): void {
        $addresses = [
            'name [at] domain [dot] com',
            'name(at)domain(dot)com',
            'name {at} domain {dot} com',
            'name{at}domain{dot}com',
            'name [arroba] dominio [punto] com',
            'name ( AT ) mail ( DOT ) domain ( DOT ) org',
            'name [at] domain.com',
            'name [@] domain [.] com',
            'name@domain [dot] com',
            'name@mail.domain(punto)com',
            'name [at] domain dot com',
            'name (arroba) dominio punto edu punto co',
        ];
        foreach ($addresses as $address) {
            $this->assertSame('Write to [EMAIL] today.', email_masker::mask("Write to {$address} today."), $address);
        }
    }

    /**
     * An address spelled with the word «arroba» between its name and its domain is masked whole.
     */
    public function test_address_spelled_with_arroba_is_replaced(): void {
        $addresses = [
            'nombre arroba dominio.com',
            'nombre arroba dominio punto com',
            'nombre.apellido ARROBA correo punto edu punto co',
            'nombre arroba dominio [punto] de',
            'nombre arroba correo.dominio punto es',
        ];
        foreach ($addresses as $address) {
            $this->assertSame('Escribe a [EMAIL] hoy.', email_masker::mask("Escribe a {$address} hoy."), $address);
        }
    }

    /**
     * Several disguised and usual addresses in one multibyte text are all masked.
     */
    public function test_several_addresses_in_multibyte_text_are_replaced(): void {
        $text = "¡Muy bien, Ñoño! 👍 josé.pérez [arroba] señal [punto] es; jose\u{0301} arroba correo.com y "
            . 'a@b.com, o bien иван (at) почта (dot) рф. Fin.';

        $this->assertSame('¡Muy bien, Ñoño! 👍 [EMAIL]; [EMAIL] y [EMAIL], o bien [EMAIL]. Fin.', email_masker::mask($text));
    }

    /**
     * Ordinary English and Spanish sentences that use the separator words are not changed.
     */
    public function test_prose_with_separator_words_is_unchanged(): void {
        $texts = [
            'Meet me at noon dot com style.',
            'She is good at maths. Next: the dot com bubble, look at example.com today.',
            'The meeting (at noon) was short (see the dot plot).',
            'Items [at] the end. Then stop.',
            'Llegó al punto de encuentro a las 8 en punto.',
            'Vive en la arroba de siempre, punto final.',
            'Pesa una arroba. Luego subió dos arrobas.de más.',
            'La arroba del punto de venta pesa mucho.',
            'Usa la arroba en el punto esto indica.',
            'El signo (arroba) se usa mucho.',
        ];
        foreach ($texts as $text) {
            $this->assertSame($text, email_masker::mask($text));
        }
    }

    /**
     * Long inputs that almost look like addresses are processed quickly.
     */
    public function test_long_adversarial_input_is_processed_quickly(): void {
        $inputs = [
            str_repeat('a', 100000) . ' (at) ',
            'a (at) b' . str_repeat(' dot b', 20000) . ' 1',
            str_repeat('a arroba b punto ', 10000),
            str_repeat('x@y' . str_repeat('.y', 20) . ' (dot) ', 1000),
            'a' . str_repeat(' ', 100000) . '[at]' . str_repeat(' ', 100000),
        ];
        $start = microtime(true);
        foreach ($inputs as $input) {
            $this->assertNotSame(email_masker::WITHHELD, email_masker::mask($input));
        }

        $this->assertLessThan(2.0, microtime(true) - $start);
    }
}
